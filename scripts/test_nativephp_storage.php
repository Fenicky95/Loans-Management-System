<?php
/**
 * Test NativePHP specific storage and identify differences
 */

require_once 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Storage;
use App\Models\Client;

echo "=== NativePHP Storage Analysis ===\n\n";

// 1. Detect current environment
echo "1. Environment Detection:\n";
echo "   APP_ENV: " . env('APP_ENV') . "\n";
echo "   Running in NativePHP: " . (function_exists('Native\\Desktop\\app') ? 'YES' : 'NO') . "\n";
echo "   Base path: " . base_path() . "\n";
echo "   Storage path: " . storage_path() . "\n";
echo "   Public path: " . public_path() . "\n";

// 2. Check storage configuration
echo "\n2. Storage Configuration:\n";
$publicDisk = config('filesystems.disks.public');
echo "   Public disk root: " . $publicDisk['root'] . "\n";
echo "   Public disk URL: " . $publicDisk['url'] . "\n";

// 3. Test storage paths
echo "\n3. Storage Path Tests:\n";
$storagePath = storage_path('app/public/client-images');
$publicStoragePath = public_path('storage');

echo "   Storage dir exists: " . (is_dir($storagePath) ? 'YES' : 'NO') . "\n";
echo "   Storage dir writable: " . (is_writable($storagePath) ? 'YES' : 'NO') . "\n";
echo "   Public storage exists: " . (file_exists($publicStoragePath) ? 'YES' : 'NO') . "\n";

// 4. Test file operations in NativePHP context
echo "\n4. File Operation Test:\n";
try {
    $testContent = 'NativePHP test - ' . time();
    $testPath = 'client-images/nativephp-test.txt';
    
    $result = Storage::disk('public')->put($testPath, $testContent);
    echo "   File write: " . ($result ? 'SUCCESS' : 'FAILED') . "\n";
    
    if ($result) {
        $exists = Storage::disk('public')->exists($testPath);
        echo "   File exists: " . ($exists ? 'YES' : 'NO') . "\n";
        
        if ($exists) {
            $fullPath = Storage::disk('public')->path($testPath);
            echo "   Full path: {$fullPath}\n";
            echo "   File system exists: " . (file_exists($fullPath) ? 'YES' : 'NO') . "\n";
            
            // Get URL
            $url = Storage::disk('public')->url($testPath);
            echo "   Generated URL: {$url}\n";
            
            // Clean up
            Storage::disk('public')->delete($testPath);
        }
    }
} catch (Exception $e) {
    echo "   ERROR: " . $e->getMessage() . "\n";
}

// 5. Check database connection
echo "\n5. Database Connection Test:\n";
session(['user_database' => 'nativephp']);

try {
    $clientCount = Client::on('nativephp')->count();
    echo "   NativePHP DB clients: {$clientCount}\n";
    
    $testClient = Client::on('nativephp')->first();
    if ($testClient) {
        echo "   Test client: {$testClient->client_id} - {$testClient->first_name} {$testClient->last_name}\n";
        echo "   Current image_path: " . ($testClient->image_path ?? 'NULL') . "\n";
        
        if ($testClient->image_path) {
            $imageExists = Storage::disk('public')->exists($testClient->image_path);
            echo "   Image file exists: " . ($imageExists ? 'YES' : 'NO') . "\n";
            
            $imageUrl = $testClient->image_url;
            echo "   Generated image URL: {$imageUrl}\n";
        }
    }
} catch (Exception $e) {
    echo "   Database error: " . $e->getMessage() . "\n";
}

// 6. Check for NativePHP specific issues
echo "\n6. NativePHP Specific Checks:\n";

// Check if we need special storage handling for NativePHP
$isNativePHP = function_exists('Native\\Desktop\\app') || 
               env('APP_ENV') === 'nativephp' || 
               php_sapi_name() === 'cli';

echo "   Detected NativePHP context: " . ($isNativePHP ? 'YES' : 'NO') . "\n";

if ($isNativePHP) {
    echo "   Recommendations for NativePHP:\n";
    echo "   - Use absolute paths for file storage\n";
    echo "   - Consider alternative storage location\n";
    echo "   - Verify file permissions in desktop context\n";
}

echo "\n=== Proposed Solutions ===\n";
echo "Based on the analysis, try these solutions:\n\n";

echo "1. Use NativePHP-specific storage disk:\n";
echo "   - Create a custom disk for NativePHP\n";
echo "   - Store files in user's documents or app data folder\n\n";

echo "2. Modify storage configuration for NativePHP:\n";
echo "   - Use different storage path when running in NativePHP\n";
echo "   - Ensure proper permissions in desktop context\n\n";

echo "3. Use base64 image storage:\n";
echo "   - Store images as base64 strings in database\n";
echo "   - Avoid file system storage issues\n";
?>