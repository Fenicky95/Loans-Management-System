<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Client;
use App\Models\Loan;
use App\Models\Payment;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Schema;

class ReportsController extends Controller
{
    /**
     * Determine active database connection, mirroring other controllers.
     */
    private function getDatabaseConnection(): string
    {
        if ($this->isNativePHPContext()) {
            $database = 'nativephp';
            session(['user_database' => $database]);
            Log::info('ReportsController: Forced NativePHP database', ['database' => $database]);
            return $database;
        }
        $database = session('user_database', 'sqlite');
        Log::info('ReportsController: Using database', ['database' => $database]);
        return $database;
    }

    private function isNativePHPContext(): bool
    {
        return function_exists('Native\\Desktop\\app') ||
               env('APP_ENV') === 'nativephp' ||
               php_sapi_name() === 'cli' ||
               request()->server('HTTP_USER_AGENT') === 'NativePHP';
    }

    /**
     * Show Reports landing page.
     */
    public function index(Request $request)
    {
        $database = $this->getDatabaseConnection();
        config(['database.default' => $database]);
        DB::purge($database);
        DB::reconnect($database);

        // Optional lightweight stats for future dynamic rendering
        $stats = [
            'clients' => 0,
            'open_loans' => 0,
            'closed_loans' => 0,
            'total_principal' => 0.0,
            'total_payments' => 0.0,
        ];

        try {
            $stats['clients'] = Client::on($database)->count();
            $stats['open_loans'] = Loan::on($database)->where('status', 'open')->count();
            $stats['closed_loans'] = Loan::on($database)->where('status', 'closed')->count();
            $stats['total_principal'] = (float) Loan::on($database)->sum('principal_amount');
            $stats['total_payments'] = (float) Payment::on($database)->sum('amount');
        } catch (\Throwable $e) {
            Log::warning('ReportsController: Stats computation failed', ['message' => $e->getMessage()]);
        }

        return view('reports', [
            'user' => auth()->user(),
            'stats' => $stats,
        ]);
    }

    /**
     * Generate PDF for a selected report and date range by aggregating across
     * BOTH sqlite and nativephp connections.
     */
    public function pdf(Request $request)
    {
        $report = $request->string('report')->toString();
        $viewAll = (bool) $request->boolean('view_all');
        $tz = 'America/Cayman';
        $clientCode = (string) $request->input('client_id', '');

        // Normalize dates safely (avoid Request::date signature pitfalls)
        $fromInput = $request->input('from');
        $toInput = $request->input('to');
        try {
            $from = $fromInput ? \Carbon\Carbon::parse($fromInput)->format('Y-m-d') : now()->startOfMonth()->format('Y-m-d');
        } catch (\Throwable $e) {
            $from = now()->startOfMonth()->format('Y-m-d');
        }
        try {
            $to = $toInput ? \Carbon\Carbon::parse($toInput)->format('Y-m-d') : now()->format('Y-m-d');
        } catch (\Throwable $e) {
            $to = now()->format('Y-m-d');
        }

        // Normalize when view_all is checked
        if ($viewAll) {
            // When printing "all", derive the range from the first and last disbursement across BOTH DBs
            [$minDate, $maxDate] = $this->computeDisbursementRange(['sqlite', 'nativephp']);
            if ($minDate && $maxDate) {
                $from = $minDate;
                $to = $maxDate;
            } else {
                // Fallback if no loans present
                $from = '1900-01-01';
                $to = now()->format('Y-m-d');
            }
            
            // For due payments report, extend the 'to' date far into the future
            if ($report === 'arrears-report') {
                $to = now()->addYear()->format('Y-m-d');
            }
        }

        // Build full-day datetime bounds in Cayman timezone to avoid off-by-one when DB stores datetimes
        try {
            $fromDT = \Carbon\Carbon::createFromFormat('Y-m-d', $from, $tz)->startOfDay()->toDateTimeString();
        } catch (\Throwable $e) {
            $fromDT = \Carbon\Carbon::parse($from, $tz)->startOfDay()->toDateTimeString();
        }
        try {
            $toDT = \Carbon\Carbon::createFromFormat('Y-m-d', $to, $tz)->endOfDay()->toDateTimeString();
        } catch (\Throwable $e) {
            $toDT = \Carbon\Carbon::parse($to, $tz)->endOfDay()->toDateTimeString();
        }

        // Diagnostic logging: record the computed bounds and report type for troubleshooting
        try {
            Log::info('ReportsController: computed bounds', [
                'report' => $report,
                'from' => $from,
                'to' => $to,
                'fromDT' => $fromDT,
                'toDT' => $toDT,
                'tz' => $tz,
            ]);
        } catch (\Throwable $e) { /* swallow logging errors */ }

        // Aggregate across both connections
        $connections = ['sqlite', 'nativephp'];

        switch ($report) {
            case 'disbursements':
                $data = $this->fetchDisbursements($connections, $from, $to, $fromDT, $toDT);
                $view = 'reports.pdf.disbursements';
                $filename = "disbursements_{$from}_to_{$to}.pdf";
                break;
            case 'client-summary':
                $data = $this->fetchClientSummary($connections, $from, $to, $viewAll, $fromDT, $toDT);
                $view = 'reports.pdf.client-summary';
                $filename = "clients_{$from}_to_{$to}.pdf";
                break;
            case 'arrears-report':
                $data = $this->fetchDuePayments($connections, $from, $to, $fromDT, $toDT);
                $view = 'reports.pdf.due-payments';
                $filename = "due_payments_{$from}_to_{$to}.pdf";
                break;
            case 'payments-list': // Payments made within period
                $data = $this->fetchPaymentsList($connections, $from, $to, $fromDT, $toDT);
                $view = 'reports.pdf.payments-made';
                $filename = "payments_made_{$from}_to_{$to}.pdf";
                break;
            case 'loan-status':
                $data = $this->fetchLoanStatus($connections, $from, $to, $fromDT, $toDT);
                $view = 'reports.pdf.loan-status';
                $filename = "loan_status_{$from}_to_{$to}.pdf";
                break;
            case 'client-payments': // Client-specific Contract and Payment History
                $data = $this->fetchClientPayments($connections, $from, $to, $clientCode, $fromDT, $toDT);
                $view = 'reports.pdf.client-payments';
                $safeClient = $clientCode !== '' ? $clientCode : 'unknown_client';
                $filename = "client_payments_{$safeClient}_{$from}_to_{$to}.pdf";
                break;
            case 'closed-loans': // labeled 'Interest Collected' in the UI
                $data = $this->fetchInterestCollected($connections, $from, $to, $fromDT, $toDT);
                $view = 'reports.pdf.interest-collected';
                $filename = "interest_collected_{$from}_to_{$to}.pdf";
                break;
            default:
                // Graceful fallback if a report hasn't been implemented yet
                $data = [
                    'meta' => [
                        'title' => 'Report Not Implemented',
                        'from' => $from,
                        'to' => $to,
                        'generated_at' => now()->toDateTimeString(),
                    ],
                    'rows' => [],
                    'message' => 'This report type has not been implemented yet.',
                ];
                $view = 'reports.pdf.not-implemented';
                $filename = "report_not_implemented_{$from}_to_{$to}.pdf";
                break;
        }

        $payload = array_merge($data, [
            'meta' => array_merge($data['meta'] ?? [], [
                'from' => $from,
                'to' => $to,
                'report' => $report,
                'generated_at' => now($tz)->format('F d, Y h:i A'),
                'client_id' => $clientCode,
            ]),
        ]);

        // Render to PDF using barryvdh/laravel-dompdf if available; else fallback wrapper
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($view, $payload)->setPaper('a4', 'portrait');
            return $pdf->stream($filename);
        }
        $wrapper = app('dompdf.wrapper');
        $html = View::make($view, $payload)->render();
        $wrapper->loadHTML($html);
        return $wrapper->stream($filename);
    }

    /**
     * Client-specific Contract and Payment History including all recorded payments.
     * Groups payments by contract and summarizes totals per contract.
     */
    private function fetchClientPayments(array $connections, string $from, string $to, string $clientCode, ?string $fromDT = null, ?string $toDT = null): array
    {
        $rows = collect();
        $clientInfo = [
            'client_code' => $clientCode,
            'client_name' => '',
            'contact' => '',
        ];

        if ($clientCode === '') {
            return [
                'meta' => ['title' => 'Contract and Payment History'],
                'client' => $clientInfo,
                'groups' => collect(),
                'totals' => ['payment' => 0.0, 'penalty' => 0.0, 'collected' => 0.0],
            ];
        }

        foreach ($connections as $conn) {
            try {
                // Get client record (first match wins for name/contact)
                if ($clientInfo['client_name'] === '') {
                    $c = DB::connection($conn)->table('clients')->where('client_id', $clientCode)->first();
                    if ($c) {
                        $parts = [];
                        if (($c->title ?? null)) { $parts[] = trim((string) $c->title); }
                        if (($c->first_name ?? null)) { $parts[] = trim((string) $c->first_name); }
                        if (($c->middle_name ?? null)) { $parts[] = trim((string) $c->middle_name); }
                        if (($c->last_name ?? null)) { $parts[] = trim((string) $c->last_name); }
                        $fullName = trim(implode(' ', array_filter($parts, fn($p) => $p !== '' && $p !== null)));
                        if ($fullName === '' && ($c->display_name ?? null)) {
                            $fullName = trim((string) $c->display_name);
                        } elseif ($fullName === '') {
                            $fullName = trim(implode(' ', array_filter([
                                $c->first_name ?? null,
                                $c->last_name ?? null,
                            ], fn($p) => $p !== '' && $p !== null)));
                        }

                        // One preferred contact
                        $contact = '';
                        foreach (['phone_1', 'phone_2', 'work_telephone'] as $ph) {
                            $val = isset($c->{$ph}) ? trim((string) $c->{$ph}) : '';
                            if ($val !== '') { $contact = $val; break; }
                        }

                        $clientInfo['client_name'] = $fullName;
                        $clientInfo['contact'] = $contact;
                    }
                }

                // Detect optional penalty column on this connection
                $schema = Schema::connection($conn);
                $penaltyCol = null;
                foreach (['penalty_amount', 'penalty', 'penalty_paid'] as $cname) {
                    try { if ($schema->hasColumn('payments', $cname)) { $penaltyCol = $cname; break; } } catch (\Throwable $e) { /* ignore */ }
                }

                // Pull all payments for this client
                $select = [
                    'payments.loan_id',
                    'payments.amount as payment_amount',
                    'payments.paid_on as payment_date',
                    'loans.contract_number',
                    'loans.status as loan_status',
                ];
                if ($penaltyCol) { $select[] = DB::raw("payments.$penaltyCol as per_payment_penalty"); }

                $payments = DB::connection($conn)
                    ->table('payments')
                    ->join('loans', 'payments.loan_id', '=', 'loans.id')
                    ->join('clients', 'loans.client_id', '=', 'clients.id')
                    ->select($select)
                    ->where('clients.client_id', $clientCode)
                    ->orderBy('loans.contract_number')
                    ->orderBy('payments.paid_on')
                    ->orderBy('payments.id')
                    ->get();

                foreach ($payments as $p) {
                    $penalty = isset($p->per_payment_penalty) ? (float) $p->per_payment_penalty : 0.0;
                    $amount = (float) $p->payment_amount;
                    $rows->push([
                        'contract_number' => (string) $p->contract_number,
                        'loan_status' => strtoupper((string) ($p->loan_status ?? '')),
                        'payment_date' => (string) $p->payment_date,
                        'payment' => $amount,
                        'penalty' => $penalty,
                        'collected' => (float) ($amount + $penalty),
                        'source' => $conn,
                    ]);
                }
            } catch (\Throwable $e) {
                // continue other connections
            }
        }

        // Group by contract
        $groups = $rows->groupBy('contract_number')->sortKeys()->map(function ($items, $contract) {
            $status = strtoupper((string) (optional($items->first())['loan_status'] ?? ''));
            $totalPayment = (float) $items->sum('payment');
            $totalPenalty = (float) $items->sum('penalty');
            $totalCollected = (float) $items->sum('collected');
            $rows = $items->sortBy('payment_date')->values();
            return [
                'contract_number' => $contract,
                'loan_status' => $status,
                'rows' => $rows,
                'totals' => [
                    'payment' => $totalPayment,
                    'penalty' => $totalPenalty,
                    'collected' => $totalCollected,
                ],
            ];
        })->values();

        $grand = [
            'payment' => (float) $rows->sum('payment'),
            'penalty' => (float) $rows->sum('penalty'),
            'collected' => (float) $rows->sum('collected'),
        ];

        return [
            'meta' => ['title' => 'Contract and Payment History'],
            'client' => $clientInfo,
            'groups' => $groups,
            'totals' => $grand,
        ];
    }

    /**
     * Fetch payments due between $from and $to (inclusive).
     * Strategy: For each loan, find the most recent payment's payment_due_on date.
     * If that date falls within the report range, include it.
     * This allows user to manually set when the next payment is expected after each payment.
     */
    private function fetchDuePayments(array $connections, string $from, string $to, ?string $fromDT = null, ?string $toDT = null): array
    {
        $tz = 'America/Cayman';
        $rows = collect();

        foreach ($connections as $conn) {
            try {
                // Check if payment_due_on column exists
                $schema = Schema::connection($conn);
                $hasPaymentDueOn = false;
                try {
                    $hasPaymentDueOn = $schema->hasColumn('payments', 'payment_due_on');
                } catch (\Throwable $e) {
                    // Column doesn't exist
                }

                // Check if next_payment_due column exists in loans
                $hasNextPaymentDue = false;
                try {
                    $hasNextPaymentDue = $schema->hasColumn('loans', 'next_payment_due');
                } catch (\Throwable $e) {
                    // Column doesn't exist
                }

                // Get all open loans with their most recent payment
                $selectFields = [
                    'clients.*',
                    'loans.id as loan_id',
                    'loans.contract_number',
                    'loans.weekly_payment',
                    'loans.status',
                    'loans.first_payment_due_on',
                    'loans.balance_amount',
                ];
                if ($hasNextPaymentDue) {
                    $selectFields[] = 'loans.next_payment_due';
                }

                $loans = DB::connection($conn)
                    ->table('loans')
                    ->join('clients', 'loans.client_id', '=', 'clients.id')
                    ->select($selectFields)
                    ->where('loans.weekly_payment', '>', 0)
                    ->whereIn('loans.status', ['open', 'active'])
                    ->get();

                foreach ($loans as $r) {
                    // Get the most recent payment for this loan
                    $latestPayment = DB::connection($conn)
                        ->table('payments')
                        ->where('loan_id', $r->loan_id)
                        ->orderByDesc('paid_on')
                        ->orderByDesc('id')
                        ->first();

                    // Determine next payment due date:
                    // 1. If payment exists with payment_due_on, use that (user set after making payment)
                    // 2. If payment exists but no payment_due_on, use loan's next_payment_due
                    // 3. If no payments yet, use loan's first_payment_due_on
                    $nextDue = null;
                    if ($latestPayment) {
                        // Client has made at least one payment
                        if ($hasPaymentDueOn && !empty($latestPayment->payment_due_on)) {
                            $nextDue = $latestPayment->payment_due_on;
                        } elseif ($hasNextPaymentDue && !empty($r->next_payment_due)) {
                            $nextDue = $r->next_payment_due;
                        }
                    } else {
                        // Client hasn't made first payment yet - use first_payment_due_on
                        if (!empty($r->first_payment_due_on)) {
                            $nextDue = $r->first_payment_due_on;
                        }
                    }

                    // Skip if no next payment due date set
                    if (empty($nextDue)) {
                        continue;
                    }

                    try {
                        $dueDate = \Carbon\Carbon::parse($nextDue, $tz);
                    } catch (\Throwable $e) {
                        continue;
                    }

                    // Check if due date falls within the report range
                    $rangeStart = $fromDT ? \Carbon\Carbon::parse($fromDT, $tz)->startOfDay() : \Carbon\Carbon::parse($from, $tz)->startOfDay();
                    $rangeEnd = $toDT ? \Carbon\Carbon::parse($toDT, $tz)->endOfDay() : \Carbon\Carbon::parse($to, $tz)->endOfDay();

                    if ($dueDate->lt($rangeStart) || $dueDate->gt($rangeEnd)) {
                        continue;
                    }

                    // Build full name
                    $parts = [];
                    if (($r->title ?? null)) { $parts[] = trim((string) $r->title); }
                    if (($r->first_name ?? null)) { $parts[] = trim((string) $r->first_name); }
                    if (($r->middle_name ?? null)) { $parts[] = trim((string) $r->middle_name); }
                    if (($r->last_name ?? null)) { $parts[] = trim((string) $r->last_name); }
                    $fullName = trim(implode(' ', array_filter($parts, fn($p) => $p !== '' && $p !== null)));
                    if ($fullName === '' && ($r->display_name ?? null)) {
                        $fullName = trim((string) $r->display_name);
                    }

                    // Contact: use only phone_1
                    $contact = isset($r->phone_1) ? trim((string) $r->phone_1) : '';

                    $rows->push([
                        'client_code' => $r->client_id,
                        'client_name' => $fullName,
                        'contact' => $contact,
                        'payment_due' => $dueDate->toDateString(),
                        'balance' => (float) ($r->balance_amount ?? 0),
                        'week_start' => $dueDate->copy()->startOfWeek(\Carbon\Carbon::SUNDAY)->format('Y-m-d'),
                    ]);
                }
            } catch (\Throwable $e) {
                // continue other connections
            }
        }

        // Group by week for display
        $groups = $rows->groupBy('week_start')->map(function ($items, $weekStart) {
            $items = $items->sortBy([
                ['payment_due', 'asc'],
                ['client_name', 'asc'],
            ])->values();
            return [
                'week_start' => $weekStart,
                'items' => $items,
            ];
        })->sortBy('week_start')->values();

        return [
            'meta' => ['title' => 'List of Payments Due'],
            'groups' => $groups,
        ];
    }

    /**
     * List interest collected for payments made within the date range.
     * If per-payment interest/penalty columns exist, use them. Otherwise, derive the interest portion by
     * allocating each payment first to penalty (if any), then to remaining interest for the loan, until
     * interest is exhausted.
     */
    private function fetchInterestCollected(array $connections, string $from, string $to, ?string $fromDT = null, ?string $toDT = null): array
    {
        $rows = collect();

        foreach ($connections as $conn) {
            try {
                // Discover optional column names on this connection
                $schema = Schema::connection($conn);
                $interestCol = null;
                foreach (['interest_amount', 'interest', 'interest_paid', 'interest_component'] as $c) {
                    try { if ($schema->hasColumn('payments', $c)) { $interestCol = $c; break; } } catch (\Throwable $e) { /* ignore */ }
                }
                $penaltyCol = null;
                foreach (['penalty_amount', 'penalty', 'penalty_paid'] as $c) {
                    try { if ($schema->hasColumn('payments', $c)) { $penaltyCol = $c; break; } } catch (\Throwable $e) { /* ignore */ }
                }

                // Build select list conditionally
                $select = [
                    'clients.*',
                    'loans.id as loan_id',
                    'loans.contract_number',
                    'loans.status as loan_status',
                    'clients.client_id as client_code',
                    'payments.id as payment_id',
                    'payments.amount as payment_amount',
                    'payments.paid_on as payment_date',
                    // fields for deriving total interest
                    'loans.principal_amount',
                    'loans.interest_rate',
                    'loans.total as loan_total',
                ];
                if ($interestCol) { $select[] = DB::raw("payments.$interestCol as per_payment_interest"); }
                if ($penaltyCol) { $select[] = DB::raw("payments.$penaltyCol as per_payment_penalty"); }

                // Get all payments for loans to calculate cumulative interest
                $allPaymentsForLoans = DB::connection($conn)
                    ->table('payments')
                    ->join('loans', 'payments.loan_id', '=', 'loans.id')
                    ->join('clients', 'loans.client_id', '=', 'clients.id')
                    ->select($select)
                    ->orderBy('payments.loan_id')
                    ->orderBy('payments.paid_on')
                    ->orderBy('payments.id')
                    ->get();

                // Get payments within the report date range
                $rangeStart = $fromDT ?? $from;
                $rangeEnd = $toDT ?? $to;
                $payments = DB::connection($conn)
                    ->table('payments')
                    ->join('loans', 'payments.loan_id', '=', 'loans.id')
                    ->join('clients', 'loans.client_id', '=', 'clients.id')
                    ->select($select)
                    ->whereBetween('payments.paid_on', [$rangeStart, $rangeEnd])
                    ->orderBy('payments.loan_id')
                    ->orderBy('payments.paid_on')
                    ->orderBy('payments.id')
                    ->get();

                // Build a map of (loan_id => [all payments for that loan in order])
                $allPaymentsByLoan = collect($allPaymentsForLoans)->groupBy('loan_id');
                
                // Build a map of (loan_id => [payments in report range])
                $paymentsInRange = collect($payments)->groupBy('loan_id');

                foreach ($paymentsInRange as $loanId => $itemsInRange) {
                    if ($itemsInRange->isEmpty()) { continue; }
                    // Get all payments for this loan (for interest calculation)
                    $allItemsForLoan = $allPaymentsByLoan->get($loanId, collect());
                    if ($allItemsForLoan->isEmpty()) { continue; }
                    $first = $allItemsForLoan->first();
                    $principal = (float) ($first->principal_amount ?? 0);
                    $rate = (float) ($first->interest_rate ?? 0);
                    $loanStatus = (string) ($first->loan_status ?? 'active');
                    // Only include payments for closed loans
                    if (strtolower($loanStatus) !== 'closed') { continue; }
                    // Store allocated interest by payment ID
                    $interestByPaymentId = [];
                    // Process all payments in chronological order to determine interest allocation
                    foreach ($allItemsForLoan as $payment) {
                        $paymentAmount = (float) $payment->payment_amount;
                        $penaltyAmount = isset($payment->per_payment_penalty) ? (float) $payment->per_payment_penalty : 0.0;
                        $afterPenalty = max(0.0, $paymentAmount - $penaltyAmount);
                        $allocatedInterest = $afterPenalty * ($rate / 100.0);
                        $interestByPaymentId[$payment->payment_id] = round($allocatedInterest, 2);
                    }
                    // Output each payment in the report range with its allocated interest
                    foreach ($itemsInRange as $r) {
                        $penaltyThis = isset($r->per_payment_penalty) ? (float) $r->per_payment_penalty : 0.0;
                        $interestThis = $interestByPaymentId[$r->payment_id] ?? 0.0;
                        $tz = 'America/Cayman';
                        try {
                            $pd = \Carbon\Carbon::parse($r->payment_date, $tz);
                        } catch (\Throwable $e) {
                            continue;
                        }
                        $parts = [];
                        if (($r->title ?? null)) { $parts[] = trim((string) $r->title); }
                        if (($r->first_name ?? null)) { $parts[] = trim((string) $r->first_name); }
                        if (($r->middle_name ?? null)) { $parts[] = trim((string) $r->middle_name); }
                        if (($r->last_name ?? null)) { $parts[] = trim((string) $r->last_name); }
                        $fullName = trim(implode(' ', array_filter($parts, fn($p) => $p !== '' && $p !== null)));
                        if ($fullName === '' && ($r->display_name ?? null)) {
                            $fullName = trim((string) $r->display_name);
                        } elseif ($fullName === '') {
                            $fullName = trim(implode(' ', array_filter([
                                $r->first_name ?? null,
                                $r->last_name ?? null,
                            ], fn($p) => $p !== '' && $p !== null)));
                        }
                        $dateStr = $pd->format('Y-m-d');
                        $rows->push([
                            'client_code' => $r->client_code,
                            'contract_number' => $r->contract_number,
                            'client_name' => $fullName,
                            'payment_date' => $dateStr,
                            'payment_amount' => (float) $r->payment_amount,
                            'interest_amount' => (float) $interestThis,
                            'penalty_amount' => (float) $penaltyThis,
                            'interest_plus_penalty' => (float) ($interestThis + $penaltyThis),
                            'loan_status' => $loanStatus,
                            'source' => $conn,
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                // Continue other connections even if one fails
                continue;
            }
        }

        // Deduplicate: if the same payment exists in both databases, keep only one
        // Group by contract_number + payment_date + payment_amount to identify duplicates
        $rows = $rows->unique(function ($row) {
            return $row['contract_number'] . '|' . $row['payment_date'] . '|' . $row['payment_amount'];
        })->values();

        // Sort by payment date (ascending) and then contract number
        $rows = $rows->sortBy([
            ['payment_date', 'asc'],
            ['contract_number', 'asc'],
        ])->values();

        // Compute totals for footer
        $totals = [
            'payment_amount' => (float) $rows->sum('payment_amount'),
            'interest_amount' => (float) $rows->sum('interest_amount'),
            'penalty_amount' => (float) $rows->sum('penalty_amount'),
            'interest_plus_penalty' => (float) $rows->sum('interest_plus_penalty'),
        ];

        return [
            'meta' => ['title' => 'Interest Collected'],
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    private function fetchDisbursements(array $connections, string $from, string $to, ?string $fromDT = null, ?string $toDT = null): array
    {
        $rows = collect();
        foreach ($connections as $conn) {
            try {
                $q = DB::connection($conn)
                    ->table('loans')
                    ->join('clients', 'loans.client_id', '=', 'clients.id')
                    ->select([
                        // Pull all client fields to gracefully include optional ones like title/middle_name when present
                        'clients.*',
                        // Explicit loan fields we need
                        'loans.contract_number',
                        'loans.principal_amount',
                        'loans.disbursement_date',
                        'loans.status',
                                        ])
                                        ->where(function($q) use ($from, $to, $fromDT, $toDT) {
                                                // Aggressive: compare date portion only so Y-m-d and Y-m-d H:i:s both match the Cayman calendar day
                                                $q->whereBetween(DB::raw('date(loans.disbursement_date)'), [$from, $to])
                                                    ->orWhereBetween('loans.disbursement_date', [$fromDT ?? $from, $toDT ?? $to]);
                                        })
                                        ->orderBy('loans.disbursement_date');
                $items = collect($q->get())->map(function ($r) use ($conn) {
                    // Build full name: title first middle last (skip empties)
                    $parts = [];
                    if (($r->title ?? null)) { $parts[] = trim((string) $r->title); }
                    if (($r->first_name ?? null)) { $parts[] = trim((string) $r->first_name); }
                    if (($r->middle_name ?? null)) { $parts[] = trim((string) $r->middle_name); }
                    if (($r->last_name ?? null)) { $parts[] = trim((string) $r->last_name); }
                    $fullName = trim(implode(' ', array_filter($parts, function ($p) { return $p !== '' && $p !== null; })));
                    // Fallbacks if name parts missing
                    if ($fullName === '' && ($r->display_name ?? null)) {
                        $fullName = trim((string) $r->display_name);
                    } elseif ($fullName === '') {
                        $fullName = trim(implode(' ', array_filter([
                            $r->first_name ?? null,
                            $r->last_name ?? null,
                        ], function ($p) { return $p !== '' && $p !== null; })));
                    }

                    return [
                        'client_name' => $fullName,
                        'client_code' => $r->client_id,
                        'contact' => $r->phone_1,
                        'contract_number' => $r->contract_number,
                        'amount' => (float) $r->principal_amount,
                        'date' => (string) $r->disbursement_date,
                        'status' => $r->status,
                        'source' => $conn,
                    ];
                });
                $found = $items->count();
                try { Log::info('ReportsController: disbursements fetched', ['connection' => $conn, 'count' => $found, 'from' => $from, 'to' => $to]); } catch (\Throwable $e) { }
                $rows = $rows->concat($items);
            } catch (\Throwable $e) {
                // Continue on other connections
            }
        }
        // Sort by date descending (most recent first)
        $rows = $rows->sortByDesc('date')->values();
        return [
            'meta' => ['title' => 'List of Disbursements'],
            'rows' => $rows,
            'totals' => [
                'amount' => $rows->sum('amount'),
            ],
        ];
    }

    private function fetchClientSummary(array $connections, string $from, string $to, bool $viewAll, ?string $fromDT = null, ?string $toDT = null): array
    {
        $rows = collect();
        foreach ($connections as $conn) {
            try {
                $q = DB::connection($conn)
                    ->table('clients')
                    // Select all client fields to optionally include title/middle_name when present
                    ->select(['clients.*']);
                if (!$viewAll) {
                    if ($fromDT && $toDT) {
                        $q->whereBetween('created_at', [$fromDT, $toDT]);
                    } else {
                        $q->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59']);
                    }
                }
                $items = collect($q->orderBy('created_at', 'desc')->get())->map(function ($r) use ($conn) {
                    // Build full name: title first middle last (skip empties)
                    $parts = [];
                    if (($r->title ?? null)) { $parts[] = trim((string) $r->title); }
                    if (($r->first_name ?? null)) { $parts[] = trim((string) $r->first_name); }
                    if (($r->middle_name ?? null)) { $parts[] = trim((string) $r->middle_name); }
                    if (($r->last_name ?? null)) { $parts[] = trim((string) $r->last_name); }
                    $fullName = trim(implode(' ', array_filter($parts, function ($p) { return $p !== '' && $p !== null; })));
                    if ($fullName === '' && ($r->display_name ?? null)) {
                        $fullName = trim((string) $r->display_name);
                    } elseif ($fullName === '') {
                        $fullName = trim(implode(' ', array_filter([
                            $r->first_name ?? null,
                            $r->last_name ?? null,
                        ], function ($p) { return $p !== '' && $p !== null; })));
                    }

                    // Compose contact phone(s): prefer phone_1, then phone_2, then work_telephone; join non-empty uniques
                    $phones = [];
                    foreach (['phone_1', 'phone_2', 'work_telephone'] as $ph) {
                        $val = isset($r->{$ph}) ? trim((string) $r->{$ph}) : '';
                        if ($val !== '' && !in_array($val, $phones, true)) { $phones[] = $val; }
                    }
                    $contact = implode(', ', $phones);

                    return [
                        'client_code' => $r->client_id,
                        'client_name' => $fullName,
                        'contact' => $contact,
                        'email' => $r->email,
                        'created_at' => (string) $r->created_at,
                        'source' => $conn,
                    ];
                });
                $rows = $rows->concat($items);
            } catch (\Throwable $e) {
                // swallow and continue
            }
        }
        $rows = $rows->sortByDesc('created_at')->values();
        return [
            'meta' => ['title' => 'List of Clients'],
            'rows' => $rows,
            'totals' => [
                'count' => $rows->count(),
            ],
        ];
    }

    /**
     * Payments made within the selected date range.
     * Lists each payment with client/contact and payment details.
     */
    private function fetchPaymentsList(array $connections, string $from, string $to, ?string $fromDT = null, ?string $toDT = null): array
    {
        $rows = collect();
        foreach ($connections as $conn) {
            try {
                $q = DB::connection($conn)
                    ->table('payments')
                    ->join('loans', 'payments.loan_id', '=', 'loans.id')
                    ->join('clients', 'loans.client_id', '=', 'clients.id')
                    ->select([
                        'clients.*',
                        'clients.client_id as client_code',
                        'loans.contract_number',
                        'payments.amount as payment_amount',
                        'payments.paid_on as payment_date',
                    ])
                                        ->where(function($q) use ($fromDT, $toDT, $from, $to) {
                                                $q->whereBetween('payments.paid_on', [$fromDT ?? $from, $toDT ?? $to])
                                                    ->orWhereBetween(DB::raw('date(payments.paid_on)'), [$from, $to]);
                                        });

                $items = collect($q->get())->map(function ($r) use ($conn) {
                    // Build full name
                    $parts = [];
                    if (($r->title ?? null)) { $parts[] = trim((string) $r->title); }
                    if (($r->first_name ?? null)) { $parts[] = trim((string) $r->first_name); }
                    if (($r->middle_name ?? null)) { $parts[] = trim((string) $r->middle_name); }
                    if (($r->last_name ?? null)) { $parts[] = trim((string) $r->last_name); }
                    $fullName = trim(implode(' ', array_filter($parts, fn($p) => $p !== '' && $p !== null)));
                    if ($fullName === '' && ($r->display_name ?? null)) {
                        $fullName = trim((string) $r->display_name);
                    } elseif ($fullName === '') {
                        $fullName = trim(implode(' ', array_filter([
                            $r->first_name ?? null,
                            $r->last_name ?? null,
                        ], fn($p) => $p !== '' && $p !== null)));
                    }

                    // Single preferred contact: phone_1, else phone_2, else work_telephone
                    $contact = '';
                    foreach (['phone_1', 'phone_2', 'work_telephone'] as $ph) {
                        $val = isset($r->{$ph}) ? trim((string) $r->{$ph}) : '';
                        if ($val !== '') { $contact = $val; break; }
                    }

                    return [
                        'client_code' => $r->client_code,
                        'client_name' => $fullName,
                        'contact' => $contact,
                        'payment_date' => (string) $r->payment_date,
                        'payment_amount' => (float) $r->payment_amount,
                        'contract_number' => $r->contract_number,
                        'source' => $conn,
                    ];
                });
                $rows = $rows->concat($items);
            } catch (\Throwable $e) {
                // continue other connections
            }
        }

        $rows = $rows->sortBy([
            ['payment_date', 'asc'],
            ['client_name', 'asc'],
        ])->values();

        return [
            'meta' => ['title' => 'List of Payments by Date'],
            'rows' => $rows,
            'totals' => [
                'payment_amount' => (float) $rows->sum('payment_amount'),
                'count' => $rows->count(),
            ],
        ];
    }

    /**
     * Loan Status report grouped by client. Shows each loan issued within the date range
     * with totals, payments to date and remaining balance.
     */
    private function fetchLoanStatus(array $connections, string $from, string $to, ?string $fromDT = null, ?string $toDT = null): array
    {
        $clients = collect();

        foreach ($connections as $conn) {
            try {
                // Pull loans in the issue date range with their clients
                $loans = DB::connection($conn)
                    ->table('loans')
                    ->join('clients', 'loans.client_id', '=', 'clients.id')
                    ->select([
                        'clients.*',
                            'clients.client_id as client_code',
                            'loans.id as loan_id',
                            'loans.contract_number',
                        'loans.principal_amount',
                        'loans.interest_rate',
                        'loans.total as loan_total',
                        'loans.total_penalty',
                        'loans.grand_total',
                        'loans.status',
                        'loans.disbursement_date',
                    ])
                                        ->where(function($q) use ($fromDT, $toDT, $from, $to) {
                                                $q->whereBetween('loans.disbursement_date', [$fromDT ?? $from, $toDT ?? $to])
                                                    ->orWhereBetween(DB::raw('date(loans.disbursement_date)'), [$from, $to]);
                                        })
                    ->orderBy('clients.client_id')
                    ->orderBy('loans.disbursement_date', 'desc')
                    ->get();

                if ($loans->isEmpty()) { continue; }

                // Preload payments per loan for efficiency
                $loanIds = $loans->pluck('loan_id')->unique()->values();
                $paySums = DB::connection($conn)
                    ->table('payments')
                    ->select(['loan_id', DB::raw('SUM(amount) as total_paid')])
                    ->whereIn('loan_id', $loanIds)
                    ->groupBy('loan_id')
                    ->pluck('total_paid', 'loan_id');

                foreach ($loans as $r) {
                    // Compute totals
                    $principal = (float) ($r->principal_amount ?? 0);
                    $rate = (float) ($r->interest_rate ?? 0);
                    $loanTotal = isset($r->loan_total) && is_numeric($r->loan_total)
                        ? (float) $r->loan_total
                        : round($principal + ($principal * ($rate / 100.0)), 2);
                    $penalty = (float) ($r->total_penalty ?? 0);
                    $grand = isset($r->grand_total) && is_numeric($r->grand_total)
                        ? (float) $r->grand_total
                        : $loanTotal + $penalty;
                    $paid = (float) ($paySums[$r->loan_id] ?? 0);
                    $balance = round(max(0.0, $grand - $paid), 2);

                    // Build full name
                    $parts = [];
                    if (($r->title ?? null)) { $parts[] = trim((string) $r->title); }
                    if (($r->first_name ?? null)) { $parts[] = trim((string) $r->first_name); }
                    if (($r->middle_name ?? null)) { $parts[] = trim((string) $r->middle_name); }
                    if (($r->last_name ?? null)) { $parts[] = trim((string) $r->last_name); }
                    $fullName = trim(implode(' ', array_filter($parts, fn($p) => $p !== '' && $p !== null)));
                    if ($fullName === '' && ($r->display_name ?? null)) {
                        $fullName = trim((string) $r->display_name);
                    } elseif ($fullName === '') {
                        $fullName = trim(implode(' ', array_filter([
                            $r->first_name ?? null,
                            $r->last_name ?? null,
                        ], fn($p) => $p !== '' && $p !== null)));
                    }

                    $clients->push([
                        'client_code' => $r->client_code,
                        'client_name' => $fullName,
                        'contract_number' => $r->contract_number,
                        'loan_total' => $loanTotal,
                        'penalty' => $penalty,
                        'payment' => $paid,
                        'balance' => $balance,
                        'issue_date' => (string) $r->disbursement_date,
                        'status' => strtoupper((string) $r->status),
                        'source' => $conn,
                    ]);
                }
            } catch (\Throwable $e) {
                // continue other connections
            }
        }

        // Group by client_code then sort clients by code
        $grouped = $clients->groupBy('client_code')->sortKeys()->map(function ($items, $code) {
            // Get name from first row
            $name = optional($items->first())['client_name'] ?? '';
            $rows = $items->sortByDesc('issue_date')->values();
            return [
                'client_code' => $code,
                'client_name' => $name,
                'rows' => $rows,
            ];
        })->values();

        // Totals across all loans
        $flat = $clients;
        $totals = [
            'loan_total' => (float) $flat->sum('loan_total'),
            'penalty' => (float) $flat->sum('penalty'),
            'payment' => (float) $flat->sum('payment'),
            'balance' => (float) $flat->sum('balance'),
        ];

        return [
            'meta' => ['title' => 'Loan Status'],
            'groups' => $grouped,
            'totals' => $totals,
        ];
    }

    /**
     * Compute the earliest and latest disbursement_date across the given connections.
     * Returns [min(Y-m-d)|null, max(Y-m-d)|null]
     */
    private function computeDisbursementRange(array $connections): array
    {
        $mins = [];
        $maxs = [];
        foreach ($connections as $conn) {
            try {
                $min = DB::connection($conn)->table('loans')->min('disbursement_date');
                $max = DB::connection($conn)->table('loans')->max('disbursement_date');
                if ($min) { $mins[] = (string) $min; }
                if ($max) { $maxs[] = (string) $max; }
            } catch (\Throwable $e) {
                // ignore and continue
            }
        }
        if (empty($mins) || empty($maxs)) {
            return [null, null];
        }
        $from = min($mins);
        $to = max($maxs);
        // Normalize to Y-m-d strings
        try { $from = \Carbon\Carbon::parse($from)->format('Y-m-d'); } catch (\Throwable $e) {}
        try { $to = \Carbon\Carbon::parse($to)->format('Y-m-d'); } catch (\Throwable $e) {}
        return [$from, $to];
    }
}
