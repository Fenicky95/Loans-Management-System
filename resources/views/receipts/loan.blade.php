<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Loan Receipt</title>
    <style>
        @page { margin: 20px 30px 30px 30px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
        .center { text-align: center; }
        .left { text-align: left; }
        .right { text-align: right; }
        .line { border-top: 3px solid #000; margin: 8px 0; }
        .box { border: 1px solid #000; padding: 10px; }
        .row { display: table; width: 100%; table-layout: fixed; }
        .cell { display: table-cell; vertical-align: top; }
        .row.align-middle .cell { vertical-align: middle; }
        .label { font-weight: 700; width: 140px; }
        .spacer { height: 10px; }
        .u-line { border-bottom: 2px solid #000; height: 1px; margin-top: 18px; }
            /* Amount styling */
            .amount-label { font-size: 13px; font-weight: 700; }
            .amount-box { text-align: center; font-size: 18px; font-weight: 700; padding: 8px 10px; }
    </style>
</head>
<body>
@php
    // Embed logo inline with fallback for packaged apps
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
    
    // Fallback: embedded default logo (small R&M placeholder)
    if (!$logoDataUrl) {
        // Simple PNG placeholder - replace with your actual logo base64
        $logoDataUrl = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';
    }
    $fmt = function($n){ return '$' . number_format((float)$n, 2); };

    // Number to words (integer dollars only)
    $numToWords = function($num) use (&$numToWords) {
        $num = (int) $num;
        if ($num === 0) return 'zero';
        $units = ['','one','two','three','four','five','six','seven','eight','nine','ten','eleven','twelve','thirteen','fourteen','fifteen','sixteen','seventeen','eighteen','nineteen'];
        $tens = ['','', 'twenty','thirty','forty','fifty','sixty','seventy','eighty','ninety'];
        $scales = [1000000000 => 'billion', 1000000 => 'million', 1000 => 'thousand', 100 => 'hundred'];
        $words = [];
        foreach ($scales as $value => $label) {
            if ($num >= $value) {
                $count = (int) floor($num / $value);
                $words[] = $numToWords($count) . ' ' . $label;
                $num = $num % $value;
            }
        }
        if ($num >= 20) {
            $words[] = $tens[(int) floor($num/10)] . (($num%10)? '-' . $units[$num%10] : '');
        } elseif ($num > 0) {
            $words[] = $units[$num];
        }
        return implode(' ', $words);
    };

    $amtVal = (float)($display['amount'] ?? 0);
    $dollars = (int) floor($amtVal + 1e-8);
    $cents = (int) round(($amtVal - $dollars) * 100);
    $amountWords = trim(ucwords($numToWords($dollars))) . ' and ' . str_pad((string)$cents, 2, '0', STR_PAD_LEFT) . '/100';
@endphp

<div class="row">
    <div class="cell" style="width: 160px;">
        @if($logoDataUrl)
            <img src="{{ $logoDataUrl }}" alt="Loans Management System" style="height: 80px; object-fit: contain;">
        @endif
    </div>
    <div class="cell center">
        <div style="font-size: 24px; font-weight: 700;">R &amp; M Loans</div>
        <div style="font-size: 14px;">80 Elizabethan Square, George Town, Grand Cayman, Cayman Islands</div>
        <div style="font-size: 14px;">Number: (345)328-6172, (345)328-6173</div>
        <div style="height: 10px;"></div>
        <div style="font-size: 20px; font-weight: 700;">Loan Receipt</div>
    </div>
    <div class="cell" style="width: 160px;"></div>
</div>

<div class="line"></div>

<!-- Framed receipt content -->
<div class="box">
    <div class="row align-middle">
        <div class="cell label">Date:</div>
        <!-- Center-aligned block so its left edge lines up with the name/address block below -->
        <div class="cell" style="text-align:center;">
            <div style="display:inline-block; min-width:220px; text-align:left;">
                {{ (new \Carbon\Carbon($display['date'] ?? 'now'))->format('d-F-Y') }}
            </div>
        </div>
        <div class="cell right" style="width: 140px; font-weight:700;">No:</div>
        <div class="cell right" style="width: 160px;">{{ $display['contract_number'] ?? '' }}</div>
    </div>

    <div class="spacer"></div>

    <div class="row align-right">
        <div class="cell label">&nbsp;</div>
        <div class="cell"></div>
           <div class="cell right amount-label" style="width: 140px;">Amount:</div>
        <div class="cell right" style="width: 100px;">
              <div class="box amount-box">{{ $fmt($display['amount'] ?? 0) }}</div>
        </div>
    </div>

    <div class="spacer"></div>

    <div class="row">
        <div class="cell label">Received From:</div>
        <!-- Centered name/address block in the middle of the box -->
        <div class="cell" style="text-align:center;">
            <div style="display:inline-block; min-width:220px; text-align:left;">
                <div>{{ $display['client_name'] ?? '' }}</div>
                @if(($display['address_1'] ?? '') !== '')
                    <div>{{ $display['address_1'] }}</div>
                @endif
                @if(($display['address_2'] ?? '') !== '')
                    <div>{{ $display['address_2'] }}</div>
                @endif
            </div>
        </div>
        <!-- Reserve the same right-side columns used by No/Amount so the center truly sits in the middle -->
        <div class="cell" style="width: 140px;"></div>
        <div class="cell" style="width: 160px;"></div>
    </div>

    <div class="spacer"></div>
    <!-- Removed amount-in-words row per request -->

    <div class="spacer" style="height: 24px;"></div>

    <div class="row align-middle">
        <div class="cell label">Received By:</div>
        <!-- Extend the signature line farther to the right by using the full middle cell width -->
        <div class="cell"><div class="u-line"></div></div>
        <div class="cell right" style="width: 160px;">Dollars</div>
    </div>
</div>
</body>
</html>
