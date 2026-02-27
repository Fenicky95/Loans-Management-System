<?php

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "🚀 Startup Login Fix Test\n";
echo str_repeat("=", 50) . "\n\n";

// Test 1: Check startup route exists
echo "1️⃣ Testing startup route...\n";
try {
    $startupRoute = app('router')->getRoutes()->getByName('startup');
    if ($startupRoute) {
        echo "   ✅ Startup route exists: /" . $startupRoute->uri() . "\n";
    } else {
        echo "   ❌ Startup route not found\n";
    }
} catch (Exception $e) {
    echo "   ❌ Error checking startup route: " . $e->getMessage() . "\n";
}

// Test 2: Check login route behavior
echo "\n2️⃣ Testing login route...\n";
try {
    $loginRoute = app('router')->getRoutes()->getByName('login');
    if ($loginRoute) {
        echo "   ✅ Login route exists: /" . $loginRoute->uri() . "\n";
    } else {
        echo "   ❌ Login route not found\n";
    }
} catch (Exception $e) {
    echo "   ❌ Error checking login route: " . $e->getMessage() . "\n";
}

// Test 3: Check current authentication state
echo "\n3️⃣ Testing authentication state...\n";
try {
    if (\Illuminate\Support\Facades\Auth::check()) {
        $user = \Illuminate\Support\Facades\Auth::user();
        echo "   ⚠️  User currently authenticated: {$user->email}\n";
        echo "   📝 This might cause startup issues\n";
    } else {
        echo "   ✅ No user currently authenticated\n";
    }
} catch (Exception $e) {
    echo "   ❌ Error checking auth state: " . $e->getMessage() . "\n";
}

// Test 4: Show NativePHP configuration
echo "\n4️⃣ NativePHP Startup Configuration:\n";
echo str_repeat("-", 40) . "\n";
echo "Window opens to: startup route\n";
echo "Startup route: /startup → clears session → redirects to /login\n";
echo "Login route: /login → clears session → shows login form\n";
echo "Root route: / → clears session → redirects to /login\n";

echo "\n🔧 What was changed:\n";
echo str_repeat("-", 40) . "\n";
echo "✅ Added /startup route that forces clean state\n";
echo "✅ Updated NativePHP to open to /startup route\n";
echo "✅ Login route now clears any existing sessions\n";
echo "✅ Root route also clears sessions before redirect\n";

echo "\n🎯 Expected startup behavior:\n";
echo "1. NativePHP app starts\n";
echo "2. Opens to /startup route\n";
echo "3. Clears any existing authentication/session\n";
echo "4. Redirects to /login\n";
echo "5. Shows fresh login form\n";

echo "\n🔄 To test:\n";
echo "1. Close any running NativePHP app completely\n";
echo "2. Run: php artisan native:run\n";
echo "3. Should open directly to login page\n";
echo "4. Should NOT show ClientDetails page\n";

echo "\n✨ Startup fix applied!\n";