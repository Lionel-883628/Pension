<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Models\Customer;
use App\Models\PensionFund;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkActionGroup;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-office';
    protected static string | \UnitEnum | null $navigationGroup = 'Fund Management';
    protected static ?int $navigationSort = 5;

    public static function form(Schema $form): Schema
    {
        return $form->schema([
            Section::make('Company Details')->schema([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('registration_number')->maxLength(255),
                TextInput::make('email')->email()->maxLength(255),
                TextInput::make('phone')->tel()->maxLength(20),
                TextInput::make('contact_person')->maxLength(255),
                Select::make('pension_fund_id')
                    ->label('Pension Fund')
                    ->relationship('pensionFund', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Textarea::make('address')->rows(3)->columnSpanFull(),
                Toggle::make('is_active')->default(true),
            ])->columns(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->sortable()->searchable(),
                TextColumn::make('registration_number')->searchable(),
                TextColumn::make('pensionFund.name')->label('Pension Fund'),
                TextColumn::make('contact_person'),
                TextColumn::make('email'),
                TextColumn::make('phone'),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }
}
