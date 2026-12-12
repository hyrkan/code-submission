<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Super Admin',
                'password' => \Illuminate\Support\Facades\Hash::make('admin'),
            ]
        );

        \App\Models\Employee::firstOrCreate(
            ['user_id' => $user->id],
            [
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'role' => 'super admin',
            ]
        );

        $this->call([
            YearSectionSeeder::class,
        ]);
    }
}
