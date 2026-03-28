<?php

namespace App\Filament\Customer\Resources\UserResource\Pages;

use App\Filament\Customer\Resources\UserResource;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;
}
