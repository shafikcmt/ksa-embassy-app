@extends('layouts.erp-app')
@section('title', 'Passenger List')
@section('content')
@include('erp.mofa-applications._styles')
<style>
.ma .chips{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
.ma .chip{display:inline-flex;gap:7px;align-items:center;padding:6px 12px;border:1px solid #dbe3ec;border-radius:999px;background:#fff;font-size:13.5px;font-weight:600;color:#334155;text-decoration:none}
.ma .chip b{font-weight:700;color:#64748b}
.ma .chip.on{background:#172554;border-color:#172554;color:#fff}.ma .chip.on b{color:#fff}
.ma .bd.ok{background:#d1fae5;color:#065f46}.ma .bd.warn{background:#fef3c7;color:#92400e}
.ma .bd.bad{background:#fee2e2;color:#991b1b}.ma .bd.off{background:#f1f5f9;color:#475569}
.ma .sm{display:block;color:#64748b;font-size:12.5px;margin-top:2px}
.ma .tb td{white-space:nowrap}
@media print{
    @page{size:A4 landscape;margin:8mm}
    aside,header,nav,.no-print{display:none!important}
    body{background:#fff}
    .ma .ma-card{border:0;padding:0;overflow:visible!important}
    .ma table.tb{font-size:10px}.ma .tb td,.ma .tb th{padding:3px 4px;white-space:normal;border:1px solid #cbd5e1}
}
</style>
@php
    $days = fn ($d) => $d === null ? null : ($d < 0 ? abs($d).' days ago' : $d.' days left');
    $tone = fn ($d) => $d === null ? 'off' : ($d < 0 ? 'bad' : ($d <= \App\Services\PassengerBoardService::SOON_DAYS ? 'warn' : 'ok'));
    $stages = ['problem' => ['Problem', 'bad'], 'waiting' => ['Waiting', 'warn'], 'ready' => ['Ready', 'ok'], 'delivered' => ['Delivered', 'off']];
    $keep = array_filter(['q' => $q, 'agent' => $agent]);
@endphp
<div class="ma">
    <div class="ma-top">
        <div>
            <h1>Passenger List</h1>
            <div class="ma-sub">One row per passport, built from HR, Medical, MOFA, Visa, BMET and Delivery records.</div>
        </div>
        <a class="ma-btn no-print" href="{{ route('erp.passengers', $keep + ['filter' => $filter, 'print' => 1]) }}" target="_blank" rel="noopener"><i class="bi bi-printer"></i> Print list</a>
    </div>

    <div class="chips no-print">
        @foreach($filters as $key => $label)
            <a class="chip {{ $filter === $key ? 'on' : '' }}" href="{{ route('erp.passengers', $keep + ['filter' => $key]) }}">{{ $label }} <b>{{ $counts[$key] }}</b></a>
        @endforeach
    </div>

    <form method="GET" class="ma-card no-print" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        <input type="hidden" name="filter" value="{{ $filter }}">
        <input class="in" style="max-width:320px" type="search" name="q" value="{{ $q }}" placeholder="Search name, passport, MOFA no">
        <select class="in" style="max-width:220px" name="agent" onchange="this.form.submit()">
            <option value="">All agents</option>
            @foreach($agents as $a)<option value="{{ $a }}" @selected($agent === (string) $a)>{{ $a }}</option>@endforeach
        </select>
        <button class="ma-btn" type="submit"><i class="bi bi-search"></i> Search</button>
    </form>

    <div class="ma-card" style="padding:0;overflow:auto">
        <table class="tb">
            <thead><tr><th>Passenger</th><th>Agent</th><th>Status</th><th>Medical</th><th>MOFA</th><th>Visa</th><th>BMET</th><th>Police clearance</th><th>Delivery</th></tr></thead>
            <tbody>
            @forelse($passengers as $p)
                @php $medical = $p['medical'] ?? null; $visa = $p['visa'] ?? null; $bmet = $p['bmet'] ?? null; $delivery = $p['delivery'] ?? null; @endphp
                <tr>
                    <td>
                        <strong>{{ $p['name'] ?: '—' }}</strong><span class="sm">{{ $p['passport'] }} · <a class="no-print" href="{{ route('erp.visa-merge', ['passport' => $p['passport']]) }}">Manpower PDF</a></span>
                        @if($p['jobs'])<span class="bd bad" title="HR profile and MOFA application differ">Profession: {{ $p['jobs'][0] }} / {{ $p['jobs'][1] }}</span>@endif
                    </td>
                    <td>{{ $p['agent'] ?: '—' }}</td>
                    <td>
                        <span class="bd {{ $stages[$p['stage']][1] }}">{{ $stages[$p['stage']][0] }}</span>
                        @foreach($p['problems'] as $problem)<span class="sm">{{ $problem }}</span>@endforeach
                    </td>
                    <td>
                        @if($medical)
                            <span class="bd {{ $medical->medical_status === 'fit' ? 'ok' : (in_array($medical->medical_status, ['unfit', 'expired']) ? 'bad' : 'warn') }}">{{ $medical->statusLabel() }}</span>
                            @if($p['medical_days'] !== null)<span class="sm"><span class="bd {{ $tone($p['medical_days']) }}">{{ $days($p['medical_days']) }}</span></span>@endif
                        @else — @endif
                    </td>
                    <td>
                        {{ $p['mofa_no'] ?: '—' }}
                        @if($p['mofa_days'] !== null)<span class="sm">{{ $days($p['mofa_days']) }}</span>@endif
                    </td>
                    <td>
                        @if($visa)
                            {{ $visa->statusLabel() }}
                            @if($p['visa_days'] !== null)<span class="sm"><span class="bd {{ $tone($p['visa_days']) }}">{{ $days($p['visa_days']) }}</span></span>@endif
                        @else — @endif
                    </td>
                    <td>{{ $bmet ? $bmet->statusLabel() : '—' }}</td>
                    <td>
                        @if($p['pcc_no']){{ $p['pcc_no'] }}@if($p['pcc_expired'])<span class="sm"><span class="bd bad">Expired</span></span>@endif
                        @else — @endif
                    </td>
                    <td>{{ $delivery ? $delivery->statusLabel() : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;padding:30px;color:#64748b">No passengers match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="no-print" style="margin-top:10px">{{ $passengers->links() }}</div>
</div>
@if($print)<script>window.addEventListener('load', function () { window.print(); });</script>@endif
@endsection
