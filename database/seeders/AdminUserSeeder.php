<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultPassword = env('ADMIN_DEFAULT_PASSWORD', 'password123');

        $admins = [
            'felicia@admin.com' => 'Administrator',
            'michele@admin.com' => 'Administrator',
        ];

        foreach ($admins as $email => $name) {
            // if no env password specified, generate a secure random one
            $passwordPlain = $defaultPassword ?: Str::random(20);

            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make($passwordPlain),
                    'email_verified_at' => now(),
                    'is_admin' => true,
                ]
            );

            // Ensure API token exists
            if (empty($user->api_token)) {
                $user->api_token = hash('sha256', Str::random(80));
                $user->save();
            }

            // If we generated a password (no env override), output it so the operator can record it
            if (empty($defaultPassword)) {
                $this->command?->info("Admin seeded: {$email} password: {$passwordPlain}");
            } else {
                $this->command?->info("Admin ensured: {$email} (using ADMIN_DEFAULT_PASSWORD)");
            }
        }
    }
}
