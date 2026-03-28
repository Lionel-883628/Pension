<?php

namespace Database\Seeders;

use App\Models\Contribution;
use App\Models\Customer;
use App\Models\Member;
use App\Models\PensionFund;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ContributionSeeder extends Seeder
{
    public function run(): void
    {
        $fund = PensionFund::first() ?? PensionFund::create([
            'name' => 'Main Pension Fund',
            'code' => 'MPF',
            'ee_contribution_rate' => 5,
            'er_contribution_rate' => 5,
            'special_fund_rate' => 3,
            'interest_rate' => 1, // Monthly 1%
        ]);

        $customer = Customer::first() ?? Customer::create(['name' => 'Default Company']);
        $admin = User::where('user_type', 'admin')->first();

        $startSalaryUsd = 2000;
        $startSalaryZim = 50000;

        for ($i = 1; $i <= 5; $i++) {
            $member = Member::create([
                'member_no' => 'MBR' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'customer_id' => $customer->id,
                'pension_fund_id' => $fund->id,
                'name' => 'Member',
                'surname' => (string)$i,
                'dob' => '1990-01-01',
                'gender' => 'Male',
                'id_number' => 'ID-' . $i,
                'date_joined_company' => Carbon::now()->subYears(3),
                'date_joined_fund' => Carbon::now()->subYears(2),
                'salary' => $startSalaryUsd + $startSalaryZim, // Combined for legacy
                'salary_usd' => $startSalaryUsd,
                'salary_zim' => $startSalaryZim,
                'status' => 'approved',
                'approved_by' => $admin?->id,
                'approved_at' => now(),
            ]);

            $this->seedHistoricalContributions($member, $fund);
        }
    }

    private function seedHistoricalContributions(Member $member, PensionFund $fund): void
    {
        $startDate = Carbon::now()->subMonths(24)->startOfMonth();
        
        $accumulatedWithInterestUsd = 0;
        $accumulatedWithoutInterestUsd = 0;
        $accumulatedWithInterestZim = 0;
        $accumulatedWithoutInterestZim = 0;

        $currentSalaryUsd = $member->salary_usd;
        $currentSalaryZim = $member->salary_zim;

        for ($m = 0; $m < 24; $m++) {
            $period = $startDate->copy()->addMonths($m);
            
            // Salary increase every 6 months (m starts at 0, so at m=6, 12, 18)
            if ($m > 0 && $m % 6 === 0) {
                $currentSalaryUsd *= 1.15;
                $currentSalaryZim *= 1.15;
            }

            // Calculations
            $eeUsd = $currentSalaryUsd * 0.05;
            $erCoreUsd = $currentSalaryUsd * 0.05;
            $erSpecialUsd = $currentSalaryUsd * 0.03;
            $totalErUsd = $erCoreUsd + $erSpecialUsd;
            $totalMonthlyUsd = $eeUsd + $erCoreUsd; // Only core counts for growth? Assuming core + ee

            $eeZim = $currentSalaryZim * 0.05;
            $erCoreZim = $currentSalaryZim * 0.05;
            $erSpecialZim = $currentSalaryZim * 0.03;
            $totalErZim = $erCoreZim + $erSpecialZim;
            $totalMonthlyZim = $eeZim + $erCoreZim;

            // Interest (1% on PREVIOUS balance)
            $interestUsd = $accumulatedWithInterestUsd * 0.01;
            $interestZim = $accumulatedWithInterestZim * 0.01;

            $accumulatedWithoutInterestUsd += $totalMonthlyUsd;
            $accumulatedWithInterestUsd += $totalMonthlyUsd + $interestUsd;

            $accumulatedWithoutInterestZim += $totalMonthlyZim;
            $accumulatedWithInterestZim += $totalMonthlyZim + $interestZim;

            Contribution::create([
                'member_id' => $member->id,
                'pension_fund_id' => $fund->id,
                'salary_usd' => $currentSalaryUsd,
                'ee_contribution_usd' => $eeUsd,
                'er_contribution_usd' => $erCoreUsd,
                'er_special_fund_usd' => $erSpecialUsd,
                'total_er_contribution_usd' => $totalErUsd,
                
                'salary_zim' => $currentSalaryZim,
                'ee_contribution_zim' => $eeZim,
                'er_contribution_zim' => $erCoreZim,
                'er_special_fund_zim' => $erSpecialZim,
                'total_er_contribution_zim' => $totalErZim,

                'interest_amount_usd' => $interestUsd,
                'interest_amount_zim' => $interestZim,
                'accumulated_with_interest_usd' => $accumulatedWithInterestUsd,
                'accumulated_without_interest_usd' => $accumulatedWithoutInterestUsd,
                'accumulated_with_interest_zim' => $accumulatedWithInterestZim,
                'accumulated_without_interest_zim' => $accumulatedWithoutInterestZim,

                'period_month' => $period->month,
                'period_year' => $period->year,
            ]);
        }
    }
}
