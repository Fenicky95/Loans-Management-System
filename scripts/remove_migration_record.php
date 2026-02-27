<?php

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

$migrationNameToDelete = '2025_10_30_181618_add_api_token_to_users_table';

try {
    $dbConnection = 'nativephp';
    echo "Connecting to '{$dbConnection}' database...\n";
    Config::set('database.default', $dbConnection);

    $deletedRows = DB::table('migrations')->where('migration', $migrationNameToDelete)->delete();

    if ($deletedRows > 0) {
        echo "Successfully deleted migration record: {$migrationNameToDelete} from '{$dbConnection}' database.\n";
    } else {
        echo "Migration record not found in '{$dbConnection}' database. It might have been deleted already.\n";
    }

} catch (\Exception $e) {
    echo "An error occurred: " . $e->getMessage() . "\n";
}
