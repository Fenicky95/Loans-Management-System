<?php

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

echo "🔐 Password Management Tool\n";
echo str_repeat("=", 50) . "\n\n";

function showUsers($database = 'nativephp') {
    config(['database.default' => $database]);
    \Illuminate\Support\Facades\DB::purge($database);
    \Illuminate\Support\Facades\DB::reconnect($database);
    
    $users = User::on($database)->select('id', 'name', 'email')->get();
    
    echo "👥 Users in {$database} database:\n";
    echo str_repeat("-", 40) . "\n";
    foreach ($users as $user) {
        echo "ID: {$user->id} | {$user->name} ({$user->email})\n";
    }
    echo "\n";
    
    return $users;
}

function changePassword($userId, $newPassword, $database = 'nativephp') {
    config(['database.default' => $database]);
    \Illuminate\Support\Facades\DB::purge($database);
    \Illuminate\Support\Facades\DB::reconnect($database);
    
    $user = User::on($database)->find($userId);
    
    if (!$user) {
        echo "❌ User with ID {$userId} not found\n";
        return false;
    }
    
    $user->password = Hash::make($newPassword);
    $user->save();
    
    echo "✅ Password changed successfully for {$user->name} ({$user->email})\n";
    return true;
}

function generateStrongPassword($length = 12) {
    $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    $password = '';
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $characters[rand(0, strlen($characters) - 1)];
    }
    
    return $password;
}

// Interactive mode
while (true) {
    echo "🎯 Password Management Options:\n";
    echo "1. Show all users\n";
    echo "2. Change user password\n";
    echo "3. Generate strong password\n";
    echo "4. Change admin password (felicia@admin.com)\n";
    echo "5. Reset all test passwords\n";
    echo "6. Exit\n\n";
    
    echo "Enter your choice (1-6): ";
    $choice = trim(fgets(STDIN));
    
    switch ($choice) {
        case '1':
            showUsers();
            break;
            
        case '2':
            $users = showUsers();
            echo "Enter user ID to change password: ";
            $userId = trim(fgets(STDIN));
            
            echo "Enter new password (min 8 characters): ";
            $newPassword = trim(fgets(STDIN));
            
            if (strlen($newPassword) < 8) {
                echo "❌ Password must be at least 8 characters long\n\n";
                break;
            }
            
            changePassword($userId, $newPassword);
            echo "\n";
            break;
            
        case '3':
            echo "Enter desired password length (default 12): ";
            $length = trim(fgets(STDIN));
            $length = is_numeric($length) ? (int)$length : 12;
            
            $strongPassword = generateStrongPassword($length);
            echo "🔑 Generated strong password: {$strongPassword}\n\n";
            break;
            
        case '4':
            config(['database.default' => 'nativephp']);
            \Illuminate\Support\Facades\DB::purge('nativephp');
            \Illuminate\Support\Facades\DB::reconnect('nativephp');
            
            $admin = User::on('nativephp')->where('email', 'felicia@admin.com')->first();
            
            if (!$admin) {
                echo "❌ Admin user not found\n\n";
                break;
            }
            
            echo "Enter new password for admin (felicia@admin.com): ";
            $newPassword = trim(fgets(STDIN));
            
            if (strlen($newPassword) < 8) {
                echo "❌ Password must be at least 8 characters long\n\n";
                break;
            }
            
            $admin->password = Hash::make($newPassword);
            $admin->save();
            
            echo "✅ Admin password changed successfully!\n\n";
            break;
            
        case '5':
            config(['database.default' => 'nativephp']);
            \Illuminate\Support\Facades\DB::purge('nativephp');
            \Illuminate\Support\Facades\DB::reconnect('nativephp');
            
            $users = User::on('nativephp')->get();
            $defaultPassword = 'password123';
            $hashedPassword = Hash::make($defaultPassword);
            
            foreach ($users as $user) {
                $user->password = $hashedPassword;
                $user->save();
            }
            
            echo "✅ Reset all passwords to 'password123'\n";
            echo "Updated {$users->count()} users\n\n";
            break;
            
        case '6':
            echo "👋 Goodbye!\n";
            exit(0);
            
        default:
            echo "❌ Invalid choice. Please enter 1-6.\n\n";
    }
}