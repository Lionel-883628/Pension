<?php

namespace App\Services;

use App\Models\FundBenchmark;
use App\Models\FundPerformanceRecord;
use App\Models\FundPortfolioStatement;

class PerformanceCalculationService
{
    /**
     * Calculate and persist performance metrics for a given statement.
     */
    public function calculate(FundPortfolioStatement $statement): FundPerformanceRecord
    {
        $fund = $statement->pensionFund;

        // Gross return: use reported value or derive from opening/closing
        $grossReturn = $this->resolveGrossReturn($statement);

        // Net return: gross minus fee drag
        $netReturn = $this->resolveNetReturn($statement, $grossReturn);

        // Benchmark – look for primary benchmark for this fund
        $benchmark      = FundBenchmark::where('pension_fund_id', $fund->id)
            ->where('is_primary', true)
            ->where('is_active', true)
            ->first();

        $benchmarkReturn = null;
        if ($benchmark) {
            $benchmarkReturn = $benchmark->getReturnForPeriod(
                $statement->period_month,
                $statement->period_year
            );
        }

        // Alpha = net_return − benchmark
        $alpha = ($netReturn !== null && $benchmarkReturn !== null)
            ? round($netReturn - $benchmarkReturn, 6)
            : null;

        // YTD: chain all months in the same year up to this period
        $ytdReturn = $this->calculateYtdReturn($statement->pension_fund_id, $statement->period_month, $statement->period_year, $netReturn);

        // 12-month rolling TWR
        $oneYearReturn = $this->calculateRolling12MonthTWR($statement->pension_fund_id, $statement->period_month, $statement->period_year);

        // 3-year annualised
        $threeYearAnnualised = $this->calculateAnnualised($statement->pension_fund_id, $statement->period_month, $statement->period_year, 36);

        $record = FundPerformanceRecord::updateOrCreate(
            [
                'pension_fund_id'             => $statement->pension_fund_id,
                'fund_portfolio_statement_id' => $statement->id,
            ],
            [
                'fund_benchmark_id'      => $benchmark?->id,
                'period_month'           => $statement->period_month,
                'period_year'            => $statement->period_year,
                'gross_return'           => $grossReturn,
                'net_return'             => $netReturn,
                'time_weighted_return'   => $netReturn, // TWR = net return when flows are adjusted
                'money_weighted_return'  => $this->calculateMWR($statement),
                'benchmark_return'       => $benchmarkReturn,
                'alpha'                  => $alpha,
                'ytd_return'             => $ytdReturn,
                'one_year_return'        => $oneYearReturn,
                'three_year_annualised'  => $threeYearAnnualised,
                'fund_value'             => $statement->net_asset_value ?: $statement->closing_fund_value,
            ]
        );

        return $record;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function resolveGrossReturn(FundPortfolioStatement $statement): ?float
    {
        // If explicitly provided on statement, use it
        if ($statement->gross_return !== null && (float) $statement->gross_return != 0) {
            return (float) $statement->gross_return;
        }

        // Otherwise derive: (closing − opening − contributions + withdrawals) / opening
        $opening = (float) $statement->opening_fund_value;
        if ($opening <= 0) {
            return null;
        }

        $gain = (float) $statement->closing_fund_value
            - $opening
            - (float) $statement->contributions_received
            + (float) $statement->withdrawals_paid;

        return round(($gain / $opening) * 100, 6);
    }

    private function resolveNetReturn(FundPortfolioStatement $statement, ?float $grossReturn): ?float
    {
        if ($statement->net_return !== null && (float) $statement->net_return != 0) {
            return (float) $statement->net_return;
        }

        if ($grossReturn === null) {
            return null;
        }

        $nav = (float) ($statement->net_asset_value ?: $statement->closing_fund_value);
        $feeDrag = $nav > 0 ? round(((float) $statement->management_fees / $nav) * 100, 6) : 0;

        return round($grossReturn - $feeDrag, 6);
    }

    private function calculateMWR(FundPortfolioStatement $statement): ?float
    {
        // Simplified MWR using modified Dietz method
        // MWR ≈ (End − Begin − CF) / (Begin + 0.5 * CF)
        // where CF = net cash flow (contributions − withdrawals)
        $begin = (float) $statement->opening_fund_value;
        $end   = (float) ($statement->net_asset_value ?: $statement->closing_fund_value);
        $cf    = (float) $statement->contributions_received - (float) $statement->withdrawals_paid;

        $denominator = $begin + (0.5 * $cf);
        if ($denominator <= 0) {
            return null;
        }

        return round((($end - $begin - $cf) / $denominator) * 100, 6);
    }

    private function calculateYtdReturn(int $fundId, int $month, int $year, ?float $currentNetReturn): ?float
    {
        if ($currentNetReturn === null) {
            return null;
        }

        // Fetch all prior months in the same year
        $priorRecords = FundPerformanceRecord::where('pension_fund_id', $fundId)
            ->where('period_year', $year)
            ->where('period_month', '<', $month)
            ->orderBy('period_month')
            ->pluck('net_return')
            ->toArray();

        // Chain returns: (1+r1)(1+r2)...(1+rn) − 1
        $compound = 1.0;
        foreach ($priorRecords as $r) {
            $compound *= (1 + (float) $r / 100);
        }
        $compound *= (1 + $currentNetReturn / 100);

        return round(($compound - 1) * 100, 6);
    }

    private function calculateRolling12MonthTWR(int $fundId, int $month, int $year): ?float
    {
        // Get last 12 monthly net returns ending at this period
        $records = $this->getLastNMonthsReturns($fundId, $month, $year, 12);
        if (count($records) < 3) {
            return null; // Not enough data
        }

        $compound = array_reduce($records, fn ($carry, $r) => $carry * (1 + (float) $r / 100), 1.0);

        return round(($compound - 1) * 100, 6);
    }

    private function calculateAnnualised(int $fundId, int $month, int $year, int $months): ?float
    {
        $records = $this->getLastNMonthsReturns($fundId, $month, $year, $months);
        if (count($records) < $months) {
            return null;
        }

        $compound = array_reduce($records, fn ($carry, $r) => $carry * (1 + (float) $r / 100), 1.0);
        $years    = $months / 12;

        return round((pow($compound, 1 / $years) - 1) * 100, 6);
    }

    private function getLastNMonthsReturns(int $fundId, int $month, int $year, int $n): array
    {
        // Build list of (month, year) pairs going back N months
        $periods = [];
        $m       = $month;
        $y       = $year;

        for ($i = 0; $i < $n; $i++) {
            $periods[] = [$m, $y];
            $m--;
            if ($m === 0) {
                $m = 12;
                $y--;
            }
        }

        $records = [];
        foreach ($periods as [$pm, $py]) {
            $rec = FundPerformanceRecord::where('pension_fund_id', $fundId)
                ->where('period_month', $pm)
                ->where('period_year', $py)
                ->value('net_return');

            if ($rec !== null) {
                $records[] = $rec;
            }
        }

        return array_reverse($records);
    }
}
