<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MemberResource\Pages;
use App\Models\Member;
use Carbon\Carbon;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Group;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class MemberResource extends Resource
{
    protected static ?string $model = Member::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-users';
    protected static string | \UnitEnum | null $navigationGroup = 'Members';
    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'member_no';

    public static function form(Schema $form): Schema
    {
        return $form->schema([
            Section::make('Member Information')->schema([
                Group::make()->schema([
                    TextInput::make('member_no')
                        ->label('Member Number')
                        ->disabled()
                        ->dehydrated(false)
                        ->helperText('Auto-generated on creation')
                        ->visibleOn('edit'),
                    Select::make('pension_fund_id')
                        ->label('Pension Fund')
                        ->relationship('pensionFund', 'name')
                        ->required()
                        ->searchable()
                        ->preload()
                        ->reactive(),
                    Select::make('customer_id')
                        ->label('Customer / Company')
                        ->relationship('customer', 'name')
                        ->required()
                        ->searchable()
                        ->preload(),
                ])->columns(3),
            ])->columnSpanFull(),

            Section::make('Personal Details')->schema([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('surname')->required()->maxLength(255),
                DatePicker::make('dob')
                    ->label('Date of Birth')
                    ->required()
                    ->displayFormat('d/m/Y')
                    ->maxDate(now()->subYears(16))
                    ->rules([
                        function () {
                            return function (string $attribute, $value, \Closure $fail) {
                                if ($value) {
                                    $age = Carbon::parse($value)->age;
                                    if ($age < 16 || $age > 60) {
                                        $fail('Member must be between 16 and 60 years old to join the Fund.');
                                    }
                                }
                            };
                        },
                    ]),
                Select::make('gender')->options(['Male' => 'Male', 'Female' => 'Female'])->required(),
                TextInput::make('id_number')
                    ->label('ID Number')
                    ->required()
                    ->maxLength(30)
                    ->rules(['regex:/^\d{2}-\d{5,7}[A-Z]\d{2}$/'])
                    ->helperText('Zimbabwean ID format: e.g. 63-765431M27')
                    ->validationMessages([
                        'regex' => 'ID Number must be in Zimbabwean format (e.g. 63-765431M27)',
                    ]),
            ])->columns(2)->columnSpanFull(),

            Section::make('Employment Details')->schema([
                DatePicker::make('date_joined_company')
                    ->label('Date Joined Company')
                    ->required()
                    ->displayFormat('d/m/Y'),
                DatePicker::make('date_joined_fund')
                    ->label('Date Joined Fund')
                    ->required()
                    ->displayFormat('d/m/Y'),
                TextInput::make('salary_usd')
                    ->label('Salary (USD)')
                    ->numeric()
                    ->prefix('US$')
                    ->inputMode('decimal'),
                TextInput::make('salary_zim')
                    ->label('Salary (ZWL)')
                    ->numeric()
                    ->prefix('ZWL$')
                    ->inputMode('decimal'),

            ])->columns(3)->columnSpanFull(),

            Section::make('Contact Details')->schema([
                TextInput::make('phone_number')->tel()->maxLength(20),
                Textarea::make('address')->rows(2)->columnSpanFull(),
            ])->columns(2)->columnSpanFull(),

            Section::make('Documents & Media')->schema([
                SpatieMediaLibraryFileUpload::make('photos')
                    ->collection('photos')
                    ->image()
                    ->label('Photo'),
                SpatieMediaLibraryFileUpload::make('documents')
                    ->collection('documents')
                    ->multiple()
                    ->label('Documents (PDF, Images)')
                    ->acceptedFileTypes(['application/pdf', 'image/*']),
            ])->columns(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('member_no')->label('Member No')->sortable()->searchable(),
                TextColumn::make('name')->sortable()->searchable(),
                TextColumn::make('surname')->sortable()->searchable(),
                TextColumn::make('dob')->label('DOB')->date('d/m/Y')->sortable(),
                TextColumn::make('gender'),
                TextColumn::make('id_number')->label('ID Number')->searchable(),
                TextColumn::make('customer.name')->label('Company'),
                TextColumn::make('pensionFund.name')->label('Fund'),
                TextColumn::make('salary_usd')->label('US$ Salary')->money('USD')->sortable(),
                TextColumn::make('salary_zim')->label('ZWL$ Salary')->money('ZWL')->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'approved',
                        'danger' => 'rejected',
                        'gray' => 'terminated',
                    ]),
                TextColumn::make('created_at')->label('Added')->date('d/m/Y')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                        'terminated' => 'Terminated',
                    ]),
                SelectFilter::make('pension_fund_id')
                    ->label('Pension Fund')
                    ->relationship('pensionFund', 'name'),
                SelectFilter::make('customer_id')
                    ->label('Company')
                    ->relationship('customer', 'name'),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Member $record) => $record->status === 'pending')
                    ->action(function (Member $record) {
                        $record->update([
                            'status' => 'approved',
                            'approved_by' => Auth::id(),
                            'approved_at' => now(),
                        ]);
                    }),
                Action::make('reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Member $record) => $record->status === 'pending')
                    ->action(fn (Member $record) => $record->update(['status' => 'rejected'])),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('approve')
                        ->label('Approve Selected')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(function (Collection $records) {
                            $records->each(fn ($record) => $record->update([
                                'status' => 'approved',
                                'approved_by' => Auth::id(),
                                'approved_at' => now(),
                            ]));
                        }),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMembers::route('/'),
            'create' => Pages\CreateMember::route('/create'),
            'edit' => Pages\EditMember::route('/{record}/edit'),
        ];
    }
}
