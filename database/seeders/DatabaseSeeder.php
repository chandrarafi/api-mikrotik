<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed MikroTik API Users
        $this->call([
            UserSeeder::class,
        ]);

        // Optional: Create additional test users with factory
        // User::factory(10)->create();
    }
}
