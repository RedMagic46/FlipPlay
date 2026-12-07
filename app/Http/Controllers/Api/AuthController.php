<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => User::ROLE_USER,
            'membership_type' => $validated['membership_type'] ?? 'Regular',
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Registrasi akun {$user->name} berhasil. Silakan login untuk mendapatkan token JWT.",
            'data' => new UserResource($user),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $token = auth('api')->attempt($credentials);

        if (! $token) {
            return response()->json([
                'status' => 'error',
                'message' => 'Email atau password tidak sesuai.',
            ], 401);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Login berhasil.',
            'data' => [
                'access_token' => $token,
                'token_type' => 'bearer',
                'expires_in' => auth('api')->factory()->getTTL() * 60,
                'user' => new UserResource(auth('api')->user()),
            ],
        ], 200);
    }

    public function logout(): JsonResponse
    {
        auth('api')->logout(true);

        return response()->json([
            'status' => 'success',
            'message' => 'Logout berhasil. Token JWT telah dinonaktifkan.',
        ], 200);
    }

    public function me(): JsonResponse
    {
        $user = auth('api')->user();
        $user->loadCount('media');

        return response()->json([
            'status' => 'success',
            'message' => 'Profil pengguna berhasil dimuat.',
            'data' => new UserResource($user),
        ], 200);
    }
}
