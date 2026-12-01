<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** API clients always get JSON errors (never HTML redirects / stack traces). */
class ForceJson
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');
        return $next($request);
    }
}
