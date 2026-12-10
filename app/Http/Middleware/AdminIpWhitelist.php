<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laat alleen bezoekers vanaf de toegestane IP-adressen bij het beheergedeelte.
 * Anderen krijgen een 404, zodat niet zichtbaar is dat /admin bestaat.
 */
class AdminIpWhitelist
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = config('admin.allowed_ips', []);

        $header = config('admin.ip_header');
        $ip = $header ? $request->header($header) : $request->ip();

        if (empty($allowed) || !IpUtils::checkIp((string) $ip, $allowed)) {
            abort(404);
        }

        return $next($request);
    }
}
