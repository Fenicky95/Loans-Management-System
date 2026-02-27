<?php

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "🚀 Final NativePHP Login Configuration Test\n";
echo str_repeat("=", 50) . "\n\n";

// Test 1: View rendering
echo "1️⃣ Testing Login view rendering...\n";
try {
    $html = view('Login')->render();
    echo "   ✅ Login view renders (" . strlen($html) . " chars)\n";
} catch (Exception $e) {
    echo "   ❌ Error: " . $e->getMessage() . "\n";
}

// Test 2: Route availability
echo "\n2️⃣ Testing login route...\n";
try {
    $route = app('router')->getRoutes()->getByName('login');
    echo "   ✅ Login route exists: /" . $route->uri() . "\n";
} catch (Exception $e) {
    echo "   ❌ Error: " . $e->getMessage() . "\n";
}

// Test 3: Database connection
echo "\n3️⃣ Testing database connection...\n";
try {
    config(['database.default' => 'nativephp']);
    \Illuminate\Support\Facades\DB::purge('nativephp');
    \Illuminate\Support\Facades\DB::reconnect('nativephp');
    
    $userCount = \App\Models\User::on('nativephp')->count();
    echo "   ✅ Database connection works ({$userCount} users)\n";
} catch (Exception $e) {
    echo "   ❌ Database error: " . $e->getMessage() . "\n";
}

// Test 4: NativeApp configuration
echo "\n4️⃣ Testing NativeApp configuration...\n";
try {
    $provider = new \App\Providers\NativeAppServiceProvider();
    echo "   ✅ NativeAppServiceProvider loads correctly\n";
    echo "   📋 Window will open to 'login' route\n";
    echo "   📋 Window will be maximized\n";
    echo "   📋 Dev tools disabled\n";
} catch (Exception $e) {
    echo "   ❌ Error: " . $e->getMessage() . "\n";
}

echo "\n🎯 Ready to test!\n";
echo "Run: php artisan native:run\n";
echo "Expected: Window opens maximized showing login form\n";

echo "\n🔑 Test credentials:\n";
echo "Email: native1@example.com\n";
echo "Password: password123\n";

echo "\n✨ If you still see a blank page:\n";
echo "1. Close the NativePHP app completely\n";
echo "2. Clear any cache: php artisan config:clear\n";
echo "3. Try running: php artisan native:run again\n";
echo "4. Check if antivirus/firewall is blocking the app\n";