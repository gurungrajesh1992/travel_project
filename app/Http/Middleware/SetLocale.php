<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the request locale: an explicit switcher choice (cookie) wins,
 * then Cloudflare's free `CF-IPCountry` header (Korea -> ko), then the
 * browser's Accept-Language header (for local/dev where Cloudflare isn't in
 * front), then the app default.
 */
class SetLocale
{
    public const SUPPORTED = ['en', 'ko'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('locale') ?? $this->detect($request) ?? config('app.locale');

        app()->setLocale(in_array($locale, self::SUPPORTED, true) ? $locale : 'en');

        return $next($request);
    }

    private function detect(Request $request): ?string
    {
        if ($request->header('CF-IPCountry') === 'KR') {
            return 'ko';
        }

        return str_starts_with((string) $request->header('Accept-Language'), 'ko') ? 'ko' : null;
    }
}
