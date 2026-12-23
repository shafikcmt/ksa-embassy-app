<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\SubscriptionPayment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** "Renew / Pay": the agency admin reports a payment for Super Admin to verify. */
class SubscriptionPaymentController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->isAgencyAdmin(), 403);
        $agency = auth()->user()->agency;

        return view('agency.payments.index', [
            'agency'   => $agency,
            'current'  => $agency->activeSubscription,
            'plans'    => Plan::active()->where('price', '>', 0)->orderBy('price')->get(),
            'channels' => array_filter([
                'bKash' => Setting::get('bkash_number', null, ''),
                'Nagad' => Setting::get('nagad_number', null, ''),
                'Bank'  => Setting::get('bank_details', null, ''),
            ]),
            'payments' => SubscriptionPayment::with('plan')->where('agency_id', $agency->id)->latest('id')->limit(20)->get(),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->isAgencyAdmin(), 403);
        $request->merge(['trx_id' => strtoupper(trim((string) $request->input('trx_id')))]);

        $data = $request->validate([
            'plan_id'       => ['required', Rule::exists('plans', 'id')->where('is_active', true)],
            'method'        => ['required', Rule::in(array_keys(SubscriptionPayment::METHODS))],
            'sender_number' => ['required', 'string', 'max:20', 'regex:/^[0-9+\- ]+$/'],
            'trx_id'        => ['required', 'string', 'min:6', 'max:40', 'regex:/^[A-Z0-9\-]+$/',
                // A transaction can be claimed once; a rejected one may be sent again.
                Rule::unique('subscription_payments', 'trx_id')->where(fn ($q) => $q->where('status', '!=', 'rejected'))],
        ], ['trx_id.unique' => 'This transaction ID has already been submitted.']);

        $plan = Plan::findOrFail($data['plan_id']);
        abort_unless((float) $plan->price > 0, 422);

        SubscriptionPayment::create($data + [
            'agency_id'    => auth()->user()->agency_id,
            'amount'       => $plan->price,
            'submitted_by' => auth()->id(),
        ]);

        return back()->with('success', 'Payment sent. Your plan starts as soon as we verify it.');
    }
}
