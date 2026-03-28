<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContributionResource\Pages;
use App\Models\Contribution;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\DatePicker;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Illuminate\Database\Eloquent\Builder;

class ContributionResource extends Resource
{
    protected static ?string $model = Contribution::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-banknotes';
    protected static string | \UnitEnum | null $navigationGroup = 'Contributions';
    protected static ?int $navigationSort = 2;

    public static function form(Schema $form): Schema
    {
        return $form->schema([
                Section::make('Core Info')->schema([
                    Select::make('member_id')
                        ->label('Member')
                        ->relationship('member', 'member_no')
                        ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->member_no} - {$record->name} {$record->surname}")
                        ->required()->searchable()->preload(),
                    Select::make('pension_fund_id')
                        ->label('Pension Fund')
                        ->relationship('pensionFund', 'name')
                        ->required()->searchable()->preload(),
                    Select::make('period_month')
                        ->options([
                            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
                        ])->required(),
                    TextInput::make('period_year')->numeric()->required()->default(now()->year),
                ])->columns(2)->columnSpanFull(),

                Section::make('USD Contributions')->schema([
                    TextInput::make('salary_usd')->label('Salary (US$)')->numeric()->prefix('$')->required(),
                    TextInput::make('ee_contribution_usd')->label('EE Contribution (US$)')->numeric()->prefix('$')->required(),
                    TextInput::make('er_contribution_usd')->label('ER Contribution (US$)')->numeric()->prefix('$')->required(),
                    TextInput::make('er_special_fund_usd')->label('ER Special Fund (US$)')->numeric()->prefix('$')->required(),
                    TextInput::make('total_er_contribution_usd')->label('Total ER Contribution (US$)')->numeric()->prefix('$')->required(),
                ])->columns(2)->columnSpanFull(),

                Section::make('ZIM Contributions')->schema([
                    TextInput::make('salary_zim')->label('Salary (ZIM$)')->numeric()->prefix('Z$')->required(),
                    TextInput::make('ee_contribution_zim')->label('EE Contribution (ZIM$)')->numeric()->prefix('Z$')->required(),
                    TextInput::make('er_contribution_zim')->label('ER Contribution (ZIM$)')->numeric()->prefix('Z$')->required(),
                    TextInput::make('er_special_fund_zim')->label('ER Special Fund (ZIM$)')->numeric()->prefix('Z$')->required(),
                    TextInput::make('total_er_contribution_zim')->label('Total ER Contribution (ZIM$)')->numeric()->prefix('Z$')->required(),
                ])->columns(2)->columnSpanFull(),

                Section::make('Accumulated Totals (Calculated)')->schema([
                    TextInput::make('interest_amount_usd')->numeric()->disabled(),
                    TextInput::make('accumulated_with_interest_usd')->numeric()->disabled(),
                    TextInput::make('accumulated_without_interest_usd')->numeric()->disabled(),
                    TextInput::make('interest_amount_zim')->numeric()->disabled(),
                    TextInput::make('accumulated_with_interest_zim')->numeric()->disabled(),
                    TextInput::make('accumulated_without_interest_zim')->numeric()->disabled(),
                ])->columns(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('member.member_no')->label('Member No')->sortable()->searchable(),
                TextColumn::make('member.surname')->label('Surname')->searchable(),
                TextColumn::make('period_month')->formatStateUsing(fn ($state) => date('F', mktime(0, 0, 0, $state, 1)))->label('Month'),
                TextColumn::make('period_year')->label('Year')->sortable(),
                
                // USD Fields
                TextColumn::make('salary_usd')->label('Salary (US$)')->money('USD')->sortable(),
                TextColumn::make('ee_contribution_usd')->label('EE (US$)')->money('USD'),
                TextColumn::make('er_contribution_usd')->label('ER (US$)')->money('USD'),
                TextColumn::make('er_special_fund_usd')->label('ER Special (US$)')->money('USD'),
                TextColumn::make('total_er_contribution_usd')->label('Total ER (US$)')->money('USD'),
                TextColumn::make('interest_amount_usd')->label('Int (US$)')->money('USD'),
                TextColumn::make('accumulated_with_interest_usd')->label('Accum w/ Int (US$)')->money('USD'),
                TextColumn::make('accumulated_without_interest_usd')->label('Accum w/o Int (US$)')->money('USD'),

                // ZIM Fields
                TextColumn::make('salary_zim')->label('Salary (ZIM$)')->numeric(2)->sortable(),
                TextColumn::make('ee_contribution_zim')->label('EE (ZIM$)')->numeric(2),
                TextColumn::make('er_contribution_zim')->label('ER (ZIM$)')->numeric(2),
                TextColumn::make('er_special_fund_zim')->label('ER Special (ZIM$)')->numeric(2),
                TextColumn::make('total_er_contribution_zim')->label('Total ER (ZIM$)')->numeric(2),
                TextColumn::make('interest_amount_zim')->label('Int (ZIM$)')->numeric(2),
                TextColumn::make('accumulated_with_interest_zim')->label('Accum w/ Int (ZIM$)')->numeric(2),
                TextColumn::make('accumulated_without_interest_zim')->label('Accum w/o Int (ZIM$)')->numeric(2),

                TextColumn::make('created_at')->date('d/m/Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('pension_fund_id')
                    ->label('Pension Fund')
                    ->relationship('pensionFund', 'name'),
                Filter::make('period')
                    ->form([
                        Select::make('period_year')
                            ->options(fn () => Contribution::distinct()->orderByDesc('period_year')->pluck('period_year', 'period_year')->toArray()),
                    ])
                    ->query(fn (Builder $query, array $data) => $query->when($data['period_year'] ?? null, fn ($q, $v) => $q->where('period_year', $v))),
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
            'index' => Pages\ListContributions::route('/'),
            'create' => Pages\CreateContribution::route('/create'),
            'edit' => Pages\EditContribution::route('/{record}/edit'),
        ];
    }
}
