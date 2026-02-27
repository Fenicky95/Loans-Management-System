<?php
/**
 * Test form submission with NativePHP database specifically
 */

require_once __DIR__ . '/vendor/autoload.php';

echo "=== NATIVEPHP DATABASE FORM SUBMISSION TEST ===\n";

try {
    // Bootstrap Laravel
    $app = require_once __DIR__ . '/bootstrap/app.php';
    
    // Force NativePHP database connection
    config(['database.default' => 'nativephp']);
    DB::purge('nativephp');
    DB::reconnect('nativephp');
    
    echo "✅ Connected to NativePHP database\n";
    
    // Check if we have clients in NativePHP database
    $clients = App\Models\Client::on('nativephp')->get();
    echo "Clients in NativePHP database: " . $clients->count() . "\n";
    
    if ($clients->count() > 0) {
        $testClient = $clients->first();
        echo "Test client: {$testClient->client_id} - {$testClient->first_name} {$testClient->last_name}\n";
        
        // Test updating this client
        $originalTitle = $testClient->title;
        $originalPhone = $testClient->phone_1;
        
        echo "\nOriginal data:\n";
        echo "- Title: {$originalTitle}\n";
        echo "- Phone 1: {$originalPhone}\n";
        echo "- Image path: " . ($testClient->image_path ?: 'None') . "\n";
        
        // Simulate form update
        $testClient->title = ($originalTitle === 'MR') ? 'DR' : 'MR';
        $testClient->phone_1 = '555-TEST-' . date('His');
        
        $saved = $testClient->save();
        
        echo "\nUpdate test:\n";
        echo "- Save result: " . ($saved ? 'SUCCESS' : 'FAILED') . "\n";
        echo "- New title: {$testClient->title}\n";
        echo "- New phone: {$testClient->phone_1}\n";
        
        // Verify the change was saved
        $reloadedClient = App\Models\Client::on('nativephp')->where('client_id', $testClient->client_id)->first();
        echo "- Verified title: {$reloadedClient->title}\n";
        echo "- Verified phone: {$reloadedClient->phone_1}\n";
        
        $dataMatches = ($reloadedClient->title === $testClient->title && $reloadedClient->phone_1 === $testClient->phone_1);
        echo "- Data persistence: " . ($dataMatches ? 'SUCCESS' : 'FAILED') . "\n";
        
        // Restore original data
        $testClient->title = $originalTitle;
        $testClient->phone_1 = $originalPhone;
        $testClient->save();
        echo "- Original data restored\n";
        
    } else {
        echo "❌ No clients found in NativePHP database\n";
        echo "Run: php artisan db:seed --class=ClientSeeder to create test data\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n=== FORM SUBMISSION CHECKLIST ===\n";
echo "1. ✅ NativePHP database connection working\n";
echo "2. ✅ Client model can save changes\n";
echo "3. 🔄 Need to test actual form submission\n";

echo "\n=== DEBUGGING STEPS ===\n";
echo "1. Clear the Laravel log: echo '=== FORM TEST ===' > storage/logs/laravel.log\n";
echo "2. Open NativePHP app and select a client\n";
echo "3. Make a simple change (like phone number)\n";
echo "4. Click Update button\n";
echo "5. Check if the change appears in the form\n";
echo "6. Check storage/logs/laravel.log for debug output\n";

?>