<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FundBenchmarkResource\Pages;
use App\Models\FundBenchmark;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;

class FundBenchmarkResource extends Resource
{
    protected static ?string $model = FundBenchmark::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string | \UnitEnum | null $navigationGroup = 'Fund Management';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Section::make('Benchmark Configuration')
                    ->columns(2)
                    ->schema([
                        Select::make('pension_fund_id')
                            ->relationship('pensionFund', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g. CPI + 5%'),
                        TextInput::make('code')
                            ->maxLength(255),
                        Select::make('type')
                            ->options(FundBenchmark::typeOptions())
                            ->required(),
                        Toggle::make('is_primary')
                            ->label('Primary Benchmark')
                            ->default(false),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                        Textarea::make('description')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('pensionFund.name')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('name')
                    ->sortable()
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('type')
                    ->formatStateUsing(fn (string $state): string => FundBenchmark::typeOptions()[$state] ?? $state)
                    ->badge()
                    ->color('gray'),
                IconColumn::make('is_primary')
                    ->label('Primary')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('pension_fund_id')
                    ->relationship('pensionFund', 'name')
                    ->label('Fund'),
                Tables\Filters\TernaryFilter::make('is_primary')
                    ->label('Primary Only'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\FundBenchmarkResource\RelationManagers\ReturnsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFundBenchmarks::route('/'),
            'create' => Pages\CreateFundBenchmark::route('/create'),
            'edit' => Pages\EditFundBenchmark::route('/{record}/edit'),
        ];
    }
}
