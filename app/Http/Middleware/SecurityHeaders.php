<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Standard browser security headers on every response. The content security
 * policy allows only this site's own files; the few inline scripts carry a
 * per-request nonce. HSTS is sent only over HTTPS.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $hot = Vite::isRunningHot(); // `npm run dev` serves scripts from another port
        if (! $hot) {
            Vite::useCspNonce();
        }

        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Camera: the Line Inspector's QR scanner. Microphone: the chat's voice input.
        // Location: "Use my location" (worked out on the phone, never sent).
        $headers->set('Permissions-Policy', 'camera=(self), microphone=(self), geolocation=(self), payment=(), usb=()');
        $headers->remove('X-Powered-By');
        if (! headers_sent()) {
            header_remove('X-Powered-By'); // set by PHP itself (expose_php); the server's php.ini should turn it off too
        }

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if (! $hot) {
            $nonce = Vite::cspNonce();
            $headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'nonce-{$nonce}'",
                "style-src 'self' 'unsafe-inline'",
                // Map pictures for the passenger route map (CARTO, or OpenStreetMap without a key).
                "img-src 'self' data: blob: https://basemaps.cartocdn.com https://tile.openstreetmap.org",
                "font-src 'self' data:",
                "connect-src 'self'",
                "worker-src 'self'",
                "manifest-src 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'self'",
            ]));
        }

        return $response;
    }
}
