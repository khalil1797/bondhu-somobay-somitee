<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->string('gateway', 40)->index();
            $table->string('transaction_id', 100)->index();
            $table->string('gateway_tran_id', 120)->nullable()->index();
            $table->string('event_type', 40)->index(); // initiate, ipn, callback, verify, manual_submit, manual_approve, manual_reject
            $table->string('status', 40);
            $table->decimal('amount', 12, 2);
            $table->string('currency', 10)->default('BDT');
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
