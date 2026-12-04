<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 30)->default('whatsapp')->index();
            $table->string('recipient_type', 20)->index(); // member | admin
            $table->string('recipient_phone', 30);
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->string('template_name', 80)->nullable();
            $table->text('message_body');
            $table->string('status', 20)->default('pending')->index(); // pending, sent, failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('provider_message_id', 120)->nullable();
            $table->json('provider_response')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
