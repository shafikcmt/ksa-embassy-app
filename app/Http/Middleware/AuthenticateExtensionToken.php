<?php

namespace App\Http\Middleware;

use App\Models\ExtensionToken;
use App\Support\PagePermissions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bearer-token auth for the browser extension (JSON only). Mirrors what the
 * session middleware stack enforces for the ERP area: active user, an assigned,
 * non-suspended agency, and ERP page access. agency_id is ALWAYS taken from the
 * token's user — never from the request body.
 */
class AuthenticateExtensionToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = (string) $request->bearerToken();
        $token = $plain !== '' && strlen($plain) < 100 ? ExtensionToken::findValid($plain) : null;
        $user = $token?->user;

        if (! $token || ! $user || ! $user->is_active || $user->isSuperAdmin()
            || ! $user->agency_id || (int) $user->agency_id !== (int) $token->agency_id
            || ! $user->agency || $user->agency->status === 'suspended') {
            return response()->json(['ok' => false, 'message' => 'Not connected. Open MOFA Application in VisaDeskPro and press Connect.'], 401);
        }

        if (! PagePermissions::userCanAccess($user, 'hr') && ! PagePermissions::userCanAccess($user, 'erp')) {
            return response()->json(['ok' => false, 'message' => 'You do not have access to this.'], 403);
        }

        // Throttle the write bookkeeping to once a minute.
        if (! $token->last_used_at || $token->last_used_at->lt(now()->subMinute())) {
            $token->forceFill(['last_used_at' => now()])->save();
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
