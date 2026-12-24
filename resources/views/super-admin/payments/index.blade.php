@extends('layouts.super-admin-app')
@section('title', 'Payments')
@section('page-title', 'Payments')

@section('content')
<x-ui.page-header title="Payments" subtitle="Match the transaction ID, amount and number with your statement, then approve." icon="bi-cash-stack" />
<div class="mb-4 flex flex-wrap gap-2">
    @foreach([null => 'All', 'pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
        @php $on = $status === ($key ?: null); @endphp
        <a href="{{ route('super-admin.payments.index', $key ? ['status' => $key] : []) }}"
           class="rounded-full px-4 py-1.5 text-sm font-semibold {{ $on ? 'bg-brand-600 text-white' : 'border border-slate-300 bg-white text-slate-600 hover:border-brand-400' }}">
            {{ $label }}<span class="ml-1.5 opacity-70">{{ $key ? ($counts[$key] ?? 0) : $counts->sum() }}</span>
        </a>
    @endforeach
</div>
<div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-soft">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-left text-slate-500"><tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Agency</th><th class="px-4 py-3">Plan</th><th class="px-4 py-3">Amount</th><th class="px-4 py-3">Method / Number</th><th class="px-4 py-3">TrxID</th><th class="px-4 py-3">Status</th></tr></thead>
        <tbody>
        @forelse($payments as $p)
            <tr class="border-t border-slate-100">
                <td class="whitespace-nowrap px-4 py-3">{{ $p->created_at->format('d M Y H:i') }}</td>
                <td class="px-4 py-3 font-semibold">@if($p->agency)<a href="{{ route('super-admin.agencies.show', $p->agency) }}" class="hover:text-brand-600">{{ $p->agency->name }}</a>@endif</td>
                <td class="px-4 py-3">{{ $p->plan?->name }}</td>
                <td class="px-4 py-3">{{ number_format($p->amount) }}</td>
                <td class="px-4 py-3">{{ \App\Models\SubscriptionPayment::METHODS[$p->method] ?? $p->method }}<div class="text-slate-500">{{ $p->sender_number }}</div></td>
                <td class="px-4 py-3 font-mono font-semibold">{{ $p->trx_id }}</td>
                <td class="px-4 py-3">
                    @if($p->status === 'pending')
                        <div class="flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('super-admin.payments.approve', $p) }}" onsubmit="return confirm('Money received? Activate the plan.')">@csrf @method('PATCH')<button class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Approve</button></form>
                            <form method="POST" action="{{ route('super-admin.payments.reject', $p) }}" onsubmit="this.admin_note.value = prompt('Reason for rejecting?') ?? ''; return this.admin_note.value !== ''">@csrf @method('PATCH')<input type="hidden" name="admin_note"><button class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-semibold text-rose-600">Reject</button></form>
                        </div>
                    @else
                        <x-ui.badge :tone="$p->status === 'approved' ? 'green' : 'red'">{{ ucfirst($p->status) }}</x-ui.badge>
                        @if($p->admin_note)<div class="mt-1 text-xs text-slate-500">{{ $p->admin_note }}</div>@endif
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No payments here.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $payments->links() }}</div>
@endsection
