<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use App\Models\Loan;
use App\Models\Client;
use App\Models\Payment;

class ReceiptController extends Controller
{
    private function isNativePHPContext(): bool
    {
        return function_exists('Native\\Desktop\\app') || env('APP_ENV') === 'nativephp' || php_sapi_name() === 'cli' || request()->server('HTTP_USER_AGENT') === 'NativePHP';
    }

    private function getDatabaseConnection(): string
    {
        if ($this->isNativePHPContext()) {
            $database = 'nativephp';
            session(['user_database' => $database]);
            return $database;
        }
        return session('user_database', 'sqlite');
    }

    public function printLoanReceipt($loan, $payment = null)
    {
        $database = $this->getDatabaseConnection();
        config(['database.default' => $database]);
        DB::purge($database);
        DB::reconnect($database);

        $loanRow = Loan::on($database)->findOrFail($loan);
        $client = Client::on($database)->findOrFail($loanRow->client_id);

        // Build client display name
        $parts = [];
        foreach (['title','first_name','middle_name','last_name'] as $k) {
            $v = $client->{$k} ?? null; if ($v) { $parts[] = trim((string)$v); }
        }
        $clientName = trim(implode(' ', $parts));
        if ($clientName === '' && ($client->display_name ?? null)) { $clientName = trim((string) $client->display_name); }
        if ($clientName === '') { $clientName = trim(implode(' ', array_filter([(string)($client->first_name ?? ''),(string)($client->last_name ?? '')]))); }

        // Address lines (best effort from available fields)
        $addr1 = trim((string)($client->address_1 ?? $client->address1 ?? ''));
        $addr2 = trim((string)($client->address_2 ?? $client->address2 ?? ''));

    // Receipt values
    $contractNumber = (string)($loanRow->contract_number ?? $loanRow->loan_number ?? '');
    $date = (string)($loanRow->disbursement_date ?? now()->toDateString());
    // For issuance receipt (no payment specified), show the principal amount
    $amount = (float) ($loanRow->principal_amount ?? 0);

        // If a payment id is provided, prefer that payment's amount and date
        if (!empty($payment)) {
            $pay = Payment::on($database)->find($payment);
            if ($pay && (int)$pay->loan_id === (int)$loanRow->id) {
                $amount = (float) $pay->amount;
                $date = (string) ($pay->paid_on ?? $date);
            }
        }

        $payload = [
            'meta' => [ 'title' => 'Loan Receipt' ],
            'loan' => $loanRow,
            'client' => $client,
            'display' => [
                'client_name' => $clientName,
                'address_1' => $addr1,
                'address_2' => $addr2,
                'contract_number' => $contractNumber,
                'date' => $date,
                'amount' => $amount,
            ],
        ];

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('receipts.loan', $payload)->setPaper('a4', 'portrait');
            return $pdf->stream('loan_receipt_'.$contractNumber.'.pdf');
        }
        $wrapper = app('dompdf.wrapper');
        $html = View::make('receipts.loan', $payload)->render();
        $wrapper->loadHTML($html);
        return $wrapper->stream('loan_receipt_'.$contractNumber.'.pdf');
    }

    public function printLoanContract($loan)
    {
        $database = $this->getDatabaseConnection();
        config(['database.default' => $database]);
        DB::purge($database);
        DB::reconnect($database);

        $loanRow = Loan::on($database)->findOrFail($loan);
        $client = Client::on($database)->findOrFail($loanRow->client_id);

        // Client display name
        $parts = [];
        foreach (['title','first_name','middle_name','last_name'] as $k) {
            $v = $client->{$k} ?? null; if ($v) { $parts[] = trim((string)$v); }
        }
        $clientName = trim(implode(' ', $parts));
        if ($clientName === '' && ($client->display_name ?? null)) { $clientName = trim((string) $client->display_name); }
        if ($clientName === '') { $clientName = trim(implode(' ', array_filter([(string)($client->first_name ?? ''),(string)($client->last_name ?? '')]))); }

        $addr1 = trim((string)($client->address_1 ?? $client->address1 ?? ''));
        $addr2 = trim((string)($client->address_2 ?? $client->address2 ?? ''));
        $workTel = trim((string)($client->work_telephone ?? ''));
    $refName = trim(implode(' ', array_filter([(string)($client->ref_first_name ?? ''),(string)($client->ref_last_name ?? '')])));
    $guarantorName = trim(implode(' ', array_filter([(string)($client->guarantor_first_name ?? ''),(string)($client->guarantor_last_name ?? '')])));
        $refTel = trim((string)($client->ref_phone ?? ''));

        $contractNumber = (string)($loanRow->contract_number ?? $loanRow->loan_number ?? '');
        $disbDate = optional($loanRow->disbursement_date)->format('l, F d, Y') ?? now()->format('l, F d, Y');
        $firstDue = optional($loanRow->first_payment_due_on)->format('n/j/Y');
        $principal = (float)($loanRow->principal_amount ?? 0);
        $rate = (float)($loanRow->interest_rate ?? 0);
        $total = (float)($loanRow->total ?? ($principal + ($principal * $rate/100)));
        $installments = (int)($loanRow->num_installments ?? 1);
        $installAmt = (float)($loanRow->weekly_payment ?? ($installments > 0 ? $total/$installments : $total));

        $wpNA = (bool)($client->work_permit_na ?? false);
        $wpDate = $wpNA ? 'N/A' : (optional($client->work_permit_exp_date)->format('n/j/Y') ?: '');

        $agent = optional(auth()->user())->name ?: (optional(auth()->user())->email ?: 'Agent');

        $payload = [
            'meta' => [ 'title' => 'Loan Contract' ],
            'loan' => $loanRow,
            'client' => $client,
            'contract' => [
                'contract_number' => $contractNumber,
                'disbursement_date' => $disbDate,
                'borrower' => $clientName,
                'address_1' => $addr1,
                'address_2' => $addr2,
                'contact_number' => trim((string)($client->phone_1 ?? $client->phone ?? '')),
                'employment' => trim((string)($client->place_of_employment ?? '')),
                'work_tel' => $workTel,
                'wp_exp' => $wpDate,
                'ref_name' => $refName,
                'ref_tel' => $refTel,
                'principal' => $principal,
                'interest_rate' => $rate,
                'total' => $total,
                'installments' => $installments,
                'installment_amount' => $installAmt,
                'first_due' => $firstDue,
                'agent' => $agent,
                'guarantor_name' => $guarantorName,
            ],
        ];

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('contracts.loan', $payload)->setPaper('a4', 'portrait');
            return $pdf->stream('loan_contract_'.$contractNumber.'.pdf');
        }
        $wrapper = app('dompdf.wrapper');
        $html = View::make('contracts.loan', $payload)->render();
        $wrapper->loadHTML($html);
        return $wrapper->stream('loan_contract_'.$contractNumber.'.pdf');
    }
}
