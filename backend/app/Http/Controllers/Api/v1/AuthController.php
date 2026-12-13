<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Mail\EmailVerificationMail;
use App\Models\Badge;
use App\Models\EmailVerificationCode;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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
            'is_online' => 0,
            'email_verified_at' => null,
        ]);

        $codeRecord = EmailVerificationCode::generateForUser($user);
        try {
            Mail::to($user->email)->send(new EmailVerificationMail($user, $codeRecord->code));
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim email verifikasi: '.$e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'requires_verification' => true,
            'message' => 'Pendaftaran berhasil! Kode verifikasi 6 digit telah dikirimkan ke email Anda.',
            'data' => [
                'user_id' => $user->id,
                'email' => $user->email,
            ],
        ], 201);
    }

    public function verifyCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email|exists:users,email',
            'code' => 'required|string|size:6',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.exists' => 'Email tidak terdaftar di sistem kami.',
            'code.required' => 'Kode verifikasi 6 digit wajib diisi.',
            'code.size' => 'Kode verifikasi harus terdiri dari 6 digit.',
        ]);

        $user = User::where('email', $validated['email'])->firstOrFail();

        if ($user->email_verified_at !== null) {
            $token = $user->createToken('mobile_access_token')->plainTextToken;

            return response()->json([
                'status' => 'success',
                'message' => 'Email Anda telah terverifikasi.',
                'data' => [
                    'user' => $user->load('teachSkills', 'learnSkills', 'badges'),
                    'token' => $token,
                ],
            ]);
        }

        $record = EmailVerificationCode::where('user_id', $user->id)
            ->where('code', $validated['code'])
            ->first();

        if (! $record) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kode verifikasi yang Anda masukkan tidak valid.',
                'errors' => ['code' => ['Kode verifikasi salah. Silakan periksa kembali email Anda.']],
            ], 422);
        }

        if ($record->isExpired()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kode verifikasi telah kadaluarsa. Silakan minta kode baru.',
                'errors' => ['code' => ['Kode verifikasi telah kadaluarsa. Silakan klik kirim ulang kode.']],
            ], 422);
        }

        $user->update([
            'email_verified_at' => now(),
            'is_online' => 1,
            'last_login_at' => now(),
        ]);

        $record->delete();

        $token = $user->createToken('mobile_access_token')->plainTextToken;

        return response()->json([
            'status' => 'success',
            'message' => 'Selamat, email Anda berhasil diverifikasi! Selamat datang di SkillSwap. 🎉',
            'data' => [
                'user' => $user->load('teachSkills', 'learnSkills', 'badges'),
                'token' => $token,
            ],
        ]);
    }

    public function resendCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email|exists:users,email',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.exists' => 'Email tidak terdaftar di sistem kami.',
        ]);

        $user = User::where('email', $validated['email'])->firstOrFail();

        if ($user->email_verified_at !== null) {
            return response()->json([
                'status' => 'success',
                'message' => 'Email sudah terverifikasi sebelumnya.',
            ]);
        }

        $codeRecord = EmailVerificationCode::generateForUser($user);
        try {
            Mail::to($user->email)->send(new EmailVerificationMail($user, $codeRecord->code));
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim ulang email verifikasi: '.$e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Kode verifikasi 6 digit baru telah dikirimkan ke email Anda.',
        ]);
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

        // Cek verifikasi email persis seperti versi website
        if ($user->email_verified_at === null) {
            $codeRecord = EmailVerificationCode::generateForUser($user);
            try {
                Mail::to($user->email)->send(new EmailVerificationMail($user, $codeRecord->code));
            } catch (\Throwable $e) {
                Log::warning('Gagal kirim email verifikasi saat login: '.$e->getMessage());
            }

            return response()->json([
                'status' => 'unverified',
                'requires_verification' => true,
                'message' => 'Email Anda belum diverifikasi. Kode verifikasi 6 digit baru telah dikirimkan ke email Anda.',
                'data' => [
                    'email' => $user->email,
                    'user_id' => $user->id,
                ],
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
        $user = $request->user();
        $user->syncDailyStreakStatus();
        $user->load([
            'teachSkills.category',
            'learnSkills.category',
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
            'avatar_file' => 'nullable|image|mimes:png,jpeg,jpg|max:10240',
        ], [
            'avatar_file.image' => 'File foto profil harus berupa gambar (PNG, JPEG, atau JPG).',
            'avatar_file.mimes' => 'Format foto profil yang diizinkan hanya PNG, JPEG, atau JPG.',
            'avatar_file.max' => 'Ukuran foto profil maksimal 10 MB.',
        ]);

        if ($request->hasFile('avatar_file')) {
            $file = $request->file('avatar_file');
            $uploadDir = public_path('uploads/avatars');
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $ext = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg'));
            $filename = 'avatar_'.$user->id.'_'.time().'.'.$ext;
            $file->move($uploadDir, $filename);

            $oldPath = User::normalizeStoredAvatarValue((string) $user->getRawOriginal('avatar'));
            if (str_starts_with($oldPath, '/uploads/avatars/') && $oldPath !== '/uploads/avatars/'.$filename) {
                $fullOld = public_path(ltrim($oldPath, '/'));
                if (is_file($fullOld)) {
                    @unlink($fullOld);
                }
            }

            $validated['avatar'] = '/uploads/avatars/'.$filename;
        }

        unset($validated['avatar_file']);

        $finalAvatar = User::normalizeStoredAvatarValue((string) ($validated['avatar'] ?? ''));
        if ($finalAvatar === '') {
            $finalAvatar = User::normalizeStoredAvatarValue((string) $user->getRawOriginal('avatar'));
            unset($validated['avatar']);
        } else {
            $validated['avatar'] = $finalAvatar;
        }

        $tempCheckUser = clone $user;
        $tempCheckUser->setRawAttributes(array_merge($user->getAttributes(), ['avatar' => $finalAvatar]));
        if (! $tempCheckUser->has_profile_photo) {
            return response()->json([
                'status' => 'error',
                'message' => 'Foto profil wajib ditambahkan! Unggah foto profil pribadi terlebih dahulu.',
            ], 422);
        }

        $user->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Profil berhasil diperbarui.',
            'data' => [
                'user' => $user->fresh(['teachSkills.category', 'learnSkills.category', 'badges']),
            ],
        ]);
    }

    /**
     * Change authenticated user's password.
     */
    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.min' => 'Password baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Password saat ini tidak sesuai.',
            ], 422);
        }

        $user->password = Hash::make($validated['new_password']);
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Password akun berhasil diperbarui.',
        ]);
    }

    /**
     * Get system badges and user's earned badges.
     */
    public function badges(Request $request): JsonResponse
    {
        $user = $request->user();
        $allBadges = Badge::all();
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
