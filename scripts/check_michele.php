<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

$email = 'michele@admin.com';
$plain = 'password123';

$user = User::where('email', $email)->first();
if (! $user) {
    echo "User {$email} not found.\n";
    exit(1);
}

echo "Found user: id={$user->id} email={$user->email}\n";
echo "is_admin: " . ($user->is_admin ? 'true' : 'false') . "\n";
echo "email_verified_at: " . ($user->email_verified_at ?? 'NULL') . "\n";
echo "api_token: " . ($user->api_token ? '[present]' : '[missing]') . "\n";
echo "password hash: {$user->password}\n";

$ok = Hash::check($plain, $user->password);
echo "Hash::check('{$plain}', stored) => " . ($ok ? 'MATCH' : 'NO MATCH') . "\n";

// Also run model isAdmin()
try {
    $isAdminMethod = method_exists($user, 'isAdmin') ? ($user->isAdmin() ? 'true' : 'false') : 'n/a';
    echo "User::isAdmin() => {$isAdminMethod}\n";
} catch (Throwable $e) {
    echo "User::isAdmin() threw: " . $e->getMessage() . "\n";
}

exit(0);
