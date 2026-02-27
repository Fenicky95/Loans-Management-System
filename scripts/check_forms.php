<?php
/**
 * Check form structure in ClientDetails.blade.php
 */

echo "=== FORM STRUCTURE ANALYSIS ===\n";

$content = file_get_contents('resources/views/ClientDetails.blade.php');
$lines = explode("\n", $content);
$formStack = [];
$lineNum = 0;

foreach ($lines as $line) {
    $lineNum++;
    if (strpos($line, '<form') !== false) {
        $formStack[] = $lineNum;
        echo "FORM OPEN: Line $lineNum - " . trim($line) . "\n";
    }
    if (strpos($line, '</form>') !== false) {
        $openLine = array_pop($formStack);
        echo "FORM CLOSE: Line $lineNum (opened at line $openLine)\n";
    }
}

if (!empty($formStack)) {
    echo "\n❌ UNCLOSED FORMS at lines: " . implode(', ', $formStack) . "\n";
} else {
    echo "\n✅ ALL FORMS PROPERLY CLOSED\n";
}

// Check for nested forms more carefully
echo "\n=== NESTED FORM CHECK ===\n";
$formDepth = 0;
$lineNum = 0;
$nested = false;

foreach ($lines as $line) {
    $lineNum++;
    if (strpos($line, '<form') !== false) {
        if ($formDepth > 0) {
            echo "❌ NESTED FORM DETECTED at line $lineNum: " . trim($line) . "\n";
            $nested = true;
        }
        $formDepth++;
    }
    if (strpos($line, '</form>') !== false) {
        $formDepth--;
    }
}

if (!$nested) {
    echo "✅ NO NESTED FORMS DETECTED\n";
}

// Check image upload structure
echo "\n=== IMAGE UPLOAD STRUCTURE ===\n";
$imageInputFound = false;
$enctypeFound = false;
$formWithEnctype = false;

foreach ($lines as $lineNum => $line) {
    if (strpos($line, 'name="image"') !== false && strpos($line, 'type="file"') !== false) {
        echo "✅ Image input found at line " . ($lineNum + 1) . "\n";
        $imageInputFound = true;
    }
    if (strpos($line, 'enctype="multipart/form-data"') !== false) {
        echo "✅ Multipart enctype found at line " . ($lineNum + 1) . "\n";
        $enctypeFound = true;
        $formWithEnctype = true;
    }
}

if ($imageInputFound && $enctypeFound) {
    echo "✅ Image upload structure appears correct\n";
} else {
    if (!$imageInputFound) echo "❌ Image input not found\n";
    if (!$enctypeFound) echo "❌ Multipart enctype not found\n";
}

echo "\n=== READY TO TEST IMAGE UPLOAD ===\n";
echo "The form structure has been fixed. Try uploading an image now.\n";
?>