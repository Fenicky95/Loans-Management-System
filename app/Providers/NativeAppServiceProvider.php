<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Native\Desktop\Contracts\ProvidesPhpIni;
use Native\Desktop\Facades\App as NativeApp;
use Native\Desktop\Facades\Window;
use Phar;

class NativeAppServiceProvider implements ProvidesPhpIni
{
    /**
     * Executed once the native application has been booted.
     * Use this method to open windows, register global shortcuts, etc.
     */
    public function boot(): void
    {
        $this->seedNativeDatabaseIfNeeded();

        Window::open()
            ->route('startup')
            ->showDevTools(false) // Hide dev tools in packaged builds
            ->title('Loans Management System')
            ->width(1200)
            ->height(800);
    }

    /**
     * Return an array of php.ini directives to be set.
     */
    public function phpIni(): array
    {
        return [
        ];
    }

    /**
     * Automatically seed the NativePHP database the first time the packaged app runs.
     */
    private function seedNativeDatabaseIfNeeded(): void
    {
        if (! $this->isNativeRuntime()) {
            Log::info('Native auto-seed skipped: non-native runtime detected.');
            return;
        }

        $originalConnection = config('database.default');
        $targetConnection = $originalConnection ?: 'sqlite';

    $runtimeDirectory = app()->storagePath('database');
    $runtimePath = app()->storagePath('database/database.sqlite');

        if (! is_dir($runtimeDirectory)) {
            mkdir($runtimeDirectory, 0755, true);
        }

        if (! file_exists($runtimePath)) {
            $templateCandidates = [
                base_path('database/nativephp.sqlite'),
                base_path('database/database.sqlite'),
            ];

            foreach ($templateCandidates as $candidate) {
                if ($candidate && file_exists($candidate)) {
                    copy($candidate, $runtimePath);
                    break;
                }
            }

            if (! file_exists($runtimePath)) {
                touch($runtimePath);
            }
        }

        config([
            'database.connections.sqlite.database' => $runtimePath,
            'database.connections.nativephp.database' => $runtimePath,
        ]);

        // Reset cached connections so both aliases share the runtime database.
        DB::purge('sqlite');
        DB::purge('nativephp');

        Log::info('Native runtime database path resolved', [
            'path' => $runtimePath,
        ]);

        try {
            config(['database.default' => $targetConnection]);
            DB::setDefaultConnection($targetConnection);
            DB::purge($targetConnection);
            DB::reconnect($targetConnection);

            // Ensure database file exists by touching the connection.
            DB::connection($targetConnection)->getPdo();

            // Always run migrations; the command is idempotent and ensures tables exist.
            Artisan::call('migrate', [
                '--force' => true,
                '--database' => $targetConnection,
            ]);

            if (! Schema::connection($targetConnection)->hasTable('users')) {
                Log::warning('Native auto-seed skipped: users table missing after migrate command.');
                return;
            }

            $userCount = DB::connection($targetConnection)->table('users')->count();

            if ($userCount > 0) {
                return;
            }

            Log::info('Native auto-seed triggered: users table empty.');

            Artisan::call('db:seed', [
                '--force' => true,
                '--database' => $targetConnection,
            ]);

            $postSeedCount = DB::connection($targetConnection)->table('users')->count();

            if ($postSeedCount === 0) {
                Log::warning('Native auto-seed resulted in empty users table; inserting fallback admin user.');

                $password = bcrypt(env('ADMIN_DEFAULT_PASSWORD', 'password123'));

                DB::connection($targetConnection)->table('users')->insert([
                    'name' => 'Administrator',
                    'email' => 'felicia@admin.com',
                    'password' => $password,
                    'email_verified_at' => now(),
                    'remember_token' => null,
                    'api_token' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                Log::info('Native auto-seed fallback admin inserted.');
            } else {
                Log::info('Native auto-seed completed successfully.', [
                    'users_after_seed' => $postSeedCount,
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('Native auto-seed failed', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        } finally {
            $restoreConnection = $originalConnection ?: 'sqlite';

            config(['database.default' => $restoreConnection]);
            DB::setDefaultConnection($restoreConnection);

            if ($restoreConnection !== $targetConnection) {
                DB::purge($targetConnection);
            }

            DB::purge($restoreConnection);
            DB::reconnect($restoreConnection);
        }
    }

    /**
     * Determine if the application is running within the NativePHP desktop runtime.
     */
    private function isNativeRuntime(): bool
    {
        if (function_exists('Native\\Desktop\\app')) {
            return true;
        }

        if (Phar::running() !== '') {
            return true;
        }

        if (App::runningInConsole() && env('NATIVEPHP_BUILDING')) {
            return true;
        }

        try {
            if (NativeApp::isRunningBundled()) {
                return true;
            }
        } catch (\Throwable $e) {
            Log::info('Native runtime detection via facade failed', [
                'message' => $e->getMessage(),
            ]);
        }

        try {
            $request = App::make(Request::class);

            if (str_starts_with($request->path(), '_native/')) {
                return true;
            }
        } catch (\Throwable $e) {
            Log::info('Native runtime detection via request failed', [
                'message' => $e->getMessage(),
            ]);
        }

        return App::environment('nativephp');
    }
}
