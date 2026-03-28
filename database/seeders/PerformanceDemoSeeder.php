<?php

namespace Database\Seeders;

use App\Models\AssetManager;
use App\Models\FundBenchmark;
use App\Models\FundBenchmarkReturn;
use App\Models\FundPortfolioStatement;
use App\Models\PensionFund;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PerformanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Core Data
        $fund = PensionFund::first() ?? PensionFund::create([
            'name' => 'Main Pension Fund',
            'code' => 'MPF001',
            'ee_contribution_rate' => 5,
            'er_contribution_rate' => 10,
            'special_fund_rate' => 1,
            'interest_rate' => 8,
            'zim_ee_contribution_rate' => 5,
            'zim_er_contribution_rate' => 10,
            'zim_special_fund_rate' => 1,
            'zim_interest_rate' => 20,
            'tax_rate' => 15,
            'gla_multiplier' => 2,
            'retirement_age' => 60,
            'early_retirement_age' => 55,
            'member_number_prefix' => 'DEMO',
            'member_number_next' => 100,
            'is_active' => true,
        ]);

        $admin = User::first() ?? User::create([
            'name' => 'Admin',
            'email' => 'admin@mugonat.com',
            'password' => Hash::make('Mugonat#99'),
        ]);

        // 2. Asset Managers
        $managers = [
            ['name' => 'Old Mutual Investment Group', 'code' => 'OMIG', 'email' => 'omig@example.com'],
            ['name' => 'ABC Asset Management', 'code' => 'ABC', 'email' => 'abc@example.com'],
        ];

        foreach ($managers as $m) {
            AssetManager::updateOrCreate(['code' => $m['code']], $m);
        }

        $manager = AssetManager::first();

        // 3. Benchmarks
        $benchmark = FundBenchmark::updateOrCreate(
            ['pension_fund_id' => $fund->id, 'name' => 'ZSE Top 10 + 2%'],
            ['type' => 'market_index', 'is_primary' => true, 'is_active' => true]
        );

        // 4. Benchmark Returns (Monthly for Jan - Mar 2026)
        $benchReturns = [
            ['month' => 1, 'year' => 2026, 'rate' => 2.5],
            ['month' => 2, 'year' => 2026, 'rate' => -1.2],
            ['month' => 3, 'year' => 2026, 'rate' => 3.0],
        ];

        foreach ($benchReturns as $br) {
            FundBenchmarkReturn::updateOrCreate(
                ['fund_benchmark_id' => $benchmark->id, 'period_month' => $br['month'], 'period_year' => $br['year']],
                ['return_rate' => $br['rate'], 'source' => 'Demo']
            );
        }

        // 5. Portfolio Statements
        $statements = [
            [
                'month' => 1, 'year' => 2026, 
                'open' => 100000, 'close' => 105000, 'contrib' => 2000, 'with' => 500, 'income' => 3500, 'fees' => 200,
                'equities' => 60000, 'bonds' => 30000, 'cash' => 15000
            ],
            [
                'month' => 2, 'year' => 2026, 
                'open' => 105000, 'close' => 103000, 'contrib' => 2100, 'with' => 600, 'income' => -3500, 'fees' => 210,
                'equities' => 58000, 'bonds' => 30000, 'cash' => 15000
            ],
            [
                'month' => 3, 'year' => 2026, 
                'open' => 103000, 'close' => 108000, 'contrib' => 2200, 'with' => 400, 'income' => 3200, 'fees' => 220,
                'equities' => 62000, 'bonds' => 30000, 'cash' => 16000
            ],
        ];

        foreach ($statements as $s) {
            $stmt = FundPortfolioStatement::updateOrCreate(
                [
                    'pension_fund_id' => $fund->id, 
                    'asset_manager_id' => $manager->id, 
                    'period_month' => $s['month'], 
                    'period_year' => $s['year']
                ],
                [
                    'statement_date' => now()->toDateString(),
                    'received_date' => now()->toDateString(),
                    'opening_fund_value' => $s['open'],
                    'closing_fund_value' => $s['close'],
                    'contributions_received' => $s['contrib'],
                    'withdrawals_paid' => $s['with'],
                    'investment_income' => $s['income'],
                    'management_fees' => $s['fees'],
                    'net_asset_value' => $s['close'],
                    'equities_value' => $s['equities'],
                    'bonds_value' => $s['bonds'],
                    'cash_value' => $s['cash'],
                    'status' => 'approved',
                    'uploaded_by' => $admin->id
                ]
            );

            // Trigger calc
            app(\App\Services\PerformanceCalculationService::class)->calculate($stmt);
        }
    }
}
