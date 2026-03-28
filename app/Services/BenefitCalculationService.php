<?php

namespace App\Services;

use App\Models\Member;
use App\Models\MemberBalance;
use App\Models\PensionFund;
use App\Models\Setting;
use App\Models\TaxBand;

class BenefitCalculationService
{
    /**
     * Calculate PAYE tax based on defined tax bands.
     */
    public function calculatePaye(float $amount): float
    {
        $bands = TaxBand::orderBy('lower_limit')->get();
        if ($bands->isEmpty()) {
            return 0;
        }

        $tax = 0;
        foreach ($bands as $band) {
            if ($amount > $band->lower_limit) {
                $taxableInBand = $band->upper_limit 
                    ? min($amount, $band->upper_limit) - $band->lower_limit
                    : $amount - $band->lower_limit;
                
                if ($taxableInBand > 0) {
                    $tax += $taxableInBand * ($band->rate / 100);
                }
            }
        }

        return $tax;
    }

    /**
     * Calculate withdrawal benefit (resignation/dismissal) - member entitled to own contributions + interest.
     */
    public function calculateWithdrawal(Member $member, string $claimType): array
    {
        $fund = $member->pensionFund;
        $balance = $member->latestBalance;
        $balanceYear = $balance?->period_year ?? 0;

        // 1. Get Historical Totals from latest balance
        $memberHist = $balance
            ? $balance->opening_member_balance + $balance->accumulated_ee_contributions + $balance->interest_ee
            : 0;

        $companyHist = $balance
            ? $balance->opening_company_balance + $balance->accumulated_er_contributions + $balance->interest_er
            : 0;

        // 2. Add New Contributions (YTD) made AFTER the last balance year
        $newContribs = \App\Models\Contribution::where('member_id', $member->id)
            ->where('period_year', '>', $balanceYear)
            ->get();
        
        $memberNew = $newContribs->sum('ee_contribution_usd');
        $companyNew = $newContribs->sum('er_contribution_usd');

        $memberAccumulation = $memberHist + $memberNew;
        $companyAccumulation = $companyHist + $companyNew;

        $totalInterest = $balance ? $balance->interest_ee + $balance->interest_er : 0;
        $totalAccumulation = $memberAccumulation + $companyAccumulation;

        // On dismissal or resignation (Withdrawal), members are entitled to their own contributions plus interest subject to tax
        $grossCash = $memberAccumulation;
        $transferPortion = $companyAccumulation; // Employer portion is preserved or forfeited depending on rules

        $incomeTax = $this->calculatePaye($grossCash);
        
        $levyRate = (float) Setting::get('cash_withdrawal_levy_rate', '0.005');
        $withdrawalLevy = $grossCash * $levyRate;

        $taxAmount = $incomeTax + $withdrawalLevy;
        $cashPortion = max(0, $grossCash - $taxAmount);

        return [
            'member_accumulation' => round($memberAccumulation, 2),
            'company_accumulation' => round($companyAccumulation, 2),
            'total_interest' => round($totalInterest, 2),
            'total_accumulation' => round($totalAccumulation, 2),
            'tax_amount' => round($taxAmount, 2),
            'income_tax' => round($incomeTax, 2),
            'withdrawal_levy' => round($withdrawalLevy, 2),
            'cash_portion' => round($cashPortion, 2),
            'transfer_portion' => round($transferPortion, 2),
            'pension_purchase' => 0,
            'gla_benefit' => 0,
        ];
    }

    /**
     * Calculate retirement benefit (Age 55+) - member entitled to both EE and ER + interest (tax-free).
     */
    public function calculateRetirement(Member $member, string $claimType): array
    {
        if ($member->age < 55) {
            // If they are under 55, it's treated as a withdrawal for tax purposes
            return $this->calculateWithdrawal($member, $claimType);
        }

        $fund = $member->pensionFund;
        $balance = $member->latestBalance;
        $balanceYear = $balance?->period_year ?? 0;

        $memberHist = $balance
            ? $balance->opening_member_balance + $balance->accumulated_ee_contributions + $balance->interest_ee
            : 0;

        $companyHist = $balance
            ? $balance->opening_company_balance + $balance->accumulated_er_contributions + $balance->interest_er
            : 0;

        // Add YTD Contributions
        $newContribs = \App\Models\Contribution::where('member_id', $member->id)
            ->where('period_year', '>', $balanceYear)
            ->get();
        
        $memberNew = $newContribs->sum('ee_contribution_usd');
        $companyNew = $newContribs->sum('er_contribution_usd');

        $memberAccumulation = $memberHist + $memberNew;
        $companyAccumulation = $companyHist + $companyNew;

        $totalInterest = $balance ? $balance->interest_ee + $balance->interest_er : 0;
        $totalAccumulation = $memberAccumulation + $companyAccumulation;

        // Entitled to both accumulated employer and employee contributions plus interest
        $cashPortionGross = $totalAccumulation;
        $pensionPurchase = 0; 

        $incomeTax = 0; // Retirement often has special tax-free limits
        
        $levyRate = (float) Setting::get('cash_withdrawal_levy_rate', '0.005');
        $withdrawalLevy = $cashPortionGross * $levyRate;

        $taxAmount = $incomeTax + $withdrawalLevy;
        $cashPortionNet = max(0, $cashPortionGross - $taxAmount);

        return [
            'member_accumulation' => round($memberAccumulation, 2),
            'company_accumulation' => round($companyAccumulation, 2),
            'total_interest' => round($totalInterest, 2),
            'total_accumulation' => round($totalAccumulation, 2),
            'tax_amount' => round($taxAmount, 2),
            'income_tax' => round($incomeTax, 2),
            'withdrawal_levy' => round($withdrawalLevy, 2),
            'cash_portion' => round($cashPortionNet, 2),
            'transfer_portion' => 0,
            'pension_purchase' => round($pensionPurchase, 2),
            'gla_benefit' => 0,
        ];
    }

    /**
     * Calculate death benefit - 2x annual salary (tax-free) + both EE/ER contributions (tax-free).
     */
    public function calculateDeath(Member $member): array
    {
        $fund = $member->pensionFund;
        $balance = $member->latestBalance;
        $balanceYear = $balance?->period_year ?? 0;

        // 1. GLA Benefit (2x Annual Salary)
        $salary = $member->salary_usd > 0 ? $member->salary_usd : $member->salary; 
        $annualSalary = $salary * 12;
        $multiplier = (float) Setting::get('death_benefit_salary_multiplier', '2');
        $glaBenefit = $annualSalary * $multiplier;

        // 2. Historical Totals
        $memberHist = $balance
            ? $balance->opening_member_balance + $balance->accumulated_ee_contributions + $balance->interest_ee
            : 0;

        $companyHist = $balance
            ? $balance->opening_company_balance + $balance->accumulated_er_contributions + $balance->interest_er
            : 0;

        // 3. New Contributions (YTD)
        $newContribs = \App\Models\Contribution::where('member_id', $member->id)
            ->where('period_year', '>', $balanceYear)
            ->get();
        
        $memberNew = $newContribs->sum('ee_contribution_usd');
        $companyNew = $newContribs->sum('er_contribution_usd');

        $memberAccumulation = $memberHist + $memberNew;
        $companyAccumulation = $companyHist + $companyNew;

        $totalInterest = $balance ? $balance->interest_ee + $balance->interest_er : 0;
        $totalAccumulation = $memberAccumulation + $companyAccumulation;

        // Death benefits are usually tax-free (EE + ER)
        $cashPortionGross = $totalAccumulation;
        $incomeTax = 0; 

        $levyRate = (float) Setting::get('cash_withdrawal_levy_rate', '0.005');
        $withdrawalLevy = $cashPortionGross * $levyRate;
        
        $taxAmount = $incomeTax + $withdrawalLevy;
        $cashPortionNet = max(0, $cashPortionGross - $taxAmount);

        return [
            'member_accumulation' => round($memberAccumulation, 2),
            'company_accumulation' => round($companyAccumulation, 2),
            'total_interest' => round($totalInterest, 2),
            'total_accumulation' => round($totalAccumulation, 2),
            'tax_amount' => round($taxAmount, 2),
            'income_tax' => round($incomeTax, 2),
            'withdrawal_levy' => round($withdrawalLevy, 2),
            'cash_portion' => round($cashPortionNet, 2),
            'transfer_portion' => 0,
            'pension_purchase' => 0,
            'gla_benefit' => round($glaBenefit, 2),
        ];
    }

    /**
     * Calculate benefit based on claim type.
     */
    public function calculate(Member $member, string $claimType): array
    {
        return match ($claimType) {
            'withdrawal', 'retrenchment' => $this->calculateWithdrawal($member, $claimType),
            'retirement', 'early_retirement', 'late_retirement' => $this->calculateRetirement($member, $claimType),
            'death' => $this->calculateDeath($member),
            default => throw new \InvalidArgumentException("Unknown claim type: {$claimType}"),
        };
    }
}
