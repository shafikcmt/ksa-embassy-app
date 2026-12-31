@extends('layouts.agency-app')
@section('title', 'Manpower')
@section('content')
@include('partials.extension-guide')
@include('erp.mofa-applications._styles')
<div class="ma">
    <div class="ma-top">
        <div>
            <h1>Manpower</h1>
            <div class="ma-sub">HR passengers. Print the employment contract, or make the e-visa + Enjaz file.</div>
        </div>
    </div>

    <form method="GET" action="{{ route('erp.visa-merge') }}" role="search" class="ma-card">
        <input class="in" type="search" name="q" value="{{ $q }}" placeholder="Search passport, name or company…" aria-label="Search passport, name or company">
    </form>

    <div class="ma-card" style="overflow-x:auto;padding:0">
        <table style="width:100%;border-collapse:collapse;font-size:14px">
            <thead>
                <tr style="text-align:left;color:#64748b;font-size:12px;border-bottom:1px solid #e2e8f0">
                    <th style="padding:12px">SL</th><th style="padding:12px">Passport No.</th><th style="padding:12px">Second Party</th><th style="padding:12px">First Party</th>
                    <th style="padding:12px;text-align:center">Visa Enjaz</th><th style="padding:12px;text-align:right">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($rows as $hr)
                <tr style="border-bottom:1px solid #f1f5f9">
                    <td style="padding:12px;color:#94a3b8">{{ $rows->firstItem() + $loop->index }}</td>
                    <td style="padding:12px;white-space:nowrap">{{ $hr->passport?->passport_number ?: '—' }}</td>
                    <td style="padding:12px">{{ $hr->full_name_en }}</td>
                    <td style="padding:12px">{{ $hr->visa?->sponsor_name ?: '—' }}</td>
                    <td style="padding:12px;text-align:center">
                        @if(in_array($hr->id, $saved))
                            <a href="{{ route('erp.visa-merge.file', $hr) }}" target="_blank" title="Open Visa Enjaz file" aria-label="Open Visa Enjaz file for {{ $hr->full_name_en }}"><i class="bi bi-file-earmark-check-fill" style="font-size:18px;color:#059669"></i></a>
                            <button type="button" class="mp-ic" data-mp="{{ $hr->id }}" title="Fetch again" aria-label="Fetch the file again for {{ $hr->full_name_en }}"><i class="bi bi-arrow-clockwise" style="color:#64748b"></i></button>
                        @else
                            <button type="button" class="mp-ic" data-mp="{{ $hr->id }}" title="Visa Enjaz file" aria-label="Visa Enjaz file for {{ $hr->full_name_en }}"><i class="bi bi-file-earmark-pdf" style="font-size:18px;color:#2563eb"></i></button>
                        @endif
                    </td>
                    <td style="padding:12px;text-align:right;white-space:nowrap">
                        @can('update', $hr)
                            <button type="button" class="mp-ic" data-edit="{{ $hr->id }}" data-passport="{{ $hr->passport?->passport_number }}" data-second="{{ $hr->full_name_en }}" data-first="{{ $hr->visa?->sponsor_name }}" data-url="{{ route('erp.visa-merge.parties', $hr) }}" title="Edit" aria-label="Edit {{ $hr->full_name_en }}" style="margin-right:12px"><i class="bi bi-pencil" style="font-size:16px;color:#d97706"></i></button>
                        @endcan
                        <a href="{{ route('hr.contract', $hr) }}" target="_blank" rel="noopener" title="Employment contract" aria-label="Employment contract for {{ $hr->full_name_en }}"><i class="bi bi-printer" style="font-size:16px;color:#0891b2"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="padding:28px;text-align:center;color:#64748b">{{ $q !== '' ? 'No passenger matches this search.' : 'No passengers in HR yet.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
@include('erp.visa-merge._popups')
{{-- Connects an installed extension here too, so HR-only staff never need the ERP pages. --}}
@include('erp.mofa-applications._bridge')
@endsection
