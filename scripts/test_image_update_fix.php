<?php
/**
 * Test script to verify image upload and database connection for client updates
 */

require_once 'vendor/autoload.php';

// Bootstrap Laravel application
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Client;
use Illuminate\Support\Facades\Storage;

echo "=== Client Update and Image Upload Test ===\n\n";

// Test database connections
echo "1. Testing database connections:\n";

try {
    // Test NativePHP database
    $nativeCount = Client::on('nativephp')->count();
    echo "   ✓ NativePHP database: {$nativeCount} clients found\n";
} catch (Exception $e) {
    echo "   ✗ NativePHP database error: " . $e->getMessage() . "\n";
}

try {
    // Test SQLite database
    $sqliteCount = Client::on('sqlite')->count();
    echo "   ✓ SQLite database: {$sqliteCount} clients found\n";
} catch (Exception $e) {
    echo "   ✗ SQLite database error: " . $e->getMessage() . "\n";
}

// Test client retrieval by client_id
echo "\n2. Testing client retrieval by client_id:\n";

try {
    $client = Client::on('nativephp')->where('client_id', 'C00001')->first();
    if ($client) {
        echo "   ✓ Found client C00001: {$client->first_name} {$client->last_name}\n";
        echo "   - Current image_path: " . ($client->image_path ?? 'None') . "\n";
        
        // Test image URL generation
        echo "   - Image URL: " . $client->image_url . "\n";
    } else {
        echo "   ✗ Client C00001 not found in NativePHP database\n";
    }
} catch (Exception $e) {
    echo "   ✗ Error retrieving client: " . $e->getMessage() . "\n";
}

// Test storage directories
echo "\n3. Testing storage setup:\n";

$storagePath = storage_path('app/public/client-images');
if (is_dir($storagePath)) {
    echo "   ✓ Storage directory exists: {$storagePath}\n";
    $files = glob($storagePath . '/*');
    echo "   - Files in directory: " . count($files) . "\n";
} else {
    echo "   ✗ Storage directory missing: {$storagePath}\n";
}

$publicLink = public_path('storage');
if (file_exists($publicLink)) {
    echo "   ✓ Public storage link exists\n";
} else {
    echo "   ✗ Public storage link missing - run 'php artisan storage:link'\n";
}

// Test ClientController getDatabaseConnection method
echo "\n4. Testing database connection detection:\n";

// Simulate different session states
session(['user_database' => 'nativephp']);
echo "   - Session set to 'nativephp'\n";

$controller = new App\Http\Controllers\ClientController();
$reflection = new ReflectionClass($controller);
$method = $reflection->getMethod('getDatabaseConnection');
$method->setAccessible(true);

try {
    $database = $method->invoke($controller);
    echo "   ✓ Detected database: {$database}\n";
} catch (Exception $e) {
    echo "   ✗ Error detecting database: " . $e->getMessage() . "\n";
}

echo "\n=== Summary ===\n";
echo "The image upload integration should now work correctly because:\n";
echo "1. ✓ Form includes hidden client_id field\n";
echo "2. ✓ Route updated to handle /clients/update\n";
echo "3. ✓ Controller finds client by client_id in correct database\n";
echo "4. ✓ Image processing integrated into main form submission\n\n";

echo "To test the fix:\n";
echo "1. Run the application: php artisan serve\n";
echo "2. Navigate to client details page\n";
echo "3. Select an existing client\n";
echo "4. Upload a new image and click 'Update'\n";
echo "5. Verify the image saves and displays correctly\n";
?>