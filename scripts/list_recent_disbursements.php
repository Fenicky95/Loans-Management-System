<?php

// Usage: php list_recent_disbursements.php
// Prints recent loans with non-null disbursement_date for sqlite and nativephp

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$connections = ['sqlite', 'nativephp'];
foreach ($connections as $conn) {
    echo "\nConnection: {$conn}\n";
    echo str_repeat('=', 40) . "\n";
    try {
        $rows = DB::connection($conn)
            ->table('loans')
            ->leftJoin('clients', 'loans.client_id', '=', 'clients.id')
            ->select(['loans.id','loans.contract_number','loans.disbursement_date','loans.created_at','clients.client_id as client_code','clients.first_name','clients.last_name'])
            ->whereNotNull('disbursement_date')
            ->orderBy('disbursement_date','desc')
            ->limit(50)
            ->get();

        if ($rows->isEmpty()) {
            echo "No loans with disbursement_date found on connection {$conn}.\n";
            continue;
        }

        foreach ($rows as $r) {
            $name = trim((($r->first_name ?? '') . ' ' . ($r->last_name ?? '')));
            echo "id={$r->id} contract={$r->contract_number} client={$r->client_code} name='{$name}' disbursement_date={$r->disbursement_date} created_at={$r->created_at}\n";
        }

    } catch (Throwable $e) {
        echo "Error on connection {$conn}: " . $e->getMessage() . "\n";
    }
}

echo "\nDone.\n";
