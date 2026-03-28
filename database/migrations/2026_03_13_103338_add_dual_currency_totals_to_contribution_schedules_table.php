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
        Schema::table('contribution_schedules', function (Blueprint $table) {
            $table->decimal('total_salary_usd', 15, 2)->default(0)->after('notes');
            $table->decimal('total_ee_usd', 15, 2)->default(0)->after('total_salary_usd');
            $table->decimal('total_er_usd', 15, 2)->default(0)->after('total_ee_usd');
            $table->decimal('total_special_fund_usd', 15, 2)->default(0)->after('total_er_usd');

            $table->decimal('total_salary_zim', 15, 2)->default(0)->after('total_special_fund_usd');
            $table->decimal('total_ee_zim', 15, 2)->default(0)->after('total_salary_zim');
            $table->decimal('total_er_zim', 15, 2)->default(0)->after('total_ee_zim');
            $table->decimal('total_special_fund_zim', 15, 2)->default(0)->after('total_er_zim');
        });
    }

    public function down(): void
    {
        Schema::table('contribution_schedules', function (Blueprint $table) {
            $table->dropColumn([
                'total_salary_usd', 'total_ee_usd', 'total_er_usd', 'total_special_fund_usd',
                'total_salary_zim', 'total_ee_zim', 'total_er_zim', 'total_special_fund_zim',
            ]);
        });
    }
};
