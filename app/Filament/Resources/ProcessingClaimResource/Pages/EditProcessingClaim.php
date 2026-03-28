<?php
namespace App\Filament\Resources\ProcessingClaimResource\Pages;
use App\Filament\Resources\ProcessingClaimResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditProcessingClaim extends EditRecord
{
    protected static string $resource = ProcessingClaimResource::class;
    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
