<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Beveiligingsheaders op elke pagina.
 * Let op: een <script> in een view werkt alleen met nonce="{{ Vite::cspNonce() }}",
 * en onclick="..." / onsubmit="..." worden geblokkeerd (gebruik data-confirm of addEventListener).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Eenmalige sleutel per pagina: alleen onze eigen scripts mogen draaien
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            // SAMEORIGIN en niet DENY: het voorbeeld van een mail staat in een iframe
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
        ];

        // De foutpagina van Laravel tijdens het ontwikkelen heeft eigen scripts zonder nonce
        if (!(config('app.debug') && $response->getStatusCode() === 500)) {
            $headers['Content-Security-Policy'] = implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'nonce-{$nonce}'",
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
                "font-src 'self' https://fonts.gstatic.com",
                "img-src 'self' data: blob: https:", // productfoto's mogen een externe URL zijn
                "connect-src 'self'",
                "frame-src 'self'",
                "frame-ancestors 'self'",
                "form-action 'self'",
                "base-uri 'self'",
                "object-src 'none'",
            ]);
        }

        // Alleen via https: de browser gebruikt daarna een jaar lang altijd https
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        foreach ($headers as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }
}
