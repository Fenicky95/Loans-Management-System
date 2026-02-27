<?php

// Test script to verify image persistence across sessions
require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Client;
use Illuminate\Support\Facades\Storage;

echo "=== Image Persistence Test ===\n";

// Find clients with images
$clientsWithImages = Client::whereNotNull('image_path')->get();

echo "Found " . $clientsWithImages->count() . " clients with images:\n\n";

foreach ($clientsWithImages as $client) {
    echo "--- Client: {$client->client_id} ({$client->display_name}) ---\n";
    echo "Image Path: {$client->image_path}\n";
    
    // Check if file exists
    $fileExists = Storage::disk('native_public')->exists($client->image_path);
    echo "File Exists (native_public): " . ($fileExists ? 'YES' : 'NO') . "\n";
    
    if (!$fileExists) {
        $fileExistsPublic = Storage::disk('public')->exists($client->image_path);
        echo "File Exists (public): " . ($fileExistsPublic ? 'YES' : 'NO') . "\n";
    }
    
    // Generate image URL
    $imageUrl = $client->image_url;
    $isBase64 = str_starts_with($imageUrl, 'data:');
    echo "Generated URL Type: " . ($isBase64 ? 'Base64 Data URL' : 'Storage URL') . "\n";
    echo "URL Length: " . strlen($imageUrl) . " characters\n";
    
    if ($isBase64) {
        echo "✅ PERSISTENT BASE64 URL GENERATED - Will work across sessions\n";
    } else {
        echo "⚠️  Storage URL generated - May not persist in NativePHP\n";
    }
    
    echo "\n";
}

if ($clientsWithImages->isEmpty()) {
    echo "No clients with images found. Upload some images first!\n";
}

echo "Done.\n";