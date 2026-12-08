<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'superadmin@pupr.go.id'],
            [
                'name' => 'Super Admin PUPR',
                'password' => Hash::make('password'),
                'role' => User::ROLE_SUPER_ADMIN,
                'status' => User::STATUS_APPROVED,
                'approved_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'admin@pupr.go.id'],
            [
                'name' => 'Admin Lapangan',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'status' => User::STATUS_APPROVED,
                'approved_at' => now(),
            ]
        );
    }
}

