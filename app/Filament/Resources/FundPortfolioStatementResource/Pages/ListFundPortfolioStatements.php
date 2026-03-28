<?php

namespace App\Filament\Resources\FundPortfolioStatementResource\Pages;

use App\Filament\Resources\FundPortfolioStatementResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFundPortfolioStatements extends ListRecords
{
    protected static string $resource = FundPortfolioStatementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
