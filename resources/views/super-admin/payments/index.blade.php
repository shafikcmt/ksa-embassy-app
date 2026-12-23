@extends('layouts.super-admin-app')
@section('title', 'Payments')
@section('page-title', 'Payments')

@section('content')
<p class="mb-4 text-sm text-slate-500">Match the transaction ID, amount and number with your bKash / Nagad / bank statement, then approve.</p>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-left text-slate-500"><tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Agency</th><th class="px-4 py-3">Plan</th><th class="px-4 py-3">Amount</th><th class="px-4 py-3">Method / Number</th><th class="px-4 py-3">TrxID</th><th class="px-4 py-3">Status</th></tr></thead>
        <tbody>
        @forelse($payments as $p)
            <tr class="border-t border-slate-100">
                <td class="whitespace-nowrap px-4 py-3">{{ $p->created_at->format('d M Y H:i') }}</td>
                <td class="px-4 py-3 font-semibold">{{ $p->agency?->name }}</td>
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
                        <span class="font-semibold">{{ ucfirst($p->status) }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No payments yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $payments->links() }}</div>
@endsection
