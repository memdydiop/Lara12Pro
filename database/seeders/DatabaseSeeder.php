<?php

namespace Database\Seeders;

use App\Domain\Users\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::firstOrCreate(
            ['email' => 'ghost@user.com'],
            [
                'name' => 'Ghost User',
                'password' => 'R00t7414',
                'email_verified_at' => now(),
            ]
        );
    }
}
