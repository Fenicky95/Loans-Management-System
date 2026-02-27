<?php
// Test script to run DURING NativePHP app to see real storage paths

require_once 'vendor/autoload.php';

echo "=== NativePHP Runtime Storage Test ===\n";
echo "Run this while the NativePHP app is running!\n\n";

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

try {
    // Test Storage facade paths
    echo "1. Storage Facade Information:\n";
    $publicDisk = \Illuminate\Support\Facades\Storage::disk('public');
    
    echo "   Root path: " . $publicDisk->path('') . "\n";
    echo "   URL base: " . $publicDisk->url('') . "\n";
    
    // Create a test file to see where it goes
    $testPath = 'test-runtime-' . time() . '.txt';
    $testContent = 'NativePHP runtime test: ' . date('Y-m-d H:i:s');
    
    $publicDisk->put($testPath, $testContent);
    
    if ($publicDisk->exists($testPath)) {
        echo "\n2. Test File Created:\n";
        echo "   Relative path: $testPath\n";
        echo "   Full path: " . $publicDisk->path($testPath) . "\n";
        echo "   URL: " . $publicDisk->url($testPath) . "\n";
        echo "   File exists on disk: " . (file_exists($publicDisk->path($testPath)) ? 'YES' : 'NO') . "\n";
        
        if (file_exists($publicDisk->path($testPath))) {
            echo "   Content: " . file_get_contents($publicDisk->path($testPath)) . "\n";
        }
        
        // Clean up
        $publicDisk->delete($testPath);
    }
    
    echo "\n3. Environment Detection:\n";
    echo "   PHP SAPI: " . php_sapi_name() . "\n";
    echo "   APP_ENV: " . ($_ENV['APP_ENV'] ?? 'not set') . "\n";
    echo "   storage_path(): " . storage_path() . "\n";
    echo "   base_path(): " . base_path() . "\n";
    
    // Check if we can detect NativePHP
    $nativeDetected = false;
    if (function_exists('Native\\Desktop\\app')) {
        echo "   NativePHP detected: YES (function exists)\n";
        $nativeDetected = true;
    } else {
        echo "   NativePHP detected: NO (function not found)\n";
    }
    
    echo "\n4. Recent Uploads Check:\n";
    $recentImagePath = 'client-images/85VkKREOOEuAQyqHMWuZe2Da6ckrrpplb8HLu9KM.jpg';
    echo "   Looking for: $recentImagePath\n";
    echo "   Storage exists: " . ($publicDisk->exists($recentImagePath) ? 'YES' : 'NO') . "\n";
    echo "   Full path would be: " . $publicDisk->path($recentImagePath) . "\n";
    echo "   File exists at path: " . (file_exists($publicDisk->path($recentImagePath)) ? 'YES' : 'NO') . "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}

echo "\n=== Test Complete ===\n";