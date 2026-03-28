<?php
namespace App\Filament\Customer\Resources\ContributionScheduleResource\Pages;
use App\Filament\Customer\Resources\ContributionScheduleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
class ListContributionSchedules extends ListRecords
{
    protected static string $resource = ContributionScheduleResource::class;
    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('Upload Contributions')];
    }
}
