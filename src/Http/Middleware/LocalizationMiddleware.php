<?php

namespace Celios\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class LocalizationMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supportedLocales = function_exists('active_locale_codes')
            ? active_locale_codes()
            : array_keys(config('locales.available', ['sr' => 'Srpski', 'en' => 'English', 'it' => 'Italiano']));

        // Livewire endpoints (/livewire/update, /livewire-*/update, uploads) do not carry
        // a locale prefix in their URL. Do not force the default frontend locale here:
        // admin Livewire requests replay SwitchLanguageLocale as persistent middleware,
        // while frontend Livewire requests inherit the locale from the referer URL or session.
        if ($request->hasHeader('X-Livewire') || str_starts_with((string) $request->segment(1), 'livewire')) {
            if ($referer = $request->headers->get('referer')) {
                $refererPath = trim((string) parse_url($referer, PHP_URL_PATH), '/');
                $firstSegment = explode('/', $refererPath)[0] ?? null;
                if ($firstSegment && in_array($firstSegment, $supportedLocales, true)) {
                    App::setLocale($firstSegment);

                    return $next($request);
                }
            }

            if ($request->hasSession()) {
                $sessionLocale = $request->session()->get('locale');
                if (is_string($sessionLocale) && in_array($sessionLocale, $supportedLocales, true)) {
                    App::setLocale($sessionLocale);
                }
            }

            return $next($request);
        }

        $locale = $request->segment(1);

        if (in_array($locale, $supportedLocales, true)) {
            App::setLocale($locale);
        } else {
            $defaultLocale = function_exists('default_locale')
                ? default_locale()
                : config('locales.default', config('app.fallback_locale', 'sr'));
            App::setLocale($defaultLocale);
        }

        return $next($request);
    }
}
