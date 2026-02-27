<?php
/**
 * Final test to verify image upload is working after fixing nested forms
 */

echo "=== FINAL IMAGE UPLOAD TEST ===\n";

// Check the view file for form structure
$viewFile = __DIR__ . '/resources/views/ClientDetails.blade.php';
$content = file_get_contents($viewFile);

echo "1. Form Structure Analysis:\n";
$formCount = substr_count($content, '<form');
echo "   - Total forms found: {$formCount}\n";

$nestedFormPattern = '/<form[^>]*>.*<form[^>]*>/s';
if (preg_match($nestedFormPattern, $content)) {
    echo "   - ❌ Nested forms detected (PROBLEM)\n";
} else {
    echo "   - ✅ No nested forms detected\n";
}

// Check for proper enctype
if (strpos($content, 'enctype="multipart/form-data"') !== false) {
    echo "   - ✅ Main form has multipart enctype\n";
} else {
    echo "   - ❌ Main form missing multipart enctype\n";
}

// Check for file input
if (strpos($content, 'name="image"') !== false && strpos($content, 'type="file"') !== false) {
    echo "   - ✅ File input properly configured\n";
} else {
    echo "   - ❌ File input missing or misconfigured\n";
}

echo "\n2. Controller Check:\n";
$controllerFile = __DIR__ . '/app/Http/Controllers/ClientController.php';
$controllerContent = file_get_contents($controllerFile);

if (strpos($controllerContent, 'hasFile(\'image\')') !== false) {
    echo "   - ✅ Controller checks for image file\n";
} else {
    echo "   - ❌ Controller missing image file check\n";
}

if (strpos($controllerContent, 'storeImageFile') !== false) {
    echo "   - ✅ Image storage method exists\n";
} else {
    echo "   - ❌ Image storage method missing\n";
}

echo "\n3. Storage Test:\n";
$storageDir = __DIR__ . '/storage/app/public/client-images';
echo "   - Storage directory: " . (is_dir($storageDir) ? '✅ EXISTS' : '❌ MISSING') . "\n";
echo "   - Storage writable: " . (is_writable($storageDir) ? '✅ YES' : '❌ NO') . "\n";

$publicLink = __DIR__ . '/public/storage';
echo "   - Public symlink: " . (file_exists($publicLink) ? '✅ EXISTS' : '❌ MISSING') . "\n";

echo "\n4. PHP Configuration:\n";
echo "   - file_uploads: " . (ini_get('file_uploads') ? '✅ ENABLED' : '❌ DISABLED') . "\n";
echo "   - upload_max_filesize: " . ini_get('upload_max_filesize') . "\n";
echo "   - post_max_size: " . ini_get('post_max_size') . "\n";
echo "   - max_file_uploads: " . ini_get('max_file_uploads') . "\n";

echo "\n5. Route Configuration:\n";
$routeFile = __DIR__ . '/routes/web.php';
$routeContent = file_get_contents($routeFile);

if (strpos($routeContent, 'Route::put') !== false || strpos($routeContent, 'Route::post') !== false) {
    echo "   - ✅ Update routes configured\n";
} else {
    echo "   - ❌ Update routes missing\n";
}

echo "\n=== TEST INSTRUCTIONS ===\n";
echo "Now test the image upload:\n";
echo "1. Open the NativePHP app\n";
echo "2. Select a client from the sidebar\n";
echo "3. Click 'Add Photo' or 'Change Photo'\n";
echo "4. Select an image file\n";
echo "5. Click 'Update' to save the form\n";
echo "6. Check if the image appears in the client photo area\n";
echo "7. Check storage/logs/laravel.log for any errors\n";

echo "\n=== TROUBLESHOOTING ===\n";
echo "If upload still fails:\n";
echo "- Check browser developer tools Network tab\n";
echo "- Verify the POST request includes the image file\n";
echo "- Check Laravel logs for detailed error messages\n";
echo "- Try the /test-upload route for isolated testing\n";

?>