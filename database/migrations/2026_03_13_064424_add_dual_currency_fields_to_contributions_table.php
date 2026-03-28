<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('contributions', function (Blueprint $table) {
            $table->decimal('salary_usd', 15, 2)->default(0)->after('pension_fund_id');
            $table->decimal('ee_contribution_usd', 15, 2)->default(0)->after('salary_usd');
            $table->decimal('er_contribution_usd', 15, 2)->default(0)->after('ee_contribution_usd');
            $table->decimal('er_special_fund_usd', 15, 2)->default(0)->after('er_contribution_usd');
            $table->decimal('total_er_contribution_usd', 15, 2)->default(0)->after('er_special_fund_usd');
            
            $table->decimal('salary_zim', 15, 2)->default(0)->after('total_er_contribution_usd');
            $table->decimal('ee_contribution_zim', 15, 2)->default(0)->after('salary_zim');
            $table->decimal('er_contribution_zim', 15, 2)->default(0)->after('ee_contribution_zim');
            $table->decimal('er_special_fund_zim', 15, 2)->default(0)->after('er_contribution_zim');
            $table->decimal('total_er_contribution_zim', 15, 2)->default(0)->after('er_special_fund_zim');

            $table->decimal('interest_amount_usd', 15, 2)->default(0)->after('total_er_contribution_zim');
            $table->decimal('interest_amount_zim', 15, 2)->default(0)->after('interest_amount_usd');

            $table->decimal('accumulated_with_interest_usd', 15, 2)->default(0)->after('interest_amount_zim');
            $table->decimal('accumulated_without_interest_usd', 15, 2)->default(0)->after('accumulated_with_interest_usd');
            
            $table->decimal('accumulated_with_interest_zim', 15, 2)->default(0)->after('accumulated_without_interest_usd');
            $table->decimal('accumulated_without_interest_zim', 15, 2)->default(0)->after('accumulated_with_interest_zim');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contributions', function (Blueprint $table) {
            //
        });
    }
};
