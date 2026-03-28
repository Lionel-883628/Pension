<?php
namespace App\Filament\Customer\Resources\ContributionScheduleResource\Pages;
use App\Filament\Customer\Resources\ContributionScheduleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
class EditContributionSchedule extends EditRecord
{
    protected static string $resource = ContributionScheduleResource::class;

    protected function afterSave(): void
    {
        try {
            $count = $this->record->importContributions();
            if ($count > 0) {
                \Filament\Notifications\Notification::make()
                    ->title('Success')
                    ->body("Successfully uploaded {$count} records.")
                    ->success()
                    ->send();
            }
        } catch (\Exception $e) {
            \Filament\Notifications\Notification::make()
                ->title('Validation Error')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }
}
