<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckTokenAbility
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        // Check if user is authenticated via Sanctum
        if (!$request->user() || !$request->user()->currentAccessToken()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - Token required',
                'error' => 'Missing or invalid Bearer token'
            ], 401);
        }

        // Check if token has required ability
        if (!$request->user()->tokenCan($ability)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden - Insufficient token permissions',
                'error' => "Token does not have '$ability' ability",
                'required_ability' => $ability,
                'token_abilities' => $request->user()->currentAccessToken()->abilities
            ], 403);
        }

        return $next($request);
    }
}
