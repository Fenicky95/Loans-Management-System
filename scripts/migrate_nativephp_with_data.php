<?php
require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

// Bootstrap the application
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

echo "================================\n";
echo "Migrating nativephp Database with Data Preservation\n";
echo "================================\n\n";

// Get the nativephp database path
$nativephpPath = database_path('nativephp.sqlite');
echo "NativePHP database path: $nativephpPath\n";

if (!file_exists($nativephpPath)) {
    echo "⚠️  nativephp.sqlite not found at $nativephpPath\n";
    echo "This is expected if the built app hasn't been launched yet.\n";
    echo "The database will be created on first app launch.\n\n";
    exit(0);
}

echo "✓ Database found\n\n";

try {
    // Use the nativephp connection directly
    $connection = DB::connection('nativephp');
    
    // Check if tables exist
    $paymentsExists = Schema::connection('nativephp')->hasTable('payments');
    $loansExists = Schema::connection('nativephp')->hasTable('loans');
    
    if (!$paymentsExists || !$loansExists) {
        echo "Tables don't exist yet. Creating schema from scratch...\n";
        $kernel = app()->make(\Illuminate\Contracts\Console\Kernel::class);
        $kernel->call('migrate', ['--database' => 'nativephp', '--force' => true]);
        exit(0);
    }

    echo "Tables exist. Checking for missing columns...\n\n";

    // Check and add payment_due_on to payments table
    if (!Schema::connection('nativephp')->hasColumn('payments', 'payment_due_on')) {
        echo "Adding payment_due_on column to payments table...\n";
        Schema::connection('nativephp')->table('payments', function ($table) {
            $table->date('payment_due_on')->nullable()->after('paid_on');
        });
        echo "✓ Added payment_due_on\n";
    } else {
        echo "✓ payment_due_on already exists\n";
    }

    // Check and add next_payment_due to loans table
    if (!Schema::connection('nativephp')->hasColumn('loans', 'next_payment_due')) {
        echo "Adding next_payment_due column to loans table...\n";
        Schema::connection('nativephp')->table('loans', function ($table) {
            $table->date('next_payment_due')->nullable()->after('first_payment_due_on');
        });
        echo "✓ Added next_payment_due\n";
    } else {
        echo "✓ next_payment_due already exists\n";
    }

    // Check and add balance_amount to loans table
    if (!Schema::connection('nativephp')->hasColumn('loans', 'balance_amount')) {
        echo "Adding balance_amount column to loans table...\n";
        Schema::connection('nativephp')->table('loans', function ($table) {
            $table->decimal('balance_amount', 12, 2)->nullable();
        });
        echo "✓ Added balance_amount\n";
    } else {
        echo "✓ balance_amount already exists\n";
    }

    // Check and add interest_amount to loans table
    if (!Schema::connection('nativephp')->hasColumn('loans', 'interest_amount')) {
        echo "Adding interest_amount column to loans table...\n";
        Schema::connection('nativephp')->table('loans', function ($table) {
            $table->decimal('interest_amount', 12, 2)->nullable();
        });
        echo "✓ Added interest_amount\n";
    } else {
        echo "✓ interest_amount already exists\n";
    }

    echo "\n✓ All columns verified and added (data preserved)\n";
    echo "✓ Migration complete!\n";

} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}

echo "================================\n";
echo "Migrating nativephp Database with Data Preservation\n";
echo "================================\n\n";

// Get the nativephp database path
$nativephpPath = database_path('nativephp.sqlite');
echo "NativePHP database path: $nativephpPath\n";

if (!file_exists($nativephpPath)) {
    echo "⚠️  nativephp.sqlite not found at $nativephpPath\n";
    echo "This is expected if the built app hasn't been launched yet.\n";
    echo "The database will be created on first app launch.\n\n";
    exit(0);
}

echo "✓ Database found\n\n";

try {
    // Use the nativephp connection directly
    $connection = DB::connection('nativephp');
    
    // Check if tables exist
    $paymentsExists = Schema::connection('nativephp')->hasTable('payments');
    $loansExists = Schema::connection('nativephp')->hasTable('loans');
    
    if (!$paymentsExists || !$loansExists) {
        echo "Tables don't exist yet. Creating schema from scratch...\n";
        $kernel = app()->make(\Illuminate\Contracts\Console\Kernel::class);
        $kernel->call('migrate', ['--database' => 'nativephp', '--force' => true]);
        exit(0);
    }

    echo "Tables exist. Checking for missing columns...\n\n";

    // Check and add payment_due_on to payments table
    if (!Schema::connection('nativephp')->hasColumn('payments', 'payment_due_on')) {
        echo "Adding payment_due_on column to payments table...\n";
        Schema::connection('nativephp')->table('payments', function ($table) {
            $table->date('payment_due_on')->nullable()->after('paid_on');
        });
        echo "✓ Added payment_due_on\n";
    } else {
        echo "✓ payment_due_on already exists\n";
    }

    // Check and add next_payment_due to loans table
    if (!Schema::connection('nativephp')->hasColumn('loans', 'next_payment_due')) {
        echo "Adding next_payment_due column to loans table...\n";
        Schema::connection('nativephp')->table('loans', function ($table) {
            $table->date('next_payment_due')->nullable()->after('first_payment_due_on');
        });
        echo "✓ Added next_payment_due\n";
    } else {
        echo "✓ next_payment_due already exists\n";
    }

    // Check and add balance_amount to loans table
    if (!Schema::connection('nativephp')->hasColumn('loans', 'balance_amount')) {
        echo "Adding balance_amount column to loans table...\n";
        Schema::connection('nativephp')->table('loans', function ($table) {
            $table->decimal('balance_amount', 12, 2)->nullable();
        });
        echo "✓ Added balance_amount\n";
    } else {
        echo "✓ balance_amount already exists\n";
    }

    // Check and add interest_amount to loans table
    if (!Schema::connection('nativephp')->hasColumn('loans', 'interest_amount')) {
        echo "Adding interest_amount column to loans table...\n";
        Schema::connection('nativephp')->table('loans', function ($table) {
            $table->decimal('interest_amount', 12, 2)->nullable();
        });
        echo "✓ Added interest_amount\n";
    } else {
        echo "✓ interest_amount already exists\n";
    }

    echo "\n✓ All columns verified and added (data preserved)\n";
    echo "✓ Migration complete!\n";

} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
