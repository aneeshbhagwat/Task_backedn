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
        // User::factory(10)->create();

    // Example admin user (plain password so model mutator hashes it):
    // User::factory()->create([
    //     'name' => 'Test User',
    //     'email' => 'test@example.com',
    //     'is_admin' => true,
    //     'password' => 'password', // will be hashed by User model
    // ]);

        $this->call(TaskSeeder::class);
    }
}
