<?php
namespace App\Filament\Resources\PensionFundResource\Pages;
use App\Filament\Resources\PensionFundResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditPensionFund extends EditRecord
{
    protected static string $resource = PensionFundResource::class;
    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
