<?php

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

$migrationName = '2025_10_30_181618_add_api_token_to_users_table';
$dbConnection = 'nativephp';

try {
    echo "Connecting to '{$dbConnection}' database...\n";
    Config::set('database.default', $dbConnection);

    // Check if the record already exists
    $existing = DB::table('migrations')->where('migration', $migrationName)->first();

    if ($existing) {
        echo "Migration record for '{$migrationName}' already exists.\n";
    } else {
        // Get the latest batch number and increment it
        $latestBatch = DB::table('migrations')->max('batch');
        $newBatch = $latestBatch + 1;

        DB::table('migrations')->insert([
            'migration' => $migrationName,
            'batch' => $newBatch,
        ]);

        echo "Successfully inserted migration record for '{$migrationName}' with batch number {$newBatch}.\n";
    }

} catch (\Exception $e) {
    echo "An error occurred: " . $e->getMessage() . "\n";
}
