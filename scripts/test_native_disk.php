<?php

// Test script to verify native disk configuration
require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Storage;

echo "=== Native Disk Configuration Test ===\n";
echo "PHP SAPI: " . php_sapi_name() . "\n";
echo "Is CLI: " . (php_sapi_name() === 'cli' ? 'YES' : 'NO') . "\n";

// Test native_public disk
echo "\n--- native_public disk ---\n";
try {
    $nativePublicRoot = Storage::disk('native_public')->path('');
    echo "Root path: " . $nativePublicRoot . "\n";
    echo "Root exists: " . (is_dir($nativePublicRoot) ? 'YES' : 'NO') . "\n";
    
    $testFile = 'test_file.txt';
    Storage::disk('native_public')->put($testFile, 'test content');
    echo "Test file created: " . (Storage::disk('native_public')->exists($testFile) ? 'YES' : 'NO') . "\n";
    echo "Test file URL: " . Storage::disk('native_public')->url($testFile) . "\n";
    Storage::disk('native_public')->delete($testFile);
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

// Test new native disk
echo "\n--- native disk ---\n";
try {
    $nativeRoot = Storage::disk('native')->path('');
    echo "Root path: " . $nativeRoot . "\n";
    echo "Root exists: " . (is_dir($nativeRoot) ? 'YES' : 'NO') . "\n";
    
    if (!is_dir($nativeRoot)) {
        mkdir($nativeRoot, 0755, true);
        echo "Created native disk root directory\n";
    }
    
    $testFile = 'uploads/test_file.txt';
    Storage::disk('native')->put($testFile, 'test content');
    echo "Test file created: " . (Storage::disk('native')->exists($testFile) ? 'YES' : 'NO') . "\n";
    echo "Test file URL: " . Storage::disk('native')->url($testFile) . "\n";
    Storage::disk('native')->delete($testFile);
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\nDone.\n";