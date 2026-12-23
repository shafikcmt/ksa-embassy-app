@extends('layouts.agency-app')
@section('title', 'HR / Candidates')
@section('page-title', 'HR / Candidates')
{{-- Wide 10-column table: use the full screen width so values stay on one line. --}}
@section('full-width', '1')

@php
    $active      = $statusCounts['active'] ?? 0;
    $inactive    = $statusCounts['inactive'] ?? 0;
    $blacklisted = $statusCounts['blacklisted'] ?? 0;

    // Data payload for the quick-preview slide-over — built from rows already
    // loaded in this list (no extra query / no backend endpoint).
    $previewData = fn($hr) => [
        'name'        => $hr->full_name_en,
        'nameAr'      => $hr->full_name_ar ?? '',
        'initial'     => strtoupper(mb_substr($hr->full_name_en, 0, 1)),
        'status'      => $hr->status,
        'mofa'        => $hr->mofa_new ?: ($hr->mofa_old ?: ''),
        'passport'    => $hr->passport?->passport_number ?: '',
        'agent'       => $hr->agent?->name ?? '',
        'visa'        => $hr->visa?->visa_number ?: '',
        'sponsorId'   => $hr->visa?->sponsor_id ?: '',
        'sponsorName' => $hr->visa?->sponsor_name_ar ?: ($hr->visa?->sponsor_name ?: ''),
        'showUrl'     => route('hr.show', $hr),
        'docsUrl'     => route('hr.documents', $hr),
        'editUrl'     => route('hr.edit', $hr),
        'canEdit'     => auth()->user()->can('update', $hr),
    ];
@endphp

@section('content')
@include('partials.saudi-arabic-font')
<div x-data="{
        del: { open: false, name: '', action: '' },
        preview: {
            open: false, name: '', nameAr: '', initial: '', status: '',
            mofa: '', passport: '', agent: '', visa: '', sponsorId: '', sponsorName: '',
            showUrl: '', docsUrl: '', editUrl: '', canEdit: false
        },
        openPreview(data) { this.preview = { ...this.preview, ...data, open: true }; }
     }">

    {{-- Slim header — title + count on the left, primary action on the right.
         Replaces the old gradient banner to give the table more room and match
         the new dashboard/header aesthetic. --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600">
                <i class="bi bi-person-vcard text-xl"></i>
            </span>
            <div>
                <h1 class="text-lg font-bold text-slate-900">HR / Candidates</h1>
                <p class="text-xs text-slate-500">{{ $totalHr }} total profile{{ $totalHr === 1 ? '' : 's' }}{{ $planLimit > 0 && $planLimit < 9999 ? ' · plan limit '.$planLimit : '' }}</p>
            </div>
        </div>
        @can('create', \App\Models\HrProfile::class)
            <a href="{{ route('hr.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-brand-600 to-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-600/30 transition hover:shadow-md">
                <i class="bi bi-plus-lg"></i> Add HR Profile
            </a>
        @endcan
    </div>

    {{-- Just saved → offer the two print options right away. Looked up inside the
         agency-scoped list query only, so another agency's id can never resolve. --}}
    @php $savedHr = session('saved_hr_id') ? \App\Models\HrProfile::query()->where('agency_id', auth()->user()->agency_id)->find(session('saved_hr_id')) : null; @endphp
    @if(! $savedHr && session('saved_message'))
        <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800"><i class="bi bi-check-circle-fill mr-1.5 text-emerald-500"></i>{{ session('saved_message') }}</div>
    @endif
    @if($savedHr)
        <div x-data="{ show: true }" x-show="show" class="mb-5 flex flex-col gap-3 rounded-2xl border border-emerald-200 bg-gradient-to-r from-emerald-50 to-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-500 text-white shadow-sm"><i class="bi bi-check2-circle text-lg"></i></span>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-slate-900">{{ session('saved_message', 'Saved successfully.') }}</p>
                    <p class="text-xs text-slate-500"><span class="font-semibold uppercase text-slate-700">{{ $savedHr->full_name_en }}</span> · print the application now?</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('hr.print.mofa-application', [$savedHr, 'page' => 1]) }}" target="_blank" class="inline-flex items-center gap-2 rounded-xl border border-brand-200 bg-white px-4 py-2 text-sm font-semibold text-brand-700 shadow-sm transition hover:bg-brand-50">
                    <i class="bi bi-file-earmark"></i> Single Page <span class="rounded-md bg-brand-50 px-1.5 text-xs">Page 1</span>
                </a>
                <a href="{{ route('hr.print.full-file', $savedHr) }}" target="_blank" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-brand-600 to-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-brand-600/30 transition hover:shadow-md">
                    <i class="bi bi-files"></i> Full Document <span class="rounded-md bg-white/20 px-1.5 text-xs">4 Pages</span>
                </a>
                <a href="{{ route('hr.print.mofa-application', $savedHr) }}" target="_blank" title="MOFA Application (3 pages)" aria-label="MOFA Application (3 pages)" class="inline-flex items-center gap-2 rounded-xl border border-violet-200 bg-white px-4 py-2 text-sm font-semibold text-violet-700 shadow-sm transition hover:bg-violet-50">
                    <i class="bi bi-file-earmark-richtext"></i> <span class="rounded-md bg-violet-50 px-1.5 text-xs">3 Pages</span>
                </a>
                <button type="button" @click="show = false" title="Dismiss" class="grid h-9 w-9 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"><i class="bi bi-x-lg"></i></button>
            </div>
        </div>
    @endif

    {{-- Stat cards --}}
    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-ui.stat class="js-fade-card" accentLeft icon="bi-people" tone="brand" label="Total" :value="$totalHr" />
        <x-ui.stat class="js-fade-card" accentLeft icon="bi-person-check" tone="green" label="Active" :value="$active" />
        <x-ui.stat class="js-fade-card" accentLeft icon="bi-person-dash" tone="slate" label="Inactive" :value="$inactive" />
        <x-ui.stat class="js-fade-card" accentLeft icon="bi-person-x" :tone="$blacklisted > 0 ? 'red' : 'slate'" label="Blacklisted" :value="$blacklisted" />
    </div>

    {{-- Filter bar (status / agent / nationality). Search + page size live in the
         table toolbar below; each form carries the other's values as hidden inputs. --}}
    @php $selCls = 'h-10 rounded-xl border-slate-200 bg-slate-50 text-sm transition focus:border-brand-400 focus:bg-white focus:ring-brand-400'; @endphp
    <x-ui.card class="mb-4">
        <form data-ajax-filter data-ajax-group="agency-hr" method="GET" action="{{ route('hr.index') }}" class="grid grid-cols-1 gap-3 p-3 sm:grid-cols-2 lg:grid-cols-4">
            <input type="hidden" name="search" value="{{ request('search') }}">
            <input type="hidden" name="per_page" value="{{ $perPage }}">
            <select name="status" class="{{ $selCls }}">
                <option value="">All status</option>
                @foreach(['active' => 'Active', 'inactive' => 'Inactive', 'blacklisted' => 'Blacklisted'] as $val => $lbl)
                    <option value="{{ $val }}" @selected(request('status') === $val)>{{ $lbl }}</option>
                @endforeach
            </select>
            <select name="agent_id" class="{{ $selCls }}">
                <option value="">All agents</option>
                @foreach($agents as $agent)
                    <option value="{{ $agent->id }}" @selected(request('agent_id') == $agent->id)>{{ $agent->name }}</option>
                @endforeach
            </select>
            <select name="nationality" class="{{ $selCls }}">
                <option value="">All nationalities</option>
                @foreach($nationalities as $nat)
                    <option value="{{ $nat }}" @selected(request('nationality') === $nat)>{{ $nat }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <noscript><x-ui.button type="submit" variant="gradient" class="h-10 flex-1"><i class="bi bi-funnel-fill"></i> Filter</x-ui.button></noscript>
                <x-ui.button data-ajax-link data-ajax-group="agency-hr" :href="route('hr.index')" variant="secondary" size="icon" title="Clear all filters"
                             class="h-10 w-10 shrink-0 hover:border-brand-200 hover:text-brand-600"><i class="bi bi-arrow-counterclockwise"></i></x-ui.button>
            </div>
        </form>
    </x-ui.card>

<div data-ajax-region="results" data-ajax-group="agency-hr">
    {{-- Table toolbar: "Show N entries" + search (DataTables-style) --}}
    <x-ui.card class="overflow-hidden">
        <form data-ajax-filter data-ajax-group="agency-hr" method="GET" action="{{ route('hr.index') }}" class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
            @foreach(['status', 'agent_id', 'nationality'] as $keep)
                @if(request($keep) !== null && request($keep) !== '')<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif
            @endforeach
            <label class="flex items-center gap-2 text-sm text-slate-600">
                Show
                <select name="per_page" class="h-9 rounded-lg border-slate-200 py-0 text-sm focus:border-brand-400 focus:ring-brand-400">
                    @foreach([10, 25, 50, 100] as $n)<option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>@endforeach
                </select>
                entries
            </label>
            <div class="flex w-full items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 sm:w-72" x-data="{ q: @js(request('search') ?? '') }">
                <i class="bi bi-search text-sm text-slate-400"></i>
                <input type="text" name="search" x-model="q" placeholder="Search name, passport, visa, MOFA…"
                       class="h-9 w-full border-0 bg-transparent p-0 text-sm focus:ring-0">
                <button type="button" x-show="q" x-cloak @click="q = ''; $nextTick(() => $el.closest('form').requestSubmit())" title="Clear search"
                        class="grid h-6 w-6 shrink-0 place-items-center rounded-md text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>
        <noscript><button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Apply filters</button></noscript>
        </form>

        {{-- ── Desktop table ───────────────────────────────────── --}}
        @php
            // Icon-only action buttons (name on hover) keep the 10 columns on one line.
            $pill = 'grid h-8 w-8 place-items-center rounded-lg text-sm ring-1 ring-inset transition';
            // Numbers (MOFA / passport / visa / sponsor ID): readable 14px.
            $mono = 'inline-block rounded-md px-2 py-0.5 font-mono text-[0.8rem] font-semibold tracking-wide';
        @endphp
        <div class="hidden overflow-x-auto lg:block">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/80 text-left text-[0.7rem] font-bold uppercase tracking-wider text-slate-500">
                        <th class="whitespace-nowrap px-3 py-3.5">#</th>
                        <th class="whitespace-nowrap px-3 py-3.5">Name</th>
                        <th class="whitespace-nowrap px-3 py-3.5">MOFA ID</th>
                        <th class="whitespace-nowrap px-3 py-3.5">Passport No</th>
                        <th class="whitespace-nowrap px-3 py-3.5">Visa No</th>
                        <th class="whitespace-nowrap px-3 py-3.5">Sponsor ID</th>
                        <th class="whitespace-nowrap px-3 py-3.5">Action</th>
                        <th class="whitespace-nowrap px-3 py-3.5">Sponsor Name</th>
                        <th class="whitespace-nowrap px-3 py-3.5">Profession</th>
                        <th class="whitespace-nowrap px-3 py-3.5">Agent</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($hrProfiles as $hr)
                        <tr class="align-middle transition-colors hover:bg-brand-50/50 {{ $savedHr && $savedHr->id === $hr->id ? 'bg-emerald-50/70' : '' }}">
                            <td class="whitespace-nowrap px-3 py-3">
                                <span class="text-xs font-semibold text-slate-400">{{ $hrProfiles->firstItem() + $loop->index }}</span>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-indigo-600 text-sm font-bold text-white shadow-sm">{{ strtoupper(mb_substr($hr->full_name_en, 0, 1)) }}</span>
                                    <div class="min-w-0">
                                        <a href="{{ route('hr.show', $hr) }}" @click.prevent="openPreview(@js($previewData($hr)))" class="block max-w-[15rem] truncate text-left font-bold uppercase text-slate-800 hover:text-brand-600" title="{{ $hr->full_name_en }}">{{ $hr->full_name_en }}</a>
                                        @php $st = $hr->status ?: 'active'; @endphp
                                        <span class="mt-0.5 inline-flex items-center gap-1 text-[0.7rem] font-semibold capitalize {{ $st === 'active' ? 'text-emerald-600' : ($st === 'blacklisted' ? 'text-rose-600' : 'text-slate-400') }}"><span class="h-1.5 w-1.5 rounded-full {{ $st === 'active' ? 'bg-emerald-500' : ($st === 'blacklisted' ? 'bg-rose-500' : 'bg-slate-300') }}"></span>{{ $st }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 ">@if($m = $hr->mofa_new ?: $hr->mofa_old)<span class="{{ $mono }} bg-rose-50 text-rose-700">{{ $m }}</span>@else<span class="text-slate-300">—</span>@endif</td>
                            <td class="whitespace-nowrap px-3 py-3 ">@if($hr->passport?->passport_number)<span class="{{ $mono }} bg-indigo-50 text-indigo-700">{{ $hr->passport->passport_number }}</span>@else<span class="text-slate-300">—</span>@endif</td>
                            <td class="whitespace-nowrap px-3 py-3 ">@if($hr->visa?->visa_number)<span class="{{ $mono }} bg-slate-100 text-slate-700">{{ $hr->visa->visa_number }}</span>@else<span class="text-slate-300">—</span>@endif</td>
                            <td class="whitespace-nowrap px-3 py-3 ">@if($hr->visa?->sponsor_id)<span class="{{ $mono }} bg-slate-100 text-slate-700">{{ $hr->visa->sponsor_id }}</span>@else<span class="text-slate-300">—</span>@endif</td>
                            <td class="whitespace-nowrap px-3 py-3">
                                <div class="flex flex-nowrap gap-1">
                                    <a href="{{ route('hr.print.mofa-application', [$hr, 'page' => 1]) }}" target="_blank" class="{{ $pill }} bg-sky-50 text-sky-700 ring-sky-200 hover:bg-sky-100" title="MOFA Application, page 1" aria-label="MOFA page 1"><i class="bi bi-file-earmark"></i></a>
                                    <a href="{{ route('hr.print.full-file', $hr) }}" target="_blank" class="{{ $pill }} bg-blue-50 text-blue-700 ring-blue-200 hover:bg-blue-100" title="Print full file (4 pages)" aria-label="Print full file"><i class="bi bi-printer"></i></a>
                                    <a href="{{ route('hr.print.mofa-application', $hr) }}" target="_blank" class="{{ $pill }} bg-violet-50 text-violet-700 ring-violet-200 hover:bg-violet-100" title="MOFA Application (3 pages)" aria-label="MOFA Application"><i class="bi bi-file-earmark-richtext"></i></a>
                                    <a href="{{ route('hr.contract', $hr) }}" class="{{ $pill }} bg-emerald-50 text-emerald-700 ring-emerald-200 hover:bg-emerald-100" title="Contract" aria-label="Contract"><i class="bi bi-file-earmark-text"></i></a>
                                    @can('update', $hr)
                                        <a href="{{ route('hr.edit', $hr) }}" class="{{ $pill }} bg-amber-50 text-amber-700 ring-amber-200 hover:bg-amber-100" title="Edit" aria-label="Edit"><i class="bi bi-pencil"></i></a>
                                    @endcan
                                    @can('delete', $hr)
                                        <button type="button" class="{{ $pill }} bg-rose-50 text-rose-700 ring-rose-200 hover:bg-rose-100" title="Delete" aria-label="Delete"
                                            x-on:click="del.open = true; del.name = @js($hr->full_name_en); del.action = '{{ route('hr.destroy', $hr) }}'"><i class="bi bi-trash"></i></button>
                                    @endcan
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3">
                                {{-- Arabic sponsor name only (English only as a fallback when Arabic is missing).
                                     One line: long names end in "…", full name on hover. --}}
                                @if($hr->visa?->sponsor_name_ar)
                                    <div class="max-w-[12rem] truncate text-sm font-semibold text-rose-700" dir="rtl" lang="ar" title="{{ $hr->visa->sponsor_name_ar }}">{{ $hr->visa->sponsor_name_ar }}</div>
                                @elseif($hr->visa?->sponsor_name)
                                    <div class="max-w-[12rem] truncate text-sm font-medium text-slate-700" title="{{ $hr->visa->sponsor_name }}">{{ $hr->visa->sponsor_name }}</div>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-3">
                                {{-- English profession only (Arabic only as a fallback when English is missing) --}}
                                <div class="max-w-[10rem] truncate text-sm font-medium text-slate-700" title="{{ $hr->visa?->profession_en ?: $hr->visa?->profession_ar }}" @if(! $hr->visa?->profession_en && $hr->visa?->profession_ar) dir="rtl" lang="ar" @endif>{{ $hr->visa?->profession_en ?: ($hr->visa?->profession_ar ?: '—') }}</div>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 font-medium text-slate-700"><div class="max-w-[10rem] truncate" title="{{ $hr->agent?->name }}">{{ $hr->agent?->name ?? 'N/A' }}</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="p-0">
                            <x-ui.empty icon="bi-person-vcard" title="No HR profiles found"
                                message="Try adjusting your search or filters, or add your first candidate profile."
                                :actionUrl="auth()->user()->can('create', \App\Models\HrProfile::class) ? route('hr.create') : null"
                                actionLabel="Add HR Profile" />
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer: "Showing X to Y of Z entries" + pagination (desktop + mobile) --}}
        <div class="hidden flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 text-sm text-slate-500 lg:flex">
            @if($hrProfiles->hasPages())
                {{ $hrProfiles->withQueryString()->links() }}
            @else
                <div>Showing <strong>{{ $hrProfiles->firstItem() ?? 0 }}</strong> to <strong>{{ $hrProfiles->lastItem() ?? 0 }}</strong> of <strong>{{ $hrProfiles->total() }}</strong> entries</div>
            @endif
        </div>
    </x-ui.card>

    {{-- ── Mobile cards ──────────────────────────────────────── --}}
    <div class="mt-3 space-y-3 lg:hidden">
        @forelse($hrProfiles as $hr)
            <x-ui.card class="p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-indigo-600 text-sm font-bold text-white shadow-sm">
                            {{ strtoupper(mb_substr($hr->full_name_en, 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <a href="{{ route('hr.show', $hr) }}" @click.prevent="openPreview(@js($previewData($hr)))" class="block truncate text-left font-semibold text-slate-800">{{ $hr->full_name_en }}</a>
                            @if($hr->full_name_ar)<div class="truncate text-xs text-slate-400" dir="rtl">{{ $hr->full_name_ar }}</div>@endif
                        </div>
                    </div>
                </div>
                <dl class="mt-3 grid grid-cols-2 gap-y-2 text-sm">
                    <div><dt class="text-slate-400">MOFA ID</dt><dd class="font-mono text-slate-700">{{ $hr->mofa_new ?: ($hr->mofa_old ?: '—') }}</dd></div>
                    <div><dt class="text-slate-400">Passport No</dt><dd class="font-mono text-slate-700">{{ $hr->passport?->passport_number ?: '—' }}</dd></div>
                    <div><dt class="text-slate-400">Agent</dt><dd class="font-medium text-slate-700">{{ $hr->agent?->name ?? '—' }}</dd></div>
                    <div><dt class="text-slate-400">Visa No</dt><dd class="font-mono text-slate-700">{{ $hr->visa?->visa_number ?: '—' }}</dd></div>
                    <div><dt class="text-slate-400">Sponsor ID</dt><dd class="font-mono text-slate-700">{{ $hr->visa?->sponsor_id ?: '—' }}</dd></div>
                    <div><dt class="text-slate-400">Sponsor Name</dt><dd class="font-semibold text-rose-700" @if($hr->visa?->sponsor_name_ar) dir="rtl" lang="ar" @endif>{{ $hr->visa?->sponsor_name_ar ?: ($hr->visa?->sponsor_name ?: '—') }}</dd></div>
                    <div class="col-span-2"><dt class="text-slate-400">Profession</dt><dd class="font-medium text-slate-700">{{ $hr->visa?->profession_en ?: ($hr->visa?->profession_ar ?: '—') }}</dd></div>
                </dl>
                @php $mBtn = 'flex flex-1 items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold ring-1 ring-inset transition'; @endphp
                <div class="mt-3 flex gap-2 border-t border-slate-100 pt-3">
                    <a href="{{ route('hr.print.mofa-application', [$hr, 'page' => 1]) }}" target="_blank" class="{{ $mBtn }} bg-sky-50 text-sky-700 ring-sky-200 hover:bg-sky-100" title="MOFA Application, page 1"><i class="bi bi-file-earmark"></i> P1</a>
                    <a href="{{ route('hr.print.full-file', $hr) }}" target="_blank" class="{{ $mBtn }} bg-blue-50 text-blue-700 ring-blue-200 hover:bg-blue-100" title="Full file (4 pages)"><i class="bi bi-printer"></i> Full</a>
                    <a href="{{ route('hr.print.mofa-application', $hr) }}" target="_blank" class="{{ $mBtn }} bg-violet-50 text-violet-700 ring-violet-200 hover:bg-violet-100" title="MOFA Application (3 pages)" aria-label="MOFA Application (3 pages)"><i class="bi bi-file-earmark-richtext"></i> 3P</a>
                    <a href="{{ route('hr.contract', $hr) }}" class="{{ $mBtn }} bg-emerald-50 text-emerald-700 ring-emerald-200 hover:bg-emerald-100"><i class="bi bi-file-earmark-text"></i> Contract</a>
                    @can('update', $hr)
                        <a href="{{ route('hr.edit', $hr) }}" class="{{ $mBtn }} bg-amber-50 text-amber-700 ring-amber-200 hover:bg-amber-100"><i class="bi bi-pencil"></i> Edit</a>
                    @endcan
                    @can('delete', $hr)
                        <button type="button" class="{{ $mBtn }} bg-rose-50 text-rose-700 ring-rose-200 hover:bg-rose-100"
                            x-on:click="del.open = true; del.name = @js($hr->full_name_en); del.action = '{{ route('hr.destroy', $hr) }}'"><i class="bi bi-trash"></i> Delete</button>
                    @endcan
                </div>
            </x-ui.card>
        @empty
            <x-ui.card>
                <x-ui.empty icon="bi-person-vcard" title="No HR profiles found"
                    message="Try adjusting your filters, or add your first candidate profile."
                    :actionUrl="auth()->user()->can('create', \App\Models\HrProfile::class) ? route('hr.create') : null"
                    actionLabel="Add HR Profile" />
            </x-ui.card>
        @endforelse
        @if($hrProfiles->hasPages())
            <div class="pt-1">{{ $hrProfiles->withQueryString()->links() }}</div>
        @endif
    </div>

</div>
    {{-- ── Delete dialog ─────────────────────────────────────── --}}
    <div x-show="del.open" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center p-4" style="display:none">
        <div @click="del.open = false" x-show="del.open" x-transition.opacity class="absolute inset-0 bg-slate-900/50"></div>
        <div x-show="del.open"
             x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             class="relative w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">
            <div class="flex items-start gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-rose-50 text-rose-600"><i class="bi bi-exclamation-triangle text-lg"></i></span>
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Delete HR Profile</h3>
                    <p class="mt-1 text-sm text-slate-500">Delete <strong x-text="del.name"></strong>? This permanently removes all associated passport, visa, clearance and other data.</p>
                </div>
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <x-ui.button type="button" variant="secondary" size="sm" x-on:click="del.open = false">Cancel</x-ui.button>
                <form :action="del.action" method="POST">
                    @csrf @method('DELETE')
                    <x-ui.button type="submit" variant="danger" size="sm"><i class="bi bi-trash"></i> Delete</x-ui.button>
                </form>
            </div>
        </div>
    </div>

    {{-- ── Quick-view slide-over ─────────────────────────────────
         Triage a candidate without leaving the list. Data comes from the row
         already loaded above; the full profile / docs / edit links open the
         real pages. Same overlay + transition pattern as the dialogs above. --}}
    <div x-show="preview.open" x-cloak class="fixed inset-0 z-[70]" style="display:none" @keydown.escape.window="preview.open = false">
        <div @click="preview.open = false" x-show="preview.open" x-transition.opacity class="absolute inset-0 bg-slate-900/50"></div>
        <div x-show="preview.open"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
             class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-xl">

            {{-- Header --}}
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-brand-50 text-base font-bold text-brand-700" x-text="preview.initial"></span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h3 class="truncate text-base font-bold text-slate-900" x-text="preview.name"></h3>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[0.78rem] font-semibold capitalize"
                                  :class="{
                                      'bg-emerald-50 text-emerald-600': preview.status === 'active',
                                      'bg-slate-100 text-slate-500': preview.status === 'inactive',
                                      'bg-rose-50 text-rose-600': preview.status === 'blacklisted'
                                  }" x-text="preview.status"></span>
                        </div>
                        <p class="truncate text-sm text-slate-400" dir="rtl" x-show="preview.nameAr" x-text="preview.nameAr"></p>
                    </div>
                </div>
                <button type="button" @click="preview.open = false" title="Close" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"><i class="bi bi-x-lg"></i></button>
            </div>

            {{-- Body: key fields from the row --}}
            <div class="flex-1 overflow-y-auto px-5 py-4">
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="flex items-start justify-between gap-4 py-2.5"><dt class="text-slate-400">MOFA ID</dt><dd class="text-right font-mono text-xs text-slate-700" x-text="preview.mofa || '—'"></dd></div>
                    <div class="flex items-start justify-between gap-4 py-2.5"><dt class="text-slate-400">Passport No</dt><dd class="text-right font-mono text-xs text-slate-700" x-text="preview.passport || '—'"></dd></div>
                    <div class="flex items-start justify-between gap-4 py-2.5"><dt class="text-slate-400">Agent</dt><dd class="text-right font-medium text-slate-700" x-text="preview.agent || '—'"></dd></div>
                    <div class="flex items-start justify-between gap-4 py-2.5"><dt class="text-slate-400">Visa No</dt><dd class="text-right font-mono text-xs text-slate-700" x-text="preview.visa || '—'"></dd></div>
                    <div class="flex items-start justify-between gap-4 py-2.5"><dt class="text-slate-400">Sponsor ID</dt><dd class="text-right font-mono text-xs text-slate-700" x-text="preview.sponsorId || '—'"></dd></div>
                    <div class="flex items-start justify-between gap-4 py-2.5"><dt class="text-slate-400">Sponsor Name</dt><dd class="text-right font-medium text-slate-700" x-text="preview.sponsorName || '—'"></dd></div>
                </dl>
            </div>

            {{-- Footer actions --}}
            <div class="border-t border-slate-100 px-5 py-4">
                <a :href="preview.showUrl" class="mb-2 flex w-full items-center justify-center gap-2 rounded-lg bg-gradient-to-r from-brand-600 to-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-brand-600/30 transition hover:shadow-md"><i class="bi bi-person-vcard"></i> Open full profile</a>
                <div class="flex gap-2">
                    <a :href="preview.docsUrl" class="flex flex-1 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-brand-200 hover:text-brand-700"><i class="bi bi-file-earmark-pdf"></i> Documents</a>
                    <a x-show="preview.canEdit" :href="preview.editUrl" class="flex flex-1 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-brand-200 hover:text-brand-700"><i class="bi bi-pencil"></i> Edit</a>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Subtle fade + slide-in for the stat cards (Motion One, already bundled).
    // Guarded so a missing bundle never throws — cards stay visible regardless.
    document.addEventListener('DOMContentLoaded', () => {
        if (window.fadeInCards) window.fadeInCards('.js-fade-card');
    });
</script>
@endpush
@endsection
