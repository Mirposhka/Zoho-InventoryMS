<?php

namespace Database\Seeders;

use App\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Admin', 'email' => 'admin@mail.com', 'role' => 'admin'],
            ['name' => 'Staff', 'email' => 'staff@mail.com', 'role' => 'staff'],
        ] as $row) {
            $user = User::firstOrNew(['email' => $row['email']]);
            $user->name = $row['name'];
            $user->password = Hash::make('password123!');
            $user->role = $row['role'];
            $user->save();
        }

        $this->call(DemoDataSeeder::class);
    }
}
