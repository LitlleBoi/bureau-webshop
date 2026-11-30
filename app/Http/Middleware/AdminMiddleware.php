<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Alleen ingelogde beheerders mogen verder; anderen gaan naar de admin-login op /admin.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            return redirect()->route('admin.dashboard')->with('error', 'Log in als beheerder om toegang te krijgen.');
        }

        return $next($request);
    }
}
