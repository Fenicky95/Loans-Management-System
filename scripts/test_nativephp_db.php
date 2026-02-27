<?php

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "🔍 NativePHP Database Test\n";
echo str_repeat("=", 50) . "\n\n";

try {
    // Test NativePHP database connection
    echo "1️⃣ Testing NativePHP database connection...\n";
    $nativePdo = DB::connection('nativephp')->getPdo();
    echo "   ✅ Connected to NativePHP database\n";
    
    // Check tables in nativephp database
    echo "\n2️⃣ Checking tables in NativePHP database...\n";
    $tables = DB::connection('nativephp')->select("SELECT name FROM sqlite_master WHERE type='table'");
    foreach ($tables as $table) {
        echo "   📋 Table: {$table->name}\n";
    }
    
    // Check if clients table exists and has data
    echo "\n3️⃣ Testing clients table...\n";
    try {
        $clientCount = \App\Models\Client::on('nativephp')->count();
        echo "   ✅ Clients table exists with {$clientCount} records\n";
        
        if ($clientCount > 0) {
            $firstClient = \App\Models\Client::on('nativephp')->first();
            echo "   ✅ Sample client: {$firstClient->display_name} ({$firstClient->client_id})\n";
        } else {
            echo "   ⚠️  Clients table is empty\n";
        }
    } catch (Exception $e) {
        echo "   ❌ Clients table error: " . $e->getMessage() . "\n";
    }
    
    // Test search functionality
    echo "\n4️⃣ Testing search functionality...\n";
    try {
        $searchResults = \App\Models\Client::on('nativephp')->search('ADAMS')->get();
        echo "   ✅ Search for 'ADAMS' found " . $searchResults->count() . " results\n";
    } catch (Exception $e) {
        echo "   ❌ Search error: " . $e->getMessage() . "\n";
    }
    
    // Check session database setting
    echo "\n5️⃣ Session database setting...\n";
    echo "   📝 When users login, session stores 'user_database'\n";
    echo "   📝 For NativePHP app, this should be 'nativephp'\n";
    echo "   📝 For web app, this should be 'sqlite'\n";
    
} catch (Exception $e) {
    echo "❌ Database connection error: " . $e->getMessage() . "\n";
}

echo "\n🔧 If clients table is empty, run:\n";
echo "php artisan db:seed --database=nativephp --class=ClientSeeder\n";

echo "\n✅ NativePHP database test complete!\n";