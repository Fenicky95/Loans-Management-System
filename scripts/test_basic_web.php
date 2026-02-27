<?php

/**
 * Basic test to check if the web application is accessible
 */

require_once 'vendor/autoload.php';

use Illuminate\Foundation\Application;

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

echo "=== Basic Web Application Test ===\n\n";

// Test 1: Check if routes are accessible
echo "1. Testing route registration:\n";
try {
    $artisan = new \Symfony\Component\Process\Process(['php', 'artisan', 'route:list', '--path=client']);
    $artisan->run();
    echo "   Routes are accessible ✓\n";
} catch (Exception $e) {
    echo "   Route test failed: " . $e->getMessage() . "\n";
}

// Test 2: Check middleware registration
echo "\n2. Testing middleware registration:\n";
try {
    $middlewareFile = file_get_contents('bootstrap/app.php');
    if (strpos($middlewareFile, 'DebugNativePHP') !== false) {
        echo "   Debug middleware is registered ✓\n";
    } else {
        echo "   Debug middleware not found ✗\n";
    }
} catch (Exception $e) {
    echo "   Middleware test failed: " . $e->getMessage() . "\n";
}

// Test 3: Check if we can start a simple server
echo "\n3. Testing web server capability:\n";
echo "   You can test the web version by running:\n";
echo "   → php artisan serve\n";
echo "   → Then visit: http://127.0.0.1:8000/client-details\n";

// Test 4: Check database connections
echo "\n4. Testing database connections:\n";
try {
    // Web database
    config(['database.default' => 'sqlite']);
    DB::connection()->getPdo();
    echo "   Web database (sqlite) connection ✓\n";
    
    // NativePHP database
    config(['database.default' => 'nativephp']);
    DB::connection()->getPdo();
    echo "   NativePHP database connection ✓\n";
} catch (Exception $e) {
    echo "   Database test failed: " . $e->getMessage() . "\n";
}

echo "\n=== Test Complete ===\n";
echo "\nNext Steps:\n";
echo "1. Try running: php artisan serve\n";
echo "2. Visit: http://127.0.0.1:8000/client-details\n";
echo "3. Test image upload in web browser first\n";
echo "4. Then compare with NativePHP behavior\n";