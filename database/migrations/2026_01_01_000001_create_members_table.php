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
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('member_code', 30)->unique();
            $table->string('full_name');
            $table->string('father_name');
            $table->string('mother_name')->nullable();
            $table->string('mobile', 20)->unique();
            $table->string('whatsapp_number', 20);
            $table->string('email')->nullable()->unique();
            $table->text('address');
            $table->date('joining_date');
            $table->decimal('monthly_deposit_amount', 12, 2);
            $table->string('status', 20)->default('active')->index();
            $table->string('profile_photo')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
