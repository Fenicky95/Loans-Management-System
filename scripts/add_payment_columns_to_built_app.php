<?php

/**
 * Add payment_due_on and next_payment_due columns to built app database
 * Run this script in the built app directory
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

echo "=== Adding Payment Tracking Columns to Built App ===" . PHP_EOL;

// Add payment_due_on to payments table
echo PHP_EOL . "Checking payments table for payment_due_on column..." . PHP_EOL;

foreach (['sqlite', 'nativephp'] as $connection) {
    echo "  Connection: {$connection}" . PHP_EOL;
    
    try {
        if (Schema::connection($connection)->hasColumn('payments', 'payment_due_on')) {
            echo "    - Column 'payment_due_on' already exists" . PHP_EOL;
        } else {
            Schema::connection($connection)->table('payments', function (Blueprint $table) {
                $table->date('payment_due_on')->nullable()->after('paid_on');
            });
            echo "    ✓ Added 'payment_due_on' column" . PHP_EOL;
        }
    } catch (\Throwable $e) {
        echo "    ✗ Error: " . $e->getMessage() . PHP_EOL;
    }
}

// Add next_payment_due to loans table
echo PHP_EOL . "Checking loans table for next_payment_due column..." . PHP_EOL;

foreach (['sqlite', 'nativephp'] as $connection) {
    echo "  Connection: {$connection}" . PHP_EOL;
    
    try {
        if (Schema::connection($connection)->hasColumn('loans', 'next_payment_due')) {
            echo "    - Column 'next_payment_due' already exists" . PHP_EOL;
        } else {
            Schema::connection($connection)->table('loans', function (Blueprint $table) {
                $table->date('next_payment_due')->nullable()->after('first_payment_due_on');
            });
            echo "    ✓ Added 'next_payment_due' column" . PHP_EOL;
        }
    } catch (\Throwable $e) {
        echo "    ✗ Error: " . $e->getMessage() . PHP_EOL;
    }
}

echo PHP_EOL . "=== Done ===" . PHP_EOL;
echo PHP_EOL . "The new columns have been added to your database." . PHP_EOL;
echo "You can now use the 'Next Payment Due On' feature in the built app." . PHP_EOL;
