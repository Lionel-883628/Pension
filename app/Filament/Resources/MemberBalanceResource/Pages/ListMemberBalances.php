<?php
namespace App\Filament\Resources\MemberBalanceResource\Pages;
use App\Filament\Resources\MemberBalanceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListMemberBalances extends ListRecords
{
    protected static string $resource = MemberBalanceResource::class;
    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
