<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'username' => 'nullable|string|max:60|unique:users,username',
            'email' => 'required|string|email|max:150|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:20',
            'location' => 'nullable|string|max:150',
            'bio' => 'nullable|string',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'] ?? strtolower(explode('@', $validated['email'])[0]).rand(100, 999),
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'location' => $validated['location'] ?? 'Indonesia',
            'bio' => $validated['bio'] ?? null,
            'role' => 'user',
            'level' => 1,
            'xp' => 0,
            'rating' => 0.00,
            'streak_count' => 0,
            'longest_streak' => 0,
            'is_active' => 1,
            'is_online' => 1,
            'email_verified_at' => now(),
        ]);

        $token = $user->createToken('mobile_access_token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Registrasi akun SkillSwap berhasil',
            'data' => [
                'user' => $user->load('teachSkills', 'learnSkills', 'badges'),
                'token' => $token,
            ],
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau kata sandi tidak cocok.'],
            ]);
        }

        if (! $user->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun dinonaktifkan oleh administrator.',
            ], 403);
        }

        $user->update([
            'last_login_at' => now(),
            'is_online' => 1,
        ]);

        $token = $user->createToken('api_token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Login berhasil',
            'data' => [
                'user' => $user->load('teachSkills', 'learnSkills', 'badges'),
                'token' => $token,
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load([
            'teachSkills',
            'learnSkills',
            'badges',
            'activityDays' => fn ($q) => $q->orderBy('activity_date', 'desc')->limit(7),
        ]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'user' => $user,
                'can_battle' => $user->canBattle(),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Berhasil logout',
        ]);
    }
}
