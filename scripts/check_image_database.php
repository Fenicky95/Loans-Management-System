<?php
/**
 * Quick test to check if images are being saved to NativePHP database
 */

echo "=== CHECKING IMAGE PATHS IN NATIVEPHP DATABASE ===\n";

try {
    // Connect directly to NativePHP database
    $nativephpDb = __DIR__ . '/database/nativephp.sqlite';
    $pdo = new PDO('sqlite:' . $nativephpDb);
    
    // Check clients with image paths
    $sql = "SELECT client_id, first_name, last_name, image_path, updated_at FROM clients WHERE image_path IS NOT NULL AND image_path != ''";
    $stmt = $pdo->query($sql);
    $clientsWithImages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Clients with image paths: " . count($clientsWithImages) . "\n\n";
    
    foreach ($clientsWithImages as $client) {
        echo "Client: {$client['client_id']} - {$client['first_name']} {$client['last_name']}\n";
        echo "  Image path: {$client['image_path']}\n";
        echo "  Updated: {$client['updated_at']}\n";
        
        // Check if the actual file exists
        $fullPath = __DIR__ . '/storage/app/public/' . $client['image_path'];
        echo "  File exists: " . (file_exists($fullPath) ? 'YES' : 'NO');
        if (file_exists($fullPath)) {
            echo " (" . number_format(filesize($fullPath)) . " bytes)";
        }
        echo "\n\n";
    }
    
    // Check most recent updates
    echo "=== RECENT CLIENT UPDATES ===\n";
    $sql = "SELECT client_id, first_name, last_name, image_path, updated_at FROM clients ORDER BY updated_at DESC LIMIT 3";
    $stmt = $pdo->query($sql);
    $recentClients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($recentClients as $client) {
        echo "Client: {$client['client_id']} - {$client['first_name']} {$client['last_name']}\n";
        echo "  Image path: " . ($client['image_path'] ?: 'None') . "\n";
        echo "  Updated: {$client['updated_at']}\n\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "=== WHAT TO CHECK ===\n";
echo "1. Are any clients showing image paths?\n";
echo "2. Do the image files actually exist in storage?\n";
echo "3. Are the recent updates showing your test client?\n";
echo "4. Try uploading again and re-run this script\n";

?>