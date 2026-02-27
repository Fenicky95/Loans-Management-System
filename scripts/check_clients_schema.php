<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

foreach (['sqlite', 'nativephp'] as $conn) {
    echo "\n=== Connection: $conn ===\n";
    try {
        $columns = Schema::connection($conn)->getColumnListing('clients');
        echo "Columns in clients table:\n";
        foreach ($columns as $col) {
            echo "  - $col\n";
        }
        
        $hasColumn = Schema::connection($conn)->hasColumn('clients', 'place_of_employment_address');
        echo "\nHas 'place_of_employment_address': " . ($hasColumn ? 'YES' : 'NO') . "\n";
    } catch (\Throwable $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
