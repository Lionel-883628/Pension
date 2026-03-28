<?php

namespace App\Filament\Resources\AssetManagerResource\Pages;

use App\Filament\Resources\AssetManagerResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAssetManager extends EditRecord
{
    protected static string $resource = AssetManagerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
