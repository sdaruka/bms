<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class RedirectIfNotAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        
        if ($request->expectsJson() || $request->is('api/*')) {
            if (!Auth::check()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            // Revoke sessions for suspended users
            if (Auth::user() && !Auth::user()->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return response()->json(['message' => 'Your account is inactive. Please contact support.'], 403);
            }
        } else {
            if (!Auth::check()) {
                return redirect('/login');
            }
            // Revoke sessions for suspended users
            if (!Auth::user()->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect('/login')->with('error', 'Your account is inactive. Please contact support.');
            }
        }
        
        $response = $next($request);

        if ($request->expectsJson() || $request->is('api/*')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}
