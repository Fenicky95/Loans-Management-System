<?php

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

function checkNativePhpDatabase() {
    $nativeDbPath = database_path('nativephp.sqlite');
    
    echo "🔍 Checking NativePHP Database\n";
    echo str_repeat("=", 50) . "\n";
    echo "Path: {$nativeDbPath}\n";
    
    if (!file_exists($nativeDbPath)) {
        echo "❌ NativePHP database not found!\n";
        return;
    }
    
    echo "✅ Database file exists\n";
    echo "Size: " . number_format(filesize($nativeDbPath)) . " bytes\n\n";
    
    try {
        $pdo = new PDO("sqlite:{$nativeDbPath}");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Get all tables
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
        
        echo "📋 Tables in NativePHP database:\n";
        foreach ($tables as $table) {
            $count = $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
            echo "  - {$table}: {$count} records\n";
            
            // If it's the users table, show some details
            if ($table === 'users' || $table === 'user') {
                echo "    Structure:\n";
                $pragma = $pdo->query("PRAGMA table_info(`{$table}`)")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($pragma as $column) {
                    echo "      - {$column['name']} ({$column['type']})\n";
                }
                
                if ($count > 0) {
                    echo "    Sample data:\n";
                    $sample = $pdo->query("SELECT * FROM `{$table}` LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($sample as $row) {
                        echo "      " . json_encode($row) . "\n";
                    }
                }
                echo "\n";
            }
        }
        
    } catch (Exception $e) {
        echo "❌ Error accessing database: " . $e->getMessage() . "\n";
    }
}

function addUsersToNativePhpDatabase() {
    $nativeDbPath = database_path('nativephp.sqlite');
    
    if (!file_exists($nativeDbPath)) {
        echo "❌ NativePHP database not found!\n";
        return;
    }
    
    try {
        $pdo = new PDO("sqlite:{$nativeDbPath}");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Check if users table exists
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name IN ('users', 'user')")->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($tables)) {
            echo "❌ No users table found in NativePHP database\n";
            echo "Available tables: " . implode(', ', $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN)) . "\n";
            return;
        }
        
        $usersTable = $tables[0]; // Use the first found table
        echo "✅ Found users table: {$usersTable}\n";
        
        // Get table structure
        $pragma = $pdo->query("PRAGMA table_info(`{$usersTable}`)")->fetchAll(PDO::FETCH_ASSOC);
        $columns = array_column($pragma, 'name');
        
        echo "📋 Table columns: " . implode(', ', $columns) . "\n\n";
        
        // Prepare sample users data
        $users = [
            [
                'name' => 'NativePHP User 1',
                'email' => 'native1@example.com',
                'password' => password_hash('password123', PASSWORD_DEFAULT),
                'email_verified_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'NativePHP User 2',
                'email' => 'native2@example.com',
                'password' => password_hash('password123', PASSWORD_DEFAULT),
                'email_verified_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'name' => 'NativePHP Admin',
                'email' => 'admin@nativephp.com',
                'password' => password_hash('admin123', PASSWORD_DEFAULT),
                'email_verified_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]
        ];
        
        echo "➕ Adding users to NativePHP database...\n";
        
        foreach ($users as $user) {
            // Filter user data to only include columns that exist in the table
            $filteredUser = array_intersect_key($user, array_flip($columns));
            
            // Build dynamic insert query
            $placeholders = ':' . implode(', :', array_keys($filteredUser));
            $columnNames = '`' . implode('`, `', array_keys($filteredUser)) . '`';
            
            $sql = "INSERT INTO `{$usersTable}` ({$columnNames}) VALUES ({$placeholders})";
            
            $stmt = $pdo->prepare($sql);
            
            // Bind parameters
            foreach ($filteredUser as $key => $value) {
                $stmt->bindValue(":{$key}", $value);
            }
            
            try {
                $stmt->execute();
                echo "✅ Created user: {$user['name']} ({$user['email']})\n";
            } catch (Exception $e) {
                echo "❌ Error creating user {$user['name']}: " . $e->getMessage() . "\n";
            }
        }
        
        // Show final count
        $finalCount = $pdo->query("SELECT COUNT(*) FROM `{$usersTable}`")->fetchColumn();
        echo "\n📊 Total users in NativePHP database: {$finalCount}\n";
        
    } catch (Exception $e) {
        echo "❌ Error: " . $e->getMessage() . "\n";
    }
}

// Execute the functions
checkNativePhpDatabase();
echo "\n" . str_repeat("=", 50) . "\n\n";
addUsersToNativePhpDatabase();