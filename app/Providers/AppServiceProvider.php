<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Ensure the Dompdf font cache directory exists before any PDF generation.
        $fontCachePath = storage_path('fonts');
        if (!is_dir($fontCachePath)) {
            try {
                mkdir($fontCachePath, 0755, true);
                logger()->info('Created Dompdf font cache directory', ['path' => $fontCachePath]);
            } catch (\Throwable $e) {
                // If the directory still cannot be created, surface a warning for troubleshooting.
                logger()->warning('Unable to create Dompdf font cache directory.', [
                    'path' => $fontCachePath,
                    'message' => $e->getMessage(),
                ]);
            }
        }
        
        // Ensure the logo directory exists in public/images
        $logoDir = public_path('images');
        if (!is_dir($logoDir)) {
            try {
                mkdir($logoDir, 0755, true);
                logger()->info('Created logo directory', ['path' => $logoDir]);
            } catch (\Throwable $e) {
                logger()->warning('Unable to create logo directory.', [
                    'path' => $logoDir,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        // Optimize SQLite concurrency for desktop (NativePHP) by enabling WAL mode
        // and setting a reasonable busy timeout. Apply to both 'sqlite' and 'nativephp' connections
        // when available. Fail silently if connection is not configured yet.
        foreach (['sqlite', 'nativephp'] as $conn) {
            try {
                if (config("database.connections.$conn.driver") === 'sqlite') {
                    // Use statements to set PRAGMAs for this connection
                    DB::connection($conn)->statement('PRAGMA journal_mode=WAL');
                    DB::connection($conn)->statement('PRAGMA synchronous=NORMAL');
                    DB::connection($conn)->statement('PRAGMA busy_timeout=5000');
                }
            } catch (\Throwable $e) {
                // Ignore initialization failures (e.g., during install or missing DB file)
            }
        }
    }
}
