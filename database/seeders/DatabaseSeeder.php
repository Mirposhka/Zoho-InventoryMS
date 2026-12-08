<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('users')->insert([
            [
                'name' => 'Admin',
                'email' => 'admin@mail.com',
                'password' => Hash::make('password123!'),
                'created_at' => now(),
                'role' => 'admin',
            ],
            [
                'name' => 'Staff',
                'email' => 'staff@mail.com',
                'password' => Hash::make('password123!'),
                'created_at' => now(),
                'role' => 'staff',
            ],
        ]);
    }
}
