<?php

namespace Database\Seeders;

use App\Models\Contribution;
use App\Models\Customer;
use App\Models\Member;
use App\Models\MemberBalance;
use App\Models\PensionFund;
use App\Models\ProcessingClaim;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Faker\Factory as Faker;

class DashboardPopulatorSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create();
        $fund = PensionFund::where('code', 'RIB')->first();
        $customer = Customer::where('name', 'RIB Holdings')->first();
        $admin = User::where('user_type', 'admin')->first();

        if (!$fund || !$customer || !$admin) {
            $this->command->error('Prerequisites not found. Please run DatabaseSeeder first.');
            return;
        }

        // 1. Data from image
        $imageData = [
            ['CHIPO', 'SHUMBA', '1996-02-10', 'Female', '2015-10-01', '2015-10-01', '63-765431M27', '5543, UNIT J, SEKE, CHITUNGWIZA', '0775675432', 500, 25.00, 50.00],
            ['BEN', 'MUSHONGA', '1986-11-11', 'Male', '2008-03-01', '2008-03-01', '75-455321N75', '2130, TYNWALD SOUTH, HARARE', '0772328770', 400, 20.00, 40.00],
            ['SHONA', 'MUTI', '1980-10-21', 'Female', '2001-06-01', '2001-06-01', '63-544708R22', '6543, MADOKERO, HARARE', '0714567894', 1000, 50.00, 100.00],
            ['MUKURU', 'GARABA', '2000-06-17', 'Male', '2021-04-01', '2021-04-01', '59-040141Q27', '3355, TASHINGA ROAD, DZIVARESEKWA 1, HARARE', '0778543210', 1600, 80.00, 160.00],
            ['JOHN', 'SIMON', '1975-10-25', 'Male', '1999-09-01', '1999-09-01', '63-675431B63', '45, NHEMA ROAD, MUFAKOSE, HARARE', '0774658302', 800, 40.00, 80.00],
            ['PETER', 'KOMBO', '1969-09-30', 'Male', '1995-08-03', '1995-08-03', '59-243156A22', '2341, 10TH STREET, GLENVIEW 1, HARARE', '0772804654', 400, 20.00, 40.00],
            ['JOY', 'GARWE', '1972-08-02', 'Female', '2000-07-02', '2000-07-02', '75-678543N25', '5565, WESTLEA, HARARE', '0713423564', 700, 35.00, 70.00],
            ['BETTY', 'WILLIAMS', '1967-03-15', 'Female', '2007-11-03', '2007-11-03', '63-897654V22', '6543, 24TH STREET, WARREN PARK 1, HARARE', '0773213452', 800, 40.00, 80.00],
            ['KELVIN', 'HART', '1985-04-23', 'Male', '2010-12-01', '2010-12-01', '59-654321A27', '42 DEVON STREET, CHISIPITE, HARARE', '0712345654', 500, 25.00, 50.00],
            ['RUDO', 'HAMA', '1961-03-10', 'Female', '1980-02-01', '1985-01-01', '59-765432W59', '10 BOUNDARY LANE, HIGHLANDS, HARARE', '0773654789', 500, 25.00, 50.00],
        ];

        foreach ($imageData as $item) {
            $member = Member::updateOrCreate(
                ['id_number' => $item[6]],
                [
                    'name' => $item[0],
                    'surname' => $item[1],
                    'dob' => $item[2],
                    'gender' => $item[3],
                    'date_joined_company' => $item[4],
                    'date_joined_fund' => $item[5],
                    'address' => $item[7],
                    'phone_number' => $item[8],
                    'salary' => $item[9],
                    'customer_id' => $customer->id,
                    'pension_fund_id' => $fund->id,
                    'status' => 'approved',
                    'approved_by' => $admin->id,
                    'approved_at' => now(),
                ]
            );

            // Create some historical contributions
            $this->seedContributions($member, $fund);
            $this->seedBalances($member);
        }

        // 2. Add 40 more random records
        for ($i = 0; $i < 40; $i++) {
            $gender = $faker->randomElement(['Male', 'Female']);
            $salary = $faker->randomFloat(2, 400, 5000);
            
            $member = Member::create([
                'name' => $faker->firstName($gender == 'Male' ? 'male' : 'female'),
                'surname' => $faker->lastName,
                'dob' => $faker->dateTimeBetween('-60 years', '-20 years')->format('Y-m-d'),
                'gender' => $gender,
                'id_number' => $faker->numerify('##-#######?##'),
                'date_joined_company' => $faker->dateTimeBetween('-20 years', '-1 year')->format('Y-m-d'),
                'date_joined_fund' => $faker->dateTimeBetween('-15 years', '-1 year')->format('Y-m-d'),
                'address' => $faker->address,
                'phone_number' => $faker->phoneNumber,
                'salary' => $salary,
                'customer_id' => $customer->id,
                'pension_fund_id' => $fund->id,
                'status' => $faker->randomElement(['approved', 'pending', 'terminated']),
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ]);

            if ($member->status === 'approved') {
                $this->seedContributions($member, $fund);
                $this->seedBalances($member);
                
                // Randomly add some claims to approved members
                if ($faker->boolean(30)) {
                    $this->seedClaim($member, $fund, $admin);
                }
            }
        }
    }

    private function seedContributions(Member $member, PensionFund $fund): void
    {
        $months = 12;
        $currentDate = Carbon::now()->startOfMonth();

        for ($i = 0; $i < $months; $i++) {
            $period = $currentDate->copy()->subMonths($i);
            
            Contribution::create([
                'member_id' => $member->id,
                'pension_fund_id' => $fund->id,
                'salary' => $member->salary,
                'ee_contribution' => $member->salary * ($fund->ee_contribution_rate / 100),
                'er_contribution' => $member->salary * ($fund->er_contribution_rate / 100),
                'er_to_special_fund' => $member->salary * ($fund->special_fund_rate / 100),
                'period_month' => $period->month,
                'period_year' => $period->year,
            ]);
        }
    }

    private function seedBalances(Member $member): void
    {
        $openingMember = rand(1000, 5000);
        $openingCompany = $openingMember * 2;
        
        MemberBalance::create([
            'member_id' => $member->id,
            'opening_member_balance' => $openingMember,
            'opening_company_balance' => $openingCompany,
            'accumulated_ee_contributions' => rand(500, 2000),
            'accumulated_er_contributions' => rand(1000, 4000),
            'interest_ee' => rand(100, 500),
            'interest_er' => rand(200, 1000),
            'balance_date' => Carbon::now()->startOfYear()->subDay(),
            'period_year' => Carbon::now()->year - 1,
        ]);
    }

    private function seedClaim(Member $member, PensionFund $fund, User $admin): void
    {
        $faker = Faker::create();
        $type = $faker->randomElement(['withdrawal', 'retirement', 'death', 'retrenchment']);
        $status = $faker->randomElement(['pending', 'processed', 'approved', 'paid']);
        
        $memAccum = rand(5000, 15000);
        $compAccum = $memAccum * 2;
        $interest = ($memAccum + $compAccum) * 0.08;
        $total = $memAccum + $compAccum + $interest;
        $tax = $total * 0.2;

        ProcessingClaim::create([
            'member_id' => $member->id,
            'pension_fund_id' => $fund->id,
            'claim_type' => $type,
            'claim_date' => Carbon::now()->subDays(rand(1, 60)),
            'effective_date' => Carbon::now()->subDays(rand(1, 30)),
            'member_accumulation' => $memAccum,
            'company_accumulation' => $compAccum,
            'total_interest' => $interest,
            'total_accumulation' => $total,
            'tax_amount' => $tax,
            'income_tax' => $tax,
            'withdrawal_levy' => 0,
            'cash_portion' => $total - $tax,
            'transfer_portion' => 0,
            'pension_purchase' => 0,
            'status' => $status,
            'processed_by' => $admin->id,
            'approved_by' => $status === 'approved' || $status === 'paid' ? $admin->id : null,
            'notes' => $faker->sentence,
        ]);
    }
}
