<?php
require_once 'vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// Create a test upload request
$_POST['client_id'] = 'RM1029';
$_FILES['image'] = [
    'name' => 'test.jpg',
    'type' => 'image/jpeg',
    'tmp_name' => __FILE__, // Use this file as a fake image for testing
    'error' => UPLOAD_ERR_OK,
    'size' => filesize(__FILE__)
];

// Create request
$request = Request::createFromGlobals();
$request->headers->set('Accept', 'application/json');
$request->headers->set('Content-Type', 'multipart/form-data');

echo "=== Testing API Upload Endpoint ===\n";
echo "Request Method: " . $request->getMethod() . "\n";
echo "Request URI: /api/upload\n";
echo "Has File: " . ($request->hasFile('image') ? 'Yes' : 'No') . "\n";
echo "Client ID: " . $request->input('client_id') . "\n";

try {
    // Simulate the API call
    $request->setMethod('POST');
    $request->server->set('REQUEST_URI', '/api/upload');
    $request->server->set('REQUEST_METHOD', 'POST');
    
    $response = $kernel->handle($request);
    
    echo "Response Status: " . $response->getStatusCode() . "\n";
    echo "Response Content: " . $response->getContent() . "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}

$kernel->terminate($request, $response ?? null);