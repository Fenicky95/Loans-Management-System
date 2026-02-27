<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;

// Create or find the admin user
$user = User::firstOrCreate(
    ['email' => 'michele@admin.com'],
    ['name' => 'Michele Admin', 'password' => 'password123']
);

if ($user) {
    echo "OK: user id={$user->id} email={$user->email}\n";
} else {
    echo "FAILED\n";
}
