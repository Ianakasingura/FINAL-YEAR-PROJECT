<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceMfa
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            // If the user hasn't completed MFA in this session, and the key actually exists
            // (meaning they logged in after we deployed this feature)
            if ($request->session()->has('mfa_verified') && $request->session()->get('mfa_verified') === false) {
                // To avoid infinite redirect loops, only redirect if they aren't already on the MFA routes
                if (!$request->routeIs('mfa.*')) {
                    return redirect()->route('mfa.index');
                }
            }
        }

        return $next($request);
    }
}
