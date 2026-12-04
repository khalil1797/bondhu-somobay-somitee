<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_dues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->string('due_month', 7)->index(); // YYYY-MM
            $table->unsignedSmallInteger('due_year')->index();
            $table->unsignedTinyInteger('due_month_num');
            $table->decimal('amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('status', 20)->default('unpaid')->index(); // unpaid, partial, pending, paid, overdue, waived
            $table->date('due_date')->index();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['member_id', 'due_month'], 'unique_member_due_month');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_dues');
    }
};
