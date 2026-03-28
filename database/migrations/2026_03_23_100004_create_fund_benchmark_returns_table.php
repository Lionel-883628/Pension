<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fund_benchmark_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fund_benchmark_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('period_month');
            $table->year('period_year');
            $table->decimal('return_rate', 8, 4); // e.g. 5.2500 = 5.25%
            $table->string('source')->nullable();  // e.g. "ZIMSTAT", "RBZ", "Manual"
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['fund_benchmark_id', 'period_month', 'period_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_benchmark_returns');
    }
};
