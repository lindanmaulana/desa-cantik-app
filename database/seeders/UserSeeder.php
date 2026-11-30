<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'fullname' => 'Admin User',
                'password' => Hash::make(env('DEFAULT_ADMIN_PASSWORD')),
                'role'     => UserRole::ADMIN->value,
            ]
        );

        User::firstOrCreate(
            ['username' => 'operator1'],
            [
                'fullname' => 'Operator1',
                'password' => Hash::make(env('DEFAULT_OPERATOR_PASSWORD')),
                'role'     => UserRole::OPERATOR->value,
            ]
        );
    }
}
