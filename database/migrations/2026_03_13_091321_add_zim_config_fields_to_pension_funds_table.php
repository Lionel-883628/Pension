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
        Schema::table('pension_funds', function (Blueprint $table) {
            $table->decimal('zim_ee_contribution_rate', 5, 2)->default(5.00)->after('ee_contribution_rate');
            $table->decimal('zim_er_contribution_rate', 5, 2)->default(8.00)->after('er_contribution_rate');
            $table->decimal('zim_special_fund_rate', 5, 2)->default(3.00)->after('special_fund_rate');
            $table->decimal('zim_interest_rate', 5, 2)->default(1.00)->after('interest_rate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pension_funds', function (Blueprint $table) {
            //
        });
    }
};
