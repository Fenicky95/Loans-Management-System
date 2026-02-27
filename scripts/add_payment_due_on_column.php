<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

echo "Adding payment_due_on column to payments table...\n\n";

foreach (['sqlite', 'nativephp'] as $conn) {
    echo "Processing $conn connection...\n";
    
    if (!Schema::connection($conn)->hasColumn('payments', 'payment_due_on')) {
        Schema::connection($conn)->table('payments', function (Blueprint $table) {
            $table->date('payment_due_on')->nullable()->after('paid_on');
        });
        echo "  ✓ Added payment_due_on column\n";
    } else {
        echo "  - Column already exists\n";
    }
}

echo "\nDone!\n";
