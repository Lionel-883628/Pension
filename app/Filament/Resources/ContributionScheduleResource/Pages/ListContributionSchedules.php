<?php
namespace App\Filament\Resources\ContributionScheduleResource\Pages;
use App\Filament\Resources\ContributionScheduleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListContributionSchedules extends ListRecords
{
    protected static string $resource = ContributionScheduleResource::class;
    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
