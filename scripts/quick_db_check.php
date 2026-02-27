<?php
/**
 * Simple test to verify NativePHP database has clients
 */

echo "=== QUICK NATIVEPHP DATABASE CHECK ===\n";

try {
    // Check if NativePHP database file exists
    $nativephpDb = __DIR__ . '/database/nativephp.sqlite';
    echo "NativePHP database file: " . ($nativephpDb) . "\n";
    echo "Database exists: " . (file_exists($nativephpDb) ? 'YES' : 'NO') . "\n";
    
    if (file_exists($nativephpDb)) {
        $filesize = filesize($nativephpDb);
        echo "Database size: " . number_format($filesize) . " bytes\n";
        
        // Connect directly to SQLite
        $pdo = new PDO('sqlite:' . $nativephpDb);
        
        // Check if clients table exists
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='clients'")->fetchAll();
        echo "Clients table exists: " . (count($tables) > 0 ? 'YES' : 'NO') . "\n";
        
        if (count($tables) > 0) {
            // Count clients
            $result = $pdo->query("SELECT COUNT(*) as count FROM clients")->fetch();
            echo "Number of clients: " . $result['count'] . "\n";
            
            if ($result['count'] > 0) {
                // Show first few clients
                $clients = $pdo->query("SELECT client_id, first_name, last_name FROM clients LIMIT 3")->fetchAll();
                echo "Sample clients:\n";
                foreach ($clients as $client) {
                    echo "  - {$client['client_id']}: {$client['first_name']} {$client['last_name']}\n";
                }
            }
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\n=== NEXT TEST STEPS ===\n";
echo "1. Now try updating a client in the NativePHP app\n";
echo "2. Check if storage/logs/debug_controller.log is created\n";
echo "3. Check storage/logs/laravel.log for detailed debug info\n";
echo "4. If controller isn't called, the issue is form submission\n";
echo "5. If controller is called but no save, the issue is database context\n";

?>