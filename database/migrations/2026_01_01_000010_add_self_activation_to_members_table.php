<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('mobile', 20)->nullable()->change();
            $table->string('whatsapp_number', 20)->nullable()->change();
            $table->string('activation_code', 20)->nullable()->after('notes');
            $table->timestamp('credentials_claimed_at')->nullable()->after('activation_code');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['activation_code', 'credentials_claimed_at']);
        });
    }
};
