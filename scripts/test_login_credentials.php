<?php

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

echo "🔐 Login Test Information\n";
echo str_repeat("=", 50) . "\n\n";

// Test users in both databases
$databases = ['sqlite', 'nativephp'];

foreach ($databases as $database) {
    echo "📋 {$database} Database Users:\n";
    echo str_repeat("-", 30) . "\n";
    
    try {
        config(['database.default' => $database]);
        \Illuminate\Support\Facades\DB::purge($database);
        \Illuminate\Support\Facades\DB::reconnect($database);
        
        $users = User::on($database)->select('id', 'name', 'email', 'created_at')->get();
        
        if ($users->count() > 0) {
            foreach ($users as $user) {
                echo "✅ ID: {$user->id} | Name: {$user->name} | Email: {$user->email}\n";
            }
            
            // Show some test credentials
            echo "\n🔑 Test Credentials for {$database} database:\n";
            $sampleUser = $users->first();
            echo "   Email: {$sampleUser->email}\n";
            echo "   Password: password123 (for users created by our scripts)\n";
            
            // Test password verification
            $testUser = User::on($database)->where('email', $sampleUser->email)->first();
            if ($testUser && Hash::check('password123', $testUser->password)) {
                echo "   ✅ Password verification works!\n";
            } else {
                echo "   ❌ Password verification failed\n";
            }
        } else {
            echo "❌ No users found\n";
        }
        
    } catch (Exception $e) {
        echo "❌ Error: " . $e->getMessage() . "\n";
    }
    
    echo "\n";
}

echo "\n🌐 Login URLs:\n";
echo "- Main Login: http://localhost/login\n";
echo "- Use NativePHP DB: http://localhost/login (default)\n";
echo "- Direct to Client Details: http://localhost/client-details (requires login)\n";
echo "\nAfter successful login, you'll be redirected to the Client Details page.\n";