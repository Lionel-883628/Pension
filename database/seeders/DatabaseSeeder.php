<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Member;
use App\Models\MemberBalance;
use App\Models\PensionFund;
use App\Models\Setting;
use App\Models\User;
use App\Models\ContributionSchedule;
use App\Models\Contribution;
use App\Models\TaxBand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles & Users
        $superAdmin = Role::firstOrCreate(['name' => 'super_admin']);
        $admin = User::firstOrCreate(
            ['email' => 'admin@mugonat.com'],
            ['name' => 'System Admin', 'password' => Hash::make('Mugonat#99'), 'user_type' => 'admin']
        );
        $admin->assignRole('super_admin');

        // 2. Fund & Customer
        $fund = PensionFund::firstOrCreate(['code' => 'RIB'], [
            'name' => 'RIB Pension Fund', 'ee_contribution_rate' => 5, 'er_contribution_rate' => 8, 'special_fund_rate' => 3, 'interest_rate' => 8
        ]);
        $customer = Customer::firstOrCreate(['name' => 'RIB Holdings'], ['pension_fund_id' => $fund->id]);

        // 3. Members
        $memberData = [
            ['name' => 'Tendai', 'surname' => 'Moyo', 'id' => '63-765431M27', 'usd' => 1500, 'zwl' => 45000, 'no' => 'RIB-101'],
            ['name' => 'Rudo', 'surname' => 'Mazvidzwa', 'id' => '42-123456A78', 'usd' => 850, 'zwl' => 25000, 'no' => 'RIB-102'],
            ['name' => 'Nyasha', 'surname' => 'Sibanda', 'id' => '08-112233B44', 'usd' => 1200, 'zwl' => 36000, 'no' => 'RIB-103'],
            ['name' => 'Farai', 'surname' => 'Nkomo', 'id' => '15-998877C55', 'usd' => 3000, 'zwl' => 90000, 'no' => 'RIB-104'],
            ['name' => 'Tatenda', 'surname' => 'Ndlovu', 'id' => '70-987654F12', 'usd' => 2200, 'zwl' => 65000, 'no' => 'RIB-105'],
        ];

        $members = [];
        foreach ($memberData as $m) {
            $members[] = Member::create([
                'member_no' => $m['no'], 'name' => $m['name'], 'surname' => $m['surname'], 'id_number' => $m['id'],
                'salary_usd' => $m['usd'], 'salary_zim' => $m['zwl'],
                'status' => 'approved', 'customer_id' => $customer->id, 'pension_fund_id' => $fund->id,
                'date_joined_company' => '2023-01-01', 'date_joined_fund' => '2023-06-01',
                'dob' => now()->subYears(rand(25, 45))->format('Y-m-d'), 'gender' => rand(0, 1) ? 'Male' : 'Female'
            ]);
        }

        // 4. Contribution Schedules & Contributions (Jan 2024 to Present)
        $date = \Carbon\Carbon::create(2024, 1, 1);
        $end = now();
        while ($date->lte($end)) {
            $schedule = ContributionSchedule::create([
                'customer_id' => $customer->id, 'pension_fund_id' => $fund->id,
                'period_month' => $date->month, 'period_year' => $date->year,
                'status' => 'approved', 'uploaded_by' => $admin->id, 'upload_type' => 'admin',
                'submitted_at' => $date->copy(), 'approved_at' => $date->copy(), 'approved_by' => $admin->id,
            ]);

            foreach ($members as $member) {
                $mD = collect($memberData)->firstWhere('no', $member->member_no);
                $salU = $mD['usd']; $salZ = $mD['zwl'];

                $eeU = $salU * 0.05; $grossErU = $salU * 0.08; $sfU = $grossErU * 0.03; $netErU = $grossErU - $sfU;
                $eeZ = $salZ * 0.05; $grossErZ = $salZ * 0.08; $sfZ = $grossErZ * 0.03; $netErZ = $grossErZ - $sfZ;
                
                Contribution::create([
                    'member_id' => $member->id, 'contribution_schedule_id' => $schedule->id, 'pension_fund_id' => $fund->id,
                    'salary_usd' => $salU, 'ee_contribution_usd' => $eeU, 'er_contribution_usd' => $netErU, 'er_special_fund_usd' => $sfU, 'total_er_contribution_usd' => $grossErU,
                    'salary_zim' => $salZ, 'ee_contribution_zim' => $eeZ, 'er_contribution_zim' => $netErZ, 'er_special_fund_zim' => $sfZ, 'total_er_contribution_zim' => $grossErZ,
                    'salary' => $salU, 'ee_contribution' => $eeU, 'er_contribution' => $netErU, 'er_to_special_fund' => $sfU,
                    'period_month' => $date->month, 'period_year' => $date->year,
                    'created_at' => $date->copy()
                ]);
            }

            $schedule->update([
                'total_salary_usd' => $schedule->contributions()->sum('salary_usd'),
                'total_ee_usd' => $schedule->contributions()->sum('ee_contribution_usd'),
                'total_er_usd' => $schedule->contributions()->sum('er_contribution_usd'),
                'total_special_fund_usd' => $schedule->contributions()->sum('er_special_fund_usd'),
                'total_salary_zim' => $schedule->contributions()->sum('salary_zim'),
                'total_ee_zim' => $schedule->contributions()->sum('ee_contribution_zim'),
                'total_er_zim' => $schedule->contributions()->sum('er_contribution_zim'),
                'total_special_fund_zim' => $schedule->contributions()->sum('er_special_fund_zim'),
            ]);

            $date->addMonth();
        }

        // 5. Balances (2024, 2025)
        foreach ($members as $member) {
            foreach ([2024, 2025] as $year) {
                MemberBalance::create([
                    'member_id' => $member->id, 'period_year' => $year,
                    'opening_member_balance' => rand(1000, 2000), 'opening_company_balance' => rand(2000, 3000),
                    'accumulated_ee_contributions' => $member->contributions()->where('period_year', $year)->sum('ee_contribution_usd'),
                    'accumulated_er_contributions' => $member->contributions()->where('period_year', $year)->sum('er_contribution_usd'),
                    'interest_ee' => 100, 'interest_er' => 200, 'balance_date' => $year . '-12-31'
                ]);
            }
        }

        // 6. Tax Bands & Settings
        TaxBand::firstOrCreate(['lower_limit' => 0, 'upper_limit' => 500, 'rate' => 0]);
        TaxBand::firstOrCreate(['lower_limit' => 500, 'upper_limit' => 3000, 'rate' => 20]);
        TaxBand::firstOrCreate(['lower_limit' => 3000, 'upper_limit' => 10000, 'rate' => 25]);
        TaxBand::firstOrCreate(['lower_limit' => 10000, 'upper_limit' => null, 'rate' => 30]);

        Setting::set('company_name', 'RIB PENSION', 'Company name');
        Setting::set('cash_withdrawal_levy_rate', '0.005', 'Levy on cash payouts');
        Setting::set('death_benefit_salary_multiplier', '2', 'Annual salary multiplier for death benefit');
    }
}
