<?php
/**
 * Test direct file upload to isolate storage issue
 */

require_once 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Storage;

echo "=== Direct Storage Test ===\n\n";

// 1. Test direct file creation
echo "1. Testing Direct File Creation:\n";
$testContent = 'Direct test content - ' . time();
$testPath = 'client-images/direct-test.txt';

try {
    // Direct storage put
    $result = Storage::disk('public')->put($testPath, $testContent);
    echo "   Storage::put result: " . ($result ? 'SUCCESS' : 'FAILED') . "\n";
    
    // Check if file exists
    $exists = Storage::disk('public')->exists($testPath);
    echo "   File exists: " . ($exists ? 'YES' : 'NO') . "\n";
    
    if ($exists) {
        $content = Storage::disk('public')->get($testPath);
        echo "   Content: " . $content . "\n";
        
        // Get actual file path
        $fullPath = Storage::disk('public')->path($testPath);
        echo "   Full path: {$fullPath}\n";
        echo "   PHP file_exists: " . (file_exists($fullPath) ? 'YES' : 'NO') . "\n";
        
        // Clean up
        Storage::disk('public')->delete($testPath);
        echo "   Cleanup: DONE\n";
    }
} catch (Exception $e) {
    echo "   ERROR: " . $e->getMessage() . "\n";
}

// 2. Test the exact same method as controller
echo "\n2. Testing Controller's Store Method:\n";
try {
    // Create a fake uploaded file for testing
    $tempFile = tempnam(sys_get_temp_dir(), 'test_image');
    file_put_contents($tempFile, 'fake image content');
    
    // Create a simple UploadedFile-like object manually
    echo "   Created temp file: {$tempFile}\n";
    
    // Test the store method directly
    $imagePath = 'client-images/manual-test-' . time() . '.jpg';
    $result = Storage::disk('public')->put($imagePath, file_get_contents($tempFile));
    
    echo "   Manual store result: " . ($result ? 'SUCCESS' : 'FAILED') . "\n";
    
    if (Storage::disk('public')->exists($imagePath)) {
        echo "   File stored successfully at: {$imagePath}\n";
        
        // Check actual file system
        $fullPath = Storage::disk('public')->path($imagePath);
        echo "   Full path: {$fullPath}\n";
        echo "   File actually exists: " . (file_exists($fullPath) ? 'YES' : 'NO') . "\n";
        
        // Clean up
        Storage::disk('public')->delete($imagePath);
        unlink($tempFile);
        echo "   Cleanup: DONE\n";
    } else {
        echo "   File NOT found in storage\n";
    }
    
} catch (Exception $e) {
    echo "   ERROR: " . $e->getMessage() . "\n";
}

// 3. Check storage configuration
echo "\n3. Storage Configuration:\n";
$config = config('filesystems.disks.public');
echo "   Driver: " . $config['driver'] . "\n";
echo "   Root: " . $config['root'] . "\n";
echo "   URL: " . $config['url'] . "\n";
echo "   Visibility: " . ($config['visibility'] ?? 'public') . "\n";

// 4. Check directory permissions
echo "\n4. Directory Permissions:\n";
$storageDir = storage_path('app/public');
$clientImagesDir = storage_path('app/public/client-images');

echo "   Storage dir exists: " . (is_dir($storageDir) ? 'YES' : 'NO') . "\n";
echo "   Storage dir writable: " . (is_writable($storageDir) ? 'YES' : 'NO') . "\n";
echo "   Client images dir exists: " . (is_dir($clientImagesDir) ? 'YES' : 'NO') . "\n";
echo "   Client images dir writable: " . (is_writable($clientImagesDir) ? 'YES' : 'NO') . "\n";

// 5. Check if symlink is working
echo "\n5. Symlink Test:\n";
$publicStorageDir = public_path('storage');
echo "   Public storage dir exists: " . (file_exists($publicStorageDir) ? 'YES' : 'NO') . "\n";
echo "   Is symlink: " . (is_link($publicStorageDir) ? 'YES' : 'NO') . "\n";

if (is_link($publicStorageDir)) {
    $target = readlink($publicStorageDir);
    echo "   Symlink target: {$target}\n";
    echo "   Target exists: " . (is_dir($target) ? 'YES' : 'NO') . "\n";
}

echo "\n=== Summary ===\n";
echo "If the direct storage test works but image uploads don't,\n";
echo "the issue is likely in the form submission or controller logic.\n";
echo "If direct storage fails, it's a configuration/permission issue.\n";
?>