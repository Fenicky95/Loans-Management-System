<?php

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

echo "🔐 NativePHP Database Password Information\n";
echo str_repeat("=", 60) . "\n\n";

try {
    // Switch to NativePHP database
    config(['database.default' => 'nativephp']);
    \Illuminate\Support\Facades\DB::purge('nativephp');
    \Illuminate\Support\Facades\DB::reconnect('nativephp');
    
    $users = User::on('nativephp')->select('id', 'name', 'email', 'password', 'created_at')->get();
    
    echo "📋 Users in NativePHP Database:\n";
    echo str_repeat("-", 60) . "\n";
    
    foreach ($users as $user) {
        echo "👤 User ID: {$user->id}\n";
        echo "   Name: {$user->name}\n";
        echo "   Email: {$user->email}\n";
        echo "   Password Hash: " . substr($user->password, 0, 30) . "...\n";
        echo "   Created: {$user->created_at}\n";
        
        // Test known passwords
        $knownPasswords = ['password123', 'admin123', 'password', '123456'];
        $passwordFound = false;
        
        foreach ($knownPasswords as $testPassword) {
            if (Hash::check($testPassword, $user->password)) {
                echo "   ✅ Actual Password: {$testPassword}\n";
                $passwordFound = true;
                break;
            }
        }
        
        if (!$passwordFound) {
            echo "   ❓ Actual Password: Unknown (not in common test passwords)\n";
        }
        
        echo "\n";
    }
    
    echo "🔑 Known Test Passwords:\n";
    echo str_repeat("-", 60) . "\n";
    echo "Most users created by our scripts use: password123\n";
    echo "Some might use: admin123, password, or 123456\n\n";
    
    echo "🛡️ Security Note:\n";
    echo str_repeat("-", 60) . "\n";
    echo "Passwords are stored as bcrypt hashes for security.\n";
    echo "The actual passwords cannot be 'decrypted' from the hash.\n";
    echo "You can only verify if a password matches the hash.\n\n";
    
    echo "💡 To change a password:\n";
    echo "1. Use the database manager (as admin)\n";
    echo "2. Delete the user and recreate with new password\n";
    echo "3. Or directly update the database with a new hash\n\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

// Show how to generate a password hash
echo "🔧 Generate New Password Hash:\n";
echo str_repeat("-", 60) . "\n";
$newPassword = 'mynewpassword123';
$newHash = Hash::make($newPassword);
echo "Password: {$newPassword}\n";
echo "Hash: {$newHash}\n";
echo "\nTo update a user's password in database:\n";
echo "UPDATE users SET password = '{$newHash}' WHERE email = 'user@example.com';\n\n";

echo "🔍 Direct Database Access:\n";
echo str_repeat("-", 60) . "\n";
echo "Database file: " . database_path('nativephp.sqlite') . "\n";
echo "You can open this with SQLite browser or command line tools.\n";