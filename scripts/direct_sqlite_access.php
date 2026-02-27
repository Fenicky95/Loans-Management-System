<?php

echo "🗄️ Direct SQLite Database Access\n";
echo str_repeat("=", 50) . "\n\n";

$nativeDbPath = __DIR__ . '/database/nativephp.sqlite';

if (!file_exists($nativeDbPath)) {
    echo "❌ Database file not found: {$nativeDbPath}\n";
    exit(1);
}

try {
    // Connect directly to SQLite database
    $pdo = new PDO("sqlite:{$nativeDbPath}");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Connected to NativePHP database\n";
    echo "📁 Database path: {$nativeDbPath}\n";
    echo "📊 Database size: " . number_format(filesize($nativeDbPath)) . " bytes\n\n";
    
    // Show all tables
    echo "📋 Database Tables:\n";
    echo str_repeat("-", 30) . "\n";
    $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($tables as $table) {
        $count = $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        echo "• {$table}: {$count} records\n";
    }
    
    // Show users table structure
    echo "\n👥 Users Table Structure:\n";
    echo str_repeat("-", 40) . "\n";
    $columns = $pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $column) {
        echo sprintf("%-20s %-15s %s\n", 
            $column['name'], 
            $column['type'], 
            $column['notnull'] ? 'NOT NULL' : 'NULL'
        );
    }
    
    // Show all users with passwords
    echo "\n🔐 All Users with Password Hashes:\n";
    echo str_repeat("-", 80) . "\n";
    
    $users = $pdo->query("SELECT id, name, email, password, created_at FROM users ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        echo "ID: {$user['id']}\n";
        echo "Name: {$user['name']}\n";
        echo "Email: {$user['email']}\n";
        echo "Password Hash: {$user['password']}\n";
        echo "Created: {$user['created_at']}\n";
        echo str_repeat("-", 40) . "\n";
    }
    
    echo "\n🔧 SQL Commands for Password Management:\n";
    echo str_repeat("-", 50) . "\n";
    echo "View all users:\n";
    echo "  SELECT id, name, email, created_at FROM users;\n\n";
    
    echo "View user passwords (hashed):\n";
    echo "  SELECT email, password FROM users;\n\n";
    
    echo "Update a user's password:\n";
    echo "  UPDATE users SET password = 'NEW_HASH_HERE' WHERE email = 'user@example.com';\n\n";
    
    echo "Add a new user:\n";
    echo "  INSERT INTO users (name, email, password, email_verified_at, created_at, updated_at) \n";
    echo "  VALUES ('New User', 'new@example.com', 'PASSWORD_HASH', datetime('now'), datetime('now'), datetime('now'));\n\n";
    
    echo "💡 Tools to open SQLite databases:\n";
    echo "• DB Browser for SQLite (free GUI)\n";
    echo "• SQLite command line: sqlite3 nativephp.sqlite\n";
    echo "• VS Code SQLite extensions\n";
    echo "• Online SQLite viewers\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}