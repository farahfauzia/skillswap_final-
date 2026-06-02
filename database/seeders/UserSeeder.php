<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'User Tester',
                'email' => 'user@test.com',
                'password' => Hash::make('password'),
                'role' => 'user',
            ],
            [
                'name' => 'Admin Tester',
                'email' => 'admin@test.com',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ],
            [
                'name' => 'SuperAdmin Tester',
                'email' => 'superadmin@test.com',
                'password' => Hash::make('password'),
                'role' => 'superadmin',
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                $user
            );
        }
    }
}
