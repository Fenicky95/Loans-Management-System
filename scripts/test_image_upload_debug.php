<?php
/**
 * Test script to verify image upload functionality
 */

require_once __DIR__ . '/vendor/autoload.php';

echo "=== TESTING IMAGE UPLOAD SYSTEM ===\n";

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

echo "✓ Laravel bootstrapped\n";

// Test storage directory structure
$storagePath = storage_path('app/public');
$clientImagesPath = $storagePath . '/client-images';

echo "\n=== STORAGE DIRECTORY TESTS ===\n";
echo "Storage path: {$storagePath}\n";
echo "Storage exists: " . (is_dir($storagePath) ? 'YES' : 'NO') . "\n";
echo "Storage writable: " . (is_writable($storagePath) ? 'YES' : 'NO') . "\n";

echo "Client images path: {$clientImagesPath}\n";
echo "Client images exists: " . (is_dir($clientImagesPath) ? 'YES' : 'NO') . "\n";

if (!is_dir($clientImagesPath)) {
    echo "Creating client-images directory...\n";
    $created = mkdir($clientImagesPath, 0755, true);
    echo "Directory created: " . ($created ? 'YES' : 'NO') . "\n";
}

echo "Client images writable: " . (is_writable($clientImagesPath) ? 'YES' : 'NO') . "\n";

// Test symlink
$publicPath = public_path('storage');
echo "\nPublic storage path: {$publicPath}\n";
echo "Public storage exists: " . (file_exists($publicPath) ? 'YES' : 'NO') . "\n";
echo "Public storage is link: " . (is_link($publicPath) ? 'YES' : 'NO') . "\n";

// Test file creation in storage
echo "\n=== FILE CREATION TEST ===\n";
$testFile = $clientImagesPath . '/test_' . time() . '.txt';
$testContent = "Test file created at " . date('Y-m-d H:i:s');

$written = file_put_contents($testFile, $testContent);
echo "Test file write: " . ($written !== false ? "YES ({$written} bytes)" : 'NO') . "\n";

if ($written !== false) {
    echo "Test file exists: " . (file_exists($testFile) ? 'YES' : 'NO') . "\n";
    echo "Test file readable: " . (is_readable($testFile) ? 'YES' : 'NO') . "\n";
    
    // Clean up
    unlink($testFile);
    echo "Test file cleaned up\n";
}

// Test Laravel Storage facade
echo "\n=== LARAVEL STORAGE FACADE TEST ===\n";
try {
    $app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
    
    $storage = app('filesystem.disk.public');
    echo "Storage disk accessible: YES\n";
    
    $testPath = 'client-images/storage_test_' . time() . '.txt';
    $stored = $storage->put($testPath, 'Laravel storage test');
    echo "Storage put test: " . ($stored ? 'YES' : 'NO') . "\n";
    
    if ($stored) {
        echo "File exists in storage: " . ($storage->exists($testPath) ? 'YES' : 'NO') . "\n";
        echo "File size: " . $storage->size($testPath) . " bytes\n";
        
        // Clean up
        $storage->delete($testPath);
        echo "Test file cleaned up\n";
    }
    
} catch (Exception $e) {
    echo "Storage facade error: " . $e->getMessage() . "\n";
}

// Check for any existing client images
echo "\n=== EXISTING CLIENT IMAGES ===\n";
if (is_dir($clientImagesPath)) {
    $files = scandir($clientImagesPath);
    $imageFiles = array_filter($files, function($file) {
        return !in_array($file, ['.', '..']) && preg_match('/\.(jpg|jpeg|png|gif)$/i', $file);
    });
    
    echo "Found " . count($imageFiles) . " image files:\n";
    foreach ($imageFiles as $file) {
        $fullPath = $clientImagesPath . '/' . $file;
        echo "  - {$file} (" . filesize($fullPath) . " bytes)\n";
    }
} else {
    echo "Client images directory does not exist\n";
}

echo "\n=== RECOMMENDATIONS ===\n";
if (!is_dir($storagePath) || !is_writable($storagePath)) {
    echo "❌ Fix storage directory permissions\n";
}
if (!file_exists($publicPath) || !is_link($publicPath)) {
    echo "❌ Run: php artisan storage:link\n";
}
if (!is_dir($clientImagesPath)) {
    echo "❌ Create client-images directory\n";
}

echo "\n=== NEXT STEPS FOR DEBUGGING ===\n";
echo "1. Try uploading an image and check if file appears in: {$clientImagesPath}\n";
echo "2. Check Laravel logs for any error messages\n";
echo "3. Verify form enctype='multipart/form-data' is present\n";
echo "4. Ensure file input has name='image' attribute\n";

?>