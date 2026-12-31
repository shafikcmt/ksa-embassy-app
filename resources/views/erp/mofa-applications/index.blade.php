@extends('layouts.erp-app')
@section('title', 'MOFA Application')
@section('content')
@include('partials.extension-guide')
@include('erp.mofa-applications._styles')
<div class="ma">
    <div class="ma-top">
        <div>
            <h1>MOFA Application</h1>
            <div class="ma-sub">Embassy-format application printout.</div>
        </div>
        <a class="ma-btn primary" href="{{ route('erp.mofa-applications.create') }}"><i class="bi bi-plus-lg"></i> New Application</a>
    </div>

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
                <tr><td colspan="7" style="text-align:center;padding:30px;color:#64748b">No applications yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:10px">{{ $apps->links() }}</div>
</div>
@include('erp.mofa-applications._bridge')
@endsection
