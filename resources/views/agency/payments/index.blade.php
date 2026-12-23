@extends('layouts.agency-app')
@section('title', 'Renew / Pay')
@section('page-title', 'Renew / Pay')

@section('content')
@php($in = 'w-full rounded-lg border-slate-300 text-sm')
<div class="mx-auto max-w-3xl space-y-5">
    @if(session('success'))<div class="rounded-lg bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>@endif

    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="text-sm text-slate-500">Current plan</div>
        @if($current && $current->isActive())
            <div class="text-lg font-bold text-slate-900">{{ $current->plan?->name }} — until {{ $current->end_date->format('d M Y') }}</div>
        @else
            <div class="text-lg font-bold text-rose-600">No active plan</div>
        @endif
    </div>

    @if($channels)
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="mb-2 font-bold text-slate-900">1. Send the money</h2>
            @foreach($channels as $name => $number)
                <div class="flex justify-between gap-4 py-1 text-sm"><span class="text-slate-500">{{ $name }}</span><span class="whitespace-pre-line text-right font-mono font-semibold">{{ $number }}</span></div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('subscription.payments.store') }}" class="rounded-xl border border-slate-200 bg-white p-5">
        @csrf
        <h2 class="mb-3 font-bold text-slate-900">2. Tell us the transaction</h2>
        @if($plans->isEmpty())
            <p class="text-sm text-slate-500">No paid plan is available yet. Please contact us.</p>
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Plan
                    <select name="plan_id" class="{{ $in }} mt-1">@foreach($plans as $p)<option value="{{ $p->id }}" @selected(old('plan_id') == $p->id)>{{ $p->name }} — {{ $p->currencySymbol() }}{{ number_format($p->price) }} / {{ $p->duration_days }} days</option>@endforeach</select>
                </label>
                <label class="text-sm font-semibold text-slate-700">Paid with
                    <select name="method" class="{{ $in }} mt-1">@foreach(\App\Models\SubscriptionPayment::METHODS as $k => $l)<option value="{{ $k }}" @selected(old('method') === $k)>{{ $l }}</option>@endforeach</select>
                </label>
                <label class="text-sm font-semibold text-slate-700">Your number
                    <input name="sender_number" value="{{ old('sender_number') }}" required class="{{ $in }} mt-1" placeholder="01XXXXXXXXX">
                </label>
                <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Transaction ID
                    <input name="trx_id" value="{{ old('trx_id') }}" required class="{{ $in }} mt-1 font-mono uppercase">
                </label>
            </div>
            @if($errors->any())<p class="mt-3 text-sm font-medium text-rose-600">{{ $errors->first() }}</p>@endif
            <button type="submit" class="mt-4 rounded-lg bg-brand-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Send for verification</button>
        @endif
    </form>

    @if($payments->isNotEmpty())
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-500"><tr><th class="px-4 py-2">Date</th><th class="px-4 py-2">Plan</th><th class="px-4 py-2">Amount</th><th class="px-4 py-2">TrxID</th><th class="px-4 py-2">Status</th></tr></thead>
                <tbody>
                @foreach($payments as $p)
                    <tr class="border-t border-slate-100"><td class="px-4 py-2">{{ $p->created_at->format('d M Y') }}</td><td class="px-4 py-2">{{ $p->plan?->name }}</td><td class="px-4 py-2">{{ number_format($p->amount) }}</td><td class="px-4 py-2 font-mono">{{ $p->trx_id }}</td>
                        <td class="px-4 py-2 font-semibold">{{ ucfirst($p->status) }}@if($p->admin_note)<div class="font-normal text-slate-500">{{ $p->admin_note }}</div>@endif</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
