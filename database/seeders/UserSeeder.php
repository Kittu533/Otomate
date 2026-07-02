<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            ['name' => 'Owner User', 'email' => 'owner@example.test', 'role' => 'owner'],
            ['name' => 'Admin User', 'email' => 'admin@example.test', 'role' => 'admin'],
            ['name' => 'Mekanik User', 'email' => 'mekanik@example.test', 'role' => 'mekanik'],
            ['name' => 'Customer User', 'email' => 'customer@example.test', 'role' => 'customer'],
        ] as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'phone' => null,
                    'password' => Hash::make('password'),
                    'role' => $user['role'],
                    'is_active' => true,
                ],
            );
        }
    }
}
