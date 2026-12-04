<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monthly_dues', function (Blueprint $table) {
            $table->timestamp('overdue_notified_at')->nullable()->after('paid_at')->index();
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->foreignId('monthly_due_id')->nullable()->after('payment_id')->constrained('monthly_dues')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('monthly_due_id');
        });

        Schema::table('monthly_dues', function (Blueprint $table) {
            $table->dropColumn('overdue_notified_at');
        });
    }
};
