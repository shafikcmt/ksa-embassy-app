<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SubscriptionPayment;
use App\Services\SubscriptionPaymentService;
use Illuminate\Http\Request;

class SubscriptionPaymentController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected'], true) ? $request->query('status') : null;

        return view('super-admin.payments.index', [
            'status' => $status,
            'counts' => SubscriptionPayment::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            // Waiting payments first.
            'payments' => SubscriptionPayment::with(['agency', 'plan'])
                ->when($status, fn ($q) => $q->where('status', $status))
                ->orderByRaw("status = 'pending' DESC")->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    public function approve(SubscriptionPayment $payment, SubscriptionPaymentService $service)
    {
        $service->approve($payment, auth()->id());
        AuditLog::record('approve_subscription_payment', $payment);

        return back()->with('success', 'Payment approved and plan activated.');
    }

    public function reject(Request $request, SubscriptionPayment $payment, SubscriptionPaymentService $service)
    {
        $data = $request->validate(['admin_note' => 'nullable|string|max:255']);
        $service->reject($payment, auth()->id(), $data['admin_note'] ?? null);
        AuditLog::record('reject_subscription_payment', $payment);

        return back()->with('success', 'Payment rejected.');
    }
}
