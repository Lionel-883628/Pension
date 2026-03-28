<?php

namespace App\Filament\Customer\Resources\MyFundResource\Pages;

use App\Filament\Customer\Resources\MyFundResource;
use Filament\Resources\Pages\ListRecords;

class ListMyFunds extends ListRecords
{
    protected static string $resource = MyFundResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
