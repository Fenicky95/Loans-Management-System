<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Client;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class LoanController extends Controller
{
    /**
     * Generate a human-friendly, unique contract number.
     * New format: RM-###### (global sequence starting from 000001)
     * Backward compatible: ignores legacy RMyymmdd-#### when computing next.
     */
    private function generateContractNumber(string $database): string
    {
        try {
            $prefix = 'RM-';

            // Look back over recent records and compute the max numeric part for RM-###### format
            $candidates = Loan::on($database)
                ->where('contract_number', 'like', $prefix . '%')
                ->orderByDesc('id')
                ->limit(500)
                ->pluck('contract_number')
                ->all();

            $max = 0;
            foreach ($candidates as $cn) {
                if (preg_match('/^RM-(\d{1,})$/', $cn, $m)) {
                    $n = (int) $m[1];
                    if ($n > $max) $max = $n;
                }
            }

            $next = $max + 1;
            // Ensure uniqueness in a conservative loop (handles rare race conditions)
            $tries = 0;
            do {
                $contract = $prefix . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
                $exists = Loan::on($database)->where('contract_number', $contract)->exists();
                if (!$exists) return $contract;
                $next++;
                $tries++;
            } while ($tries < 5);

            // Fallback after a few collisions
            return $prefix . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
        } catch (\Throwable $e) {
            // Safe fallback
            return 'RM-' . str_pad((string) (rand(1, 999999)), 6, '0', STR_PAD_LEFT);
        }
    }
    private function getDatabaseConnection()
    {
        if ($this->isNativePHPContext()) {
            $database = 'nativephp';
            session(['user_database' => $database]);
            return $database;
        }
        return session('user_database', 'sqlite');
    }

    private function isNativePHPContext()
    {
        return function_exists('Native\\Desktop\\app') || env('APP_ENV') === 'nativephp' || php_sapi_name() === 'cli' || request()->server('HTTP_USER_AGENT') === 'NativePHP';
    }

    private function computeFromInput($principal, $rate, $installments)
    {
        $principal = (float) $principal;
        $rate = max(0.0, (float) $rate);
        $installments = max(1, (int) $installments);

        $interest = round($principal * ($rate / 100.0), 2);
        $total = round($principal + $interest, 2);
        $installmentAmount = round($total / $installments, 2);

        return [$interest, $total, $installmentAmount];
    }

    public function store(Request $request)
    {
        $database = $this->getDatabaseConnection();

        $data = $request->validate([
            'client_id' => 'required|exists:'.$database.'.clients,client_id',
            'principal_amount' => 'required|numeric|min:0.01',
            'interest_rate' => 'required|numeric|min:0',
            'num_installments' => 'required|integer|min:1',
            'installment_type' => 'required|in:weekly,biweekly,monthly,daily',
            'disbursement_date' => 'required|date',
            'first_payment_due_on' => 'nullable|date',
            'next_payment_due' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        // Resolve Eloquent client using the selected connection
        $client = Client::on($database)->where('client_id', $data['client_id'])->firstOrFail();

    [$interest, $total, $installmentAmount] = $this->computeFromInput($data['principal_amount'], $data['interest_rate'], $data['num_installments']);

        $loan = new Loan();
        $loan->setConnection($database);
        $loan->client_id = $client->id;
    // Pre-generate contract number to satisfy potential NOT NULL constraints
    $loan->contract_number = $this->generateContractNumber($database);
    // Some older databases have loan_number as NOT NULL + UNIQUE
    // Use the contract number by default to satisfy constraints
    $loan->loan_number = $loan->contract_number;
        $loan->principal_amount = $data['principal_amount'];
        $loan->interest_rate = $data['interest_rate'];
        $loan->num_installments = $data['num_installments'];
        $loan->installment_type = $data['installment_type'];
        // Normalize dates to Cayman local date strings to avoid timezone shifts when casting
        $tz = 'America/Cayman';
        try {
            $loan->disbursement_date = \Carbon\Carbon::createFromFormat('Y-m-d', $data['disbursement_date'], $tz)->format('Y-m-d');
        } catch (\Throwable $e) {
            $loan->disbursement_date = (string) $data['disbursement_date'];
        }
        try {
            $loan->first_payment_due_on = isset($data['first_payment_due_on']) && $data['first_payment_due_on'] !== null
                ? \Carbon\Carbon::createFromFormat('Y-m-d', $data['first_payment_due_on'], $tz)->format('Y-m-d')
                : $loan->disbursement_date;
        } catch (\Throwable $e) {
            $loan->first_payment_due_on = $data['first_payment_due_on'] ?? $loan->disbursement_date;
        }
        // Save next_payment_due if provided (only if column exists)
        $hasNextPaymentDue = false;
        try {
            $hasNextPaymentDue = \Schema::connection($database)->hasColumn('loans', 'next_payment_due');
        } catch (\Throwable $e) {
            // Column doesn't exist
        }
        if ($hasNextPaymentDue && !empty($data['next_payment_due'])) {
            try {
                $loan->next_payment_due = \Carbon\Carbon::createFromFormat('Y-m-d', $data['next_payment_due'], $tz)->format('Y-m-d');
            } catch (\Throwable $e) {
                $loan->next_payment_due = $data['next_payment_due'];
            }
        }
        // Reuse weekly_payment column as generic installment amount to avoid extra migration
        $loan->weekly_payment = $installmentAmount;
        $loan->total_penalty = 0;
        $loan->total = $total;
        $loan->grand_total = $total; // same as total initially
    // Initialize balance as grand total; if closed at creation, set to 0
    $loan->balance_amount = $loan->grand_total;
        $loan->status = 'open';
        $loan->notes = $data['notes'] ?? null;
        $loan->save();

        DB::purge($database);
        DB::reconnect($database);

        $token = $request->input('api_token') ?: $request->query('api_token') ?: $request->bearerToken();
        $redirectParams = ['client_id' => $client->client_id];
        if ($token) { $redirectParams['api_token'] = $token; }
        return redirect()->route('loan.details', $redirectParams)
            ->with('success', 'Loan created successfully.')
            ->with('created_loan', true);
    }

    public function update(Request $request, Loan $loan)
    {
        $database = $this->getDatabaseConnection();
        // ensure we use the same connection
        $loan = Loan::on($database)->findOrFail($loan->id);

        $data = $request->validate([
            'principal_amount' => 'required|numeric|min:0.01',
            'interest_rate' => 'required|numeric|min:0',
            'num_installments' => 'required|integer|min:1',
            'installment_type' => 'required|in:weekly,biweekly,monthly,daily',
            'disbursement_date' => 'required|date',
            'first_payment_due_on' => 'nullable|date',
            'next_payment_due' => 'nullable|date',
            'notes' => 'nullable|string',
            'status' => 'nullable|in:open,closed'
        ]);

        [$interest, $total, $installmentAmount] = $this->computeFromInput($data['principal_amount'], $data['interest_rate'], $data['num_installments']);

        $loan->principal_amount = $data['principal_amount'];
        $loan->interest_rate = $data['interest_rate'];
        $loan->num_installments = $data['num_installments'];
        $loan->installment_type = $data['installment_type'];
        // Normalize dates to Cayman local date strings to avoid timezone shifts when casting
        $tz = 'America/Cayman';
        try {
            $loan->disbursement_date = \Carbon\Carbon::createFromFormat('Y-m-d', $data['disbursement_date'], $tz)->format('Y-m-d');
        } catch (\Throwable $e) {
            $loan->disbursement_date = (string) $data['disbursement_date'];
        }
        try {
            $loan->first_payment_due_on = isset($data['first_payment_due_on']) && $data['first_payment_due_on'] !== null
                ? \Carbon\Carbon::createFromFormat('Y-m-d', $data['first_payment_due_on'], $tz)->format('Y-m-d')
                : $loan->disbursement_date;
        } catch (\Throwable $e) {
            $loan->first_payment_due_on = $data['first_payment_due_on'] ?? $loan->disbursement_date;
        }
        // Save next_payment_due if provided (only if column exists)
        $hasNextPaymentDue = false;
        try {
            $hasNextPaymentDue = \Schema::connection($database)->hasColumn('loans', 'next_payment_due');
        } catch (\Throwable $e) {
            // Column doesn't exist
        }
        if ($hasNextPaymentDue) {
            if (!empty($data['next_payment_due'])) {
                try {
                    $loan->next_payment_due = \Carbon\Carbon::createFromFormat('Y-m-d', $data['next_payment_due'], $tz)->format('Y-m-d');
                } catch (\Throwable $e) {
                    $loan->next_payment_due = $data['next_payment_due'];
                }
            } else if (array_key_exists('next_payment_due', $data) && $data['next_payment_due'] === null) {
                $loan->next_payment_due = null;
            }
        }
        $loan->weekly_payment = $installmentAmount;
        $loan->total = $total;
        $loan->grand_total = round($total + (float) $loan->total_penalty, 2);
        // Recompute remaining balance based on payments to date
        $paid = Payment::on($database)->where('loan_id', $loan->id)->sum('amount');
        $remaining = max(0, round((float) $loan->grand_total - (float) $paid, 2));
        $loan->balance_amount = $remaining;
        if (isset($data['status'])) {
            $loan->status = $data['status'];
        }
        // Auto-close if fully paid
        if ($loan->balance_amount <= 0) {
            $loan->status = 'closed';
        }
        $loan->notes = $data['notes'] ?? $loan->notes;
        $loan->save();

        // Fetch client_id for redirect param
        $client = Client::on($database)->find($loan->client_id);

        // Ensure fresh read on redirect to avoid stale values
        DB::purge($database);
        DB::reconnect($database);

        $token = $request->input('api_token') ?: $request->query('api_token') ?: $request->bearerToken();
        $redirectParams = ['client_id' => $client?->client_id];
        if ($token) { $redirectParams['api_token'] = $token; }
        return redirect()->route('loan.details', $redirectParams)
            ->with('success', 'Loan updated successfully.');
    }

    public function close(Request $request, Loan $loan)
    {
        $database = $this->getDatabaseConnection();
        $loan = Loan::on($database)->findOrFail($loan->id);
        $loan->status = 'closed';
        $loan->balance_amount = 0.00;
        $loan->save();
        // Ensure subsequent page load sees the latest state
        DB::purge($database);
        DB::reconnect($database);
        $client = Client::on($database)->find($loan->client_id);
        $token = $request->input('api_token') ?: $request->query('api_token') ?: $request->bearerToken();
        $redirectParams = ['client_id' => $client?->client_id, 'new' => 1];
        if ($token) { $redirectParams['api_token'] = $token; }
        return redirect()->route('loan.details', $redirectParams)
            ->with('success', 'Loan closed successfully.');
    }

    public function addPayment(Request $request, Loan $loan)
    {
        $database = $this->getDatabaseConnection();
        $loan = Loan::on($database)->findOrFail($loan->id);

        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'paid_on' => 'nullable|date',
            // Require payment_due_on (next payment due date) for all payments
            'payment_due_on' => 'required|date',
            'method' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ], [
            'payment_due_on.required' => 'You must set the next payment due date before submitting a payment.'
        ]);

        // Log received data for debugging
        \Log::info('Payment submission data', [
            'payment_due_on' => $data['payment_due_on'] ?? 'not set',
            'database' => $database,
        ]);

        // Check if payment_due_on column exists
        $hasPaymentDueOn = false;
        try {
            $hasPaymentDueOn = \Schema::connection($database)->hasColumn('payments', 'payment_due_on');
            \Log::info('payment_due_on column exists', ['exists' => $hasPaymentDueOn]);
        } catch (\Throwable $e) {
            \Log::error('Error checking payment_due_on column', ['error' => $e->getMessage()]);
        }

        // Check if next_payment_due column exists in loans
        $hasNextPaymentDue = false;
        try {
            $hasNextPaymentDue = \Schema::connection($database)->hasColumn('loans', 'next_payment_due');
            \Log::info('next_payment_due column exists', ['exists' => $hasNextPaymentDue]);
        } catch (\Throwable $e) {
            \Log::error('Error checking next_payment_due column', ['error' => $e->getMessage()]);
        }

        $payment = new Payment();
        $payment->setConnection($database);
        $payment->loan_id = $loan->id;
        $payment->amount = $data['amount'];
        // Normalize paid_on to Cayman local date
        $tz = 'America/Cayman';
        if (!empty($data['paid_on'])) {
            try {
                $payment->paid_on = \Carbon\Carbon::createFromFormat('Y-m-d', $data['paid_on'], $tz)->format('Y-m-d');
            } catch (\Throwable $e) {
                $payment->paid_on = (string) $data['paid_on'];
            }
        } else {
            $payment->paid_on = \Carbon\Carbon::now($tz)->format('Y-m-d');
        }
        // Normalize payment_due_on to Cayman local date (only if column exists)
        if ($hasPaymentDueOn && !empty($data['payment_due_on'])) {
            try {
                $payment->payment_due_on = \Carbon\Carbon::createFromFormat('Y-m-d', $data['payment_due_on'], $tz)->format('Y-m-d');
                \Log::info('Set payment_due_on', ['value' => $payment->payment_due_on]);
            } catch (\Throwable $e) {
                $payment->payment_due_on = (string) $data['payment_due_on'];
            }
        }
        $payment->method = $data['method'] ?? null;
        $payment->notes = $data['notes'] ?? null;
        $payment->save();

        // If user set next payment due date, update the loan's next_payment_due field (only if column exists)
        if ($hasNextPaymentDue && !empty($data['payment_due_on'])) {
            $loan->next_payment_due = $payment->payment_due_on;
            \Log::info('Updated loan next_payment_due', ['value' => $loan->next_payment_due]);
        }

        // Recompute balance: grand_total - sum(payments)
        $sum = Payment::on($database)->where('loan_id', $loan->id)->sum('amount');
        $loan->balance_amount = max(0, round((float) $loan->grand_total - (float) $sum, 2));
        $closedByPayment = false;
        if ($loan->balance_amount <= 0) {
            $loan->status = 'closed';
            $closedByPayment = true;
        }
        $loan->save();

        // Ensure fresh read on redirect to avoid stale history/amount remaining
        DB::purge($database);
        DB::reconnect($database);

        $client = Client::on($database)->find($loan->client_id);
        $token = $request->input('api_token') ?: $request->query('api_token') ?: $request->bearerToken();
        if ($closedByPayment) {
            $redirectParams = ['client_id' => $client?->client_id, 'closed' => 1];
            if ($token) { $redirectParams['api_token'] = $token; }
            // If payment closed the loan, stay on the payment page but indicate closure
            return redirect()->route('payment.details', $redirectParams)
                ->with('success', 'Payment recorded and loan closed.');
        }
        $redirectParams = ['client_id' => $client?->client_id];
        if ($token) { $redirectParams['api_token'] = $token; }
        // Keep the user on the Payment page after recording a payment
        return redirect()->route('payment.details', $redirectParams)
            ->with('success', 'Payment recorded successfully.');
    }

    /**
     * Delete a loan and its payments (use with care).
     */
    public function destroy(Request $request, Loan $loan)
    {
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            abort(403, 'Administrator privileges required.');
        }

        $database = $this->getDatabaseConnection();
        $loan = Loan::on($database)->findOrFail($loan->id);

        // Cache client for redirect
        $client = Client::on($database)->find($loan->client_id);

        // Delete related payments first (SQLite may not enforce FK cascade)
        Payment::on($database)->where('loan_id', $loan->id)->delete();

        // Delete loan
        $loan->delete();

        $token = $request->input('api_token') ?: $request->query('api_token') ?: $request->bearerToken();
        $redirectParams = [
            'client_id' => $client?->client_id,
            'new' => 1,
        ];
        if ($token) { $redirectParams['api_token'] = $token; }
        return redirect()->route('loan.details', $redirectParams)
            ->with('success', 'Loan deleted successfully.');
    }
}
 
