<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    /**
     * Immediately reject and revoke API tokens for inactive or banned accounts.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && in_array($user->status, ['inactive', 'banned'], true)) {
            if (method_exists($user, 'currentAccessToken') && $user->currentAccessToken()) {
                $user->currentAccessToken()->delete();
            }

            return response()->json([
                'error' => true,
                'message' => __('Your account has been deactivated. Please contact support.'),
                'data' => null,
            ], 403);
        }

        return $next($request);
    }
}
