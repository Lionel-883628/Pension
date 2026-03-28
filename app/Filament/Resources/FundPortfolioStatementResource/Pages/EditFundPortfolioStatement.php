<?php

namespace App\Filament\Resources\FundPortfolioStatementResource\Pages;

use App\Filament\Resources\FundPortfolioStatementResource;
use App\Services\PerformanceCalculationService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditFundPortfolioStatement extends EditRecord
{
    protected static string $resource = FundPortfolioStatementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        // Re-calculate performance if the record is updated
        app(PerformanceCalculationService::class)->calculate($this->record);
    }
}
