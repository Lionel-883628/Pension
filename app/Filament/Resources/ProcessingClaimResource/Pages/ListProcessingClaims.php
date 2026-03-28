<?php
namespace App\Filament\Resources\ProcessingClaimResource\Pages;
use App\Filament\Resources\ProcessingClaimResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListProcessingClaims extends ListRecords
{
    protected static string $resource = ProcessingClaimResource::class;
    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
