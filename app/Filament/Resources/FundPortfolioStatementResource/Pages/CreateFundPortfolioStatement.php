<?php

namespace App\Filament\Resources\FundPortfolioStatementResource\Pages;

use App\Filament\Resources\FundPortfolioStatementResource;
use App\Services\PerformanceCalculationService;
use Filament\Resources\Pages\CreateRecord;

class CreateFundPortfolioStatement extends CreateRecord
{
    protected static string $resource = FundPortfolioStatementResource::class;

    protected function afterCreate(): void
    {
        // Trigger performance calculation after a new statement is created
        app(PerformanceCalculationService::class)->calculate($this->record);
    }
}
