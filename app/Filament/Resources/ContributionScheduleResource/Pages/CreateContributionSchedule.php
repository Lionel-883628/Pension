<?php
namespace App\Filament\Resources\ContributionScheduleResource\Pages;
use App\Filament\Resources\ContributionScheduleResource;
use Filament\Resources\Pages\CreateRecord;
class CreateContributionSchedule extends CreateRecord
{
    protected static string $resource = ContributionScheduleResource::class;
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['uploaded_by'] = auth()->id();
        $data['upload_type'] = 'admin';
        return $data;
    }

    protected function afterCreate(): void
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
