<?php

namespace App\Filament\Customer\Resources\UserResource\Pages;

use App\Filament\Customer\Resources\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();
        $data['customer_id'] = $user->customer_id;
        $data['user_type'] = 'customer';
        
        return $data;
    }
}
