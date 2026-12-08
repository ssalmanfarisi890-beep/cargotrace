<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Menjalankan proses seeding data ke database.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'System Administrator',
                'email' => 'admin@cargotrace.com',
                'password' => Hash::make('password'),
                'role' => UserRole::ADMIN,
                'email_verified_at' => now(),
            ],
            [
                'name' => 'Logistics Dispatcher & Operator',
                'email' => 'operator@cargotrace.com',
                'password' => Hash::make('password'),
                'role' => UserRole::OPERATOR,
                'email_verified_at' => now(),
            ],
            [
                'name' => 'PT Maju Jaya Logistik',
                'email' => 'customer1@majujaya.com',
                'password' => Hash::make('password'),
                'role' => UserRole::CUSTOMER,
                'email_verified_at' => now(),
            ],
            [
                'name' => 'Global Tech Solutions Ltd',
                'email' => 'customer2@globaltech.com',
                'password' => Hash::make('password'),
                'role' => UserRole::CUSTOMER,
                'email_verified_at' => now(),
            ],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                $data
            );
        }
    }
}

