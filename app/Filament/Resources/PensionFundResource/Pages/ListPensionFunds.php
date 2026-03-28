<?php
namespace App\Filament\Resources\PensionFundResource\Pages;
use App\Filament\Resources\PensionFundResource;
use Filament\Resources\Pages\ListRecords;
class ListPensionFunds extends ListRecords
{
    protected static string $resource = PensionFundResource::class;
    protected function getHeaderActions(): array
    {
        return [\Filament\Actions\CreateAction::make()];
    }
}
