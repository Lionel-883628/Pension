<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fund_portfolio_statements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pension_fund_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_manager_id')->constrained()->cascadeOnDelete();

            // Statement period
            $table->tinyInteger('period_month'); // 1-12
            $table->year('period_year');
            $table->date('statement_date'); // Official date on statement
            $table->date('received_date');  // When we received it

            // Fund values (USD)
            $table->decimal('opening_fund_value', 20, 2)->default(0);
            $table->decimal('closing_fund_value', 20, 2)->default(0);
            $table->decimal('contributions_received', 20, 2)->default(0);
            $table->decimal('withdrawals_paid', 20, 2)->default(0);
            $table->decimal('investment_income', 20, 2)->default(0);
            $table->decimal('management_fees', 20, 2)->default(0);
            $table->decimal('net_asset_value', 20, 2)->default(0);

            // Asset allocation (USD)
            $table->decimal('equities_value', 20, 2)->default(0);
            $table->decimal('bonds_value', 20, 2)->default(0);
            $table->decimal('property_value', 20, 2)->default(0);
            $table->decimal('cash_value', 20, 2)->default(0);
            $table->decimal('money_market_value', 20, 2)->default(0);
            $table->decimal('alternatives_value', 20, 2)->default(0);
            $table->decimal('offshore_value', 20, 2)->default(0);
            $table->decimal('other_assets_value', 20, 2)->default(0);

            // Performance (as percentages, e.g. 5.20 = 5.20%)
            $table->decimal('gross_return', 8, 4)->nullable();  // Gross of fees
            $table->decimal('net_return', 8, 4)->nullable();     // Net of fees
            $table->decimal('benchmark_return', 8, 4)->nullable(); // Stated benchmark

            // Source file info
            $table->string('source_file_name')->nullable();
            $table->string('source_file_type')->nullable(); // excel, csv, pdf
            $table->string('source_file_path')->nullable();

            $table->string('status')->default('draft'); // draft, verified, approved
            $table->text('notes')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->timestamps();

            $table->unique(['pension_fund_id', 'asset_manager_id', 'period_month', 'period_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_portfolio_statements');
    }
};
