<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (User::query()->where('role', User::ROLE_ADMIN)->exists()) {
            return;
        }

        User::query()->create([
            'name' => 'Yeasin Arafat (Admin)',
            'email' => 'admin@bondhusomity.org',
            'phone' => '01764645093',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'password' => Hash::make('Admin@12345'),
            'email_verified_at' => now(),
        ]);
    }
}
