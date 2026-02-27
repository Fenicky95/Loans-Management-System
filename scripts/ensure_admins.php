<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$defaultPassword = env('ADMIN_DEFAULT_PASSWORD', 'password123');

$admins = [
    ['email' => 'felicia@admin.com', 'name' => 'Administrator'],
    ['email' => 'michele@admin.com', 'name' => 'Administrator'],
];

foreach ($admins as $a) {
    $user = User::updateOrCreate(
        ['email' => $a['email']],
        [
            'name' => $a['name'],
            'password' => Hash::make($defaultPassword),
            'email_verified_at' => now(),
            'is_admin' => true,
        ]
    );

    if (empty($user->api_token)) {
        $user->api_token = hash('sha256', Str::random(80));
        $user->save();
    }

    echo "Ensured admin in default DB: {$user->email} id={$user->id}\n";

    // Also ensure admin exists in the nativephp sqlite database
    try {
        $native = DB::connection('nativephp')->table('users')->where('email', $a['email'])->first();
        $nativeData = [
            'name' => $a['name'],
            'password' => Hash::make($defaultPassword),
            'email_verified_at' => now(),
            'is_admin' => 1,
            'api_token' => $native->api_token ?? hash('sha256', Str::random(80)),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::connection('nativephp')->table('users')->updateOrInsert(
            ['email' => $a['email']],
            $nativeData
        );

        $nativeUser = DB::connection('nativephp')->table('users')->where('email', $a['email'])->first();
        echo "Ensured admin in nativephp DB: {$nativeUser->email} id={$nativeUser->id}\n";
    } catch (Throwable $e) {
        echo "Failed to ensure nativephp DB user for {$a['email']}: " . $e->getMessage() . "\n";
    }
}

echo "Done. Admin passwords set to ADMIN_DEFAULT_PASSWORD or 'password123' if not set.\n";
