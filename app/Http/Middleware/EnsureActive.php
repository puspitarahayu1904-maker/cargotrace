<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Deactivated accounts lose access immediately (web sessions and API tokens). */
class EnsureActive
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && ! $u->active) {
            if ($request->is('api/*') || $request->expectsJson()) {
                abort(403, 'Account is deactivated.');
            }
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('/login')->withErrors(['email' => __('Your account is deactivated.')]);
        }
        return $next($request);
    }
}
