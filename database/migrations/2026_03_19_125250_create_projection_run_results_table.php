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
        Schema::create('projection_run_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projection_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('member_no');
            $table->string('name')->nullable();
            $table->string('surname')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('pension_fund_name')->nullable();
            $table->decimal('base_salary', 15, 2);
            $table->decimal('projected_salary', 15, 2);
            $table->decimal('acc_without_interest', 15, 2);
            $table->decimal('acc_with_interest', 15, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projection_run_results');
    }
};
