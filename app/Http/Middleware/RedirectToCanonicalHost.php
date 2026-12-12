<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The store lives on ONE host: the one in APP_URL (ovaletestore.com). A page opened on "www." + that host gets one
 * permanent redirect to the same path there: no duplicate site for search engines, and absolute media URLs
 * (built from APP_URL) are always same-origin. Only GET/HEAD — a form posted from an old www page still works.
 */
class RedirectToCanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $canonical = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! is_string($canonical) || $canonical === '' || str_starts_with($canonical, 'www.')
            || ! ($request->isMethod('GET') || $request->isMethod('HEAD'))
            || strtolower($request->getHost()) !== 'www.'.strtolower($canonical)) {
            return $next($request);
        }

        $base = rtrim((string) config('app.url'), '/');

        return redirect()->to($base.$request->getRequestUri(), 301);
    }
}
