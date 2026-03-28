<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fund_benchmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pension_fund_id')->constrained()->cascadeOnDelete();
            $table->string('name');           // e.g. "CPI+5%", "ZSE Index", "91-Day T-Bill"
            $table->string('code')->nullable(); // Short code e.g. "CPI5"
            $table->string('type');            // cpi, index, tbill, custom
            $table->text('description')->nullable();
            $table->boolean('is_primary')->default(false); // Primary benchmark for this fund
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_benchmarks');
    }
};
