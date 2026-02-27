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
        Loan Status
    </div>
    @if(($meta['from'] ?? false) && ($meta['to'] ?? false))
        <div style="font-size:11px; font-weight:400; margin-top:4px;">Period: {{ $formatPretty($meta['from']) }} to {{ $formatPretty($meta['to']) }}</div>
    @endif
    <div style="height:6px;"></div>
    <div style="border-bottom:3px solid #000; width:100%;"></div>
    <div style="height:6px;"></div>
    <div style="border-bottom:1px solid #000; width:100%;"></div>
</div>

<style>
    .ls-table { table-layout: auto; }
    /* Tighter padding and slightly smaller type so all columns fit */
    .ls-table th, .ls-table td { padding: 1.5px 3px; font-size: 8px; line-height: 1.25; vertical-align: middle; }
    .ls-table thead th { background: #f5f5f5; text-align: left; white-space: normal; font-size: 7.6px; line-height: 1.15; }
    .right { text-align: right; }
    .center { text-align: center; }
    .nowrap { white-space: nowrap; }
    .ls-client { background: #fafafa; font-weight: 700; }
    /* Narrower, enforced minimums to keep numeric columns compact */
    .ls-code { min-width: 56px; width: 56px; }
    .ls-name { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ls-contract { min-width: 56px; width: 56px; }
    .ls-date { min-width: 60px; width: 60px; }
    .ls-amt { min-width: 56px; width: 56px; }
</style>

<table class="tight ls-table" style="width:100%; margin: 0 auto;">
    <colgroup>
        <col class="ls-code" />
        <col />
        <col class="ls-contract" />
        <col class="ls-amt" />
        <col class="ls-amt" />
        <col class="ls-amt" />
        <col class="ls-amt" />
        <col class="ls-date" />
        <col style="width:64px; min-width:56px;" />
    </colgroup>
    <thead>
        <tr>
            <th class="ls-code">Client #</th>
            <th class="ls-name">Client Name</th>
            <th class="ls-contract">Contract</th>
            <th class="ls-amt right">Loan Total</th>
            <th class="ls-amt right">Penalty</th>
            <th class="ls-amt right">Payment</th>
            <th class="ls-amt right">Balance</th>
            <th class="ls-date">Issue Date</th>
            <th class="nowrap">Loan Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse(($groups ?? []) as $g)
            <tr class="ls-client">
                <td class="ls-code">{{ $g['client_code'] }}</td>
                <td class="ls-name">{{ $g['client_name'] }}</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            @foreach(($g['rows'] ?? []) as $r)
                <tr>
                    <td></td>
                    <td></td>
                    <td class="nowrap">{{ $r['contract_number'] }}</td>
                    <td class="right nowrap">${{ number_format((float)($r['loan_total'] ?? 0), 2) }}</td>
                    <td class="right nowrap">${{ number_format((float)($r['penalty'] ?? 0), 2) }}</td>
                    <td class="right nowrap">${{ number_format((float)($r['payment'] ?? 0), 2) }}</td>
                    <td class="right nowrap">${{ number_format((float)($r['balance'] ?? 0), 2) }}</td>
                    <td class="nowrap">{{ $formatPretty($r['issue_date']) }}</td>
                    <td class="nowrap">{{ $r['status'] }}</td>
                </tr>
            @endforeach
        @empty
            <tr>
                <td colspan="9" class="center">No loans issued in this period.</td>
            </tr>
        @endforelse
    </tbody>
    @if(isset($totals))
    <tfoot>
        <tr>
            <td colspan="3" class="right" style="font-weight:700;">TOTALS:</td>
            <td class="right" style="font-weight:700;">${{ number_format((float)($totals['loan_total'] ?? 0), 2) }}</td>
            <td class="right" style="font-weight:700;">${{ number_format((float)($totals['penalty'] ?? 0), 2) }}</td>
            <td class="right" style="font-weight:700;">${{ number_format((float)($totals['payment'] ?? 0), 2) }}</td>
            <td class="right" style="font-weight:700;">${{ number_format((float)($totals['balance'] ?? 0), 2) }}</td>
            <td colspan="2"></td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection
