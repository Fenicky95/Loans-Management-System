<?php
// Test existing client image URLs

$pdo = new PDO('sqlite:database/nativephp.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "=== Testing Existing Client Image URLs ===\n";

$stmt = $pdo->prepare("SELECT client_id, first_name, last_name, image_path FROM clients WHERE image_path IS NOT NULL AND image_path != '' ORDER BY updated_at DESC LIMIT 3");
$stmt->execute();
$clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($clients as $client) {
    echo "\nClient: {$client['client_id']} - {$client['first_name']} {$client['last_name']}\n";
    echo "Image path: {$client['image_path']}\n";
    
    // Test URLs that would be generated
    $webUrl = "/storage/{$client['image_path']}";
    $projectPath = __DIR__ . "/storage/app/public/{$client['image_path']}";
    
    echo "Web URL: $webUrl\n";
    echo "Project file exists: " . (file_exists($projectPath) ? 'YES' : 'NO') . "\n";
    
    // Test if public/storage link works
    $publicStoragePath = __DIR__ . "/public/storage/{$client['image_path']}";
    echo "Public storage path: $publicStoragePath\n";
    echo "Public storage exists: " . (file_exists($publicStoragePath) ? 'YES' : 'NO') . "\n";
    
    echo "---\n";
}

echo "\nTo test: Navigate to any of these clients in the NativePHP app\n";
echo "Expected: Image should display or debug log should be created\n";