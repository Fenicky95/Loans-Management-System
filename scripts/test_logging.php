<?php
/**
 * Test logging functionality
 */

require_once 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Log;

echo "=== Testing Logging Functionality ===\n\n";

// Test basic logging
echo "1. Testing basic Log::info...\n";
Log::info('Test log entry from debug script', [
    'timestamp' => now()->toDateTimeString(),
    'test_data' => 'This is a test'
]);
echo "   Log::info call completed\n";

// Test log file path
$logPath = storage_path('logs/laravel.log');
echo "\n2. Log file path: {$logPath}\n";
echo "   Log file exists: " . (file_exists($logPath) ? 'YES' : 'NO') . "\n";

if (file_exists($logPath)) {
    $logSize = filesize($logPath);
    echo "   Log file size: {$logSize} bytes\n";
    
    // Read last few lines
    $lines = file($logPath);
    $lastLines = array_slice($lines, -5);
    echo "\n3. Last 5 lines of log file:\n";
    foreach ($lastLines as $i => $line) {
        echo "   " . (count($lastLines) - $i) . ": " . trim($line) . "\n";
    }
}

// Test log configuration
echo "\n4. Logging configuration:\n";
$logConfig = config('logging');
echo "   Default channel: " . $logConfig['default'] . "\n";
echo "   Available channels: " . implode(', ', array_keys($logConfig['channels'])) . "\n";

// Test specific NativePHP logging
echo "\n5. Testing NativePHP detection and logging:\n";
$isNativePHP = function_exists('Native\\Desktop\\app') || 
               env('APP_ENV') === 'nativephp' || 
               php_sapi_name() === 'cli';

echo "   NativePHP context detected: " . ($isNativePHP ? 'YES' : 'NO') . "\n";

Log::info('NativePHP Debug Test', [
    'context' => $isNativePHP ? 'NativePHP' : 'Web',
    'sapi' => php_sapi_name(),
    'functions_exist' => function_exists('Native\\Desktop\\app'),
    'timestamp' => now()->toDateTimeString()
]);

echo "   NativePHP debug log written\n";

echo "\n=== Instructions ===\n";
echo "1. Run your NativePHP app: php artisan native:run\n";
echo "2. Try to upload an image\n";
echo "3. Check the log file at: {$logPath}\n";
echo "4. Look for entries containing 'NATIVEPHP REQUEST DEBUG'\n";
echo "5. Also check browser console for 'FORM SUBMISSION DEBUG'\n\n";

echo "If you don't see logs, try:\n";
echo "- Clear the log file: > storage/logs/laravel.log\n";
echo "- Check file permissions\n";
echo "- Verify the form is actually submitting\n";
?>