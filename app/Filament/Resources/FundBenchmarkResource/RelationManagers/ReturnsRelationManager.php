<?php

namespace App\Filament\Resources\FundBenchmarkResource\RelationManagers;

use App\Models\FundBenchmarkReturn;
use Filament\Schemas\Schema;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;

class ReturnsRelationManager extends RelationManager
{
    protected static string $relationship = 'returns';

    protected static ?string $title = 'Monthly Returns';

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Select::make('period_month')
                    ->options([
                        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
                    ])
                    ->required(),
                TextInput::make('period_year')
                    ->numeric()
                    ->default(now()->year)
                    ->required(),
                TextInput::make('return_rate')
                    ->label('Return Rate (%)')
                    ->numeric()
                    ->placeholder('e.g. 5.25')
                    ->required(),
                TextInput::make('source')
                    ->placeholder('e.g. ZIMSTAT, RBZ')
                    ->maxLength(255),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('period_month')
                    ->label('Month')
                    ->formatStateUsing(fn (int $state): string => date('F', mktime(0, 0, 0, $state, 1))),
                Tables\Columns\TextColumn::make('period_year')
                    ->label('Year')
                    ->sortable(),
                Tables\Columns\TextColumn::make('return_rate')
                    ->label('Rate (%)')
                    ->suffix('%')
                    ->weight('bold')
                    ->color(fn (float $state): string => $state >= 0 ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('source')
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('period_year', 'desc')
            ->headerActions([
                CreateAction::make(),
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
}
