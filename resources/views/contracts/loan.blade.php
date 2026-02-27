<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Loan Contract</title>
    <style>
        @page { margin: 30px 36px 40px 36px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 13px; color: #111; }
        .center { text-align: center; }
        .left { text-align: left; }
        .right { text-align: right; }
        .row { display: table; width: 100%; table-layout: fixed; }
        .cell { display: table-cell; vertical-align: top; }
        .line { border-top: 2px solid #000; margin: 8px 0; }
        .label { font-weight: 700; width: 220px; }
        .val { font-weight: 700; }
        .section { margin-top: 8px; }
        .hr { border-top: 1px solid #444; margin: 8px 0; }
        .muted { color: #333; }
        .box { border: 1px solid #000; padding: 9px 10px; border-radius: 2px; }
        .contract-title { font-size: 16px; font-weight: 800; text-transform: uppercase; }
        .u { border-bottom: 1px solid #000; display: inline-block; min-width: 180px; }
        .small { font-size: 14.5px; }
    </style>
</head>
<body>
@php
    $fmt = function($n){ return '$' . number_format((float)$n, 2); };
    $tz = 'America/Cayman';
    // Format dates for PDF output. For date-only values (YYYY-MM-DD or M/D/YYYY)
    // avoid shifting the day via timezone conversion which can move the date
    // backwards in some environments. Prefer interpreting plain dates as
    // local dates and formatting them directly.
    $fmtDate = function ($d, $format = 'F d, Y') use ($tz) {
        if (empty($d)) return 'N/A';
        try {
            // YYYY-MM-DD (ISO) -> preserve date as-is
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                return \Carbon\Carbon::createFromFormat('Y-m-d', $d)->format($format);
            }
            // M/D/YYYY or MM/DD/YYYY -> parse with that format
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $d)) {
                return \Carbon\Carbon::createFromFormat('n/j/Y', $d)->format($format);
            }
            // Fallback: parse flexible string but do not change the calendar date via timezone
            return \Carbon\Carbon::parse($d)->format($format);
        } catch (\Throwable $e) {
            return $d;
        }
    };
@endphp

<!-- Header -->
<div class="row">
    <div class="cell" style="width: 160px;">
        @php
            $logoDataUrl = null; 
            $logoPath = null;
            
            // Try to find logo in various locations (supports both dev and packaged app)
            $searchPaths = [
                public_path('images/logo.png'),
                public_path('images/logo.gif'),
                public_path('images/rm-loans-logo.png'),
                public_path('images/rm-loans-logo.gif'),
                base_path('public/images/logo.png'),
                base_path('resources/images/logo.png'),
            ];
            
            foreach ($searchPaths as $candidate) {
                if (file_exists($candidate)) { 
                    $logoPath = $candidate; 
                    break; 
                }
            }
            
            if ($logoPath) {
                try {
                    $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
                    $mime = $ext === 'png' ? 'image/png' : 'image/gif';
                    $logoDataUrl = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoPath));
                } catch (\Throwable $e) {
                    \Log::warning('Failed to load logo from path', ['path' => $logoPath, 'error' => $e->getMessage()]);
                }
            }
            
            // Fallback: embedded default logo
            if (!$logoDataUrl) {
                $logoDataUrl = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';
            }
        @endphp
        @if($logoDataUrl)
            <img src="{{ $logoDataUrl }}" alt="Loans Management System" style="height: 70px; object-fit: contain;">
        @endif
    </div>
    <div class="cell center">
        <div style="font-size: 30px; font-weight: 800;">Loans Management System</div>
        <div class="small" style="white-space:nowrap; overflow:visible;">80 Elizabethan Square, George Town, <br>Grand Cayman, Cayman Islands</div>
        <div class="small" style="white-space:nowrap; overflow:visible;">Number: (345)328-6172, (345)328-6173</div>
    </div>
    <div class="cell" style="width: 160px;"></div>
</div>

<div class="line"></div>

<!-- Top details (aligned in 4 fixed columns to match sample) -->
<div class="section">
    <table class="details" style="width:110%; table-layout:auto; border-collapse:collapse;">
        <tr>
            <td class="label" style="width:230px;">Contract #:</td>
            <td class="val">{{ $contract['contract_number'] }}</td>
            <td class="label" style="width:140px;"></td>
            <td class="val" style="width:180px;"></td>
        </tr>
        <tr>
            <td class="label" style="width:230px;">Disbursement Date:</td>
            <td class="val">{{ $fmtDate($contract['disbursement_date']) }}</td>
            <td class="label" style="width:140px;"></td>
            <td class="val" style="width:180px;"></td>
        </tr>
        <tr>
            <td class="label" style="width:230px;">Name of Borrower:</td>
            <td class="val" style="white-space:nowrap; overflow:visible;">{{ $contract['borrower'] }}</td>
            <td class="label" style="width:140px;"></td>
            <td class="val" style="width:180px;"></td>
        </tr>
        <tr>
            <td class="label" style="width:230px;">Address:</td>
            <td class="val" style="white-space:nowrap; overflow:visible;">{{ $contract['address_1'] }}@if($contract['address_2']){{ ', ' . $contract['address_2'] }}@endif</td>
            <td class="label" style="width:140px;"></td>
            <td class="val" style="width:180px;"></td>
        </tr>
        <tr>
            <td class="label" style="width:230px;">Contact Number:</td>
            <td class="val" style="white-space:nowrap; overflow:visible;">{{ $contract['contact_number'] }}</td>
            <td class="label" style="width:140px;"></td>
            <td class="val" style="width:180px;"></td>
        </tr>
        <tr>
            <td class="label" style="width:230px;">Place of Employment:</td>
            <td class="val">{{ $contract['employment'] }}</td>
            <td class="label" style="width:140px;">Work Tel:</td>
            <td class="val" style="width:180px;">{{ $contract['work_tel'] }}</td>
        </tr>
        <tr>
            <td class="label" style="width:230px;">Exp. Date of Work Permit:</td>
            <td class="val">{{ $contract['wp_exp'] ? $fmtDate($contract['wp_exp']) : 'N/A' }}</td>
            <td class="label" style="width:140px;"></td>
            <td class="val" style="width:180px;"></td>
        </tr>
        <tr>
            <td class="label" style="width:230px;">Name of Reference:</td>
            <td class="val">{{ $contract['ref_name'] }}</td>
            <td class="label" style="width:140px;">Ref. Tel:</td>
            <td class="val" style="width:180px;">{{ $contract['ref_tel'] }}</td>
        </tr>
    </table>
</div>

<div class="hr"></div>

<!-- Contract details -->
<div class="section">
    <div class="contract-title center" style="margin-bottom:6px;">Contract Details</div>
    <div class="small" style="line-height:1.5;">
        I Michele Clarke / Renford Clarke (agent) for R &amp; M Loans, hereby lend {{ $contract['borrower'] }}, a loan of CI{{ $fmt($contract['principal']) }} at {{ number_format($contract['interest_rate'], 0) }}% interest rate.
        <br>
        Total Repayment: {{ $fmt($contract['total']) }}
        <br>
        First Payment Due Date: {{ $fmtDate($contract['first_due']) }}
        <br>
        @if(($contract['installments'] ?? 1) <= 1)
            One payment of {{ $fmt($contract['total']) }}.
        @else
            {{ $contract['installments'] }} payments of {{ $fmt($contract['installment_amount']) }}.
        @endif
        <br><br>
        <strong>Terms and Conditions:</strong> Payment must be made on the due date agreed above. A late fee of CI$2.00 per day will be charged, if payment is not paid two (2) days after the due date.
        <br>
        Should my account(s) become in default, my account may be assigned to a credit bureau/collection bureau for collection and/or court proceedings and I may further be charged with collection fees, legal fees, and/or court costs to be recovered on an indemnity basis.
        <br>
        Signing this document shows that you have agreed with the terms and conditions of this contract.
    </div>
</div>

<div class="section" style="margin-top:16px;">
    <div class="row">
        <div class="cell" style="width:50%;">
            <div class="u">&nbsp;</div>
            <div class="small">Signature of Borrower</div>
            <div class="u" style="margin-top:10px;">&nbsp;</div>
            <div class="small">Date</div>
        </div>
        <div class="cell" style="width:50%;">
            <div class="u">&nbsp;</div>
            <div class="small">Signature of Agent</div>
            <div class="u" style="margin-top:10px;">&nbsp;</div>
            <div class="small">Date</div>
        </div>
    </div>
</div>

<div class="section" style="margin-top:18px;">
    <div class="contract-title center" style="margin-bottom:6px;">Guarantor Details</div>
    <div class="small" style="line-height:1.5;">
        If you {{ !empty($contract['guarantor_name']) ? $contract['guarantor_name'] : '(GUARANTOR)' }} sign the appropriate documents representing the obligation on the above, this is to notify you that if the borrower does not pay the debt, you are obligated to pay the debt up to the full amount. You may also be subject to payment of other changes, including late fees or collection costs, if the borrower does not pay the debt.
    </div>
    <div class="row" style="margin-top:12px;">
        <div class="cell" style="width:60%;">
            <div class="u">&nbsp;</div>
            <div class="small">Signature of Guarantor</div>
        </div>
        <div class="cell" style="width:40%;">
            <div class="u">&nbsp;</div>
            <div class="small">Date</div>
        </div>
    </div>
</div>

<!-- Footer -->
<div class="row" style="position:fixed;bottom:12px;left:2px;right:36px;color:#333;">
    <div class="cell small">Print Date: {{ \Carbon\Carbon::now()->setTimezone($tz)->format('F d, Y g:i A') }}</div>
    <div class="cell right small">Page 1 of 1</div>
</div>
</body>
</html>
