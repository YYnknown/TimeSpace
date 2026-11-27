<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('11111111'),
                'is_admin' => true,
                'age' => 30,        // УКАЖИ ЛЮБОЙ ВОЗРАСТ
                'phone' => '89999999999', // УКАЖИ ЛЮБОЙ ТЕЛЕФОН
            ]
        );
    }
}

