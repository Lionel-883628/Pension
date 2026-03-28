<?php

namespace App\Imports;

use App\Models\Contribution;
use App\Models\Member;
use App\Models\PensionFund;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class ContributionsImport implements SkipsOnError, ToModel, WithHeadingRow, WithValidation
{
    use SkipsErrors;

    protected int $scheduleId;

    protected int $pensionFundId;

    protected int $periodMonth;

    protected int $periodYear;

    protected float $specialFundRate;

    protected array $invalidMembers = [];

    public function __construct(
        int $scheduleId,
        int $pensionFundId,
        int $periodMonth,
        int $periodYear
    ) {
        $this->scheduleId = $scheduleId;
        $this->pensionFundId = $pensionFundId;
        $this->periodMonth = $periodMonth;
        $this->periodYear = $periodYear;

        $fund = PensionFund::find($pensionFundId);
        $this->specialFundRate = $fund ? $fund->special_fund_rate / 100 : 0;
    }

    public function getInvalidMembers(): array
    {
        return array_unique($this->invalidMembers);
    }

    public function model(array $row): ?Contribution
    {
        $memberNo = $row['member_no'] ?? $row['member-no'] ?? null;
        $member = Member::where('member_no', $memberNo)->first();

        if (! $member) {
            if ($memberNo) {
                $this->invalidMembers[] = $memberNo;
            }
            \Illuminate\Support\Facades\Log::warning('Skip import: Member not found for member_no '.($memberNo ?? 'NULL'));

            return null;
        }

        $erContributionUsd = (float) ($row['er_contribution_usd'] ?? $row['er-contribution-usd'] ?? $row['er_contribution'] ?? 0);
        $erToSpecialFundUsd = $erContributionUsd * $this->specialFundRate;

        // Support ZWL, ZIM, ZML aliases
        $erContributionZim = (float) (
            $row['er_contribution_zim'] ?? $row['er-contribution-zim'] ?? 
            $row['er_contribution_zwl'] ?? $row['er_contribution_zml'] ?? 
            $row['er_contribution_local'] ?? 0
        );
        $erToSpecialFundZim = $erContributionZim * $this->specialFundRate;

        return new Contribution([
            'member_id' => $member->id,
            'contribution_schedule_id' => $this->scheduleId,
            'pension_fund_id' => $this->pensionFundId,
            'salary_usd' => (float) ($row['salary_usd'] ?? $row['salary'] ?? 0),
            'ee_contribution_usd' => (float) ($row['ee_contribution_usd'] ?? $row['ee_contribution'] ?? 0),
            'er_contribution_usd' => $erContributionUsd - $erToSpecialFundUsd,
            'er_to_special_fund_usd' => $erToSpecialFundUsd,
            'salary_zim' => (float) ($row['salary_zim'] ?? $row['salary_zwl'] ?? $row['salary_zml'] ?? 0),
            'ee_contribution_zim' => (float) ($row['ee_contribution_zim'] ?? $row['ee_contribution_zwl'] ?? $row['ee_contribution_zml'] ?? 0),
            'er_contribution_zim' => $erContributionZim - $erToSpecialFundZim,
            'er_to_special_fund_zim' => $erToSpecialFundZim,
            'period_month' => $this->periodMonth,
            'period_year' => $this->periodYear,
        ]);
    }

    public function rules(): array
    {
        return [
            'member_no' => 'required',
        ];
    }
}
