<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SubscriptionPayment;
use App\Services\SubscriptionPaymentService;
use Illuminate\Http\Request;

class SubscriptionPaymentController extends Controller
{
    public function index()
    {
        return view('super-admin.payments.index', [
            // Waiting payments first.
            'payments' => SubscriptionPayment::with(['agency', 'plan'])
                ->orderByRaw("status = 'pending' DESC")->latest('id')->paginate(30),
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
