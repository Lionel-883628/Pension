<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MemberBalanceResource\Pages;
use App\Models\MemberBalance;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkActionGroup;

class MemberBalanceResource extends Resource
{
    protected static ?string $model = MemberBalance::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-scale';
    protected static string | \UnitEnum | null $navigationGroup = 'Members';
    protected static ?int $navigationSort = 2;
    protected static ?string $navigationLabel = 'Member Balances';

    public static function form(Schema $form): Schema
    {
        return $form->schema([
            Section::make('Balance Details')->schema([
                Select::make('member_id')
                    ->label('Member')
                    ->relationship('member', 'member_no')
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->member_no} - {$record->name} {$record->surname}")
                    ->required()->searchable()->preload(),
                TextInput::make('period_year')->numeric()->required()->default(now()->year),
                DatePicker::make('balance_date')->required()->default(now())->displayFormat('d/m/Y'),
            ])->columns(3)->columnSpanFull(),

            Section::make('Member (Employee) Side')->schema([
                TextInput::make('opening_member_balance')->label('Opening Balance')->numeric()->prefix('$')->default(0),
                TextInput::make('accumulated_ee_contributions')->label('Accumulated Contributions')->numeric()->prefix('$')->default(0),
                TextInput::make('interest_ee')->label('Interest Earned')->numeric()->prefix('$')->default(0),
            ])->columns(3)->columnSpanFull(),

            Section::make('Company (Employer) Side')->schema([
                TextInput::make('opening_company_balance')->label('Opening Balance')->numeric()->prefix('$')->default(0),
                TextInput::make('accumulated_er_contributions')->label('Accumulated Contributions')->numeric()->prefix('$')->default(0),
                TextInput::make('interest_er')->label('Interest Earned')->numeric()->prefix('$')->default(0),
            ])->columns(3)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('member.member_no')->label('Member No')->sortable()->searchable(),
                TextColumn::make('member.full_name')->label('Name'),
                TextColumn::make('period_year')->label('Year')->sortable(),
                TextColumn::make('opening_member_balance')->money('USD')->label('Open EE'),
                TextColumn::make('accumulated_ee_contributions')->money('USD')->label('Accum EE'),
                TextColumn::make('interest_ee')->money('USD')->label('Int EE'),
                TextColumn::make('opening_company_balance')->money('USD')->label('Open ER'),
                TextColumn::make('accumulated_er_contributions')->money('USD')->label('Accum ER'),
                TextColumn::make('interest_er')->money('USD')->label('Int ER'),
                TextColumn::make('balance_date')->date('d/m/Y')->sortable(),
            ])
            ->defaultSort('balance_date', 'desc')
            ->filters([
                SelectFilter::make('period_year')
                    ->options(fn () => MemberBalance::distinct()->orderByDesc('period_year')->pluck('period_year', 'period_year')->toArray()),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make(),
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
            'index' => Pages\ListMemberBalances::route('/'),
            'create' => Pages\CreateMemberBalance::route('/create'),
            'edit' => Pages\EditMemberBalance::route('/{record}/edit'),
        ];
    }
}
