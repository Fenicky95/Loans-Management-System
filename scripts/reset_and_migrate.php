<?php

/**
 * Reset and migrate databases to ensure latest schema
 * Run this from: php .\scripts\reset_and_migrate.php
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

echo "=== Resetting and Migrating Databases ===" . PHP_EOL . PHP_EOL;

foreach (['sqlite', 'nativephp'] as $connection) {
    echo "Processing connection: {$connection}" . PHP_EOL;
    
    try {
        // Drop all tables
        echo "  Dropping all tables..." . PHP_EOL;
        Artisan::call('migrate:fresh', [
            '--database' => $connection,
            '--force' => true,
        ]);
        
        echo "  ✓ Tables dropped and recreated" . PHP_EOL;
        
        // Run seeders
        echo "  Running seeders..." . PHP_EOL;
        Artisan::call('db:seed', [
            '--database' => $connection,
            '--force' => true,
        ]);
        
        echo "  ✓ Database seeded" . PHP_EOL;
        
    } catch (\Throwable $e) {
        echo "  ✗ Error: " . $e->getMessage() . PHP_EOL;
    }
    
    echo PHP_EOL;
}

echo "=== Done ===" . PHP_EOL;
echo "Databases have been reset with the latest schema." . PHP_EOL;
echo "Now rebuild the app: php artisan native:build" . PHP_EOL;
