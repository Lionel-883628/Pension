<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContributionScheduleResource\Pages;
use App\Models\ContributionSchedule;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class ContributionScheduleResource extends Resource
{
    protected static ?string $model = ContributionSchedule::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-arrow-up';

    protected static string|\UnitEnum|null $navigationGroup = 'Contributions';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Contribution Schedules';

    public static function form(Schema $form): Schema
    {
        return $form->schema([
            Section::make('Schedule Details')->schema([
                Select::make('customer_id')
                    ->label('Customer / Company')
                    ->relationship('customer', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Select::make('pension_fund_id')
                    ->label('Pension Fund')
                    ->relationship('pensionFund', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Select::make('period_month')
                    ->label('Period Month')
                    ->options([
                        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
                    ])
                    ->required(),
                TextInput::make('period_year')
                    ->label('Period Year')
                    ->numeric()
                    ->required()
                    ->default(now()->year)
                    ->minValue(2000)
                    ->maxValue(2100),
            ])->columns(2)->columnSpanFull(),

            Section::make('Upload')->schema([
                FileUpload::make('file_path')
                    ->label('Contributions Excel File')
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-excel',
                        'text/csv',
                    ])
                    ->directory('contribution-schedules')
                    ->required()
                    ->hintAction(
                        Action::make('downloadTemplate')
                            ->label('Download Template')
                            ->icon('heroicon-m-arrow-down-tray')
                            ->color('info')
                            ->action(fn () => \Maatwebsite\Excel\Facades\Excel::download(
                                new \App\Exports\ContributionTemplateExport,
                                'contribution_template.xlsx'
                            ))
                    ),
            ])->columnSpanFull(),

            Section::make('Notes')->schema([
                Textarea::make('notes')->rows(3)->columnSpanFull(),
            ]),

            Section::make('Summary (USD)')
                ->schema([
                    TextInput::make('total_salary_usd')->label('Total Salary')->numeric()->prefix('$')->disabled(),
                    TextInput::make('total_ee_usd')->label('Total EE Contrib')->numeric()->prefix('$')->disabled(),
                    TextInput::make('total_er_usd')->label('Total ER Contrib')->numeric()->prefix('$')->disabled(),
                    TextInput::make('total_special_fund_usd')->label('Total Special Fund')->numeric()->prefix('$')->disabled(),
                ])
                ->columns(4)
                ->columnSpanFull()
                ->visible(fn ($record) => $record && $record->status !== 'draft'),

            Section::make('Summary (ZIM$)')
                ->schema([
                    TextInput::make('total_salary_zim')->label('Total Salary')->numeric()->prefix('Z$')->disabled(),
                    TextInput::make('total_ee_zim')->label('Total EE Contrib')->numeric()->prefix('Z$')->disabled(),
                    TextInput::make('total_er_zim')->label('Total ER Contrib')->numeric()->prefix('Z$')->disabled(),
                    TextInput::make('total_special_fund_zim')->label('Total Special Fund')->numeric()->prefix('Z$')->disabled(),
                ])
                ->columns(4)
                ->columnSpanFull()
                ->visible(fn ($record) => $record && $record->status !== 'draft'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('customer.name')->label('Company')->sortable()->searchable(),
                TextColumn::make('pensionFund.name')->label('Fund'),
                TextColumn::make('period_label')->label('Period')->getStateUsing(fn ($record) => $record->period_label),
                TextColumn::make('upload_type')
                    ->badge()
                    ->colors(['primary' => 'admin', 'info' => 'customer']),
                TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'gray' => 'draft',
                        'warning' => 'submitted',
                        'success' => 'approved',
                        'danger' => 'rejected',
                    ]),
                TextColumn::make('total_ee_usd')->label('EE (US$)')->money('usd')->sortable(),
                TextColumn::make('total_ee_zim')->label('EE (ZIM$)')->numeric()->sortable(),
                TextColumn::make('contributions_count')->counts('contributions')->label('Records'),
                TextColumn::make('created_at')->date('d/m/Y')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'submitted' => 'Submitted',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ]),
                SelectFilter::make('customer_id')
                    ->label('Company')
                    ->relationship('customer', 'name'),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn ($record) => $record->status === 'draft'),
                Action::make('submit')
                    ->label('Submit')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => $record->status === 'draft')
                    ->action(function (ContributionSchedule $record) {
                        try {
                            $record->importContributions();
                        } catch (\Exception $e) {
                            \Filament\Notifications\Notification::make()
                                ->title('Import failed: '.$e->getMessage())
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->update([
                            'status' => 'submitted',
                            'submitted_at' => now(),
                        ]);
                        \Filament\Notifications\Notification::make()
                            ->title('Schedule submitted and contributions imported')
                            ->success()
                            ->send();
                    }),
                Action::make('approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => $record->status === 'submitted')
                    ->action(function (ContributionSchedule $record) {
                        $record->update([
                            'status' => 'approved',
                            'approved_by' => Auth::id(),
                            'approved_at' => now(),
                        ]);
                    }),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContributionSchedules::route('/'),
            'create' => Pages\CreateContributionSchedule::route('/create'),
            'edit' => Pages\EditContributionSchedule::route('/{record}/edit'),
        ];
    }
}
