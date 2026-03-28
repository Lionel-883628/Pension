<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->decimal('opening_member_balance', 15, 2)->default(0);
            $table->decimal('opening_company_balance', 15, 2)->default(0);
            $table->decimal('accumulated_ee_contributions', 15, 2)->default(0);
            $table->decimal('accumulated_er_contributions', 15, 2)->default(0);
            $table->decimal('interest_ee', 15, 2)->default(0);
            $table->decimal('interest_er', 15, 2)->default(0);
            $table->date('balance_date');
            $table->integer('period_year');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_balances');
    }
};
