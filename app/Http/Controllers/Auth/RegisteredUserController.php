<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AgencyRegistrationService;
use App\Services\ExternalLookup\BairaAgencyLookupService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /** "Find" button: agency details from the public BAIRA directory. */
    public function lookup(Request $request, BairaAgencyLookupService $baira, AgencyRegistrationService $registrations): JsonResponse
    {
        $rl = $request->validate(['rl_number' => ['required', 'regex:/^\d{1,6}$/']])['rl_number'];

        if ($registrations->rlTaken($rl)) {
            return response()->json(['found' => false, 'taken' => true]);
        }
        $found = $baira->find($rl);

        return response()->json($found ? ['found' => true, 'fields' => $found] : ['found' => false]);
    }

    /**
     * Handle an incoming registration request. The account works immediately.
     *
     * @throws ValidationException
     */
    public function store(Request $request, AgencyRegistrationService $registrations): RedirectResponse
    {
        $data = $request->validate([
            'rl_number'   => ['required', 'regex:/^\d{1,6}$/'],
            'agency_name' => ['required', 'string', 'max:255'],
            'name'        => ['required', 'string', 'max:255'],
            'phone'       => ['required', 'string', 'max:30'],
            'address'     => ['required', 'string', 'max:500'],
            'email'       => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password'    => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        if ($registrations->rlTaken($data['rl_number'])) {
            throw ValidationException::withMessages(['rl_number' => 'This RL number is already registered. Please contact us.']);
        }

        $user = $registrations->register($data);
        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect(route('dashboard', absolute: false));
    }
}
