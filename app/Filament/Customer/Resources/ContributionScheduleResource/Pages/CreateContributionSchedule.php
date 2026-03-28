<?php
namespace App\Filament\Customer\Resources\ContributionScheduleResource\Pages;
use App\Filament\Customer\Resources\ContributionScheduleResource;
use Filament\Resources\Pages\CreateRecord;
class CreateContributionSchedule extends CreateRecord
{
    protected static string $resource = ContributionScheduleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();
        $data['uploaded_by'] = $user->id;
        $data['upload_type'] = 'customer';
        $data['customer_id'] = $user->customer_id;
        $data['pension_fund_id'] = $user->customer?->pension_fund_id;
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
