<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Login user and create API token
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Revoke all existing tokens for this user
        $user->tokens()->delete();

        // Create new token
        $token = $user->createToken('mikrotik-api-token', ['mikrotik:read', 'mikrotik:write'])->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                'access_token' => $token,
                'token_type' => 'Bearer',
                'abilities' => ['mikrotik:read', 'mikrotik:write'],
            ]
        ]);
    }

    /**
     * Register new user
     */
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Create token for new user
        $token = $user->createToken('mikrotik-api-token', ['mikrotik:read', 'mikrotik:write'])->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registration successful',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                'access_token' => $token,
                'token_type' => 'Bearer',
                'abilities' => ['mikrotik:read', 'mikrotik:write'],
            ]
        ], 201);
    }

    /**
     * Logout user and revoke token
     */
    public function logout(Request $request): JsonResponse
    {
        // Revoke the current token
        $request->user()->tokens()->where('id', $request->user()->currentAccessToken()->id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout successful'
        ]);
    }

    /**
     * Get authenticated user info
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = $request->user()->currentAccessToken();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                'token_abilities' => $token->abilities,
                'token_name' => $token->name,
                'token_created' => $token->created_at,
            ]
        ]);
    }

    /**
     * Refresh token (revoke current and create new one)
     */
    public function refresh(Request $request): JsonResponse
    {
        $user = $request->user();

        // Revoke current token
        $request->user()->tokens()->where('id', $request->user()->currentAccessToken()->id)->delete();

        // Create new token
        $token = $user->createToken('mikrotik-api-token', ['mikrotik:read', 'mikrotik:write'])->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Token refreshed successfully',
            'data' => [
                'access_token' => $token,
                'token_type' => 'Bearer',
                'abilities' => ['mikrotik:read', 'mikrotik:write'],
            ]
        ]);
    }

    /**
     * Create demo user for testing
     */
    public function createDemoUser(): JsonResponse
    {
        try {
            // Check if demo user already exists
            $existingUser = User::where('email', 'demo@mikrotik.local')->first();
            if ($existingUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'Demo user already exists',
                    'data' => [
                        'email' => 'demo@mikrotik.local',
                        'password' => 'demo123456'
                    ]
                ]);
            }

            // Create demo user
            $user = User::create([
                'name' => 'Demo User',
                'email' => 'demo@mikrotik.local',
                'password' => Hash::make('demo123456'),
            ]);

            // Create token
            $token = $user->createToken('mikrotik-api-token', ['mikrotik:read', 'mikrotik:write'])->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Demo user created successfully',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                    'credentials' => [
                        'email' => 'demo@mikrotik.local',
                        'password' => 'demo123456'
                    ],
                    'access_token' => $token,
                    'token_type' => 'Bearer'
                ]
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create demo user',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
