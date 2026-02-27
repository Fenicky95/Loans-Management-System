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
        // Call isolated seeders
        $this->call([
            AdminUserSeeder::class,
            UserDataSeeder::class,
            ClientSeeder::class,
        ]);
        
        // Ensure all users have API tokens
        User::whereNull('api_token')->orWhere('api_token', '')->each(function ($user) {
            $user->api_token = hash('sha256', \Illuminate\Support\Str::random(80));
            $user->save();
        });
        
        $this->command?->info("All users have API tokens");
    }
}
