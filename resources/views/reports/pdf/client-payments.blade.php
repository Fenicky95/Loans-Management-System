@extends('reports.pdf.layout')

@section('content')
@php
    $formatPretty = function ($val) {
        try {
            if ($val instanceof \DateTimeInterface) {
                return (new \Carbon\Carbon($val))->format('d-M-Y');
            }
            if (is_string($val) && strlen($val)) {
                return \Carbon\Carbon::parse($val)->format('d-M-Y');
            }
        } catch (\Throwable $e) {}
        return (string) $val;
    };
@endphp

<div class="header-inline" style="margin-bottom: 10px;">
    <div style="font-size:22px; font-weight:700;">Loans Management System</div>
    <div style="font-size:12px;">Address</div>
    <div style="font-size:12px;">Number</div>
    <div style="height:6px;"></div>
    <div style="font-size:16px; font-weight:700; border-bottom:3px solid #000; display:inline-block; padding-bottom:4px;">
        Contract and Payment History
    </div>
    <div style="height:6px;"></div>
    <div style="border-bottom:3px solid #000; width:100%;"></div>
    <div style="height:6px;"></div>
    <div style="border-bottom:1px solid #000; width:100%;"></div>
</div>

<style>
    .cp-top th, .cp-top td { font-size: 9px; padding: 3px 4px; }
    .cp-top thead th { text-align: left; border-bottom: 2px solid #000; }
    .cp-top tbody td { border-bottom: 1px solid #ddd; }

    .cp-table { table-layout: auto; }
    .cp-table th, .cp-table td { padding: 2px 3px; font-size: 8px; line-height: 1.25; vertical-align: middle; }
    .cp-table thead th { background: #f7f7f7; font-size: 7.8px; white-space: nowrap; }
    .right { text-align: right; }
    .nowrap { white-space: nowrap; }
    .muted { color: #333; }

    .cp-contract-row td { padding-top: 8px; font-weight: 700; }
    .cp-grand { font-weight: 700; }
    .cp-grand .line { border-top: 2px solid #000; margin-top: 2px; }
    .cp-grand .line2 { border-top: 2px solid #000; margin-top: 1px; }
</style>

<!-- Client header row -->
<table class="cp-top" style="width:100%; margin-bottom: 10px;">
    <thead>
        <tr>
            <th style="width: 15%;">Client #</th>
            <th>Client Name</th>
            <th style="width: 25%;">Contact</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="nowrap">{{ $client['client_code'] ?? '' }}</td>
            <td class="nowrap">{{ $client['client_name'] ?? '' }}</td>
            <td class="nowrap">{{ $client['contact'] ?? '' }}</td>
        </tr>
    </tbody>
</table>

<!-- Contract payments table -->
<table class="tight cp-table" style="width:100%;">
    <thead>
        <tr>
            <th>Contract</th>
            <th style="width: 18%;">Payment Date</th>
            <th style="width: 14%;" class="right">Payment</th>
            <th style="width: 14%;" class="right">Penalty</th>
            <th style="width: 18%;" class="right">Total Collected</th>
        </tr>
    </thead>
    <tbody>
        @forelse(($groups ?? []) as $g)
            <tr class="cp-contract-row">
                <td colspan="5">
                    Contract Number :{{ $g['contract_number'] }}
                    - Loan Status: {{ $g['loan_status'] }}
                    - Total: ${{ number_format((float)($g['totals']['collected'] ?? 0), 2) }}
                </td>
            </tr>
            @foreach(($g['rows'] ?? []) as $r)
                <tr>
                    <td></td>
                    <td class="nowrap">{{ $formatPretty($r['payment_date']) }}</td>
                    <td class="right nowrap">${{ number_format((float)($r['payment'] ?? 0), 2) }}</td>
                    <td class="right nowrap">${{ number_format((float)($r['penalty'] ?? 0), 2) }}</td>
                    <td class="right nowrap">${{ number_format((float)($r['collected'] ?? 0), 2) }}</td>
                </tr>
            @endforeach
            <tr>
                <td></td>
                <td></td>
                <td></td>
                <td class="right cp-grand">Contract Grand Total:</td>
                <td class="right cp-grand">
                    <div class="line"></div>
                    ${{ number_format((float)($g['totals']['collected'] ?? 0), 2) }}
                    <div class="line2"></div>
                </td>
            </tr>
            <tr><td colspan="5" style="height:8px;"></td></tr>
        @empty
            <tr>
                <td colspan="5" style="text-align:center; padding:6px 0;">No payments found for this client.</td>
            </tr>
        @endforelse
    </tbody>
    @if(isset($totals))
    <tfoot>
        <tr>
            <td colspan="2" class="right" style="font-weight:700;">Totals:</td>
            <td class="right" style="font-weight:700;">${{ number_format((float)($totals['payment'] ?? 0), 2) }}</td>
            <td class="right" style="font-weight:700;">${{ number_format((float)($totals['penalty'] ?? 0), 2) }}</td>
            <td class="right" style="font-weight:700;">${{ number_format((float)($totals['collected'] ?? 0), 2) }}</td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection
