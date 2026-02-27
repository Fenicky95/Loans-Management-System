<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $password = env('ADMIN_DEFAULT_PASSWORD', 'password123');
        $hashed = Hash::make($password);
        $now = now();

        $admins = [
            ['email' => 'felicia@admin.com', 'name' => 'Administrator'],
            ['email' => 'michele@admin.com', 'name' => 'Administrator'],
        ];

        foreach ($admins as $a) {
            DB::table('users')->updateOrInsert(
                ['email' => $a['email']],
                [
                    'name' => $a['name'],
                    'password' => $hashed,
                    'email_verified_at' => $now,
                    'is_admin' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );

            $user = DB::table('users')->where('email', $a['email'])->first();
            if (empty($user->api_token ?? null)) {
                DB::table('users')->where('email', $a['email'])->update([
                    'api_token' => hash('sha256', Str::random(80)),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')->whereIn('email', ['felicia@admin.com', 'michele@admin.com'])->delete();
    }
};
