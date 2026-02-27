<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

echo "Adding next_payment_due column to loans table...\n\n";

foreach (['sqlite', 'nativephp'] as $conn) {
    echo "Processing $conn connection...\n";
    
    if (!Schema::connection($conn)->hasColumn('loans', 'next_payment_due')) {
        Schema::connection($conn)->table('loans', function (Blueprint $table) {
            $table->date('next_payment_due')->nullable()->after('first_payment_due_on');
        });
        echo "  ✓ Added next_payment_due column\n";
    } else {
        echo "  - Column already exists\n";
    }
}

echo "\nDone!\n";
