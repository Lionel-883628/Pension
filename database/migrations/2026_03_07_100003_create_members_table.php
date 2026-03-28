<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('member_no')->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('pension_fund_id')->constrained('pension_funds')->cascadeOnDelete();
            $table->string('name');
            $table->string('surname');
            $table->date('dob');
            $table->enum('gender', ['Male', 'Female']);
            $table->string('id_number', 30);
            $table->date('date_joined_company');
            $table->date('date_joined_fund');
            $table->text('address')->nullable();
            $table->string('phone_number', 20)->nullable();
            $table->decimal('salary', 15, 2)->default(0);
            $table->enum('status', ['pending', 'approved', 'rejected', 'terminated'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
