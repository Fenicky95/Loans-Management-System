<?php
// Test Client model image URL generation directly

try {
    // Direct database connection (bypass Laravel for now)
    $pdo = new PDO('sqlite:database/nativephp.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== Direct Client Image URL Test ===\n";
    
    // Get a client with an image
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE image_path IS NOT NULL AND image_path != '' LIMIT 1");
    $stmt->execute();
    $clientData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($clientData) {
        echo "Found client: {$clientData['client_id']} - {$clientData['first_name']} {$clientData['last_name']}\n";
        echo "Image path in DB: {$clientData['image_path']}\n";
        
        // Manually test what URLs should be generated
        $imagePath = $clientData['image_path'];
        
        // Test what Storage facade would generate
        $webUrl = "/storage/$imagePath";
        echo "Expected web URL: $webUrl\n";
        
        // Test where files should be
        $projectStoragePath = __DIR__ . "/storage/app/public/$imagePath";
        $publicStoragePath = __DIR__ . "/public/storage/$imagePath";
        
        echo "Project storage path: $projectStoragePath\n";
        echo "Project file exists: " . (file_exists($projectStoragePath) ? 'YES' : 'NO') . "\n";
        echo "Public storage path: $publicStoragePath\n";
        echo "Public file exists: " . (file_exists($publicStoragePath) ? 'YES' : 'NO') . "\n";
        
        // Test possible NativePHP AppData locations
        $appDataPaths = [
            $_SERVER['APPDATA'] . '/RandMLoans/storage/app/public/' . $imagePath,
            $_SERVER['LOCALAPPDATA'] . '/RandMLoans/storage/app/public/' . $imagePath,
            $_SERVER['APPDATA'] . '/R&MLoans/storage/app/public/' . $imagePath,
            $_SERVER['LOCALAPPDATA'] . '/R&MLoans/storage/app/public/' . $imagePath,
        ];
        
        echo "\nChecking AppData locations:\n";
        foreach ($appDataPaths as $path) {
            $normalizedPath = str_replace('/', '\\', $path);
            echo "  Checking: $normalizedPath\n";
            if (file_exists($normalizedPath)) {
                echo "  ✅ FOUND: $normalizedPath\n";
                echo "  File size: " . filesize($normalizedPath) . " bytes\n";
                break;
            } else {
                echo "  ❌ Not found\n";
            }
        }
        
    } else {
        echo "No clients found with image paths\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\n=== Direct Test Complete ===\n";
echo "Next: Navigate to client {$clientData['client_id']} in NativePHP app\n";
echo "Expected: Should see image or create debug log\n";