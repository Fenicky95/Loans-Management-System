<?php

use Illuminate\Support\Facades\Route;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Http\Middleware\AuthApiToken;

// Login routes
Route::get('/login', function () {
    // Only clear session if not already authenticated
    if (!Auth::check()) {
        Auth::logout();
        session()->flush();
        session()->regenerate();
    }
    
    return view('Login');
})->name('login');

// Startup route for NativePHP
Route::get('/startup', function () {
    // Force clean state on startup  
    Auth::logout();
    session()->flush();
    session()->regenerate();
    
    return redirect('/login');
})->name('startup');

// Direct image serving for NativePHP (bypasses /storage/ symlink issues)
Route::get('/serve-image/{path}', function ($path) {
    // Decode the base64 encoded path
    $decodedPath = base64_decode($path);
    $fullPath = storage_path('app/public/' . $decodedPath);
    
    if (!file_exists($fullPath)) {
        abort(404, 'Image not found');
    }
    
    $mimeType = mime_content_type($fullPath);
    return response()->file($fullPath, [
        'Content-Type' => $mimeType,
        'Cache-Control' => 'public, max-age=3600'
    ]);
})->name('serve.image');

// Direct image serving for NativePHP (bypasses /storage/ symlink issues)
Route::get('/image/{clientId}/{filename}', function ($clientId, $filename) {
    $path = storage_path('app/public/client-images/' . $clientId . '/' . $filename);
    
    if (!file_exists($path)) {
        abort(404, 'Image not found');
    }
    
    $mimeType = mime_content_type($path);
    return response()->file($path, [
        'Content-Type' => $mimeType,
        'Cache-Control' => 'public, max-age=3600'
    ]);
})->name('image.serve');

// (removed) simple-test POST route

// (removed) nativephp-test routes

Route::post('/login', function (Request $request) {
    // Log all login attempts for debugging
    \Log::info('=== LOGIN ATTEMPT ===', [
        'timestamp' => now()->toDateTimeString(),
        'email' => $request->email,
        'database' => $request->get('db', 'nativephp'),
        'user_agent' => $request->header('User-Agent'),
        'url' => $request->url(),
        'ip' => $request->ip()
    ]);
    
    $database = $request->get('db', 'nativephp'); // Default to NativePHP database for login
    
    $request->validate([
        'email' => 'required|email',
        'password' => 'required|string|min:8',
    ]);

    // Switch to the appropriate database
    config(['database.default' => $database]);
    DB::purge($database);
    DB::reconnect($database);

    try {
        $pragmas = DB::connection($database)->select('PRAGMA database_list');
    } catch (\Throwable $e) {
        $pragmas = [['error' => $e->getMessage()]];
    }

    $connectionConfig = DB::connection($database)->getConfig();

    $context = [
        'requested_database' => $database,
        'default_connection' => config('database.default'),
        'sqlite_path' => config('database.connections.sqlite.database'),
        'nativephp_path' => config('database.connections.nativephp.database'),
        'connection_database' => $connectionConfig['database'] ?? null,
        'pragma_database_list' => $pragmas,
        'timestamp' => now()->toDateTimeString(),
    ];

    $debugLogPath = storage_path('logs/native_login_debug.log');
    file_put_contents($debugLogPath, json_encode($context, JSON_PRETTY_PRINT) . PHP_EOL, FILE_APPEND);

    Log::info('=== LOGIN DATABASE CONTEXT ===', $context);

    // Find user in the specified database
    $user = User::on($database)->where('email', $request->email)->first();

    if ($user && Hash::check($request->password, $user->password)) {
        // Login successful - use BOTH Auth and manual session storage
        $token = Str::random(80);

        $user->forceFill([
            'api_token' => hash('sha256', $token),
        ])->save();
        
        // WORKAROUND: Store user ID directly in session for NativePHP
        session([
            'user_database' => $database,
            'authenticated_user_id' => $user->id,
            'authenticated_user_email' => $user->email,
        ]);
        
        // Force session save
        $request->session()->save();
        
        \Log::info('=== LOGIN SUCCESS ===', [
            'user_id' => $user->id,
            'email' => $user->email,
            'auth_check' => Auth::check(),
            'auth_id' => Auth::id(),
            'session_id' => session()->getId(),
            'session_has_user' => session()->has('authenticated_user_id')
        ]);
        
        return redirect()->to('/client-details?api_token=' . $token);
    }

    Log::warning('=== LOGIN FAILURE ===', [
        'email' => $request->email,
        'database' => $database,
    ]);

    // Login failed
    return back()->withErrors([
        'email' => 'The provided credentials do not match our records.',
    ])->withInput($request->only('email'));
});

// Logout route
Route::post('/logout', function () {
    Auth::logout();
    session()->forget('user_database');
    return redirect('/login')->with('success', 'You have been logged out successfully.');
});

// REMOVED: Duplicate /client-details route - using controller route below instead

Route::get('/', function (Request $request) {
    // Redirect to login page on app startup
    return redirect('/login');
});

// Database management routes (Admin only - felicia@admin.com)
Route::get('/database', function (Request $request) {
    $adminCheck = checkAdminAccess();
    if ($adminCheck) return $adminCheck;
    
    // Always use nativephp database (the session value is set during login)
    $database = session('user_database', 'nativephp');
    
    // Switch database connection
    config(['database.default' => $database]);
    DB::purge($database);
    DB::reconnect($database);
    
    $users = User::on($database)->latest()->paginate(10);
    $users->appends(['db' => $database]);
    
    return view('database-manager', compact('users', 'database'));
})->middleware(AuthApiToken::class);

Route::post('/database/user', function (Request $request) {
    $adminCheck = checkAdminAccess();
    if ($adminCheck) return $adminCheck;
    
    // Use the session database
    $database = session('user_database', 'nativephp');
    
    // Ensure subsequent queries and validations target the selected database
    config(['database.default' => $database]);
    DB::purge($database);
    DB::reconnect($database);
    
    $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email,NULL,id,deleted_at,NULL',
        'password' => 'required|string|min:8',
    ]);

    User::on($database)->create([
        'name' => $request->name,
        'email' => $request->email,
        'password' => bcrypt($request->password),
        'email_verified_at' => now(),
    ]);

    // Preserve API token on redirect to avoid auth bounce
    $token = $request->input('api_token')
        ?: $request->query('api_token')
        ?: $request->bearerToken()
        ?: session('api_token');
    $redirectUrl = '/database?db=' . $database;
    if ($token) { $redirectUrl .= '&api_token=' . urlencode($token); }
    return redirect($redirectUrl)->with('success', 'User created successfully!');
})->middleware(AuthApiToken::class);

Route::delete('/database/user/{id}', function ($id, Request $request) {
    $adminCheck = checkAdminAccess();
    if ($adminCheck) return $adminCheck;
    
    // Use the session database
    $database = session('user_database', 'nativephp');
    
    // Switch database connection
    config(['database.default' => $database]);
    DB::purge($database);
    DB::reconnect($database);
    
    $connection = DB::connection($database);
    $beforeCount = $connection->table('users')->count();

    // Find user by ID
    $user = User::on($database)->find($id);

    if (!$user) {
        return redirect('/database?db=' . $database)->with('error', 'User not found.');
    }
    
    $userName = $user->name;

    $deleted = $connection->table('users')->where('id', $id)->delete();
    $afterCount = $connection->table('users')->count();

    \Log::info('Database manager delete user', [
        'deleted_rows' => $deleted,
        'before_count' => $beforeCount,
        'after_count' => $afterCount,
        'connection' => $database,
        'user_id' => $id,
    ]);
    
    // Preserve API token on redirect
    $token = $request->input('api_token')
        ?: $request->query('api_token')
        ?: $request->bearerToken()
        ?: session('api_token');
    $redirectUrl = '/database?db=' . $database;
    if ($token) { $redirectUrl .= '&api_token=' . urlencode($token); }
    return redirect($redirectUrl)->with('success', "User {$userName} deleted successfully!");
})->middleware(AuthApiToken::class);

// Password management routes (Admin only)
Route::post('/database/user/{id}/change-password', function ($id, Request $request) {
    $adminCheck = checkAdminAccess();
    if ($adminCheck) return $adminCheck;
    
    // Use the session database
    $database = session('user_database', 'nativephp');
    
    $request->validate([
        'new_password' => 'required|string|min:8|confirmed',
        'new_password_confirmation' => 'required|string|min:8',
    ]);

    // Switch database connection
    config(['database.default' => $database]);
    DB::purge($database);
    DB::reconnect($database);
    
    // Find user by ID
    $user = User::on($database)->find($id);
    
    if (!$user) {
        return redirect('/database?db=' . $database)->with('error', 'User not found.');
    }
    
    // Update password
    $user->password = bcrypt($request->new_password);
    $user->save();
    
    // Preserve API token on redirect
    $token = $request->input('api_token')
        ?: $request->query('api_token')
        ?: $request->bearerToken()
        ?: session('api_token');
    $redirectUrl = '/database?db=' . $database;
    if ($token) { $redirectUrl .= '&api_token=' . urlencode($token); }
    return redirect($redirectUrl)->with('success', "Password changed successfully for {$user->name}!");
})->middleware(AuthApiToken::class);

// Bulk password management
Route::post('/database/bulk-password-change', function (Request $request) {
    $adminCheck = checkAdminAccess();
    if ($adminCheck) return $adminCheck;
    
    // Use the session database
    $database = session('user_database', 'nativephp');
    
    $request->validate([
        'user_ids' => 'required|array',
        'user_ids.*' => 'integer|exists:users,id',
        'bulk_password' => 'required|string|min:8',
    ]);

    // Switch database connection
    config(['database.default' => $database]);
    DB::purge($database);
    DB::reconnect($database);
    
    $hashedPassword = bcrypt($request->bulk_password);
    $updatedCount = 0;
    
    foreach ($request->user_ids as $userId) {
        $user = User::on($database)->find($userId);
        if ($user) {
            $user->password = $hashedPassword;
            $user->save();
            $updatedCount++;
        }
    }
    
    // Preserve API token on redirect
    $token = $request->input('api_token')
        ?: $request->query('api_token')
        ?: $request->bearerToken()
        ?: session('api_token');
    $redirectUrl = '/database?db=' . $database;
    if ($token) { $redirectUrl .= '&api_token=' . urlencode($token); }
    return redirect($redirectUrl)->with('success', "Password changed for {$updatedCount} users!");
})->middleware(AuthApiToken::class);

// Client Management Routes (Protected by API token authentication)
Route::middleware(AuthApiToken::class)->group(function () {
    // Client details page
    Route::get('/client-details', [App\Http\Controllers\ClientController::class, 'index'])->name('client.details');
    
    // Print Loan Receipt PDF
    Route::get('/loans/{loan}/receipt/{payment?}', [App\Http\Controllers\ReceiptController::class, 'printLoanReceipt'])->name('loans.receipt');
    // Print Loan Contract PDF
    Route::get('/loans/{loan}/contract', [App\Http\Controllers\ReceiptController::class, 'printLoanContract'])->name('loans.contract');
    
    // Client search (must come before parameterized routes)
    Route::get('/clients/search', [App\Http\Controllers\ClientController::class, 'search'])->name('clients.search');
    
    // Client CRUD operations
    Route::post('/clients', [App\Http\Controllers\ClientController::class, 'store'])->name('clients.store');
    Route::get('/clients/{client}', [App\Http\Controllers\ClientController::class, 'show'])->name('clients.show');
    Route::put('/clients/update', [App\Http\Controllers\ClientController::class, 'update'])->name('clients.update');
    
    // Alternative POST route for NativePHP compatibility
    Route::post('/clients/update', [App\Http\Controllers\ClientController::class, 'update'])->name('clients.update.post');
    
    Route::delete('/clients/{client}', [App\Http\Controllers\ClientController::class, 'destroy'])->name('clients.destroy');
    
    // Image upload
    Route::post('/clients/{client}/upload-image', [App\Http\Controllers\ClientController::class, 'uploadImage'])->name('clients.upload-image');
    
    // Client notes
    Route::post('/clients/{client}/notes', [App\Http\Controllers\ClientController::class, 'addNote'])->name('clients.notes.add');
    Route::post('/clients/{client}/notes/{note}/status', [App\Http\Controllers\ClientController::class, 'updateNoteStatus'])->name('clients.notes.updateStatus');

    // Notepad page for client notes
    Route::get('/clients/{client}/notepad', [App\Http\Controllers\ClientController::class, 'notepad'])->name('clients.notepad');
    
    // Loan Details page (uses same client search context as ClientDetails)
    // Use ClientController::loanPage which prepares client list + loans
    Route::get('/loan-details', [App\Http\Controllers\ClientController::class, 'loanPage'])->name('loan.details');

    // Loan actions
    Route::post('/loans', [App\Http\Controllers\LoanController::class, 'store'])->name('loans.store');
    Route::put('/loans/{loan}', [App\Http\Controllers\LoanController::class, 'update'])->name('loans.update');
    Route::delete('/loans/{loan}', [App\Http\Controllers\LoanController::class, 'destroy'])->name('loans.destroy');
    Route::post('/loans/{loan}/close', [App\Http\Controllers\LoanController::class, 'close'])->name('loans.close');
    Route::post('/loans/{loan}/payments', [App\Http\Controllers\LoanController::class, 'addPayment'])->name('loans.payments.store');

    // Payment Details page (similar context to LoanDetails)
    Route::get('/payment-details', [App\Http\Controllers\ClientController::class, 'paymentPage'])->name('payment.details');

    // Reports page
    Route::get('/reports', [App\Http\Controllers\ReportsController::class, 'index'])->name('reports');
    Route::get('/reports/pdf', [App\Http\Controllers\ReportsController::class, 'pdf'])->name('reports.pdf');
});


