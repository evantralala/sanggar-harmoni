<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;

class SetLocale
{
    public const LOCALES = ['id', 'en'];

    public function handle(Request $request, Closure $next)
    {
        $locale = (string) $request->cookie('lang', '');
        if (!in_array($locale, self::LOCALES, true)) {
            $locale = config('app.locale', 'id');
        }
        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
