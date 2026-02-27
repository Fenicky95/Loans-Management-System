<?php
/**
 * Debug image upload specifically for NativePHP context
 */

echo "=== NATIVEPHP IMAGE UPLOAD DEBUG ===\n";

// Check various aspects that could affect image upload in NativePHP
echo "1. STORAGE CONFIGURATION:\n";
$storagePath = __DIR__ . '/storage/app/public/client-images';
echo "   - Storage path: {$storagePath}\n";
echo "   - Directory exists: " . (is_dir($storagePath) ? 'YES' : 'NO') . "\n";
echo "   - Directory writable: " . (is_writable($storagePath) ? 'YES' : 'NO') . "\n";

echo "\n2. PHP UPLOAD SETTINGS:\n";
echo "   - file_uploads: " . (ini_get('file_uploads') ? 'ENABLED' : 'DISABLED') . "\n";
echo "   - upload_max_filesize: " . ini_get('upload_max_filesize') . "\n";
echo "   - post_max_size: " . ini_get('post_max_size') . "\n";
echo "   - max_file_uploads: " . ini_get('max_file_uploads') . "\n";
echo "   - memory_limit: " . ini_get('memory_limit') . "\n";

echo "\n3. NATIVEPHP SPECIFIC CHECKS:\n";
echo "   - Running in CLI: " . (php_sapi_name() === 'cli' ? 'YES' : 'NO') . "\n";
echo "   - NativePHP function exists: " . (function_exists('Native\\Desktop\\app') ? 'YES' : 'NO') . "\n";

// Check temp directory
$tempDir = sys_get_temp_dir();
echo "   - System temp dir: {$tempDir}\n";
echo "   - Temp dir writable: " . (is_writable($tempDir) ? 'YES' : 'NO') . "\n";

echo "\n4. COMMON NATIVEPHP IMAGE UPLOAD ISSUES:\n";
echo "   - File input may not work in Electron WebView\n";
echo "   - Temp file handling may differ from web\n";
echo "   - File paths may need special handling\n";
echo "   - Move operations may need different approach\n";

echo "\n5. DEBUGGING RECOMMENDATIONS:\n";
echo "   a) Add logging to storeImageFile method\n";
echo "   b) Check if \$request->hasFile('image') returns true\n";
echo "   c) Check if uploaded file is valid\n";
echo "   d) Verify temp file path exists\n";
echo "   e) Test file move operations\n";

echo "\n6. ALTERNATIVE APPROACH FOR NATIVEPHP:\n";
echo "   - Use base64 encoding for image data\n";
echo "   - Implement drag-and-drop instead of file input\n";
echo "   - Copy file directly from selected path\n";
echo "   - Use NativePHP native file dialogs\n";

echo "\n=== NEXT STEPS ===\n";
echo "1. Try uploading an image in NativePHP app\n";
echo "2. Check storage/logs/laravel.log for hasFile() result\n";
echo "3. Look for any error messages about file handling\n";
echo "4. Check if temp files are being created\n";

// Check if there are any existing uploaded images
echo "\n7. EXISTING UPLOADED IMAGES:\n";
if (is_dir($storagePath)) {
    $files = scandir($storagePath);
    $imageFiles = array_filter($files, function($file) {
        return !in_array($file, ['.', '..']) && preg_match('/\.(jpg|jpeg|png|gif)$/i', $file);
    });
    
    echo "   Found " . count($imageFiles) . " image files:\n";
    foreach ($imageFiles as $file) {
        $fullPath = $storagePath . '/' . $file;
        $size = filesize($fullPath);
        $date = date('Y-m-d H:i:s', filemtime($fullPath));
        echo "   - {$file} ({$size} bytes, {$date})\n";
    }
} else {
    echo "   Storage directory not found\n";
}

?>