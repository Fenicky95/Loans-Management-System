<?php
require_once 'vendor/autoload.php';

use Illuminate\Foundation\Application;
use App\Models\Client;

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';

echo "=== Testing Client Lookup ===\n";

try {
    // Test client lookup
    $client = Client::where('client_id', 'RM1029')->first();
    
    if ($client) {
        echo "Client found: " . $client->client_id . " - " . $client->first_name . " " . $client->last_name . "\n";
        echo "Client ID (database): " . $client->id . "\n";
        echo "Client ID (field): " . $client->client_id . "\n";
    } else {
        echo "Client RM1029 not found!\n";
    }
    
    // Test if validation rule exists:clients,client_id works
    $validator = Illuminate\Support\Facades\Validator::make([
        'client_id' => 'RM1029'
    ], [
        'client_id' => 'required|exists:clients,client_id'
    ]);
    
    if ($validator->fails()) {
        echo "Validation failed: " . implode(', ', $validator->errors()->all()) . "\n";
    } else {
        echo "Validation passed for client_id!\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}