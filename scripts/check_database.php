<?php

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;

try {
    echo "=== Database Entries Check ===\n\n";
    
    // Count total users
    $totalUsers = User::count();
    echo "Total users in database: {$totalUsers}\n\n";
    
    // Get latest 10 users
    echo "Latest 10 users:\n";
    echo str_repeat("-", 50) . "\n";
    echo sprintf("%-5s %-20s %-25s\n", "ID", "Name", "Email");
    echo str_repeat("-", 50) . "\n";
    
    $latestUsers = User::latest()->take(10)->get(['id', 'name', 'email']);
    
    foreach ($latestUsers as $user) {
        echo sprintf("%-5s %-20s %-25s\n", 
            $user->id, 
            substr($user->name, 0, 19), 
            substr($user->email, 0, 24)
        );
    }
    
    echo "\n=== Database Connection Info ===\n";
    echo "Database type: " . config('database.default') . "\n";
    echo "Database path: " . database_path('database.sqlite') . "\n";
    echo "NativePHP database: " . database_path('nativephp.sqlite') . "\n";
    
    // Check if NativePHP database exists
    $nativePhpDbExists = file_exists(database_path('nativephp.sqlite'));
    echo "NativePHP database exists: " . ($nativePhpDbExists ? 'Yes' : 'No') . "\n";
    
    if ($nativePhpDbExists) {
        $nativePhpDbSize = filesize(database_path('nativephp.sqlite'));
        echo "NativePHP database size: " . number_format($nativePhpDbSize) . " bytes\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}