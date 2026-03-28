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
        Schema::table('processing_claims', function (Blueprint $table) {
            $table->decimal('income_tax', 15, 2)->default(0)->after('tax_amount');
            $table->decimal('withdrawal_levy', 15, 2)->default(0)->after('income_tax');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('processing_claims', function (Blueprint $table) {
            $table->dropColumn(['income_tax', 'withdrawal_levy']);
        });
    }
};
