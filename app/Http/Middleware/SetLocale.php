<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * @var array<int, string>
     */
    public const SUPPORTED = ['lo', 'en', 'zh', 'vi'];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $queryLocale = $request->query('lang');

        if (is_string($queryLocale) && in_array($queryLocale, self::SUPPORTED, true)) {
            $request->session()->put('locale', $queryLocale);
            app()->setLocale($queryLocale);

            $response = $next($request);
            $response->headers->setCookie(
                cookie('app_locale', $queryLocale, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'lax'),
            );

            return $response;
        }

        $locale = $request->session()->get('locale')
            ?? $request->cookie('app_locale')
            ?? 'lo';

        if (! is_string($locale) || ! in_array($locale, self::SUPPORTED, true)) {
            $locale = 'lo';
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
