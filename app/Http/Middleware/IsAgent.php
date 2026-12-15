<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAgent
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
     public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && in_array(auth()->user()->status, ['inactive', 'banned'], true)) {
            auth()->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Your account has been deactivated.')], 403);
            }
            return redirect()->route('login')->with('error', __('Your account has been deactivated. Please contact support.'));
        }

        if (auth()->check() && auth()->user()->isAgent()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Unauthorized. Agent access only.'], 403);
        }

        return redirect()->route('home')->with('error', __('Unauthorized access.'));
    }
}
