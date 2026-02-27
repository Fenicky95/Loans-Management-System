<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

echo "Testing Due Payments Report Generation\n";
echo "========================================\n\n";

// Simulate view_all = true
$viewAll = true;
$tz = 'America/Cayman';

// Get disbursement range
$connections = ['sqlite', 'nativephp'];
$minDate = null;
$maxDate = null;

foreach ($connections as $conn) {
    try {
        $range = DB::connection($conn)
            ->table('loans')
            ->selectRaw('MIN(disbursement_date) as min_date, MAX(disbursement_date) as max_date')
            ->first();
        
        if ($range->min_date && (!$minDate || $range->min_date < $minDate)) {
            $minDate = $range->min_date;
        }
        if ($range->max_date && (!$maxDate || $range->max_date > $maxDate)) {
            $maxDate = $range->max_date;
        }
    } catch (\Throwable $e) {
        echo "Error getting range from $conn: " . $e->getMessage() . "\n";
    }
}

if ($minDate && $maxDate) {
    $from = Carbon::parse($minDate)->format('Y-m-d');
    $to = Carbon::parse($maxDate)->format('Y-m-d');
} else {
    $from = '1900-01-01';
    $to = now()->format('Y-m-d');
}

// Extend to date for due payments
$to = now()->addYears(5)->format('Y-m-d');

echo "Date Range:\n";
echo "  From: $from\n";
echo "  To: $to\n\n";

// Build datetime bounds
try {
    $fromDT = Carbon::createFromFormat('Y-m-d', $from, $tz)->startOfDay()->toDateTimeString();
    $toDT = Carbon::createFromFormat('Y-m-d', $to, $tz)->endOfDay()->toDateTimeString();
    
    echo "DateTime Bounds:\n";
    echo "  From: $fromDT\n";
    echo "  To: $toDT\n\n";
} catch (\Throwable $e) {
    echo "Error creating datetime bounds: " . $e->getMessage() . "\n";
    exit(1);
}

// Count active loans with due dates
$totalLoans = 0;
foreach ($connections as $conn) {
    try {
        $count = DB::connection($conn)
            ->table('loans')
            ->whereNotNull('first_payment_due_on')
            ->where('weekly_payment', '>', 0)
            ->whereIn('status', ['open', 'active'])
            ->count();
        
        echo "Active loans with due dates on $conn: $count\n";
        $totalLoans += $count;
    } catch (\Throwable $e) {
        echo "Error counting loans on $conn: " . $e->getMessage() . "\n";
    }
}

echo "\nTotal active loans: $totalLoans\n";

if ($totalLoans === 0) {
    echo "\nNo active loans found with payment schedules.\n";
    exit(0);
}

echo "\nAttempting to generate due payments schedule...\n";

// Try to generate a few sample schedules
foreach ($connections as $conn) {
    try {
        $loans = DB::connection($conn)
            ->table('loans')
            ->join('clients', 'loans.client_id', '=', 'clients.id')
            ->select([
                'clients.client_id',
                'clients.first_name',
                'clients.last_name',
                'loans.contract_number',
                'loans.first_payment_due_on',
                'loans.weekly_payment',
            ])
            ->whereNotNull('loans.first_payment_due_on')
            ->where('loans.weekly_payment', '>', 0)
            ->whereIn('loans.status', ['open', 'active'])
            ->limit(2)
            ->get();
        
        foreach ($loans as $loan) {
            echo "\n  Loan: {$loan->contract_number}\n";
            echo "    Client: {$loan->first_name} {$loan->last_name}\n";
            echo "    First Due: {$loan->first_payment_due_on}\n";
            echo "    Weekly Payment: \${$loan->weekly_payment}\n";
            
            // Calculate number of weeks in range
            $start = Carbon::parse($loan->first_payment_due_on, $tz)->startOfDay();
            $rangeStart = Carbon::parse($fromDT, $tz)->startOfDay();
            $rangeEnd = Carbon::parse($toDT, $tz)->endOfDay();
            
            $due = $start->copy();
            if ($due->lt($rangeStart)) {
                $weeks = (int) floor($due->diffInDays($rangeStart) / 7);
                $due->addWeeks($weeks);
                while ($due->lt($rangeStart)) { $due->addWeek(); }
            }
            
            $dueCount = 0;
            while ($due->lte($rangeEnd) && $dueCount < 10) {
                $dueCount++;
                $due->addWeek();
            }
            
            echo "    Due payments in range: ~$dueCount (showing first 10 of potentially hundreds)\n";
        }
    } catch (\Throwable $e) {
        echo "Error processing $conn: " . $e->getMessage() . "\n";
    }
}

echo "\nIf this shows a large number of due payments, the PDF generation might be timing out.\n";
