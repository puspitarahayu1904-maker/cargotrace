<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Web UI language: session value (set by /lang/{locale}) or APP_LOCALE. API requests are not affected. */
class SetLocale
{
    public const SUPPORTED = ['en', 'id'];

    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale', config('app.locale'));
        if (! in_array($locale, self::SUPPORTED, true)) $locale = 'en';
        app()->setLocale($locale);
        Carbon::setLocale($locale);
        return $next($request);
    }
}
