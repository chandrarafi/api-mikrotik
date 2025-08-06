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
        // Create Admin User
        User::updateOrCreate(
            ['email' => 'admin@mikrotik.local'],
            [
                'name' => 'Administrator',
                'email' => 'admin@mikrotik.local',
                'password' => Hash::make('admin123456'),
                'email_verified_at' => now(),
            ]
        );

        // Create Demo User for Testing
        User::updateOrCreate(
            ['email' => 'demo@mikrotik.local'],
            [
                'name' => 'Demo User',
                'email' => 'demo@mikrotik.local',
                'password' => Hash::make('demo123456'),
                'email_verified_at' => now(),
            ]
        );

        // Create MikroTik Manager User
        User::updateOrCreate(
            ['email' => 'mikrotik@example.com'],
            [
                'name' => 'MikroTik Manager',
                'email' => 'mikrotik@example.com',
                'password' => Hash::make('mikrotik123456'),
                'email_verified_at' => now(),
            ]
        );

        // Create Network Admin User
        User::updateOrCreate(
            ['email' => 'network@admin.local'],
            [
                'name' => 'Network Administrator',
                'email' => 'network@admin.local',
                'password' => Hash::make('network123456'),
                'email_verified_at' => now(),
            ]
        );

        // Create Read-Only User (for testing limited permissions)
        User::updateOrCreate(
            ['email' => 'readonly@mikrotik.local'],
            [
                'name' => 'Read Only User',
                'email' => 'readonly@mikrotik.local',
                'password' => Hash::make('readonly123'),
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('✅ Users created successfully!');
        $this->command->table(
            ['Name', 'Email', 'Password'],
            [
                ['Administrator', 'admin@mikrotik.local', 'admin123456'],
                ['Demo User', 'demo@mikrotik.local', 'demo123456'],
                ['MikroTik Manager', 'mikrotik@example.com', 'mikrotik123456'],
                ['Network Administrator', 'network@admin.local', 'network123456'],
                ['Read Only User', 'readonly@mikrotik.local', 'readonly123'],
            ]
        );
    }
}
