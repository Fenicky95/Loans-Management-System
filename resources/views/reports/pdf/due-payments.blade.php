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
        List of Payments Due
    </div>
    @if(($meta['from'] ?? false) && ($meta['to'] ?? false))
        <div style="font-size:11px; font-weight:400; margin-top:4px;">Period: {{ $formatPretty($meta['from']) }} to {{ $formatPretty($meta['to']) }}</div>
    @endif
    <div style="height:6px;"></div>
    <div style="border-bottom:3px solid #000; width:100%;"></div>
    <div style="height:6px;"></div>
    <div style="border-bottom:1px solid #000; width:100%;"></div>
</div>

<table class="tight" style="width:100%;">
    <thead>
        <tr>
            <th style="width:70px;" class="nowrap">Client #</th>
            <th style="width:180px;" class="nowrap">Client Name</th>
            <th style="width:90px;" class="nowrap">Contact</th>
            <th style="width:110px;" class="nowrap">Payment Due</th>
            <th style="width:140px; text-align:right;" class="right nowrap">Balance</th>
        </tr>
    </thead>
    <tbody>
        @php
            $totalDue = 0;
        @endphp
        @forelse(($groups ?? []) as $g)
            @php
                $weekLabel = $formatPretty(\Carbon\Carbon::parse($g['week_start'] ?? ''));
            @endphp
            <tr>
                <td class="nowrap" style="font-weight:700; border:0;">WEEK OF:</td>
                <td class="nowrap" style="font-weight:700; border:0;">{{ $weekLabel }}</td>
                <td style="border:0;" colspan="3"></td>
            </tr>
            @foreach(($g['items'] ?? []) as $r)
                @php
                    $totalDue += (float)($r['balance'] ?? 0);
                @endphp
                <tr>
                    <td class="nowrap" style="width:70px;">{{ $r['client_code'] }}</td>
                    <td class="nowrap" style="width:180px;">{{ $r['client_name'] }}</td>
                    <td class="nowrap" style="width:90px;">{{ $r['contact'] }}</td>
                    <td class="nowrap" style="width:110px;">{{ $formatPretty($r['payment_due']) }}</td>
                    <td class="right nowrap" style="width:140px; text-align:right;">${{ number_format((float)($r['balance'] ?? 0), 2) }}</td>
                </tr>
            @endforeach
        @empty
            <tr>
                <td colspan="5" class="center">No payments due in this period.</td>
            </tr>
        @endforelse
        @if(($groups ?? []) && count($groups) > 0)
            <tr style="border-top:2px solid #000;">
                <td colspan="4" style="text-align:right; font-weight:700; padding-top:8px;">TOTAL DUE:</td>
                <td class="right nowrap" style="width:140px; text-align:right; font-weight:700; padding-top:8px;">${{ number_format($totalDue, 2) }}</td>
            </tr>
        @endif
    </tbody>
</table>
@endsection
