<?php
// Diagnostic stub: script disabled — removed during cleanup.
echo "run_report_fetch.php: disabled\n"; return 0;
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Http\Controllers\ReportsController;
use Illuminate\Http\Request;
use Carbon\Carbon;

$rc = new ReportsController();
$request = Request::create('/reports/pdf', 'GET', [
    'report' => 'disbursements',
    'from' => '2025-11-19',
    'to' => '2025-11-19',
]);

// Call pdf() but we only want the data, so replicate the internal logic partly
$response = $rc->pdf($request);
// pdf() streams the PDF or HTML; instead, run fetch directly to inspect
$from = '2025-11-19';
$to = '2025-11-19';
$tz = 'America/Cayman';
$fromDT = Carbon::createFromFormat('Y-m-d', $from, $tz)->startOfDay()->toDateTimeString();
$toDT = Carbon::createFromFormat('Y-m-d', $to, $tz)->endOfDay()->toDateTimeString();

// fetchDisbursements is private; use reflection to invoke it for diagnostics
$ref = new ReflectionClass($rc);
$method = $ref->getMethod('fetchDisbursements');
$method->setAccessible(true);
$data = $method->invoke($rc, ['sqlite','nativephp'], $from, $to, $fromDT, $toDT);

echo "Disbursements fetch summary:\n";
echo "Rows count: " . count($data['rows']) . "\n";
if (!empty($data['rows'])) {
    foreach (array_slice($data['rows']->toArray(), 0, 10) as $r) {
        echo "- ";
        echo $r['contract_number'] . " \t " . $r['date'] . " \t " . $r['client_name'] . "\n";
    }
}

return 0;
