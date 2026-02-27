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
        Interest Collected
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
    /* Let columns size naturally based on content (no fixed layout) */
    .ic-table { table-layout: auto; }
    /* Slightly smaller text and explicit line-height to prevent any overlap in DomPDF */
    .ic-table th, .ic-table td { padding: 1.5px 0.8px; font-size: 8px; line-height: 1.3; vertical-align: middle; }
    /* Allow wrapping in header so labels fit on two lines without crowding */
    .ic-table thead th { white-space: normal !important; font-size: 7.6px; line-height: 1.15; text-align: center; }
    .ic-table .nowrap { white-space: nowrap; }
    /* Default left alignment for body cells; amounts use .right to align totals */
    .ic-table .right { text-align: right; }
    .ic-table td { text-align: left; }
    .center { text-align: center; }
    /* Truncate overly long names cleanly to avoid collision with next column */
    /* Client name: do not wrap; give it maximum remaining width */
    .ic-name { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: 9px; }
    /* Smaller text utilities for compact columns */
    .ic-small { font-size: 7.6px; }
    /* Column sizing hints: allow growth but keep sensible minimums */
    .ic-w-id { min-width: 38px; width: 42px; }
    .ic-w-contract { min-width: 48px; width: 52px; }
    .ic-w-date { min-width: 50px; width: 54px; }
    .ic-w-amt { min-width: 50px; width: 54px; }
    /* Encourage other columns to stay narrow so Client Name can expand */
    .ic-w-id, .ic-w-contract, .ic-w-date, .ic-w-amt { width: 1%; }
    /* Make Client Name take remaining available width */
    .ic-name-col { width: auto; }
</style>

<table class="tight ic-table" style="width:100%; margin: 0 auto;">
    <colgroup>
        <col class="ic-w-id" />
        <col class="ic-w-contract" />
        <col class="ic-name-col" />
        <col class="ic-w-date" />
        <col class="ic-w-amt" />
        <col class="ic-w-amt" />
        <col class="ic-w-amt" />
        <col class="ic-w-amt" />
    </colgroup>
    <thead>
        <tr>
            <th class="ic-w-id ic-small">Client #</th>
            <th class="ic-w-contract ic-small">Contract #</th>
            <th class="ic-name">Client Name</th>
            <th class="ic-w-date ic-small">Payment Date</th>
            <th class="ic-w-amt ic-small">Payment Amount</th>
            <th class="ic-w-amt ic-small">Interest Amount</th>
            <th class="ic-w-amt ic-small">Penalty Amount</th>
            <th class="ic-w-amt ic-small">Inter/ Pen. Amt</th>
        </tr>
    </thead>
    <tbody>
        @forelse(($rows ?? []) as $r)
            <tr>
                <td class="nowrap ic-small">{{ $r['client_code'] }}</td>
                <td class="nowrap ic-small">{{ $r['contract_number'] }}</td>
                <td class="ic-name">{{ $r['client_name'] }}</td>
                <td class="nowrap ic-small">{{ $formatPretty($r['payment_date']) }}</td>
                <td class="right nowrap ic-small">${{ number_format((float)($r['payment_amount'] ?? 0), 2) }}</td>
                <td class="right nowrap ic-small">${{ number_format((float)($r['interest_amount'] ?? 0), 2) }}</td>
                <td class="right nowrap ic-small">${{ number_format((float)($r['penalty_amount'] ?? 0), 2) }}</td>
                <td class="right nowrap ic-small">${{ number_format((float)($r['interest_plus_penalty'] ?? 0), 2) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="center">No interest collected in this period.</td>
            </tr>
        @endforelse
    </tbody>
    @if(isset($totals))
    <tfoot>
        <tr>
            <td colspan="4" class="right" style="font-weight:700;">Totals:</td>
            <td class="right" style="font-weight:700;">${{ number_format((float)($totals['payment_amount'] ?? 0), 2) }}</td>
            <td class="right" style="font-weight:700;">${{ number_format((float)($totals['interest_amount'] ?? 0), 2) }}</td>
            <td class="right" style="font-weight:700;">${{ number_format((float)($totals['penalty_amount'] ?? 0), 2) }}</td>
            <td class="right" style="font-weight:700;">${{ number_format((float)($totals['interest_plus_penalty'] ?? 0), 2) }}</td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection
