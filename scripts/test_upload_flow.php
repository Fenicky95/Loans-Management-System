<?php
// Test complete image upload flow with NativePHP database

require_once 'vendor/autoload.php';

echo "=== Complete Upload Flow Test ===\n";

try {
    $pdo = new PDO('sqlite:database/nativephp.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "\n1. Testing database state before upload...\n";
    $stmt = $pdo->prepare("SELECT client_id, first_name, last_name, image_path FROM clients WHERE client_id = ?");
    $stmt->execute(['RM1029']);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($client) {
        echo "✅ Client found: {$client['client_id']} - {$client['first_name']} {$client['last_name']}\n";
        echo "   Current image_path: " . ($client['image_path'] ?: 'None') . "\n";
    }
    
    echo "\n2. Creating test image file...\n";
    $testImageDir = 'storage/app/public/client-images/RM1029';
    if (!is_dir($testImageDir)) {
        mkdir($testImageDir, 0755, true);
    }
    
    $testImagePath = $testImageDir . '/test_' . time() . '.jpg';
    $testImageContent = base64_decode('/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/2wBDAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAv/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwA/gA==');
    
    if (file_put_contents($testImagePath, $testImageContent)) {
        echo "✅ Created test image: $testImagePath\n";
        echo "   Size: " . filesize($testImagePath) . " bytes\n";
        
        // Update database with image path
        $relativePath = 'client-images/RM1029/' . basename($testImagePath);
        $stmt = $pdo->prepare("UPDATE clients SET image_path = ? WHERE client_id = ?");
        $result = $stmt->execute([$relativePath, 'RM1029']);
        
        if ($result) {
            echo "✅ Database updated with image path: $relativePath\n";
            
            // Verify the update
            $stmt = $pdo->prepare("SELECT client_id, image_path FROM clients WHERE client_id = ?");
            $stmt->execute(['RM1029']);
            $updatedClient = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($updatedClient && $updatedClient['image_path']) {
                echo "✅ Verified database update: {$updatedClient['image_path']}\n";
                
                // Check if file exists at the stored path
                $fullStoredPath = 'storage/app/public/' . $updatedClient['image_path'];
                if (file_exists($fullStoredPath)) {
                    echo "✅ File exists at stored path: $fullStoredPath\n";
                    echo "   File size: " . filesize($fullStoredPath) . " bytes\n";
                } else {
                    echo "❌ File not found at stored path: $fullStoredPath\n";
                }
            } else {
                echo "❌ Database verification failed\n";
            }
        } else {
            echo "❌ Failed to update database\n";
        }
    } else {
        echo "❌ Failed to create test image\n";
    }
    
    echo "\n3. Testing image URL generation...\n";
    $webUrl = '/storage/' . $relativePath;
    $fileUrl = 'file:///' . str_replace('\\', '/', realpath($testImagePath));
    echo "   Web URL: $webUrl\n";
    echo "   File URL: $fileUrl\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

echo "\n=== Upload Flow Test Complete ===\n";