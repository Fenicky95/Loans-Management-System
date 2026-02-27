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
        List of Clients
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
            <th>Client Name</th>
            <th>Client ID</th>
            <th style="width:120px;" class="nowrap">Contact</th>
            <th>Email</th>
            <th>Created</th>
        </tr>
    </thead>
    <tbody>
        @forelse(($rows ?? []) as $r)
            <tr>
                <td>{{ $r['client_name'] }}</td>
                <td>{{ $r['client_code'] }}</td>
                <td class="nowrap">{{ $r['contact'] }}</td>
                <td>{{ $r['email'] }}</td>
                <td>{{ $formatPretty($r['created_at']) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="center">No clients found for this period.</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="5">Total clients: {{ $totals['count'] ?? 0 }}</td>
        </tr>
    </tfoot>
</table>
@endsection
