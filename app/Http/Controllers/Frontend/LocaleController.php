<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => ['required', 'string', Rule::in(SetLocale::SUPPORTED)],
        ]);

        $locale = $data['locale'];
        $request->session()->put('locale', $locale);
        app()->setLocale($locale);

        $previous = url()->previous();
        $previousHost = parse_url($previous, PHP_URL_HOST);
        $previousPath = parse_url($previous, PHP_URL_PATH) ?: '/';
        $isSameHost = ! is_string($previousHost) || strcasecmp($previousHost, $request->getHost()) === 0;

        $redirect = (! $isSameHost || str_starts_with($previousPath, '/news/'))
            ? to_route('home')
            : back();

        return $redirect->withCookie(
            cookie('app_locale', $locale, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'lax'),
        );
    }
}
