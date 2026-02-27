<?php
// Simple test to verify NativePHP database communication and variables

require_once 'vendor/autoload.php';

echo "=== NativePHP Database & Variable Communication Test ===\n";

// Test 1: Check if we can connect to NativePHP database
echo "\n1. Testing database connection...\n";
try {
    $pdo = new PDO('sqlite:database/nativephp.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Database connection successful\n";
    
    // Test client lookup
    $stmt = $pdo->prepare("SELECT client_id, first_name, last_name, client_image FROM clients WHERE client_id = ?");
    $stmt->execute(['RM1029']);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($client) {
        echo "✅ Client found: {$client['client_id']} - {$client['first_name']} {$client['last_name']}\n";
        echo "   Current image: " . ($client['client_image'] ?: 'None') . "\n";
    } else {
        echo "❌ Client RM1029 not found\n";
    }
    
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}

// Test 2: Check storage directory
echo "\n2. Testing storage directories...\n";
$storageDir = 'storage/app/public/client-images';
if (is_dir($storageDir)) {
    echo "✅ Storage directory exists: $storageDir\n";
    
    $files = glob($storageDir . '/**/*.*');
    echo "   Files found: " . count($files) . "\n";
    foreach ($files as $file) {
        echo "   - " . basename($file) . " (" . filesize($file) . " bytes)\n";
    }
} else {
    echo "❌ Storage directory missing: $storageDir\n";
}

// Test 3: Check if we can write to storage
echo "\n3. Testing file write permissions...\n";
$testDir = $storageDir . '/RM1029';
if (!is_dir($testDir)) {
    if (mkdir($testDir, 0755, true)) {
        echo "✅ Created test directory: $testDir\n";
    } else {
        echo "❌ Failed to create directory: $testDir\n";
    }
} else {
    echo "✅ Test directory exists: $testDir\n";
}

$testFile = $testDir . '/test_upload.txt';
if (file_put_contents($testFile, 'Test file content')) {
    echo "✅ Successfully wrote test file: $testFile\n";
    unlink($testFile); // Clean up
} else {
    echo "❌ Failed to write test file: $testFile\n";
}

// Test 4: Check Laravel bootstrap (simplified)
echo "\n4. Testing Laravel environment variables...\n";
if (file_exists('.env')) {
    echo "✅ .env file exists\n";
} else {
    echo "❌ .env file missing\n";
}

$dbConnection = $_ENV['DB_CONNECTION'] ?? 'not set';
echo "   DB_CONNECTION: $dbConnection\n";

echo "\n=== Test Complete ===\n";