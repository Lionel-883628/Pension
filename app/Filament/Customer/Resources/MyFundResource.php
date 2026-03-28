<?php

namespace App\Filament\Customer\Resources;

use App\Models\PensionFund;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Group;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\ViewAction;
use Illuminate\Database\Eloquent\Builder;

class MyFundResource extends Resource
{
    protected static ?string $model = PensionFund::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-library';
    protected static ?string $navigationLabel = 'My Fund';
    protected static ?string $slug = 'my-fund';
    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        return parent::getEloquentQuery()->where('id', $user?->customer?->pension_fund_id);
    }

    public static function form(Schema $form): Schema
    {
        return $form->schema([
            Section::make('Fund Details')->schema([
                Group::make()->schema([
                    TextInput::make('name')->readOnly()->maxLength(255),
                    TextInput::make('code')->readOnly()->maxLength(20),
                ])->columns(2),
                Textarea::make('description')->readOnly()->rows(3)->columnSpanFull(),
            ])->columnSpanFull(),

            Section::make('Contribution Rates (%)')->schema([
                TextInput::make('ee_contribution_rate')->label('Employee Contribution Rate (%)')->readOnly()->suffix('%'),
                TextInput::make('er_contribution_rate')->label('Employer Contribution Rate (%)')->readOnly()->suffix('%'),
                TextInput::make('special_fund_rate')->label('Special Fund Rate (% of ER)')->readOnly()->suffix('%'),
            ])->columns(3)->columnSpanFull(),

            Section::make('Fund Rules')->schema([
                TextInput::make('interest_rate')->label('Annual Interest Rate (%)')->readOnly()->suffix('%'),
                TextInput::make('tax_rate')->label('Withdrawal Tax Rate (%)')->readOnly()->suffix('%'),
                TextInput::make('retirement_age')->readOnly(),
                TextInput::make('early_retirement_age')->readOnly(),
            ])->columns(4)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->sortable(),
                TextColumn::make('name')->sortable(),
                TextColumn::make('ee_contribution_rate')->suffix('%')->label('EE Rate'),
                TextColumn::make('er_contribution_rate')->suffix('%')->label('ER Rate'),
                TextColumn::make('interest_rate')->suffix('%')->label('Interest'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([])
            ->actions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => MyFundResource\Pages\ListMyFunds::route('/'),
        ];
    }
}
