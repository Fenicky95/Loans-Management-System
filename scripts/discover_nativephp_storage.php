<?php
// Locate NativePHP actual storage paths

require_once 'vendor/autoload.php';

echo "=== NativePHP Storage Path Discovery ===\n";

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';

echo "\n1. Laravel Storage Paths:\n";
echo "   storage_path(): " . storage_path() . "\n";
echo "   storage_path('app'): " . storage_path('app') . "\n";
echo "   storage_path('app/public'): " . storage_path('app/public') . "\n";

try {
    // Check if Storage facade is available
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    echo "\n2. Storage Disk Information:\n";
    echo "   Disk name: public\n";
    echo "   Root path: " . $disk->path('') . "\n";
    echo "   URL base: " . $disk->url('') . "\n";
    
    // Test file creation
    $testPath = 'test-storage-' . time() . '.txt';
    $disk->put($testPath, 'NativePHP storage test content');
    
    if ($disk->exists($testPath)) {
        echo "\n3. Test File Created:\n";
        echo "   Relative path: " . $testPath . "\n";
        echo "   Full path: " . $disk->path($testPath) . "\n";
        echo "   URL: " . $disk->url($testPath) . "\n";
        echo "   File exists at full path: " . (file_exists($disk->path($testPath)) ? 'YES' : 'NO') . "\n";
        
        // Clean up
        $disk->delete($testPath);
    }
    
} catch (Exception $e) {
    echo "   Error: " . $e->getMessage() . "\n";
}

echo "\n4. Checking for NativePHP-specific paths:\n";

// Common NativePHP AppData locations
$appName = config('app.name', 'Laravel'); // Get from config
$possiblePaths = [
    // Windows
    $_SERVER['APPDATA'] . '\\' . $appName . '\\storage\\app\\public' ?? null,
    $_SERVER['LOCALAPPDATA'] . '\\' . $appName . '\\storage\\app\\public' ?? null,
    // Cross-platform using storage_path
    storage_path('app/public'),
];

foreach ($possiblePaths as $path) {
    if ($path && is_dir($path)) {
        echo "   Found: $path\n";
        $files = glob($path . '/*.*');
        echo "     Files: " . count($files) . "\n";
        foreach (array_slice($files, 0, 3) as $file) {
            echo "     - " . basename($file) . " (" . filesize($file) . " bytes)\n";
        }
    } elseif ($path) {
        echo "   Not found: $path\n";
    }
}

echo "\n5. Environment Information:\n";
echo "   PHP SAPI: " . php_sapi_name() . "\n";
echo "   App Environment: " . ($_ENV['APP_ENV'] ?? 'not set') . "\n";
echo "   Running in NativePHP: " . (function_exists('Native\\Desktop\\app') ? 'YES' : 'NO') . "\n";

echo "\n=== Discovery Complete ===\n";