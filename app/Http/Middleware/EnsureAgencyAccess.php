<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAgencyAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // Super admins have no agency of their own — every agency controller
        // would break on a null agency_id. Send them to their own dashboard.
        if ($user->isSuperAdmin()) {
            return redirect()->route('super-admin.dashboard');
        }

        // Super Admin → Settings → Maintenance mode: agencies see the maintenance page.
        if (Setting::get('maintenance_mode', null, '0') === '1') {
            return response()->view('errors.503', [], 503);
        }

        // Agency admin/staff must be assigned to an agency to use this area.
        if (! $user->agency_id || ! $user->agency) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Your account is not assigned to any agency. Please contact Super Admin.',
            ]);
        }

        // The notice page itself must stay reachable, or it redirects to itself forever.
        if ($user->agency->status === 'suspended' && ! $request->routeIs('agency.suspended')) {
            return redirect()->route('agency.suspended');
        }

        if (! $user->is_active) {
            auth()->logout();
            return redirect()->route('login')->withErrors(['email' => 'Your account has been deactivated.']);
        }

        return $next($request);
    }
}
