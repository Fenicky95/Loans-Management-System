<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\Client;
use Illuminate\Support\Arr;

class ImageUploadController extends Controller
{
    /**
     * Get the appropriate database connection
     */
    private function getDatabaseConnection()
    {
        // Force NativePHP database when in NativePHP context
        if ($this->isNativePHPContext()) {
            $database = 'nativephp';
            session(['user_database' => $database]);
            
            \Log::info('ImageUploadController: Forced NativePHP database connection', [
                'context' => 'NativePHP detected',
                'database' => $database
            ]);
            
            return $database;
        }
        
        // Check session first for web context
        $database = session('user_database', 'sqlite');
        
        \Log::info('ImageUploadController: Using database connection', [
            'database' => $database,
            'context' => 'Web'
        ]);
        
        return $database;
    }

    /**
     * Check if running in NativePHP context
     */
    private function isNativePHPContext()
    {
        return function_exists('Native\\Desktop\\app') || 
               env('APP_ENV') === 'nativephp' || 
               php_sapi_name() === 'cli' ||
               request()->server('HTTP_USER_AGENT') === 'NativePHP';
    }

    /**
     * Find client across available database connections.
     * Returns an array with the client instance (or null) and the connection name used.
     */
    private function findClientAcrossConnections(string $clientId, string $primaryConnection): array
    {
        $connections = [$primaryConnection];

        if (!in_array('nativephp', $connections, true)) {
            $connections[] = 'nativephp';
        }

        if (!in_array('sqlite', $connections, true)) {
            $connections[] = 'sqlite';
        }

        foreach ($connections as $connection) {
            try {
                $client = Client::on($connection)->where('client_id', $clientId)->first();
                if ($client) {
                    Log::info('ImageUploadController: Client found on connection', [
                        'client_id' => $clientId,
                        'connection' => $connection,
                    ]);
                    return [$client, $connection, $connections];
                }
            } catch (\Throwable $queryError) {
                Log::error('ImageUploadController: Client lookup failed on connection', [
                    'client_id' => $clientId,
                    'connection' => $connection,
                    'error' => $queryError->getMessage(),
                ]);
            }
        }

        return [null, null, $connections];
    }

    public function store(Request $request)
    {
        // Also write to a simple debug file for NativePHP
        $debugFile = storage_path('logs/upload_debug.txt');
        $debugInfo = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => $request->method(),
            'has_file' => $request->hasFile('image'),
            'client_id' => $request->input('client_id'),
            'storage_root_path' => Storage::disk('public')->path(''),
            'storage_url_base' => Storage::disk('public')->url(''),
            'php_sapi' => php_sapi_name(),
            'storage_path_function' => storage_path(),
            'base_path_function' => base_path(),
        ];
        file_put_contents($debugFile, "=== UPLOAD START ===\n" . json_encode($debugInfo, JSON_PRETTY_PRINT) . "\n", FILE_APPEND | LOCK_EX);

        Log::info('ImageUploadController: Starting file upload process', $debugInfo);

        try {
            // 1. Basic validation first (simpler for NativePHP)
            $request->validate([
                'image' => 'required|file|mimes:jpeg,png,jpg,gif|max:102400', // 100MB Max
                'client_id' => 'required|string'
            ]);

            Log::info('ImageUploadController: Basic validation passed');

            // 2. Get the correct database connection for client lookup
            $database = $this->getDatabaseConnection();
            $clientId = $request->input('client_id');

            [$client, $activeConnection, $connectionsTried] = $this->findClientAcrossConnections($clientId, $database);

            if (!$client) {
                Log::warning('ImageUploadController: Client not found after checking connections', [
                    'client_id' => $clientId,
                    'attempted_connections' => $connectionsTried,
                    'context' => $this->isNativePHPContext() ? 'NativePHP' : 'Web'
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Client not found: ' . $clientId,
                ], 404);
            }

            // Ensure database connection aligns with where the client was found
            $database = $activeConnection ?? $database;

            try {
                config(['database.default' => $database]);
                DB::purge($database);
                DB::reconnect($database);
            } catch (\Throwable $connectionError) {
                Log::error('ImageUploadController: Failed to set active database connection', [
                    'database' => $database,
                    'error' => $connectionError->getMessage(),
                ]);
            }

            Log::info('ImageUploadController: Client lookup successful', [
                'client_id' => $clientId,
                'database' => $database,
                'context' => $this->isNativePHPContext() ? 'NativePHP' : 'Web'
            ]);

            // 3. File Storage
            if ($request->hasFile('image')) {
                $file = $request->file('image');

                Log::info('ImageUploadController: Processing file', [
                    'original_name' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                    'client_id' => $clientId,
                    'temp_path' => $file->getPathname()
                ]);

                // Use dedicated NativePHP disk for better compatibility
                $disk = 'native_public';
                $clientFolder = 'client-images/' . $clientId;
                
                // Generate unique filename
                $extension = $file->getClientOriginalExtension();
                $filename = 'image_' . time() . '_' . uniqid() . '.' . $extension;
                
                // Use dedicated NativePHP Storage disk
                $storagePath = null;
                $storageSuccess = false;
                
                try {
                    file_put_contents($debugFile, "=== ATTEMPTING STORAGE WITH NATIVE DISK ===\n", FILE_APPEND | LOCK_EX);
                    file_put_contents($debugFile, "Disk: $disk\n", FILE_APPEND | LOCK_EX);
                    file_put_contents($debugFile, "Client folder: $clientFolder\n", FILE_APPEND | LOCK_EX);
                    file_put_contents($debugFile, "Filename: $filename\n", FILE_APPEND | LOCK_EX);
                    
                    $storagePath = $file->storeAs($clientFolder, $filename, $disk);
                    $storageSuccess = true;
                    
                    file_put_contents($debugFile, "Storage SUCCESS: $storagePath\n", FILE_APPEND | LOCK_EX);
                    
                Log::info('ImageUploadController: NativePHP Storage successful', [
                    'disk' => $disk,
                    'storage_path' => $storagePath,
                    'full_path' => Storage::disk($disk)->path($storagePath),
                    'disk_root' => Storage::disk($disk)->path(''),
                ]);
                
                // CRITICAL: Log absolute paths for NativePHP debugging
                $absolutePath = Storage::disk($disk)->path($storagePath);
                $webUrl = Storage::disk($disk)->url($storagePath);
                
                Log::info('=== IMAGE UPLOAD SUCCESS - ABSOLUTE PATHS ===');
                Log::info('  Storage Path: ' . $storagePath);
                Log::info('  Absolute Path: ' . $absolutePath);
                Log::info('  File Exists: ' . (file_exists($absolutePath) ? 'YES' : 'NO'));
                Log::info('  File Size: ' . (file_exists($absolutePath) ? filesize($absolutePath) . ' bytes' : 'N/A'));
                Log::info('  Web URL: ' . $webUrl);
                Log::info('  Is NativePHP: ' . (php_sapi_name() === 'cli' ? 'YES' : 'NO'));
                Log::info('  PHP SAPI: ' . php_sapi_name());
                
                // Also log to simple debug file for easy access
                $criticalDebug = [
                    'timestamp' => date('Y-m-d H:i:s'),
                    'storage_path' => $storagePath,
                    'absolute_path' => $absolutePath,
                    'file_exists' => file_exists($absolutePath),
                    'file_size' => file_exists($absolutePath) ? filesize($absolutePath) : 0,
                    'web_url' => $webUrl,
                    'is_nativephp' => php_sapi_name() === 'cli',
                    'php_sapi' => php_sapi_name(),
                ];
                file_put_contents($debugFile, "=== CRITICAL PATHS DEBUG ===\n" . json_encode($criticalDebug, JSON_PRETTY_PRINT) . "\n", FILE_APPEND | LOCK_EX);                } catch (\Exception $storeError) {
                    file_put_contents($debugFile, "Storage FAILED: " . $storeError->getMessage() . "\n", FILE_APPEND | LOCK_EX);
                    Log::error('ImageUploadController: NativePHP Storage failed', [
                        'error' => $storeError->getMessage()
                    ]);
                    $storageSuccess = false;
                }
                
                if (!$storageSuccess) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to store file using NativePHP Storage.',
                    ], 500);
                }

                // Update the client record with the image path using correct database
                try {
                    // Ensure we're using the correct database connection for the client model
                    $client->setConnection($database);
                    $client->image_path = $storagePath;
                    $client->save();
                    
                    Log::info('ImageUploadController: Client updated with image path', [
                        'client_id' => $clientId,
                        'image_path' => $storagePath,
                        'database' => $database
                    ]);
                } catch (\Exception $dbUpdateError) {
                    Log::error('ImageUploadController: Failed to update client record', [
                        'error' => $dbUpdateError->getMessage(),
                        'client_id' => $clientId,
                        'database' => $database
                    ]);
                }

                // Verify file exists using the native disk
                $fileExists = Storage::disk($disk)->exists($storagePath);
                $fullPath = Storage::disk($disk)->path($storagePath);
                
                // Generate multiple URL formats for maximum NativePHP compatibility
                $storageUrl = Storage::disk($disk)->url($storagePath);
                
                // Ensure it's a relative path for NativePHP (remove domain if present)
                if (str_contains($storageUrl, 'http')) {
                    $storageUrl = parse_url($storageUrl, PHP_URL_PATH);
                }
                
                // Create a direct serving URL as fallback (bypasses storage symlink)
                $directUrl = route('serve.image', ['path' => base64_encode($storagePath)]);
                
                // Generate Base64 data URL for complete bypass of NativePHP routing issues
                $dataUrl = null;
                try {
                    $fileContents = Storage::disk($disk)->get($storagePath);
                    $base64 = base64_encode($fileContents);
                    $mimeType = $file->getClientMimeType();
                    $dataUrl = 'data:' . $mimeType . ';base64,' . $base64;
                    
                    Log::info('Base64 data URL generated successfully', [
                        'mime_type' => $mimeType,
                        'base64_length' => strlen($base64),
                        'data_url_length' => strlen($dataUrl)
                    ]);
                } catch (\Exception $base64Error) {
                    Log::error('Failed to generate Base64 data URL', [
                        'error' => $base64Error->getMessage()
                    ]);
                }
                
                // Also write debug info to simple file
                $uploadDebug = [
                    'disk_used' => $disk,
                    'storage_path' => $storagePath,
                    'full_path' => $fullPath,
                    'file_exists' => $fileExists,
                    'raw_storage_url' => Storage::disk($disk)->url($storagePath),
                    'final_storage_url' => $storageUrl, // /storage/native/...
                    'direct_serving_url' => $directUrl, // /serve-image/...
                    'url_is_relative' => !str_contains($storageUrl, 'http'),
                    'disk_root' => Storage::disk($disk)->path('')
                ];
                file_put_contents($debugFile, "=== UPLOAD SUCCESS WITH NATIVE DISK ===\n" . json_encode($uploadDebug, JSON_PRETTY_PRINT) . "\n", FILE_APPEND | LOCK_EX);

                Log::info('ImageUploadController: File verification with native disk', $uploadDebug);

                return response()->json([
                    'success' => true,
                    'message' => 'Image uploaded successfully with NativePHP disk.',
                    'path' => $storagePath,
                    'url' => $storageUrl, // NativePHP native disk URL
                    'direct_url' => $directUrl, // Direct serving fallback
                    'data_url' => $dataUrl, // Base64 data URL (nuclear option)
                    'file_exists' => $fileExists,
                    'new_csrf_token' => csrf_token(), // ⭐️ Return fresh CSRF token
                    'debug' => [
                        'disk' => $disk,
                        'storage_root' => Storage::disk($disk)->path(''),
                        'full_path' => $fullPath,
                        'is_nativephp' => php_sapi_name() === 'cli' || function_exists('Native\\Desktop\\app'),
                        'client_id' => $clientId,
                        'filename' => $filename,
                        'url_formats' => 'native_disk_direct_and_base64',
                        'has_data_url' => !is_null($dataUrl)
                    ]
                ], 201);
            }

            Log::warning('ImageUploadController: No image file found in request');
            
            return response()->json([
                'success' => false,
                'message' => 'No image file found in the request.',
            ], 400);

    } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('ImageUploadController: Validation failed', [
                'errors' => $e->errors(),
                'has_file' => $request->hasFile('image'),
                'client_id' => $request->input('client_id')
            ]);

            // Use Arr::flatten to avoid removed helper array_flatten()
            $flatErrors = Arr::flatten($e->errors());
            return response()->json([
                'success' => false,
                'message' => 'Validation failed: ' . implode(', ', $flatErrors),
                'errors' => $e->errors()
            ], 422);
            
        } catch (\Exception $e) {
            Log::error('ImageUploadController: Upload failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Upload failed: ' . $e->getMessage(),
            ], 500);
        }
    }
}
