<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pension_funds', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->decimal('ee_contribution_rate', 5, 2)->default(5.00); // Employee %
            $table->decimal('er_contribution_rate', 5, 2)->default(10.00); // Employer %
            $table->decimal('special_fund_rate', 5, 2)->default(1.00); // % of ER for fund expenses
            $table->decimal('interest_rate', 5, 2)->default(8.00); // Annual interest %
            $table->decimal('tax_rate', 5, 2)->default(20.00); // Withdrawal tax %
            $table->integer('gla_multiplier')->default(2); // Group Life Assurance multiplier (2x or 3x)
            $table->integer('retirement_age')->default(65);
            $table->integer('early_retirement_age')->default(55);
            $table->string('member_number_prefix', 20)->default('MBR');
            $table->integer('member_number_next')->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pension_funds');
    }
};
