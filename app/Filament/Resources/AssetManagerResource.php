<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssetManagerResource\Pages;
use App\Models\AssetManager;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;

class AssetManagerResource extends Resource
{
    protected static ?string $model = AssetManager::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-office-2';

    protected static string | \UnitEnum | null $navigationGroup = 'Fund Management';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Asset Managers';

    public static function form(Schema $form): Schema
    {
        return $form->schema([
            Section::make('Manager Details')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('code')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(20)
                        ->label('Manager Code'),
                    TextInput::make('contact_person')
                        ->maxLength(255),
                    TextInput::make('email')
                        ->email()
                        ->maxLength(255),
                    TextInput::make('phone')
                        ->tel()
                        ->maxLength(50),
                    TextInput::make('license_number')
                        ->maxLength(100)
                        ->label('SEC License No.'),
                    DatePicker::make('license_expiry')
                        ->displayFormat('d/m/Y')
                        ->label('License Expiry'),
                    Toggle::make('is_active')
                        ->default(true)
                        ->inline(false),
                ]),
            Section::make('Additional Information')
                ->collapsed()
                ->schema([
                    Textarea::make('address')
                        ->rows(3),
                    Textarea::make('notes')
                        ->rows(3),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Code')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('contact_person')
                    ->label('Contact')
                    ->searchable(),
                TextColumn::make('email')
                    ->copyable()
                    ->icon('heroicon-o-envelope'),
                TextColumn::make('license_number')
                    ->label('License No.'),
                TextColumn::make('license_expiry')
                    ->label('Expiry')
                    ->date('d/m/Y')
                    ->color(fn ($record) => $record?->license_expiry?->isPast() ? 'danger' : 'success'),
                TextColumn::make('statements_count')
                    ->counts('statements')
                    ->label('Statements')
                    ->badge()
                    ->color('gray'),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('Active'),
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

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListAssetManagers::route('/'),
            'create' => Pages\CreateAssetManager::route('/create'),
            'edit'   => Pages\EditAssetManager::route('/{record}/edit'),
        ];
    }
}
