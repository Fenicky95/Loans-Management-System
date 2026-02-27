<?php
/**
 * Comprehensive test for NativePHP database connection and image upload
 */

require_once 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Client;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

echo "=== NativePHP Database & Image Upload Test ===\n\n";

// 1. Test controller initialization
echo "1. Testing Controller Setup:\n";
$controller = new App\Http\Controllers\ClientController();
$reflection = new ReflectionClass($controller);

// Test context detection
$isNativePHPMethod = $reflection->getMethod('isNativePHPContext');
$isNativePHPMethod->setAccessible(true);
$isNativePHP = $isNativePHPMethod->invoke($controller);
echo "   NativePHP context: " . ($isNativePHP ? 'YES' : 'NO') . "\n";

// Test database connection
$getDbMethod = $reflection->getMethod('getDatabaseConnection');
$getDbMethod->setAccessible(true);
$database = $getDbMethod->invoke($controller);
echo "   Database selected: {$database}\n";

// 2. Test database connectivity
echo "\n2. Testing Database Connectivity:\n";
try {
    $clientCount = Client::on($database)->count();
    echo "   {$database} database clients: {$clientCount}\n";
    
    // Test a specific client
    $testClient = Client::on($database)->where('client_id', 'RM1029')->first();
    if ($testClient) {
        echo "   Test client found: {$testClient->client_id} - {$testClient->first_name} {$testClient->last_name}\n";
        echo "   Current image_path: " . ($testClient->image_path ?? 'NULL') . "\n";
        echo "   Client connection: " . $testClient->getConnectionName() . "\n";
    } else {
        echo "   Test client RM1029 not found\n";
    }
} catch (Exception $e) {
    echo "   Database error: " . $e->getMessage() . "\n";
}

// 3. Test image storage functionality
echo "\n3. Testing Image Storage:\n";
try {
    // Create a small test image
    $testImageData = base64_decode('/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/2wBDAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAv/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwDX/9k=');
    $tempFile = tempnam(sys_get_temp_dir(), 'nativephp_test') . '.jpg';
    file_put_contents($tempFile, $testImageData);
    
    echo "   Created test image: {$tempFile}\n";
    echo "   Test image size: " . filesize($tempFile) . " bytes\n";
    
    // Test the storage method
    $storeImageMethod = $reflection->getMethod('storeImageFile');
    $storeImageMethod->setAccessible(true);
    
    $uploadedFile = new Illuminate\Http\UploadedFile(
        $tempFile,
        'nativephp-test.jpg',
        'image/jpeg',
        null,
        true
    );
    
    echo "   Testing storeImageFile method...\n";
    $imagePath = $storeImageMethod->invoke($controller, $uploadedFile);
    echo "   Stored image path: {$imagePath}\n";
    
    // Verify file exists
    $fullPath = Storage::disk('public')->path($imagePath);
    $fileExists = file_exists($fullPath);
    echo "   Full path: {$fullPath}\n";
    echo "   File exists: " . ($fileExists ? 'YES' : 'NO') . "\n";
    
    if ($fileExists) {
        echo "   Stored file size: " . filesize($fullPath) . " bytes\n";
    }
    
    // Clean up temp file
    if (file_exists($tempFile)) {
        unlink($tempFile);
    }
    
} catch (Exception $e) {
    echo "   Storage error: " . $e->getMessage() . "\n";
}

// 4. Test complete update simulation
echo "\n4. Testing Complete Update Process:\n";
if (isset($testClient) && $testClient && isset($imagePath)) {
    try {
        echo "   Simulating client update with image...\n";
        
        // Save original values
        $originalImagePath = $testClient->image_path;
        $originalEmail = $testClient->email;
        
        // Test update with new data
        $testEmail = 'nativephp_test_' . time() . '@example.com';
        $updateData = [
            'email' => $testEmail,
            'image_path' => $imagePath
        ];
        
        echo "   Original email: " . ($originalEmail ?? 'NULL') . "\n";
        echo "   Original image: " . ($originalImagePath ?? 'NULL') . "\n";
        echo "   Test email: {$testEmail}\n";
        echo "   Test image: {$imagePath}\n";
        
        // Ensure correct connection
        $testClient->setConnection($database);
        $result = $testClient->update($updateData);
        
        echo "   Update result: " . ($result ? 'SUCCESS' : 'FAILED') . "\n";
        
        // Verify the update
        $updatedClient = Client::on($database)->where('client_id', 'RM1029')->first();
        if ($updatedClient) {
            echo "   Updated email: " . ($updatedClient->email ?? 'NULL') . "\n";
            echo "   Updated image: " . ($updatedClient->image_path ?? 'NULL') . "\n";
            
            $emailUpdated = $updatedClient->email === $testEmail;
            $imageUpdated = $updatedClient->image_path === $imagePath;
            
            echo "   Email update verified: " . ($emailUpdated ? 'YES' : 'NO') . "\n";
            echo "   Image update verified: " . ($imageUpdated ? 'YES' : 'NO') . "\n";
        }
        
        // Restore original values
        $testClient->update([
            'email' => $originalEmail,
            'image_path' => $originalImagePath
        ]);
        echo "   Restored original values\n";
        
        // Clean up test image
        if (isset($fullPath) && file_exists($fullPath)) {
            unlink($fullPath);
            echo "   Cleaned up test image\n";
        }
        
    } catch (Exception $e) {
        echo "   Update test error: " . $e->getMessage() . "\n";
    }
}

echo "\n=== Configuration Check ===\n";
echo "Database connections configured:\n";
$connections = config('database.connections');
foreach (['sqlite', 'nativephp'] as $conn) {
    if (isset($connections[$conn])) {
        echo "   {$conn}: " . $connections[$conn]['database'] . "\n";
    }
}

echo "\n=== Debugging Instructions ===\n";
echo "To debug NativePHP image upload issues:\n";
echo "1. Check storage/logs/laravel.log for detailed logs\n";
echo "2. Verify the Update request shows 'NativePHP' context\n";
echo "3. Confirm client is found in nativephp database\n";
echo "4. Check that image file is actually stored\n";
echo "5. Verify database update saves the image_path\n\n";

echo "Run 'php artisan native:run' and test image upload now!\n";
?>