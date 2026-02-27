@extends('reports.pdf.layout')

@section('content')
@php
    $formatPretty = function ($val) {
        try {
            if ($val instanceof \DateTimeInterface) {
                return (new \Carbon\Carbon($val))->format('F d, Y');
            }
            if (is_string($val) && strlen($val)) {
                return \Carbon\Carbon::parse($val)->format('F d, Y');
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
        List of Payment by Date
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
    .pm-table { table-layout: auto; }
    .pm-table th, .pm-table td { padding: 3px 6px; font-size: 10px; line-height: 1.3; vertical-align: middle; }
    .pm-table thead th { background: #f5f5f5; text-align: left; }
    .nowrap { white-space: nowrap; }
    .right { text-align: right; }
    .center { text-align: center; }
    .pm-name { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pm-idx { width: 28px; text-align: right; }
    .pm-code { min-width: 64px; }
    .pm-date { min-width: 110px; }
    .pm-amt { min-width: 90px; }
</style>

<table class="tight pm-table" style="width:100%; margin: 0 auto;">
    <thead>
        <tr>
            <th class="pm-idx">#</th>
            <th class="pm-code">Client #</th>
            <th>Client Name</th>
            <th>Contact</th>
            <th class="pm-date">Payment Date</th>
            <th class="pm-amt right">Payment Amt.</th>
        </tr>
    </thead>
    <tbody>
        @php $i = 1; @endphp
        @forelse(($rows ?? []) as $r)
            <tr>
                <td class="pm-idx">{{ $i++ }}</td>
                <td class="nowrap">{{ $r['client_code'] }}</td>
                <td class="pm-name">{{ $r['client_name'] }}</td>
                <td class="nowrap">{{ $r['contact'] }}</td>
                <td class="nowrap">{{ $formatPretty($r['payment_date']) }}</td>
                <td class="right nowrap">${{ number_format((float)($r['payment_amount'] ?? 0), 2) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="center">No payments made in this period.</td>
            </tr>
        @endforelse
    </tbody>
    @if(isset($totals))
    <tfoot>
        <tr>
            <td colspan="5" class="right" style="font-weight:700;">TOTAL:</td>
            <td class="right" style="font-weight:700;">${{ number_format((float)($totals['payment_amount'] ?? 0), 2) }}</td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection
