<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Pelayan',
            'email' => 'pelayan@pos.com',
            'password' => 'password',
            'role' => RoleEnum::Waiter,
        ]);

        User::create([
            'name' => 'Kasir',
            'email' => 'kasir@pos.com',
            'password' => 'password',
            'role' => RoleEnum::Cashier,
        ]);
    }
}
