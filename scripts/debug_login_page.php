<?php

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "🔍 Testing Login Page Rendering\n";
echo str_repeat("=", 50) . "\n\n";

try {
    // Test if the Login view can be rendered
    echo "📋 Testing Login.blade.php rendering...\n";
    
    $html = view('Login')->render();
    
    if (strlen($html) > 0) {
        echo "✅ Login view renders successfully\n";
        echo "📏 HTML length: " . strlen($html) . " characters\n";
        
        // Check for key elements
        if (strpos($html, 'Loans Management System') !== false) {
            echo "✅ Contains Loans Management System branding\n";
        }
        if (strpos($html, 'form') !== false) {
            echo "✅ Contains login form\n";
        }
        if (strpos($html, 'email') !== false) {
            echo "✅ Contains email field\n";
        }
        if (strpos($html, 'password') !== false) {
            echo "✅ Contains password field\n";
        }
    } else {
        echo "❌ Login view is empty\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error rendering Login view: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n🔗 Testing route resolution...\n";

try {
    // Test route resolution
    $route = app('router')->getRoutes()->getByName('login');
    if ($route) {
        echo "✅ Login route exists and is named 'login'\n";
        echo "📋 Route URI: " . $route->uri() . "\n";
        echo "📋 Route methods: " . implode(', ', $route->methods()) . "\n";
    } else {
        echo "❌ Named route 'login' not found\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error checking routes: " . $e->getMessage() . "\n";
}

echo "\n🌐 Checking if view file exists...\n";
$loginViewPath = resource_path('views/Login.blade.php');
if (file_exists($loginViewPath)) {
    echo "✅ Login.blade.php file exists\n";
    echo "📁 Path: {$loginViewPath}\n";
    echo "📏 File size: " . filesize($loginViewPath) . " bytes\n";
} else {
    echo "❌ Login.blade.php file not found\n";
    echo "📁 Expected path: {$loginViewPath}\n";
}

echo "\n🚀 NativePHP Configuration Check...\n";
try {
    $provider = new \App\Providers\NativeAppServiceProvider();
    echo "✅ NativeAppServiceProvider can be instantiated\n";
} catch (Exception $e) {
    echo "❌ Error with NativeAppServiceProvider: " . $e->getMessage() . "\n";
}

echo "\n💡 Debugging suggestions:\n";
echo "1. Make sure you've enabled dev tools in the NativeApp\n";
echo "2. Check browser console for JavaScript errors\n";
echo "3. Verify the route is being hit (check Laravel logs)\n";
echo "4. Try accessing http://localhost:8000/login in a regular browser\n";