<?php
/**
 * Simple image upload test to isolate the issue
 */

require_once 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Client;
use Illuminate\Support\Facades\Storage;

echo "=== Image Upload Isolation Test ===\n\n";

// 1. Check current client data
echo "1. Current Client Data:\n";
session(['user_database' => 'nativephp']);

$clients = Client::on('nativephp')->select('client_id', 'first_name', 'last_name', 'image_path')->get();
foreach ($clients as $client) {
    echo "   {$client->client_id}: {$client->first_name} {$client->last_name} - Image: " . ($client->image_path ?? 'NULL') . "\n";
}

// 2. Test if we can manually add an image path
echo "\n2. Testing Manual Image Path Update:\n";
$testClient = Client::on('nativephp')->first();
if ($testClient) {
    $originalPath = $testClient->image_path;
    $testPath = 'client-images/test-' . time() . '.jpg';
    
    echo "   Original path: " . ($originalPath ?? 'NULL') . "\n";
    echo "   Setting test path: {$testPath}\n";
    
    $testClient->update(['image_path' => $testPath]);
    
    // Verify update
    $updatedClient = Client::on('nativephp')->where('client_id', $testClient->client_id)->first();
    echo "   Updated path: " . ($updatedClient->image_path ?? 'NULL') . "\n";
    
    // Restore original
    $testClient->update(['image_path' => $originalPath]);
    echo "   Restored to: " . ($originalPath ?? 'NULL') . "\n";
}

// 3. Test storage functionality
echo "\n3. Testing Storage Operations:\n";
try {
    $testContent = 'Test image content - ' . time();
    $testFile = 'client-images/storage-test.txt';
    
    // Test write
    Storage::disk('public')->put($testFile, $testContent);
    echo "   ✓ File written to storage\n";
    
    // Test read
    if (Storage::disk('public')->exists($testFile)) {
        $content = Storage::disk('public')->get($testFile);
        echo "   ✓ File read from storage: " . substr($content, 0, 20) . "...\n";
        
        // Test delete
        Storage::disk('public')->delete($testFile);
        echo "   ✓ File deleted from storage\n";
    }
} catch (Exception $e) {
    echo "   ✗ Storage error: " . $e->getMessage() . "\n";
}

// 4. Check form structure
echo "\n4. Form Analysis:\n";
$viewContent = file_get_contents('resources/views/ClientDetails.blade.php');

// Extract form section
$formStart = strpos($viewContent, '<form id="clientForm"');
$formEnd = strpos($viewContent, '</form>', $formStart);
$formSection = substr($viewContent, $formStart, $formEnd - $formStart + 7);

echo "   Form action: ";
if (preg_match('/action="([^"]*)"/', $formSection, $matches)) {
    echo $matches[1] . "\n";
} else {
    echo "NOT FOUND\n";
}

echo "   Form enctype: ";
if (strpos($formSection, 'enctype="multipart/form-data"') !== false) {
    echo "multipart/form-data ✓\n";
} else {
    echo "MISSING ✗\n";
}

echo "   Image input: ";
if (preg_match('/<input[^>]*name="image"[^>]*>/', $formSection, $matches)) {
    echo "FOUND ✓\n";
    echo "     " . trim($matches[0]) . "\n";
} else {
    echo "NOT FOUND ✗\n";
}

echo "   Hidden client_id: ";
if (preg_match('/<input[^>]*name="client_id"[^>]*>/', $formSection, $matches)) {
    echo "FOUND ✓\n";
    echo "     " . trim($matches[0]) . "\n";
} else {
    echo "NOT FOUND ✗\n";
}

// 5. Check controller method
echo "\n5. Controller Method Check:\n";
$controllerContent = file_get_contents('app/Http/Controllers/ClientController.php');

echo "   hasFile check: ";
if (strpos($controllerContent, "hasFile('image')") !== false) {
    echo "PRESENT ✓\n";
} else {
    echo "MISSING ✗\n";
}

echo "   Storage call: ";
if (strpos($controllerContent, "store('client-images', 'public')") !== false) {
    echo "PRESENT ✓\n";
} else {
    echo "MISSING ✗\n";
}

echo "   Database connection: ";
if (strpos($controllerContent, "getDatabaseConnection()") !== false) {
    echo "PRESENT ✓\n";
} else {
    echo "MISSING ✗\n";
}

echo "\n=== Diagnosis ===\n";
echo "Based on the tests above, the issue might be:\n";
echo "1. Form not submitting image data properly\n";
echo "2. Controller not receiving the image file\n";
echo "3. Route not being called correctly\n";
echo "4. JavaScript interfering with form submission\n\n";

echo "Next steps:\n";
echo "1. Test with browser developer tools (Network tab)\n";
echo "2. Check if form is actually submitting to the right endpoint\n";
echo "3. Verify the request contains image data\n";
?>