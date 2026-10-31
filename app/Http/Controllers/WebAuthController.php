<?php

namespace App\Http\Controllers;

use App\Mail\EmailVerificationMail;
use App\Models\Badge;
use App\Models\Battle;
use App\Models\Conversation;
use App\Models\EmailVerificationCode;
use App\Models\Message;
use App\Models\Skill;
use App\Models\SwapSession;
use App\Models\User;
use App\Models\UserSkill;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class WebAuthController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('user.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            /** @var User $user */
            $user = Auth::user();

            if (! $user->is_active) {
                Auth::logout();

                return back()->withErrors(['email' => 'Akun dinonaktifkan oleh administrator.']);
            }

            if ($user->email_verified_at === null) {
                Auth::logout();

                $codeRecord = EmailVerificationCode::generateForUser($user);
                Mail::to($user->email)->send(new EmailVerificationMail($user, $codeRecord->code));

                session([
                    'verify_user_id' => $user->id,
                    'verify_email' => $user->email,
                ]);

                return redirect()->route('verification.notice')
                    ->with('info', 'Email Anda belum diverifikasi. Kode verifikasi 6 digit baru telah dikirimkan ke email Anda.');
            }

            $user->update([
                'last_login_at' => now(),
                'is_online' => 1,
            ]);

            if ($user->isAdmin()) {
                return redirect()->intended(route('admin.dashboard'))
                    ->with('success', 'Selamat datang kembali, Administrator!');
            }

            return redirect()->intended(route('user.dashboard'))
                ->with('success', 'Selamat datang kembali, '.$user->name.'! 🎉');
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi tidak cocok.',
        ])->onlyInput('email');
    }

    public function showRegisterForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('user.dashboard');
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|string|email|max:150|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'location' => 'nullable|string|max:150',
            'bio' => 'nullable|string',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => strtolower(explode('@', $validated['email'])[0]).rand(100, 999),
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'location' => $validated['location'] ?? 'Indonesia',
            'bio' => $validated['bio'] ?? 'Member baru SkillSwap siap bertukar keahlian!',
            'role' => 'user',
            'level' => 1,
            'xp' => 0,
            'rating' => 0.00,
            'streak_count' => 1,
            'longest_streak' => 1,
            'last_activity_date' => now('Asia/Jakarta')->toDateString(),
            'is_active' => 1,
            'is_online' => 0,
            'email_verified_at' => null,
        ]);

        $codeRecord = EmailVerificationCode::generateForUser($user);
        Mail::to($user->email)->send(new EmailVerificationMail($user, $codeRecord->code));

        session([
            'verify_user_id' => $user->id,
            'verify_email' => $user->email,
        ]);

        return redirect()->route('verification.notice')
            ->with('success', 'Pendaftaran berhasil! Kode verifikasi 6 digit telah dikirimkan ke email Anda.');
    }

    public function showVerifyForm(Request $request): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->email_verified_at !== null) {
            return redirect()->route('user.dashboard');
        }

        $userId = session('verify_user_id') ?? Auth::id();

        if (! $userId) {
            return redirect()->route('login')
                ->with('info', 'Silakan masuk atau daftar terlebih dahulu.');
        }

        $user = User::find($userId);

        if (! $user) {
            return redirect()->route('login');
        }

        return view('auth.verify-code', [
            'email' => $user->email,
        ]);
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|size:6',
        ], [
            'code.required' => 'Kode verifikasi wajib diisi.',
            'code.size' => 'Kode verifikasi harus terdiri dari 6 digit.',
        ]);

        $userId = session('verify_user_id') ?? Auth::id();

        if (! $userId) {
            return redirect()->route('login')
                ->with('error', 'Sesi verifikasi telah berakhir, silakan masuk kembali.');
        }

        $user = User::findOrFail($userId);

        if ($user->email_verified_at !== null) {
            Auth::login($user);

            return redirect()->route('user.dashboard');
        }

        $record = EmailVerificationCode::where('user_id', $user->id)
            ->where('code', $validated['code'])
            ->first();

        if (! $record) {
            return back()->withErrors(['code' => 'Kode verifikasi yang Anda masukkan salah.']);
        }

        if ($record->isExpired()) {
            return back()->withErrors(['code' => 'Kode verifikasi telah kadaluarsa. Silakan klik tombol kirim ulang kode.']);
        }

        $user->update([
            'email_verified_at' => now(),
            'is_online' => 1,
            'last_login_at' => now(),
        ]);

        $record->delete();

        session()->forget(['verify_user_id', 'verify_email']);
        session()->regenerate();

        Auth::login($user);

        return redirect()->route('user.dashboard')
            ->with('success', 'Selamat, email Anda berhasil diverifikasi! Selamat datang di SkillSwap, '.$user->name.'! 🎉');
    }

    public function resendVerificationCode(Request $request): RedirectResponse
    {
        $userId = session('verify_user_id') ?? Auth::id();

        if (! $userId) {
            return redirect()->route('login')
                ->with('error', 'Sesi telah berakhir, silakan masuk kembali.');
        }

        $user = User::findOrFail($userId);

        if ($user->email_verified_at !== null) {
            Auth::login($user);

            return redirect()->route('user.dashboard');
        }

        $codeRecord = EmailVerificationCode::generateForUser($user);
        Mail::to($user->email)->send(new EmailVerificationMail($user, $codeRecord->code));

        return back()->with('success', 'Kode verifikasi baru telah dikirimkan ke email Anda.');
    }

    public function dashboard(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $user->load([
            'teachSkills',
            'learnSkills',
            'badges',
            'activityDays' => fn ($q) => $q->latest('activity_date')->limit(7),
        ]);

        $activeSwaps = SwapSession::where(function ($q) use ($user) {
            $q->where('requester_id', $user->id)
                ->orWhere('partner_id', $user->id);
        })
            ->whereIn('status', ['pending', 'accepted', 'ongoing'])
            ->with(['requester', 'partner', 'requesterSkill', 'partnerSkill', 'meetings.skill'])
            ->latest()
            ->get();

        $recentBattles = Battle::where(function ($q) use ($user) {
            $q->where('player1_id', $user->id)
                ->orWhere('player2_id', $user->id);
        })
            ->with(['player1', 'player2', 'skill', 'winner'])
            ->latest()
            ->limit(3)
            ->get();

        return view('user.dashboard', compact('user', 'activeSwaps', 'recentBattles'));
    }

    public function discover(Request $request): View
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();

        if ($currentUser) {
            $currentUser->load(['teachSkills', 'learnSkills']);
            $currentLearnIds = $currentUser->learnSkills->pluck('id')->toArray();
            $currentTeachIds = $currentUser->teachSkills->pluck('id')->toArray();
        } else {
            $currentLearnIds = [];
            $currentTeachIds = [];
        }

        // Ambil semua pengguna aktif
        $users = User::where('is_active', 1)
            ->when($currentUser, fn ($q) => $q->where('id', '!=', $currentUser->id))
            ->with(['teachSkills', 'learnSkills'])
            ->withCount('reviewsReceived')
            ->orderByRaw("CASE WHEN username = 'user1' THEN 1 WHEN username = 'user2' THEN 2 WHEN username = 'alexrivers' THEN 3 ELSE 4 END, id ASC")
            ->get()
            ->map(function ($u) use ($currentLearnIds, $currentTeachIds, $currentUser) {
                $teachIds = $u->teachSkills->pluck('id')->toArray();
                $learnIds = $u->learnSkills->pluck('id')->toArray();

                $matchScore = 0;
                if ($currentUser) {
                    $matchingTeach = array_intersect($currentLearnIds, $teachIds);
                    $matchingLearn = array_intersect($currentTeachIds, $learnIds);

                    if (! empty($matchingTeach)) {
                        $matchScore += 50;
                    }
                    if (! empty($matchingLearn)) {
                        $matchScore += 50;
                    }
                }

                $u->match_percentage = $matchScore;

                return $u;
            });

        $totalUsersCount = User::where('is_active', 1)->count();
        $allSkills = Skill::where('is_active', 1)->orderBy('name')->get();
        $locations = User::where('is_active', 1)
            ->whereNotNull('location')
            ->where('location', '!=', '')
            ->distinct()
            ->pluck('location')
            ->filter()
            ->values();

        return view('user.discover', [
            'user' => $currentUser,
            'users' => $users,
            'totalUsersCount' => $totalUsersCount,
            'allSkills' => $allSkills,
            'locations' => $locations,
        ]);
    }

    public function battle(Request $request): View
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();

        if ($currentUser) {
            $currentUser->load(['teachSkills.category', 'learnSkills', 'badges']);
            $userSkills = $currentUser->teachSkills;

            $recentBattles = Battle::where(function ($q) use ($currentUser) {
                $q->where('player1_id', $currentUser->id)
                    ->orWhere('player2_id', $currentUser->id);
            })
                ->with(['player1', 'player2', 'skill', 'winner'])
                ->latest()
                ->limit(10)
                ->get();
        } else {
            $userSkills = collect();
            $recentBattles = collect();
        }

        $allSkills = Skill::where('is_active', 1)
            ->with('category')
            ->orderBy('name')
            ->get();

        $potentialOpponents = User::where('is_active', 1)
            ->when($currentUser, fn ($q) => $q->where('id', '!=', $currentUser->id))
            ->with(['teachSkills'])
            ->get();

        return view('user.battle', [
            'user' => $currentUser,
            'userSkills' => $userSkills,
            'allSkills' => $allSkills,
            'potentialOpponents' => $potentialOpponents,
            'recentBattles' => $recentBattles,
        ]);
    }

    public function quickAddSkill(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login')->with('info', 'Silakan login terlebih dahulu untuk menambahkan skill.');
        }

        $validated = $request->validate([
            'skill_id' => 'required|exists:skills,id',
            'level' => 'required|in:beginner,intermediate,advanced',
        ]);

        UserSkill::firstOrCreate([
            'user_id' => $user->id,
            'skill_id' => $validated['skill_id'],
            'type' => 'teach',
        ], [
            'level' => $validated['level'],
            'is_verified' => 0,
        ]);

        return redirect()->route('user.battle')
            ->with('success', 'Keahlian berhasil ditambahkan ke profilmu! Sekarang kamu siap berduel.');
    }

    public function createChallenge(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login')->with('info', 'Silakan login terlebih dahulu untuk menantang lawan.');
        }

        $validated = $request->validate([
            'skill_id' => 'required|exists:skills,id',
            'opponent_id' => 'required|exists:users,id',
        ]);

        $opponent = User::findOrFail($validated['opponent_id']);
        $tier = $user->xp_tier ?? 50;
        $xpPool = 100 + $tier;

        Battle::create([
            'skill_id' => $validated['skill_id'],
            'player1_id' => $user->id,
            'player2_id' => $opponent->id,
            'tier' => $tier,
            'difficulty' => 'medium',
            'status' => 'pending',
            'player1_score' => 0,
            'player2_score' => 0,
            'xp_pool' => $xpPool,
            'started_at' => now(),
        ]);

        return redirect()->route('user.battle')
            ->with('success', 'Tantangan duel berhasil dikirim ke '.$opponent->name.'! Menunggu konfirmasi.');
    }

    public function chat(Request $request): View
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();

        if ($currentUser) {
            $currentUser->load(['teachSkills', 'learnSkills']);
            $userId = $currentUser->id;

            // Ambil semua percakapan pengguna
            $conversations = Conversation::where('user_one_id', $userId)
                ->orWhere('user_two_id', $userId)
                ->with([
                    'userOne',
                    'userTwo',
                    'messages' => fn ($q) => $q->latest()->limit(1),
                ])
                ->orderBy('last_message_at', 'desc')
                ->get();

            // Ambil koneksi aktif (swap partner yang statusnya accepted / ongoing)
            $activeSwaps = SwapSession::where(function ($q) use ($userId) {
                $q->where('requester_id', $userId)
                    ->orWhere('partner_id', $userId);
            })
                ->whereIn('status', ['accepted', 'ongoing'])
                ->with(['requester', 'partner', 'requesterSkill', 'partnerSkill'])
                ->get();

            $activeConnections = $activeSwaps->map(function ($swap) use ($userId) {
                return $swap->requester_id === $userId ? $swap->partner : $swap->requester;
            })->unique('id')->values();

            // Cek jika ada percakapan aktif yang dipilih via query parameter
            $selectedConversationId = $request->query('conversation_id');
            $selectedConversation = null;
            $activeMessages = collect();

            if ($selectedConversationId) {
                $selectedConversation = Conversation::where('id', $selectedConversationId)
                    ->where(fn ($q) => $q->where('user_one_id', $userId)->orWhere('user_two_id', $userId))
                    ->with(['userOne', 'userTwo'])
                    ->first();

                if ($selectedConversation) {
                    $activeMessages = Message::where('conversation_id', $selectedConversation->id)
                        ->with('sender')
                        ->orderBy('created_at', 'asc')
                        ->get();

                    // Mark messages as read
                    Message::where('conversation_id', $selectedConversation->id)
                        ->where('sender_id', '!=', $userId)
                        ->whereNull('read_at')
                        ->update(['read_at' => now()]);
                }
            }
        } else {
            $conversations = collect();
            $activeConnections = collect();
            $selectedConversation = null;
            $activeMessages = collect();
        }

        return view('user.chat', [
            'user' => $currentUser,
            'conversations' => $conversations,
            'activeConnections' => $activeConnections,
            'selectedConversation' => $selectedConversation,
            'activeMessages' => $activeMessages,
        ]);
    }

    public function startChat(int $userId): RedirectResponse
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        if (! $currentUser) {
            return redirect()->route('login')->with('info', 'Silakan login terlebih dahulu untuk mengobrol.');
        }

        if ($currentUser->id === $userId) {
            return redirect()->route('user.chat');
        }

        $partner = User::findOrFail($userId);

        $userOneId = min($currentUser->id, $partner->id);
        $userTwoId = max($currentUser->id, $partner->id);

        $conversation = Conversation::firstOrCreate(
            ['user_one_id' => $userOneId, 'user_two_id' => $userTwoId],
            ['last_message_at' => now()]
        );

        return redirect()->route('user.chat', ['conversation_id' => $conversation->id]);
    }

    public function sendChatMessage(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        if (! $currentUser) {
            if ($request->wantsJson()) {
                return response()->json(['error' => 'Unauthenticated'], 401);
            }

            return redirect()->route('login');
        }

        $validated = $request->validate([
            'conversation_id' => 'required|exists:conversations,id',
            'body' => 'required|string|max:5000',
        ]);

        $conversation = Conversation::where('id', $validated['conversation_id'])
            ->where(fn ($q) => $q->where('user_one_id', $currentUser->id)->orWhere('user_two_id', $currentUser->id))
            ->firstOrFail();

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $currentUser->id,
            'body' => $validated['body'],
            'type' => 'text',
        ]);

        $conversation->update(['last_message_at' => now()]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => $message->load('sender'),
            ]);
        }

        return redirect()->route('user.chat', ['conversation_id' => $conversation->id]);
    }

    public function profile(Request $request): View
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser) {
            $currentUser = User::where('role', 'user')->first() ?? User::first();
        }

        if ($currentUser) {
            $currentUser->load([
                'teachSkills.category',
                'learnSkills.category',
                'badges',
                'xpTransactions' => fn ($q) => $q->latest()->limit(8),
                'reviewsReceived.reviewer',
                'activityDays' => fn ($q) => $q->latest('activity_date')->limit(7),
            ]);
        }

        $allSkills = Skill::where('is_active', 1)->with('category')->orderBy('name')->get();
        $allBadges = Badge::all();

        return view('user.profile', [
            'user' => $currentUser,
            'allSkills' => $allSkills,
            'allBadges' => $allBadges,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        if (! $currentUser) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'location' => 'nullable|string|max:150',
            'bio' => 'nullable|string|max:1000',
            'phone' => 'nullable|string|max:50',
            'avatar' => 'nullable|url|max:500',
        ]);

        $currentUser->update($validated);

        return redirect()->route('user.profile')
            ->with('success', 'Profil berhasil diperbarui!');
    }

    public function addUserSkill(Request $request): RedirectResponse
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        if (! $currentUser) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'skill_id' => 'required|exists:skills,id',
            'type' => 'required|in:teach,learn',
            'level' => 'required|in:beginner,intermediate,advanced',
        ]);

        UserSkill::updateOrCreate([
            'user_id' => $currentUser->id,
            'skill_id' => $validated['skill_id'],
            'type' => $validated['type'],
        ], [
            'level' => $validated['level'],
            'is_verified' => 0,
        ]);

        $label = $validated['type'] === 'teach' ? 'Keahlian ajar' : 'Target belajar';

        return redirect()->route('user.profile')
            ->with('success', $label.' berhasil ditambahkan!');
    }

    public function removeUserSkill(int $skillId, string $type): RedirectResponse
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        if (! $currentUser) {
            return redirect()->route('login');
        }

        UserSkill::where('user_id', $currentUser->id)
            ->where('skill_id', $skillId)
            ->where('type', $type)
            ->delete();

        return redirect()->route('user.profile')
            ->with('success', 'Keahlian berhasil dihapus.');
    }

    public function logout(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();
            $user->update(['is_online' => 0]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Kamu telah berhasil logout.');
    }
}
