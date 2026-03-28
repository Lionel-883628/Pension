<?php

namespace App\Filament\Resources\FundBenchmarkResource\Pages;

use App\Filament\Resources\FundBenchmarkResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditFundBenchmark extends EditRecord
{
    protected static string $resource = FundBenchmarkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
