<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const COOKIE_NAME = 'app_locale';

    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->isMethod('GET')
            && ! $request->headers->has('X-Livewire')
            && $request->query->has('lang')
        ) {
            $queryLocale = static::normalizeLocale($request->query('lang'));

            if ($queryLocale !== null) {
                try {
                    $guard = static::isTenantContext() ? 'tenant' : 'web';
                    $user = Auth::guard($guard)->user();
                    if ($user !== null) {
                        $user->forceFill(['locale' => $queryLocale])->save();
                    }
                } catch (\Throwable) {
                    // Fall back to cookie sync if persistence fails.
                }

                static::apply($queryLocale);

                return redirect()
                    ->to($request->fullUrlWithoutQuery('lang'))
                    ->withCookie(cookie(self::COOKIE_NAME, $queryLocale, 60 * 24 * 365));
            }
        }

        static::apply(static::resolveForRequest($request));

        return $next($request);
    }

    /**
     * @return array<string, string>
     */
    public static function supportedLocales(): array
    {
        $locales = config('app.supported_locales', ['en' => 'English']);

        return is_array($locales) && $locales !== []
            ? $locales
            : ['en' => 'English'];
    }

    public static function normalizeLocale(mixed $locale): ?string
    {
        if (! is_string($locale) || $locale === '') {
            return null;
        }

        return array_key_exists($locale, static::supportedLocales()) ? $locale : null;
    }

    public static function isTenantContext(): bool
    {
        try {
            return function_exists('tenancy') && tenancy()->initialized;
        } catch (\Throwable) {
            return false;
        }
    }

    public static function defaultLocaleForCurrentContext(): string
    {
        $fallback = static::normalizeLocale(config('app.locale', 'en')) ?? 'en';

        try {
            $configured = static::isTenantContext()
                ? settingTenant('default_locale', $fallback)
                : settingCentral('default_locale', $fallback);

            return static::normalizeLocale($configured) ?? $fallback;
        } catch (\Throwable) {
            return $fallback;
        }
    }

    public static function resolveForRequest(Request $request): string
    {
        $user = null;

        try {
            $guard = static::isTenantContext() ? 'tenant' : 'web';
            $user = Auth::guard($guard)->user();
        } catch (\Throwable) {
            $user = null;
        }

        if ($user !== null) {
            return static::normalizeLocale($user->locale ?? null)
                ?? static::defaultLocaleForCurrentContext();
        }

        try {
            $cookieLocale = static::normalizeLocale($request->cookie(self::COOKIE_NAME));
            if ($cookieLocale !== null) {
                return $cookieLocale;
            }
        } catch (\Throwable) {
            // Fall through to context/app default.
        }

        return static::defaultLocaleForCurrentContext();
    }

    public static function apply(string $locale): void
    {
        $safeLocale = static::normalizeLocale($locale)
            ?? static::normalizeLocale(config('app.locale', 'en'))
            ?? 'en';

        App::setLocale($safeLocale);
        Carbon::setLocale($safeLocale);
    }

    public static function syncCookie(?string $locale): void
    {
        $valid = static::normalizeLocale($locale);

        if ($valid !== null) {
            Cookie::queue(cookie(self::COOKIE_NAME, $valid, 60 * 24 * 365));
        } else {
            Cookie::queue(Cookie::forget(self::COOKIE_NAME));
        }
    }

    public static function nextLocale(?string $current = null): string
    {
        $keys = array_keys(static::supportedLocales());
        $currentLocale = static::normalizeLocale($current ?? App::getLocale()) ?? $keys[0];
        $index = array_search($currentLocale, $keys, true);

        return $keys[(($index === false ? 0 : $index) + 1) % count($keys)];
    }

    public static function sameOriginReferer(Request $request, ?string $fallbackUrl = null): string
    {
        $origin = $request->getSchemeAndHttpHost();
        $referer = $request->headers->get('Referer');

        if (is_string($referer) && str_starts_with($referer, $origin.'/')) {
            return $referer;
        }

        return is_string($fallbackUrl) && $fallbackUrl !== ''
            ? $fallbackUrl
            : $origin.'/';
    }

    /**
     * Build a safe ?lang= switch URL that never points to Livewire's POST /update endpoint.
     */
    public static function switchUrl(string $locale, ?Request $request = null): string
    {
        $request ??= request();
        $valid = static::normalizeLocale($locale) ?? static::defaultLocaleForCurrentContext();

        if (! $request->isMethod('GET') || $request->headers->has('X-Livewire')) {
            $base = static::sameOriginReferer($request);
            $parts = parse_url($base);
            $query = [];
            if (! empty($parts['query'])) {
                parse_str($parts['query'], $query);
            }
            $query['lang'] = $valid;

            $scheme = isset($parts['scheme']) ? $parts['scheme'].'://' : '';
            $host = $parts['host'] ?? '';
            $port = isset($parts['port']) ? ':'.$parts['port'] : '';
            $path = $parts['path'] ?? '/';
            $fragment = isset($parts['fragment']) ? '#'.$parts['fragment'] : '';

            return $scheme.$host.$port.$path.'?'.http_build_query($query).$fragment;
        }

        return $request->fullUrlWithQuery(['lang' => $valid]);
    }

    /**
     * Native Filament v5 user-menu quick switcher (zero extra HTTP routes).
     *
     * @return array<string, Action>
     */
    public static function userMenuItems(): array
    {
        return [
            'switch_locale' => Action::make('switch_locale')
                ->icon(Heroicon::OutlinedLanguage)
                ->label(function (): string {
                    $locales = static::supportedLocales();
                    $next = static::nextLocale();

                    return __('Switch to :language', [
                        'language' => $locales[$next] ?? strtoupper($next),
                    ]);
                })
                ->action(function () {
                    $next = static::nextLocale();
                    $user = Filament::auth()->user();

                    if ($user !== null) {
                        try {
                            $user->forceFill(['locale' => $next])->save();
                        } catch (\Throwable) {
                            Notification::make()
                                ->title(__('Failed to save language preference'))
                                ->warning()
                                ->send();
                        }
                    }

                    static::syncCookie($next);
                    static::apply($next);

                    $fallbackUrl = Filament::getCurrentPanel()?->getUrl();

                    return redirect(static::sameOriginReferer(request(), $fallbackUrl));
                }),
        ];
    }
}
