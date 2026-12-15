<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        $user = User::create($data); // password di-hash oleh cast 'hashed'
        $token = $user->createToken('auth_token')->plainTextToken;

        Log::info('User registered', [
            'actor' => 'user:'.$user->id,
            'action' => 'auth.register',
            'reason' => 'Registrasi akun pengguna baru berhasil',
        ]);

        return response()->json([
            'message' => 'Registrasi berhasil',
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            Log::warning('User login failed', [
                'actor' => 'guest',
                'action' => 'auth.login',
                'reason' => 'Autentikasi gagal karena kredensial tidak valid',
            ]);

            return response()->json(['message' => 'Email atau password salah'], 401);
        }

        Log::info('User login succeeded', [
            'actor' => 'user:'.$user->id,
            'action' => 'auth.login',
            'reason' => 'Autentikasi pengguna berhasil',
        ]);

        return response()->json([
            'message' => 'Login berhasil',
            'user' => $user,
            'token' => $user->createToken('auth_token')->plainTextToken,
        ], 200);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user(), 200);
    }

    public function logout(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $request->user()->currentAccessToken()->delete();

        Log::info('User logged out', [
            'actor' => 'user:'.$userId,
            'action' => 'auth.logout',
            'reason' => 'Token akses pengguna berhasil dicabut',
        ]);

        return response()->json(['message' => 'Logout berhasil'], 200);
    }
}
