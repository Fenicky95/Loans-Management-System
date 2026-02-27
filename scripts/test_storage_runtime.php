<?php
// Simple runtime test to see where NativePHP is storing files and what URLs work

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

echo "=== NativePHP Storage Runtime Test ===\n";

try {
    $publicDisk = \Illuminate\Support\Facades\Storage::disk('public');
    
    echo "1. Storage Configuration:\n";
    echo "   Root path: " . $publicDisk->path('') . "\n";
    echo "   URL base: " . $publicDisk->url('') . "\n";
    
    // Look for the most recent upload
    $recentImagePath = 'client-images/RM1056/image_1761238162_68fa5c9263a75.jpg';
    echo "\n2. Recent Upload Check:\n";
    echo "   Image path: $recentImagePath\n";
    echo "   Storage exists: " . ($publicDisk->exists($recentImagePath) ? 'YES' : 'NO') . "\n";
    echo "   Full path: " . $publicDisk->path($recentImagePath) . "\n";
    echo "   File exists: " . (file_exists($publicDisk->path($recentImagePath)) ? 'YES' : 'NO') . "\n";
    echo "   Generated URL: " . $publicDisk->url($recentImagePath) . "\n";
    
    // Check if file exists in project storage
    $projectPath = __DIR__ . '/storage/app/public/' . $recentImagePath;
    echo "   Project path: $projectPath\n";
    echo "   Project file exists: " . (file_exists($projectPath) ? 'YES' : 'NO') . "\n";
    
    // Create a test file to see where it goes
    echo "\n3. Test File Creation:\n";
    $testPath = 'test-runtime-' . time() . '.txt';
    $publicDisk->put($testPath, 'Test content: ' . date('Y-m-d H:i:s'));
    
    if ($publicDisk->exists($testPath)) {
        echo "   Test file created: $testPath\n";
        echo "   Test file full path: " . $publicDisk->path($testPath) . "\n";
        echo "   Test file URL: " . $publicDisk->url($testPath) . "\n";
        echo "   Test file exists on disk: " . (file_exists($publicDisk->path($testPath)) ? 'YES' : 'NO') . "\n";
        
        // Clean up
        $publicDisk->delete($testPath);
        echo "   Test file cleaned up\n";
    }
    
    echo "\n4. Environment Detection:\n";
    echo "   PHP SAPI: " . php_sapi_name() . "\n";
    echo "   Working directory: " . getcwd() . "\n";
    echo "   App base path: " . base_path() . "\n";
    echo "   Storage path: " . storage_path() . "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\n=== Test Complete ===\n";