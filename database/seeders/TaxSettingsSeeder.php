<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TaxSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        \App\Models\Setting::set('tax_free_retirement_fraction', '0.333333', 'Fraction of total accumulation that is tax-free on retirement (e.g. 1/3)');
        \App\Models\Setting::set('tax_free_retrenchment_base', '10000', 'Base tax-free amount for retrenchment/early withdrawal (USD/ZiG)');
        \App\Models\Setting::set('tax_free_retrenchment_max', '37500', 'Maximum tax-free amount for retrenchment/early withdrawal (USD/ZiG)');
        \App\Models\Setting::set('cash_withdrawal_levy_rate', '0.005', 'Cash withdrawal levy rate (e.g. 0.005 for 0.5%)');
    }
}
