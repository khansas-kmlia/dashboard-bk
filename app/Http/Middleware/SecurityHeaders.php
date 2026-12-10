<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Attach production-grade HTTP security headers and prevent caching of confidential authenticated pages.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        $response->headers->set('X-XSS-Protection', '0');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $response->headers->set('Content-Security-Policy', $this->buildContentSecurityPolicy($request->isSecure()));

        // Prevent browsers and shared proxies from caching confidential authenticated HTML pages
        $contentType = (string) $response->headers->get('Content-Type', '');
        if ($request->user() !== null && ($contentType === '' || str_contains($contentType, 'text/html'))) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }

    /**
     * Build a strict Content Security Policy compatible with compiled Vite assets and Google Fonts.
     */
    private function buildContentSecurityPolicy(bool $isSecure = false): string
    {
        $viteOrigins = '';
        $viteWsOrigins = '';
        $hotFile = public_path('hot');

        if (is_file($hotFile)) {
            $hotUrl = trim((string) @file_get_contents($hotFile));
            if ($hotUrl !== '' && filter_var($hotUrl, FILTER_VALIDATE_URL) !== false) {
                $parts = parse_url($hotUrl);
                $host = ($parts['host'] ?? '127.0.0.1').(isset($parts['port']) ? ':'.$parts['port'] : '');
                $scheme = $parts['scheme'] ?? 'http';
                $wsScheme = $scheme === 'https' ? 'wss' : 'ws';
                $viteOrigins = " {$scheme}://{$host}";
                $viteWsOrigins = " {$wsScheme}://{$host} {$scheme}://{$host}";
            }
        }

        $directives = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline'{$viteOrigins}",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com{$viteOrigins}",
            "font-src 'self' https://fonts.gstatic.com data:{$viteOrigins}",
            "img-src 'self' data: blob:{$viteOrigins}",
            "connect-src 'self'{$viteWsOrigins}",
            "frame-src 'none'",
            "media-src 'none'",
            "worker-src 'none'",
            "manifest-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ];

        if ($isSecure) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }
}
