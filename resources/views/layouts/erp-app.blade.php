<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ERP') — {{ auth()->user()->agency->name ?? 'Agency' }}</title>

    {{-- Icon font only (framework-agnostic), used across the app --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,600,700,800|hind-siliguri:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak]{display:none!important}
        @media (prefers-reduced-motion: reduce){
            *,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important;scroll-behavior:auto!important}
        }
    </style>
    {{-- ERP design layer: one consistent look for every ERP page (page titles,
         cards, tables, sidebar). Scoped to .erp-main / the ERP sidebar and kept
         here as plain CSS because the prebuilt Tailwind bundle is not rebuilt on
         deploy. Visual only — no markup, route or behaviour changes. --}}
    <style>
        .erp-nav-heading { margin: .9rem .75rem .3rem; font-size: .75rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #64748b; }
        .erp-nav-heading:first-child { margin-top: .4rem; }

        /* Page header (x-ui.page-header) — same weight as the Medical/MOFA summaries */
        .erp-main .ui-page-title { font-size: 1.75rem; font-weight: 800; letter-spacing: -.02em; color: #0f172a; }
        .erp-main .ui-page-subtitle { color: #475569; font-size: .95rem; }
        .erp-main .ui-page-icon { background: linear-gradient(135deg, #10b981, #0d9488); color: #fff; box-shadow: 0 6px 16px -6px rgba(13, 148, 136, .55); }

        /* Cards: soft elevation + gentle hover on clickable ones */
        .erp-main .rounded-2xl.border.bg-white,
        .erp-main .rounded-xl.border.bg-white { box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 2px 8px -4px rgba(15, 23, 42, .06); }
        .erp-main a.rounded-2xl.border:hover { box-shadow: 0 8px 22px -12px rgba(15, 23, 42, .25); transform: translateY(-1px); }
        .erp-main a.rounded-2xl.border { transition: box-shadow .15s ease, transform .15s ease, border-color .15s ease; }

        /* Tables: one header style, calm borders, clear row hover */
        .erp-main table thead th { background: #f8fafc; color: #475569; font-size: .78rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; border-bottom: 1px solid #e2e8f0; white-space: nowrap; }
        .erp-main table tbody td { border-color: #f1f5f9; }
        .erp-main table tbody td > span.rounded-full, .erp-main table tbody td > span.rounded-md { white-space: nowrap; }
        .erp-main table tbody tr { transition: background-color .12s ease; }
        .erp-main table tbody tr:hover > td { background-color: rgba(236, 253, 245, .7); }

        /* Inputs / selects: one focus style */
        .erp-main input:not([type=checkbox]):not([type=radio]):focus,
        .erp-main select:focus, .erp-main textarea:focus { border-color: #10b981; box-shadow: 0 0 0 3px rgba(16, 185, 129, .15); outline: none; }
    </style>
    @stack('styles')
    @include('partials.ui-polish')
</head>
<body class="ui h-full bg-slate-50 font-sans text-slate-800 antialiased">

@php
    $authUser = auth()->user();
    $isAdmin  = method_exists($authUser, 'isAgencyAdmin') ? $authUser->isAgencyAdmin() : true;

    // ERP secondary nav. Built pages carry a 'route'; not-yet-built pages carry
    // 'soon' => true and render disabled with a "Soon" badge. Smart Notes reuses
    // the EXISTING agency notes module (no duplicate ERP notes screen).
    $erpNav = [
        ['route' => 'erp.dashboard',   'active' => request()->routeIs('erp.dashboard'),   'icon' => 'bi-speedometer2',      'label' => 'ERP Dashboard'],
        ['heading' => 'Processing'],
        ['route' => 'erp.passengers',  'active' => request()->routeIs('erp.passengers'),    'icon' => 'bi-people',            'label' => 'Passenger List'],
        ['route' => 'erp.medical',     'active' => request()->routeIs('erp.medical*'),     'icon' => 'bi-heart-pulse',       'label' => 'Medical'],
        ['route' => 'erp.mofa',        'active' => request()->routeIs('erp.mofa') || request()->routeIs('erp.mofa.*'),        'icon' => 'bi-file-earmark-text', 'label' => 'MOFA Entry'],
        ['route' => 'erp.mofa-applications.index', 'active' => request()->routeIs('erp.mofa-applications.*'), 'icon' => 'bi-file-earmark-person', 'label' => 'MOFA Application'],
        ['route' => 'erp.double-mofa', 'active' => request()->routeIs('erp.double-mofa*'), 'icon' => 'bi-files',             'label' => 'Double MOFA'],
        ['route' => 'erp.visa-stamping.index', 'active' => request()->routeIs('erp.visa-stamping*', 'erp.stamping*'), 'icon' => 'bi-postage', 'label' => 'Visa Stamping'],
        ['route' => 'erp.bmet.index',  'active' => request()->routeIs('erp.bmet*', 'erp.manpower*'), 'icon' => 'bi-person-check', 'label' => 'BMET Clearance'],
        ['route' => 'erp.delivery',    'active' => request()->routeIs('erp.delivery*'),    'icon' => 'bi-truck',             'label' => 'Delivery'],
        ...(\App\Support\PagePermissions::userCanAccess($authUser, 'attendance')
            ? [['route' => 'attendance.index', 'active' => request()->routeIs('attendance.*'), 'icon' => 'bi-calendar-check', 'label' => 'Attendance']]
            : []),
        ['heading' => 'Accounts'],
        ['route' => 'erp.agent-khata', 'active' => request()->routeIs('erp.agent-khata*'), 'icon' => 'bi-journal-bookmark',  'label' => 'Agent Khata'],
        // "Billing & Payments" dropdown (Invoices + Payment Vouchers) in the slot those two
        // links used to occupy. An entry with 'children' renders as a dropdown that
        // starts OPEN when one of its pages is the current page.
        ['group' => 'Billing & Payments', 'icon' => 'bi-receipt-cutoff', 'children' => [
            ['route' => 'erp.invoices.index',         'active' => request()->routeIs('erp.invoices*'),         'icon' => 'bi-receipt', 'label' => 'Invoices'],
            ['route' => 'erp.payment-vouchers.index', 'active' => request()->routeIs('erp.payment-vouchers*'), 'icon' => 'bi-wallet2', 'label' => 'Payment Vouchers'],
        ]],
        ['route' => 'erp.expenses',    'active' => request()->routeIs('erp.expenses*'),    'icon' => 'bi-cash-coin',         'label' => 'Expenses'],
        ['route' => 'erp.due-list',    'active' => request()->routeIs('erp.due-list*'),    'icon' => 'bi-hourglass-split',   'label' => 'Due List'],
        $isAdmin
            ? ['route' => 'erp.profit-loss', 'active' => request()->routeIs('erp.profit-loss*'), 'icon' => 'bi-graph-up-arrow', 'label' => 'Profit / Loss']
            : ['route' => null, 'soon' => true, 'icon' => 'bi-graph-up-arrow', 'label' => 'Profit / Loss'],
        ['heading' => 'Insights'],
        ['route' => 'erp.reports',     'active' => request()->routeIs('erp.reports*'),     'icon' => 'bi-bar-chart',         'label' => 'Reports'],
        ['route' => 'erp.settings',    'active' => request()->routeIs('erp.settings*'),    'icon' => 'bi-sliders',           'label' => 'ERP Settings'],
        ['route' => 'notes.index',     'active' => false,                                  'icon' => 'bi-journal-text',      'label' => 'Smart Notes'],
    ];

    $erpItem = 'group flex items-center gap-2 whitespace-nowrap rounded-lg px-2.5 py-2 text-sm font-medium transition-colors';
    $erpOn   = 'bg-emerald-50 text-emerald-700';
    $erpOff  = 'text-slate-600 hover:bg-slate-100 hover:text-slate-900';
@endphp

    {{-- Persistent top app-header (SAME component as the agency layout) --}}
    <x-app-header />

    <div x-data="{ erpNav: false }" class="min-h-full">

        {{-- Mobile: toggle for the ERP secondary sidebar (sits under the sticky header) --}}
        <div class="sticky top-16 z-30 flex items-center gap-2 border-b border-slate-200 bg-white px-4 py-2 lg:hidden">
            <button @click="erpNav = true" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-700">
                <i class="bi bi-grid"></i> ERP Sections
            </button>
        </div>

        {{-- Mobile overlay --}}
        <div x-show="erpNav" x-cloak @click="erpNav = false" x-transition.opacity
             class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

        {{-- ERP secondary sidebar — BELOW the persistent header (top-16), light theme --}}
        <aside :class="erpNav ? 'translate-x-0' : '-translate-x-full'"
               class="fixed left-0 top-16 z-40 flex h-[calc(100vh-4rem)] w-60 flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0">
            <div class="flex items-center gap-2.5 border-b border-slate-100 px-4 py-3.5">
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-emerald-500 via-teal-500 to-cyan-600 text-white">
                    <i class="bi bi-cash-stack text-sm"></i>
                </span>
                <div class="truncate text-sm font-bold text-slate-900">ERP</div>
            </div>

            <nav class="flex-1 overflow-y-auto px-2 py-3">
                @foreach($erpNav as $link)
                    @if(isset($link['heading']))
                        <div class="erp-nav-heading">{{ $link['heading'] }}</div>
                    @elseif(isset($link['children']))
                        @php $groupActive = collect($link['children'])->contains(fn ($c) => $c['active'] ?? false); @endphp
                        <div x-data="{ open: @js($groupActive) }" class="my-1"
                             x-on:click.outside="open = @js($groupActive)" x-on:keydown.escape="open = @js($groupActive)">
                            <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()"
                                    @class([$erpItem, 'w-full', $groupActive ? 'text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'])>
                                <i class="bi {{ $link['icon'] }} w-5 text-center text-base {{ $groupActive ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                                <span class="flex-1 text-left">{{ $link['group'] }}</span>
                                <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform duration-200" x-bind:class="open && 'rotate-180'"></i>
                            </button>
                            <div x-show="open" x-transition.opacity x-cloak class="ml-4 mt-0.5 space-y-0.5 border-l border-slate-200 pl-2">
                                @foreach($link['children'] as $child)
                                    <a href="{{ route($child['route']) }}" @click="erpNav = false"
                                       @class([$erpItem, 'py-1.5', $erpOn => ($child['active'] ?? false), $erpOff => ! ($child['active'] ?? false)])>
                                        <i class="bi {{ $child['icon'] }} w-5 text-center text-sm {{ ($child['active'] ?? false) ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                                        <span>{{ $child['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @elseif(($link['soon'] ?? false) || empty($link['route']))
                        <span @class([$erpItem, 'cursor-not-allowed text-slate-400']) aria-disabled="true">
                            <i class="bi {{ $link['icon'] }} w-5 text-center text-base text-slate-300"></i>
                            <span class="flex-1">{{ $link['label'] }}</span>
                            <span class="rounded-full bg-slate-100 px-1.5 py-0.5 text-[0.75rem] font-bold uppercase tracking-wide text-slate-400">Soon</span>
                        </span>
                    @else
                        <a href="{{ route($link['route']) }}" @click="erpNav = false"
                           @class([$erpItem, $erpOn => ($link['active'] ?? false), $erpOff => ! ($link['active'] ?? false)])>
                            <i class="bi {{ $link['icon'] }} w-5 text-center text-base {{ ($link['active'] ?? false) ? 'text-emerald-600' : 'text-slate-400' }}"></i>
                            <span>{{ $link['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            </nav>
        </aside>

        {{-- Content column --}}
        <div class="lg:pl-60">
            <main class="erp-main p-3 sm:p-3.5">
                @if(session('success'))
                    <div x-data="{ show: true }" x-show="show" class="mb-4 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        <i class="bi bi-check-circle-fill mt-0.5 text-emerald-500"></i>
                        <span class="flex-1">{{ session('success') }}</span>
                        <button @click="show = false" class="text-emerald-500 hover:text-emerald-700"><i class="bi bi-x-lg"></i></button>
                    </div>
                @endif
                @if(session('error'))
                    <div x-data="{ show: true }" x-show="show" class="mb-4 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <i class="bi bi-exclamation-circle-fill mt-0.5 text-rose-500"></i>
                        <span class="flex-1">{{ session('error') }}</span>
                        <button @click="show = false" class="text-rose-500 hover:text-rose-700"><i class="bi bi-x-lg"></i></button>
                    </div>
                @endif
                @if($errors->any())
                    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <i class="bi bi-exclamation-circle-fill mr-1.5 text-rose-500"></i>{{ $errors->first() }}
                    </div>
                @endif

                @include('partials.page-tutorials')
                @yield('content')
            </main>
        </div>
    </div>

@stack('scripts')
@include('partials.date-dmy')
</body>
</html>
