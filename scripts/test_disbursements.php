<?php

// Usage: php test_disbursements.php [from] [to]
// Dates must be YYYY-MM-DD. If omitted, defaults to today.

require_once __DIR__ . '/../vendor/autoload.php';

// Bootstrap Laravel app to use DB facade
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$argv = $_SERVER['argv'];
$from = $argv[1] ?? date('Y-m-d');
$to = $argv[2] ?? $from;
$tz = 'America/Cayman';

$fromDT = (new \Carbon\Carbon($from, $tz))->startOfDay()->toDateTimeString();
$toDT = (new \Carbon\Carbon($to, $tz))->endOfDay()->toDateTimeString();

$connections = ['sqlite', 'nativephp'];

foreach ($connections as $conn) {
    echo "\nConnection: {$conn}\n";
    echo str_repeat('=', 40) . "\n";

    try {
        // Count by date() on disbursement_date
        $dateCount = DB::connection($conn)
            ->table('loans')
            ->whereBetween(DB::raw('date(disbursement_date)'), [$from, $to])
            ->count();

        // Count by datetime bounds
        $dtCount = DB::connection($conn)
            ->table('loans')
            ->whereBetween('disbursement_date', [$fromDT, $toDT])
            ->count();

        echo "Count (date(disbursement_date) BETWEEN {$from} AND {$to}): {$dateCount}\n";
        echo "Count (disbursement_date BETWEEN {$fromDT} AND {$toDT}): {$dtCount}\n";

        // Combined unique rows (by id) matching either condition
        $rows = DB::connection($conn)
            ->table('loans')
            ->leftJoin('clients', 'loans.client_id', '=', 'clients.id')
            ->select([
                'loans.id', 'loans.contract_number', 'loans.principal_amount', 'loans.disbursement_date',
                'clients.client_id as client_code', 'clients.first_name', 'clients.last_name'
            ])
            ->where(function ($q) use ($from, $to, $fromDT, $toDT) {
                $q->whereBetween(DB::raw('date(loans.disbursement_date)'), [$from, $to])
                  ->orWhereBetween('loans.disbursement_date', [$fromDT, $toDT]);
            })
            ->orderBy('loans.disbursement_date')
            ->limit(20)
            ->get();

        $total = DB::connection($conn)
            ->table('loans')
            ->where(function ($q) use ($from, $to, $fromDT, $toDT) {
                $q->whereBetween(DB::raw('date(loans.disbursement_date)'), [$from, $to])
                  ->orWhereBetween('loans.disbursement_date', [$fromDT, $toDT]);
            })
            ->count();

        echo "Combined matched rows (unique) count: {$total}\n";

        if ($rows->isEmpty()) {
            echo "No sample rows to show.\n";
        } else {
            echo "Sample rows (up to 20):\n";
            foreach ($rows as $r) {
                $name = trim((($r->first_name ?? '') . ' ' . ($r->last_name ?? '')));
                echo "- id={$r->id} contract={$r->contract_number} client={$r->client_code} name='{$name}' amount={$r->principal_amount} disbursement_date={$r->disbursement_date}\n";
            }
        }

    } catch (Throwable $e) {
        echo "Error on connection {$conn}: " . $e->getMessage() . "\n";
    }
}

echo "\nDone.\n";
