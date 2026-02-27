<?php

/**
 * Update NativePHP runtime database with new columns
 * This updates the database that the built app uses when running
 */

// NativePHP stores the runtime database in the user's AppData
$appName = 'r-and-m-loans'; // Adjust if your app name is different
$appDataPath = getenv('APPDATA') ?: (getenv('HOME') . '/AppData/Roaming');
$dbPath = $appDataPath . '/' . $appName . '/database/nativephp.sqlite';

// Also check the database folder in your project
$localDbPath = __DIR__ . '/../database/nativephp.sqlite';

echo "=== Updating NativePHP Database ===" . PHP_EOL . PHP_EOL;

// Check which database exists
$targetDb = null;
if (file_exists($dbPath)) {
    $targetDb = $dbPath;
    echo "Found runtime database: {$dbPath}" . PHP_EOL;
} elseif (file_exists($localDbPath)) {
    $targetDb = $localDbPath;
    echo "Found local database: {$localDbPath}" . PHP_EOL;
} else {
    echo "❌ Could not find NativePHP database." . PHP_EOL;
    echo PHP_EOL . "Searched locations:" . PHP_EOL;
    echo "  - {$dbPath}" . PHP_EOL;
    echo "  - {$localDbPath}" . PHP_EOL;
    echo PHP_EOL . "Please run the built app at least once to create the database." . PHP_EOL;
    exit(1);
}

echo PHP_EOL;

try {
    $pdo = new PDO('sqlite:' . $targetDb);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Check and add payment_due_on to payments table
    echo "Checking payments table..." . PHP_EOL;
    $result = $pdo->query("PRAGMA table_info(payments)");
    $columns = $result->fetchAll(PDO::FETCH_ASSOC);
    $hasPaymentDueOn = false;
    
    foreach ($columns as $col) {
        if ($col['name'] === 'payment_due_on') {
            $hasPaymentDueOn = true;
            break;
        }
    }
    
    if ($hasPaymentDueOn) {
        echo "  ✓ Column 'payment_due_on' already exists" . PHP_EOL;
    } else {
        $pdo->exec("ALTER TABLE payments ADD COLUMN payment_due_on DATE NULL");
        echo "  ✓ Added 'payment_due_on' column" . PHP_EOL;
    }
    
    // Check and add next_payment_due to loans table
    echo PHP_EOL . "Checking loans table..." . PHP_EOL;
    $result = $pdo->query("PRAGMA table_info(loans)");
    $columns = $result->fetchAll(PDO::FETCH_ASSOC);
    $hasNextPaymentDue = false;
    
    foreach ($columns as $col) {
        if ($col['name'] === 'next_payment_due') {
            $hasNextPaymentDue = true;
            break;
        }
    }
    
    if ($hasNextPaymentDue) {
        echo "  ✓ Column 'next_payment_due' already exists" . PHP_EOL;
    } else {
        $pdo->exec("ALTER TABLE loans ADD COLUMN next_payment_due DATE NULL");
        echo "  ✓ Added 'next_payment_due' column" . PHP_EOL;
    }
    
    echo PHP_EOL . "=== Done ===" . PHP_EOL;
    echo "✓ Database updated successfully!" . PHP_EOL;
    echo PHP_EOL . "You can now run the built app with the new payment tracking features." . PHP_EOL;
    
} catch (Exception $e) {
    echo PHP_EOL . "❌ Error: " . $e->getMessage() . PHP_EOL;
    exit(1);
}
