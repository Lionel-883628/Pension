<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('contribution_schedule_id')->nullable()->constrained('contribution_schedules')->nullOnDelete();
            $table->foreignId('pension_fund_id')->constrained('pension_funds')->cascadeOnDelete();
            $table->decimal('salary', 15, 2)->default(0);
            $table->decimal('ee_contribution', 15, 2)->default(0); // Employee contribution
            $table->decimal('er_contribution', 15, 2)->default(0); // Employer contribution
            $table->decimal('er_to_special_fund', 15, 2)->default(0); // Portion to special fund
            $table->integer('period_month');
            $table->integer('period_year');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contributions');
    }
};
