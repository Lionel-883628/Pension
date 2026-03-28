<?php

namespace App\Filament\Resources\FundBenchmarkResource\Pages;

use App\Filament\Resources\FundBenchmarkResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFundBenchmarks extends ListRecords
{
    protected static string $resource = FundBenchmarkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
