<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->firstOrCreate([
            'email' => 'admin@visiora.system',
        ], [
            'name' => 'VISIORA Administrator',
            'phone' => '0700000001',
            'password' => Hash::make('Adminvisiora@123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        User::query()->firstOrCreate([
            'email' => 'investigator@visiora.local',
        ], [
            'name' => 'Lead Investigator',
            'phone' => '0700000002',
            'password' => Hash::make('password123'),
            'role' => 'investigator',
            'is_active' => true,
        ]);

        User::query()->firstOrCreate([
            'email' => 'analyst@visiora.local',
        ], [
            'name' => 'Recognition Analyst',
            'phone' => '0700000003',
            'password' => Hash::make('password123'),
            'role' => 'analyst',
            'is_active' => true,
        ]);
    }
}
