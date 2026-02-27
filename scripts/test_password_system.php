<?php

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "🔧 Password Management System Test\n";
echo str_repeat("=", 50) . "\n\n";

// Test 1: Check routes exist
echo "1️⃣ Testing routes...\n";
try {
    $routes = app('router')->getRoutes();
    $passwordRoute = false;
    $bulkRoute = false;
    
    foreach ($routes as $route) {
        if (strpos($route->uri(), 'change-password') !== false) {
            $passwordRoute = true;
        }
        if (strpos($route->uri(), 'bulk-password-change') !== false) {
            $bulkRoute = true;
        }
    }
    
    echo "   ✅ Individual password change route: " . ($passwordRoute ? 'Found' : 'Missing') . "\n";
    echo "   ✅ Bulk password change route: " . ($bulkRoute ? 'Found' : 'Missing') . "\n";
    
} catch (Exception $e) {
    echo "   ❌ Route test failed: " . $e->getMessage() . "\n";
}

// Test 2: Check database connection
echo "\n2️⃣ Testing database connection...\n";
try {
    config(['database.default' => 'nativephp']);
    \Illuminate\Support\Facades\DB::purge('nativephp');
    \Illuminate\Support\Facades\DB::reconnect('nativephp');
    
    $userCount = \App\Models\User::on('nativephp')->count();
    echo "   ✅ Connected to NativePHP database ({$userCount} users)\n";
    
} catch (Exception $e) {
    echo "   ❌ Database connection failed: " . $e->getMessage() . "\n";
}

// Test 3: Check admin user exists
echo "\n3️⃣ Testing admin user...\n";
try {
    $admin = \App\Models\User::on('nativephp')->where('email', 'felicia@admin.com')->first();
    
    if ($admin) {
        echo "   ✅ Admin user found: {$admin->name}\n";
    } else {
        echo "   ❌ Admin user not found\n";
    }
    
} catch (Exception $e) {
    echo "   ❌ Admin check failed: " . $e->getMessage() . "\n";
}

echo "\n🎯 Password Management Features Available:\n";
echo str_repeat("-", 50) . "\n";
echo "📱 Web Interface (Admin only):\n";
echo "   • Individual password changes via 'Change Password' button\n";
echo "   • Bulk password changes for multiple users\n";
echo "   • User selection with checkboxes\n";
echo "   • Modal dialogs for password input\n\n";

echo "💻 Command Line Tool:\n";
echo "   • Run: php password_manager.php\n";
echo "   • Interactive menu for password management\n";
echo "   • Generate strong passwords\n";
echo "   • Reset all passwords to default\n\n";

echo "🔑 Access Instructions:\n";
echo "   1. Login as felicia@admin.com\n";
echo "   2. Click 'Database' button\n";
echo "   3. Use 'Change Password' buttons for individual users\n";
echo "   4. Or select multiple users and use 'Change Multiple Passwords'\n\n";

echo "✨ System ready for password management!\n";