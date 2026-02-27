<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "====================================\n";
echo "Testing Interest Collected Report\n";
echo "====================================\n\n";

$connections = ['sqlite', 'nativephp'];
$from = '2025-01-01';
$to = date('Y-m-d');

echo "Date range: $from to $to\n\n";

foreach ($connections as $conn) {
    echo "--- Database: $conn ---\n";
    
    try {
        // Check if tables exist
        $paymentsExist = Schema::connection($conn)->hasTable('payments');
        $loansExist = Schema::connection($conn)->hasTable('loans');
        
        echo "Payments table exists: " . ($paymentsExist ? 'YES' : 'NO') . "\n";
        echo "Loans table exists: " . ($loansExist ? 'YES' : 'NO') . "\n";
        
        if (!$paymentsExist || !$loansExist) {
            echo "Skipping $conn - tables missing\n\n";
            continue;
        }
        
        // Only report on closed loans and their payments
        
        // Get all closed loans
        $closedLoans = DB::connection($conn)
            ->table('loans')
            ->where('status', 'closed')
            ->select(['id', 'contract_number', 'principal_amount', 'interest_rate', 'status'])
            ->get();

        echo "Closed loans: " . $closedLoans->count() . "\n";

        if ($closedLoans->count() > 0) {
            echo "\nClosed Loans Interest Report:\n";
            foreach ($closedLoans as $loan) {
                $paymentCount = DB::connection($conn)
                    ->table('payments')
                    ->where('loan_id', $loan->id)
                    ->count();
                $rangePaymentCount = DB::connection($conn)
                    ->table('payments')
                    ->where('loan_id', $loan->id)
                    ->whereBetween('paid_on', [$from, $to])
                    ->count();
                $totalPaid = DB::connection($conn)
                    ->table('payments')
                    ->where('loan_id', $loan->id)
                    ->sum('amount');

                $interest = (float)$loan->principal_amount * ((float)$loan->interest_rate / 100.0);

                echo "  Contract: {$loan->contract_number}\n";
                echo "    Principal: \${$loan->principal_amount}\n";
                echo "    Interest Rate: {$loan->interest_rate}%\n";
                echo "    Calculated Interest: \$" . number_format($interest, 2) . "\n";
                echo "    Status: {$loan->status}\n";
                echo "    Total Payments (all): $paymentCount\n";
                echo "    Payments in range: $rangePaymentCount\n";
                echo "    Total Amount Paid: \$" . number_format($totalPaid, 2) . "\n";
                echo "\n";
            }
        }
        
        echo "\n";
        
    } catch (\Throwable $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
        echo $e->getTraceAsString() . "\n";
    }
}

echo "====================================\n";
echo "Test Complete\n";
echo "====================================\n";
