<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StaffMiddleware
{
    /**
     * Alleen beheerders en bewerkers (inpakkers) mogen verder.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check() || !auth()->user()->isStaff()) {
            return redirect()->route('admin.dashboard')->with('error', 'Log in als beheerder of bewerker om toegang te krijgen.');
        }

        return $next($request);
    }
}
