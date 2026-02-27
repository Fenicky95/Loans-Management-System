<?php
// Add client_image column to NativePHP database

require_once 'vendor/autoload.php';

echo "=== Adding client_image Column to NativePHP Database ===\n";

try {
    $pdo = new PDO('sqlite:database/nativephp.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // First, check current table structure
    echo "\n1. Current table structure:\n";
    $stmt = $pdo->query("PRAGMA table_info(clients)");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $hasClientImage = false;
    foreach ($columns as $column) {
        echo "   - {$column['name']} ({$column['type']})\n";
        if ($column['name'] === 'client_image') {
            $hasClientImage = true;
        }
    }
    
    if (!$hasClientImage) {
        echo "\n2. Adding client_image column...\n";
        $pdo->exec("ALTER TABLE clients ADD COLUMN client_image TEXT");
        echo "✅ Successfully added client_image column\n";
        
        // Verify the column was added
        echo "\n3. Verifying new column:\n";
        $stmt = $pdo->query("PRAGMA table_info(clients)");
        $newColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($newColumns as $column) {
            if ($column['name'] === 'client_image') {
                echo "✅ client_image column confirmed: {$column['name']} ({$column['type']})\n";
                break;
            }
        }
    } else {
        echo "✅ client_image column already exists\n";
    }
    
    // Test updating a client with image path
    echo "\n4. Testing image path update...\n";
    $testImagePath = 'client-images/RM1029/test_image.jpg';
    $stmt = $pdo->prepare("UPDATE clients SET client_image = ? WHERE client_id = ?");
    $result = $stmt->execute([$testImagePath, 'RM1029']);
    
    if ($result) {
        echo "✅ Successfully updated client RM1029 with test image path\n";
        
        // Verify the update
        $stmt = $pdo->prepare("SELECT client_id, first_name, last_name, client_image FROM clients WHERE client_id = ?");
        $stmt->execute(['RM1029']);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($client) {
            echo "   Verified: {$client['client_id']} - Image: {$client['client_image']}\n";
        }
    } else {
        echo "❌ Failed to update client image path\n";
    }
    
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}

echo "\n=== Database Update Complete ===\n";