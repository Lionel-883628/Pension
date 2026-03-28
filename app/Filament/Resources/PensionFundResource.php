<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PensionFundResource\Pages;
use App\Models\PensionFund;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Group;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkActionGroup;

class PensionFundResource extends Resource
{
    protected static ?string $model = PensionFund::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-library';
    protected static string | \UnitEnum | null $navigationGroup = 'Fund Management';
    protected static ?int $navigationSort = 5;

    public static function form(Schema $form): Schema
    {
        return $form->schema([
            Section::make('Fund Details')->schema([
                Group::make()->schema([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('code')->required()->unique(ignoreRecord: true)->maxLength(20),
                ])->columns(2),
                Textarea::make('description')->rows(3)->columnSpanFull(),
            ])->columnSpanFull(),

            Section::make('Contribution Rates (%) - US$')->schema([
                TextInput::make('ee_contribution_rate')->label('Employee Contribution Rate (%)')->numeric()->required()->suffix('%'),
                TextInput::make('er_contribution_rate')->label('Employer Contribution Rate (%)')->numeric()->required()->suffix('%'),
                TextInput::make('special_fund_rate')->label('Special Fund Rate (% of ER)')->numeric()->required()->suffix('%')
                    ->helperText('Portion of employer contribution for fund expenses'),
            ])->columns(3)->columnSpanFull(),

            Section::make('Contribution Rates (%) - ZIM$')->schema([
                TextInput::make('zim_ee_contribution_rate')->label('Employee Contribution Rate (%)')->numeric()->required()->suffix('%'),
                TextInput::make('zim_er_contribution_rate')->label('Employer Contribution Rate (%)')->numeric()->required()->suffix('%'),
                TextInput::make('zim_special_fund_rate')->label('Special Fund Rate (% of ER)')->numeric()->required()->suffix('%')
                    ->helperText('Portion of employer contribution for fund expenses'),
            ])->columns(3)->columnSpanFull(),

            Section::make('Fund Rules')->schema([
                TextInput::make('interest_rate')->label('USD Annual Interest Rate (%)')->numeric()->required()->suffix('%'),
                TextInput::make('zim_interest_rate')->label('ZIM$ Monthly Interest Rate (%)')->numeric()->required()->suffix('%'),
                TextInput::make('tax_rate')->label('Withdrawal Tax Rate (%)')->numeric()->required()->suffix('%'),
                TextInput::make('gla_multiplier')->label('GLA Multiplier')->numeric()->integer()->required()
                    ->helperText('Group Life Assurance multiplier (e.g. 2 = 2x salary)'),
                TextInput::make('retirement_age')->numeric()->integer()->required(),
                TextInput::make('early_retirement_age')->numeric()->integer()->required(),
            ])->columns(3)->columnSpanFull(),

            Section::make('Member Number Configuration')->schema([
                TextInput::make('member_number_prefix')->required()->maxLength(20)
                    ->helperText('Prefix for auto-generated member numbers (e.g. RIB)'),
                TextInput::make('member_number_next')->label('Next Number')->numeric()->integer()->required()
                    ->helperText('Next auto-increment number'),
            ])->columns(2)->columnSpanFull(),

            Section::make('Status')->schema([
                Toggle::make('is_active')->label('Active')->default(true),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->sortable()->searchable(),
                TextColumn::make('name')->sortable()->searchable(),
                TextColumn::make('ee_contribution_rate')->suffix('%')->label('EE Rate (USD)'),
                TextColumn::make('zim_ee_contribution_rate')->suffix('%')->label('EE Rate (ZIM)'),
                TextColumn::make('er_contribution_rate')->suffix('%')->label('ER Rate (USD)'),
                TextColumn::make('zim_er_contribution_rate')->suffix('%')->label('ER Rate (ZIM)'),
                TextColumn::make('interest_rate')->suffix('%')->label('Int (USD)'),
                TextColumn::make('zim_interest_rate')->suffix('%')->label('Int (ZIM)'),
                TextColumn::make('member_number_prefix')->label('Prefix'),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('members_count')->counts('members')->label('Members'),
            ])
            ->filters([])
            ->actions([
                EditAction::make(),
                ViewAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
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
            'index' => Pages\ListPensionFunds::route('/'),
            'create' => Pages\CreatePensionFund::route('/create'),
            'edit' => Pages\EditPensionFund::route('/{record}/edit'),
        ];
    }
}
