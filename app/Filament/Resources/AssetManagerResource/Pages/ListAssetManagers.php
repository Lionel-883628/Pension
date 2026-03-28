<?php

namespace App\Filament\Resources\AssetManagerResource\Pages;

use App\Filament\Resources\AssetManagerResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAssetManagers extends ListRecords
{
    protected static string $resource = AssetManagerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
