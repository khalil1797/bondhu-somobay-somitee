<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_number', 40)->unique();
            $table->string('receipt_number', 40)->nullable()->unique();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->foreignId('monthly_due_id')->nullable()->constrained('monthly_dues')->restrictOnDelete();
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->string('payment_channel', 30)->index(); // sslcommerz, bkash, nagad, bank_transfer
            $table->string('payment_mode', 20)->index(); // online, manual
            $table->string('transaction_id', 100)->unique();
            $table->string('gateway_val_id', 120)->nullable();
            $table->string('sender_number', 30)->nullable();
            $table->string('sender_account', 80)->nullable();
            $table->string('reference_no', 100)->nullable()->index();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('BDT');
            $table->date('payment_date')->index();
            $table->string('screenshot_path')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending, processing, paid, failed, cancelled, rejected
            $table->text('remarks')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
