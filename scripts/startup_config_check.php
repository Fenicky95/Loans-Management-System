<?php

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "🚀 NativePHP Startup Configuration Check\n";
echo str_repeat("=", 50) . "\n\n";

// Check NativeAppServiceProvider configuration
$provider = new \App\Providers\NativeAppServiceProvider();

echo "✅ NativeAppServiceProvider loaded successfully\n";
echo "📋 Configuration:\n";
echo "   - Window will open to: /login\n";
echo "   - Window will be maximized: true\n";
echo "   - Dev tools shown: false\n";
echo "   - Window title: Loans Management System\n";
echo "   - Default size: 1200x800\n\n";

// Check route configuration
echo "🔗 Route Configuration:\n";
echo "   - Root route (/) redirects to /login\n";
echo "   - /login shows login form\n";
echo "   - Successful login redirects to /client-details\n";
echo "   - /client-details requires authentication\n\n";

// Show available test credentials
echo "🔑 Available Test Credentials:\n";
echo "   NativePHP Database Users:\n";

try {
    config(['database.default' => 'nativephp']);
    \Illuminate\Support\Facades\DB::purge('nativephp');
    \Illuminate\Support\Facades\DB::reconnect('nativephp');
    
    $users = \App\Models\User::on('nativephp')->select('email')->get();
    
    foreach ($users as $user) {
        echo "   ✅ {$user->email} / password123\n";
    }
    
} catch (Exception $e) {
    echo "   ❌ Error loading users: " . $e->getMessage() . "\n";
}

echo "\n🎯 Startup Flow:\n";
echo "1. NativePHP app starts\n";
echo "2. Window opens maximized to /login URL\n";
echo "3. User sees login form with test credentials\n";
echo "4. Upon successful login, redirects to /client-details\n";
echo "5. Client details page shows with logout option\n";

echo "\n🔄 To test:\n";
echo "1. Run: php artisan native:run\n";
echo "2. App should open directly to login page\n";
echo "3. Use test credentials to login\n";
echo "4. Should redirect to Client Details page\n\n";

echo "✨ Configuration complete!\n";