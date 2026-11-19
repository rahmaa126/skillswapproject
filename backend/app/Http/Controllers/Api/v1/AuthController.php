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

    /**
     * Update authenticated user's profile.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'location' => 'nullable|string|max:150',
            'bio' => 'nullable|string|max:1000',
            'phone' => 'nullable|string|max:50',
            'avatar' => 'nullable|string|max:500',
            'avatar_file' => 'nullable|image|max:5120',
        ]);

        if ($request->hasFile('avatar_file')) {
            $file = $request->file('avatar_file');
            $uploadDir = public_path('uploads/avatars');
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $filename = 'avatar_'.$user->id.'_'.time().'.'.$file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $validated['avatar'] = asset('uploads/avatars/'.$filename);
        }

        unset($validated['avatar_file']);

        $user->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Profil berhasil diperbarui.',
            'data' => [
                'user' => $user->fresh(['teachSkills', 'learnSkills', 'badges']),
            ],
        ]);
    }

    /**
     * Get system badges and user's earned badges.
     */
    public function badges(Request $request): JsonResponse
    {
        $user = $request->user();
        $allBadges = \App\Models\Badge::all();
        $earnedBadgeIds = $user->badges()->pluck('badges.id')->toArray();

        $data = $allBadges->map(function ($badge) use ($earnedBadgeIds, $user) {
            $isUnlocked = in_array($badge->id, $earnedBadgeIds, true);
            $pivot = $isUnlocked ? $user->badges->firstWhere('id', $badge->id)?->pivot : null;

            return [
                'id' => $badge->id,
                'name' => $badge->name,
                'description' => $badge->description,
                'icon' => $badge->icon,
                'criteria_key' => $badge->criteria_key,
                'is_unlocked' => $isUnlocked,
                'earned_at' => $pivot?->earned_at,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }
}
