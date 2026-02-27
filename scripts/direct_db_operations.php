<?php

// Example script for direct database operations
// Run this with: php direct_db_operations.php

require_once 'vendor/autoload.php';

// Load Laravel configuration
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Get database connection
$db = \Illuminate\Support\Facades\DB::connection();

try {
    // Insert users directly with raw SQL
    $users = [
        [
            'name' => 'Direct User 1',
            'email' => 'direct1@example.com',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'email_verified_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ],
        [
            'name' => 'Direct User 2',
            'email' => 'direct2@example.com',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'email_verified_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]
    ];

    foreach ($users as $user) {
        $db->table('users')->insert($user);
        echo "Created user: " . $user['name'] . "\n";
    }

    // Query and display all users
    $allUsers = $db->table('users')->select('id', 'name', 'email')->get();
    
    echo "\nAll users in database:\n";
    echo "ID\tName\t\tEmail\n";
    echo "---\t----\t\t-----\n";
    
    foreach ($allUsers as $user) {
        echo "{$user->id}\t{$user->name}\t{$user->email}\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}