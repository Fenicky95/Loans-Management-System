<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$migration = '2025_11_20_193900_add_place_of_employment_address_to_clients';

// Mark for nativephp
$maxBatch = DB::connection('nativephp')->table('migrations')->max('batch');
DB::connection('nativephp')->table('migrations')->insert([
    'migration' => $migration,
    'batch' => $maxBatch + 1
]);

echo "Marked migration as run on nativephp\n";

// Mark for sqlite
$maxBatch = DB::connection('sqlite')->table('migrations')->max('batch');
DB::connection('sqlite')->table('migrations')->insert([
    'migration' => $migration,
    'batch' => $maxBatch + 1
]);

echo "Marked migration as run on sqlite\n";
