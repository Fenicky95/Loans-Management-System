<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;

echo "Checking users and API tokens:\n";
echo str_repeat('=', 60) . "\n";

$users = User::all();

echo "Total users: " . $users->count() . "\n\n";

foreach ($users as $user) {
    $hasToken = !empty($user->api_token) ? '✓' : '✗';
    echo "{$hasToken} {$user->email}\n";
    if (!empty($user->api_token)) {
        echo "   Token: " . substr($user->api_token, 0, 20) . "...\n";
    } else {
        echo "   Token: MISSING\n";
    }
}

echo "\n" . str_repeat('=', 60) . "\n";
echo "Users with tokens: " . User::whereNotNull('api_token')->where('api_token', '!=', '')->count() . "\n";
echo "Users without tokens: " . User::whereNull('api_token')->orWhere('api_token', '')->count() . "\n";
