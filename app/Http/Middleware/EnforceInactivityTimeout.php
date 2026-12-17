<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnforceInactivityTimeout
{
    /**
     * Déconnecte automatiquement l'utilisateur après le délai d'inactivité configuré.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check() || $request->routeIs('logout')) {
            return $next($request);
        }

        $timeout = (int) config('session.inactivity_timeout', 600);
        $lastActivity = (int) $request->session()->get('last_activity_ts', 0);

        if ($timeout > 0 && $lastActivity > 0 && (time() - $lastActivity) > $timeout) {
            $loginPath = route('login', absolute: false);

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() && !$request->header('X-Inertia')) {
                return response()->json([
                    'message' => 'Session expirée pour inactivité.',
                    'redirect' => $loginPath,
                ], 401);
            }

            if ($request->header('X-Inertia')) {
                $request->session()->flash('error', 'Vous avez été déconnecté après 10 minutes d\'inactivité.');
                return Inertia::location($loginPath);
            }

            return redirect($loginPath)
                ->with('error', 'Vous avez été déconnecté après 10 minutes d\'inactivité.');
        }

        $request->session()->put('last_activity_ts', time());

        return $next($request);
    }
}
