<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The 30-second "anything new?" check on live pages.
 *
 * The page sends the version it already shows (X-Live-Version). When the
 * fresh page has the same version, the answer is an empty 204 instead of the
 * whole page, with only the new "Updated 7:20 AM" text in a header. Saves
 * mobile data: nothing is downloaded while the buses have not moved.
 */
class LiveNotModified
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $known = $request->header('X-Live-Version');
        if (! $known || $request->header('X-Requested-With') !== 'refresh' || $response->getStatusCode() !== 200) {
            return $response;
        }

        $html = (string) $response->getContent();
        if (! preg_match('/data-version="([^"]+)"/', $html, $m) || ! hash_equals($m[1], $known)) {
            return $response;
        }

        $empty = response()->noContent();
        if (preg_match('/<span data-updated>([^<]*)<\/span>/', $html, $u)) {
            $empty->headers->set('X-Updated', rawurlencode(html_entity_decode($u[1], ENT_QUOTES)));
        }
        $empty->headers->set('Cache-Control', 'no-store');

        return $empty;
    }
}
