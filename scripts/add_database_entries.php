<?php

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\DB;

function addUser($name, $email, $password = 'password123') {
    try {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => bcrypt($password),
            'email_verified_at' => now(),
        ]);
        
        echo "✅ Created user: {$user->name} ({$user->email}) with ID: {$user->id}\n";
        return $user;
    } catch (Exception $e) {
        echo "❌ Error creating user: " . $e->getMessage() . "\n";
        return null;
    }
}

function listUsers($limit = 10) {
    echo "\n📋 Recent Users (limit: {$limit}):\n";
    echo str_repeat("-", 60) . "\n";
    echo sprintf("%-5s %-25s %-25s %-15s\n", "ID", "Name", "Email", "Created");
    echo str_repeat("-", 60) . "\n";
    
    $users = User::latest()->take($limit)->get();
    
    foreach ($users as $user) {
        echo sprintf("%-5s %-25s %-25s %-15s\n", 
            $user->id, 
            substr($user->name, 0, 24), 
            substr($user->email, 0, 24),
            $user->created_at->format('Y-m-d H:i')
        );
    }
    echo "\n";
}

function checkNativePhpDatabase() {
    echo "\n🔍 NativePHP Database Info:\n";
    echo str_repeat("-", 40) . "\n";
    
    $nativeDbPath = database_path('nativephp.sqlite');
    
    if (file_exists($nativeDbPath)) {
        echo "✅ NativePHP database exists\n";
        echo "📁 Path: {$nativeDbPath}\n";
        echo "📊 Size: " . number_format(filesize($nativeDbPath)) . " bytes\n";
        
        // Try to connect and check tables
        try {
            $pdo = new PDO("sqlite:{$nativeDbPath}");
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
            
            echo "📋 Tables in NativePHP database:\n";
            foreach ($tables as $table) {
                $count = $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
                echo "  - {$table}: {$count} records\n";
            }
            
        } catch (Exception $e) {
            echo "❌ Error reading NativePHP database: " . $e->getMessage() . "\n";
        }
    } else {
        echo "❌ NativePHP database not found\n";
    }
}

// Main execution
echo "🚀 Database Entry Manager\n";
echo str_repeat("=", 50) . "\n";

// Add some sample users
echo "\n➕ Adding sample users...\n";
addUser("Alice Cooper", "alice.cooper@example.com");
addUser("Bob Builder", "bob.builder@example.com");
addUser("Charlie Brown", "charlie.brown@example.com");

// List current users
listUsers(15);

// Check database stats
echo "📊 Database Statistics:\n";
echo "Total users: " . User::count() . "\n";
echo "Database size: " . number_format(filesize(database_path('database.sqlite'))) . " bytes\n";

// Check NativePHP database
checkNativePhpDatabase();

echo "\n✨ Done! You can run this script anytime to add more entries.\n";