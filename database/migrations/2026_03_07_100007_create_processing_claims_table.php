<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('processing_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('pension_fund_id')->constrained('pension_funds')->cascadeOnDelete();
            $table->enum('claim_type', ['withdrawal', 'retirement', 'early_retirement', 'late_retirement', 'retrenchment', 'death']);
            $table->date('claim_date');
            $table->date('effective_date');
            $table->decimal('member_accumulation', 15, 2)->default(0);
            $table->decimal('company_accumulation', 15, 2)->default(0);
            $table->decimal('total_interest', 15, 2)->default(0);
            $table->decimal('total_accumulation', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('cash_portion', 15, 2)->default(0);
            $table->decimal('transfer_portion', 15, 2)->default(0); // Transfer to preservation fund
            $table->decimal('pension_purchase', 15, 2)->default(0);
            $table->decimal('gla_benefit', 15, 2)->default(0); // Group Life Assurance (death only)
            $table->enum('status', ['pending', 'approved', 'paid', 'rejected'])->default('pending');
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processing_claims');
    }
};
