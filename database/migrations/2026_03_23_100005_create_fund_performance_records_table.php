<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fund_performance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pension_fund_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fund_portfolio_statement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fund_benchmark_id')->nullable()->constrained()->nullOnDelete();

            $table->tinyInteger('period_month');
            $table->year('period_year');

            // Calculated performance metrics
            $table->decimal('time_weighted_return', 10, 6)->nullable();   // TWR %
            $table->decimal('money_weighted_return', 10, 6)->nullable();  // MWR/IRR %
            $table->decimal('gross_return', 10, 6)->nullable();           // As reported %
            $table->decimal('net_return', 10, 6)->nullable();             // Net of fees %
            $table->decimal('benchmark_return', 10, 6)->nullable();       // Benchmark %
            $table->decimal('alpha', 10, 6)->nullable();                  // Fund return - benchmark
            $table->decimal('ytd_return', 10, 6)->nullable();             // Year-to-date %
            $table->decimal('one_year_return', 10, 6)->nullable();        // 12-month rolling %
            $table->decimal('three_year_annualised', 10, 6)->nullable();  // 3yr annualised %
            $table->decimal('sharpe_ratio', 10, 6)->nullable();           // Risk-adjusted

            $table->decimal('fund_value', 20, 2)->nullable(); // NAV at period end

            $table->timestamps();

            $table->unique(['pension_fund_id', 'fund_portfolio_statement_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_performance_records');
    }
};
