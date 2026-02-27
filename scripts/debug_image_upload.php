<?php
/**
 * Debug script to identify image upload issues
 */

require_once 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Client;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;

echo "=== Image Upload Debug Analysis ===\n\n";

// 1. Check storage configuration
echo "1. Storage Configuration:\n";
$storagePath = storage_path('app/public/client-images');
$publicPath = public_path('storage');

echo "   - Storage path: {$storagePath}\n";
echo "   - Storage exists: " . (is_dir($storagePath) ? 'Yes' : 'No') . "\n";
echo "   - Storage writable: " . (is_writable($storagePath) ? 'Yes' : 'No') . "\n";
echo "   - Public symlink: " . (file_exists($publicPath) ? 'Yes' : 'No') . "\n";

// 2. Check Laravel storage disk configuration
echo "\n2. Laravel Storage Disk:\n";
try {
    $diskPath = Storage::disk('public')->path('client-images');
    echo "   - Disk path: {$diskPath}\n";
    echo "   - Disk directory exists: " . (Storage::disk('public')->exists('client-images') ? 'Yes' : 'No') . "\n";
    
    // Test file creation
    $testContent = 'test-' . time();
    $testFile = 'client-images/test.txt';
    Storage::disk('public')->put($testFile, $testContent);
    
    if (Storage::disk('public')->exists($testFile)) {
        echo "   ✓ Storage disk write test: SUCCESS\n";
        Storage::disk('public')->delete($testFile);
        echo "   ✓ Storage disk delete test: SUCCESS\n";
    } else {
        echo "   ✗ Storage disk write test: FAILED\n";
    }
} catch (Exception $e) {
    echo "   ✗ Storage disk error: " . $e->getMessage() . "\n";
}

// 3. Check form configuration
echo "\n3. Form Configuration Check:\n";
$viewContent = file_get_contents('resources/views/ClientDetails.blade.php');

// Check for critical form elements
$formChecks = [
    'Form has enctype multipart' => strpos($viewContent, 'enctype="multipart/form-data"') !== false,
    'Image input exists' => strpos($viewContent, 'name="image"') !== false,
    'Image input type file' => strpos($viewContent, 'type="file"') !== false,
    'Form has correct action' => strpos($viewContent, '/clients/update') !== false,
    'Hidden client_id field' => strpos($viewContent, 'name="client_id"') !== false,
];

foreach ($formChecks as $check => $result) {
    echo "   " . ($result ? "✓" : "✗") . " {$check}\n";
}

// 4. Check if there are any JavaScript issues
echo "\n4. JavaScript Form Handling:\n";
if (strpos($viewContent, 'handleImageUpload') !== false) {
    echo "   ⚠  Found handleImageUpload function - may interfere with form submission\n";
} else {
    echo "   ✓ No conflicting JavaScript image handlers found\n";
}

// 5. Test controller method accessibility
echo "\n5. Controller Method Test:\n";
session(['user_database' => 'nativephp']);

try {
    $controller = new App\Http\Controllers\ClientController();
    $reflection = new ReflectionClass($controller);
    $method = $reflection->getMethod('getDatabaseConnection');
    $method->setAccessible(true);
    $database = $method->invoke($controller);
    echo "   ✓ Database connection: {$database}\n";
    
    // Test client retrieval
    $testClient = Client::on($database)->first();
    if ($testClient) {
        echo "   ✓ Test client found: {$testClient->client_id}\n";
        echo "   - Current image_path: " . ($testClient->image_path ?? 'NULL') . "\n";
    }
} catch (Exception $e) {
    echo "   ✗ Controller test error: " . $e->getMessage() . "\n";
}

// 6. Check route configuration
echo "\n6. Route Configuration:\n";
$routeContent = file_get_contents('routes/web.php');
if (strpos($routeContent, "Route::put('/clients/update'") !== false) {
    echo "   ✓ Update route exists\n";
} else {
    echo "   ✗ Update route missing\n";
}

// 7. Look for potential issues
echo "\n7. Potential Issues Analysis:\n";

echo "   Checking for common problems:\n";

// Check if the form might be submitting via AJAX instead of normal form submission
if (strpos($viewContent, 'preventDefault') !== false) {
    echo "   ⚠  Found preventDefault() - might block form submission\n";
}

if (strpos($viewContent, 'FormData') !== false) {
    echo "   ⚠  Found FormData usage - check if conflicting with normal form\n";
}

if (strpos($viewContent, 'fetch(') !== false || strpos($viewContent, 'XMLHttpRequest') !== false) {
    echo "   ⚠  Found AJAX code - might interfere with form submission\n";
}

// Check controller for proper error handling
$controllerContent = file_get_contents('app/Http/Controllers/ClientController.php');
if (strpos($controllerContent, 'hasFile(\'image\')') !== false) {
    echo "   ✓ Controller checks for image file\n";
} else {
    echo "   ✗ Controller missing image file check\n";
}

echo "\n=== Debugging Steps ===\n";
echo "To debug the image upload issue:\n\n";

echo "1. Check browser developer tools:\n";
echo "   - Open Network tab\n";
echo "   - Submit form with image\n";
echo "   - Check if POST request contains image data\n\n";

echo "2. Add debug logging to controller:\n";
echo "   - Add logging before hasFile() check\n";
echo "   - Log the request data\n";
echo "   - Log if image file is detected\n\n";

echo "3. Test with simple form:\n";
echo "   - Create minimal test form\n";
echo "   - Test image upload in isolation\n\n";

echo "4. Check Laravel logs:\n";
echo "   - Look in storage/logs/laravel.log\n";
echo "   - Check for any errors during submission\n";
?>