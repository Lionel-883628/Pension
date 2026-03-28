<?php
namespace App\Filament\Resources\ProcessingClaimResource\Pages;
use App\Filament\Resources\ProcessingClaimResource;
use App\Services\BenefitCalculationService;
use App\Models\Member;
use Filament\Resources\Pages\CreateRecord;

class CreateProcessingClaim extends CreateRecord
{
    protected static string $resource = ProcessingClaimResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['processed_by'] = auth()->id();

        // Auto-calculate if member and type are set
        if (!empty($data['member_id']) && !empty($data['claim_type'])) {
            $member = Member::find($data['member_id']);
            if ($member) {
                $service = new BenefitCalculationService();
                $calculated = $service->calculate($member, $data['claim_type']);
                $data = array_merge($data, $calculated);
            }
        }

        return $data;
    }
}
