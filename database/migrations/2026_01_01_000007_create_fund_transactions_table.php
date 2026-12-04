<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fund_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_no', 40)->unique();
            $table->string('type', 20)->index(); // income | expense
            $table->string('category', 60)->index();
            $table->decimal('amount', 12, 2);
            $table->date('transaction_date')->index();
            $table->text('description')->nullable();
            $table->foreignId('member_id')->nullable()->constrained('members')->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->unique()->constrained('payments')->restrictOnDelete();
            $table->foreignId('income_id')->nullable()->unique()->constrained('incomes')->restrictOnDelete();
            $table->foreignId('expense_id')->nullable()->unique()->constrained('expenses')->restrictOnDelete();
            $table->string('attachment_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_transactions');
    }
};
