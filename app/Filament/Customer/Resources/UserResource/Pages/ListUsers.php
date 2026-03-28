<?php

namespace App\Filament\Customer\Resources\UserResource\Pages;

use App\Filament\Customer\Resources\UserResource;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;
}
