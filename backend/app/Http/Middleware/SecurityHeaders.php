<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser protections on every response:
 * - no MIME sniffing, no framing (clickjacking), no referrer leaks, no camera/mic/location;
 * - HSTS over HTTPS (browsers then refuse plain http for a year);
 * - a Content-Security-Policy: JSON loads nothing at all; our few HTML pages (verification,
 *   payment pages) load only their own styles, fonts and images and run no scripts.
 * Files (PDFs, images) get the first set only, so browsers' viewers keep working.
 */
class SecurityHeaders
{
    private const JSON_POLICY = "default-src 'none'; frame-ancestors 'none'; base-uri 'none'";

    private const HTML_POLICY = "default-src 'self'; script-src 'none'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; "
        ."font-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $headers->remove('X-Powered-By');
        header_remove('X-Powered-By');

        // Browsers honour these only over HTTPS (and warn about them on plain http).
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        }

        $type = (string) $headers->get('Content-Type');

        if (str_contains($type, 'json')) {
            $headers->set('Content-Security-Policy', self::JSON_POLICY);
        } elseif (str_contains($type, 'text/html')) {
            $headers->set('Content-Security-Policy', self::HTML_POLICY);
        }

        // Signed-in answers carry personal data: never kept in shared or browser caches.
        if ($request->bearerToken() !== null) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
