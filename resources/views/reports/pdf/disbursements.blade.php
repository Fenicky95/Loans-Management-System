@extends('reports.pdf.layout')

@section('content')
@php
    $formatPretty = function ($val) {
        try {
            if ($val instanceof \DateTimeInterface) {
                return $val->format('F d, Y');
            }
            if (is_string($val) && strlen($val)) {
                return \Carbon\Carbon::parse($val)->format('F d, Y');
            }
        } catch (\Throwable $e) {
            // fall back to raw string if parsing fails
        }
        return (string) $val;
    };
@endphp
<div class="header-inline" style="margin-bottom: 10px;">
    <div style="font-size:22px; font-weight:700;">Loans Management System</div>
    <div style="font-size:12px;">Address</div>
    <div style="font-size:12px;">Number</div>
    <div style="height:6px;"></div>
    <div style="font-size:16px; font-weight:700; border-bottom:3px solid #000; display:inline-block; padding-bottom:4px;">
        List of Disbursement by Date
    </div>
    @if(($meta['from'] ?? false) && ($meta['to'] ?? false))
        <div style="font-size:11px; font-weight:400; margin-top:4px;">Period: {{ $formatPretty($meta['from']) }} to {{ $formatPretty($meta['to']) }}</div>
    @endif
    <div style="height:6px;"></div>
    <div style="border-bottom:3px solid #000; width:100%;"></div>
    <div style="height:6px;"></div>
    <div style="border-bottom:1px solid #000; width:100%;"></div>
</div>

<table class="tight">
    <thead>
        <tr>
            <th style="width:30px;" class="center nowrap">#</th>
            <th style="width:70px;" class="nowrap">Client #</th>
            <th style="width:90px;" class="nowrap">Client Name</th>
            <th style="width:90px;" class="nowrap">Contact</th>
            <th style="width:100px;" class="nowrap">Disbursement Date</th>
            <th style="width:80px;" class="right nowrap">Loan Amt.</th>
        </tr>
    </thead>
    <tbody>
        @forelse(($rows ?? []) as $idx => $r)
            <tr>
                <td class="center nowrap">{{ $idx + 1 }}</td>
                <td class="nowrap">{{ $r['client_code'] }}</td>
                <td class="nowrap">{{ $r['client_name'] }}</td>
                <td class="nowrap">{{ $r['contact'] }}</td>
                <td class="nowrap">{{ $formatPretty($r['date']) }}</td>
                <td class="right nowrap">${{ number_format((float)$r['amount'], 2) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="center">No disbursements found for this period.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<table style="margin-top:10px; border:0;">
    <tr>
        <td style="border:0;" colspan="4"></td>
        <td style="border:0; text-align:right; font-weight:700;">Total Amount Due:&nbsp;</td>
        <td style="border:0; border-top:2px solid #000; border-bottom:2px solid #000; text-align:right; font-weight:700;">${{ number_format((float)($totals['amount'] ?? 0), 2) }}</td>
    </tr>
    <tr><td style="border:0; height:6px;" colspan="6"></td></tr>
</table>
@endsection
