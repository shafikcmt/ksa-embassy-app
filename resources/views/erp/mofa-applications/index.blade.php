@extends('layouts.erp-app')
@section('title', 'MOFA Application')
@section('content')
@include('erp.mofa-applications._styles')
<div class="ma">
    <div class="ma-top">
        <div>
            <h1>MOFA Application</h1>
            <div class="ma-sub">Embassy-format application printout — separate from MOFA Entry.</div>
        </div>
        <a class="ma-btn primary" href="{{ route('erp.mofa-applications.create') }}"><i class="bi bi-plus-lg"></i> New Application</a>
    </div>

    {{-- Browser extension (auto-fetch from Enjaz) --}}
    <div class="ma-card ext off" id="extBox" data-token-url="{{ route('erp.mofa-applications.extension.token') }}" data-csrf="{{ csrf_token() }}">
        <div style="flex:1;min-width:240px">
            <strong id="extTitle"><i class="bi bi-plug"></i> Auto-fetch from Enjaz: extension not detected</strong>
            <div class="hint" id="extHelp">Install the VisaDeskPro browser extension, log in to Enjaz yourself once, then send each visa result to this page with one click.</div>
        </div>
        <a class="ma-btn blue" id="extInstall" href="{{ $storeUrl ?: route('erp.mofa-applications.extension.download') }}" @if($storeUrl) target="_blank" rel="noopener" @endif><i class="bi bi-download"></i> {{ $storeUrl ? 'Install extension' : 'Download extension (ZIP)' }}</a>
        <button type="button" class="ma-btn primary" id="extConnect" style="display:none"><i class="bi bi-link-45deg"></i> Connect</button>
        <form method="POST" action="{{ route('erp.mofa-applications.extension.revoke') }}" id="extRevoke" style="display:none">@csrf @method('DELETE')<button class="ma-btn danger" type="submit">Disconnect</button></form>
    </div>
    <details class="ma-card" style="margin-top:-6px">
        <summary style="cursor:pointer;font-weight:600">How to install the ZIP (no Chrome Web Store needed)</summary>
        <ol class="hint" style="margin:8px 0 0 18px;line-height:1.7;font-size:13.5px">
            <li>Download the ZIP and extract it to a folder (keep the folder).</li>
            <li>In Chrome/Edge open <code>chrome://extensions</code> and turn on <b>Developer mode</b>.</li>
            <li>Click <b>Load unpacked</b> and choose the extracted folder.</li>
            <li>Come back to this page — the box above turns green; press <b>Connect</b> once.</li>
            <li>Log in to Enjaz yourself (OTP/CAPTCHA as usual). On a visa/application result page press <b>Send to VisaDeskPro</b>.</li>
        </ol>
    </details>

    <form method="GET" class="ma-card" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        <input class="in" style="max-width:320px" type="search" name="q" value="{{ $q }}" placeholder="Search name, passport, application no, visa">
        <select class="in" style="max-width:160px" name="status">
            <option value="">All ({{ $counts->sum() }})</option>
            <option value="draft" @selected($status==='draft')>Draft ({{ $counts['draft'] ?? 0 }})</option>
            <option value="ready" @selected($status==='ready')>Ready ({{ $counts['ready'] ?? 0 }})</option>
        </select>
        <button class="ma-btn" type="submit"><i class="bi bi-search"></i> Search</button>
    </form>

    <div class="ma-card" style="padding:0;overflow:auto">
        <table class="tb">
            <thead><tr><th>Photo</th><th>Name</th><th>Passport</th><th>Application No</th><th>Date</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($apps as $a)
                <tr>
                    <td style="width:54px">@if($a->photo_path)<img src="{{ route('erp.mofa-applications.photo', $a) }}" alt="" style="width:38px;height:48px;object-fit:cover;border-radius:4px">@else<span class="bd" style="background:#fef3c7;color:#92400e" title="Fills automatically when you are logged in to Enjaz">Photo pending</span>@endif</td>
                    <td><strong>{{ $a->name }}</strong>@if($a->source === 'extension')<span class="bd src-ext" style="margin-left:6px">from Enjaz</span>@endif</td>
                    <td>{{ $a->passport_no }}</td>
                    <td>{{ $a->application_no ?: '—' }}</td>
                    <td>{{ $a->application_date?->format('d-M-Y') ?? '—' }}</td>
                    <td><span class="bd {{ $a->status }}">{{ ucfirst($a->status) }}</span></td>
                    <td style="white-space:nowrap;text-align:right">
                        <a class="ma-btn" href="{{ route('erp.mofa-applications.show', $a) }}" target="_blank" rel="noopener"><i class="bi bi-printer"></i> Print</a>
                        <a class="ma-btn" href="{{ route('erp.mofa-applications.edit', $a) }}"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('erp.mofa-applications.destroy', $a) }}" style="display:inline" onsubmit="return confirm('Delete this application?')">@csrf @method('DELETE')<button class="ma-btn danger" type="submit"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;padding:30px;color:#64748b">No applications yet. Click <b>New Application</b> or send one from the extension.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:10px">{{ $apps->links() }}</div>
</div>
@include('erp.mofa-applications._bridge')
@endsection
