<?php

namespace App\Http\Controllers;

use App\Mail\EmailVerificationMail;
use App\Models\Badge;
use App\Models\Battle;
use App\Models\BattleChallenge;
use App\Models\BattleQueue;
use App\Models\CallSession;
use App\Models\Conversation;
use App\Models\EmailVerificationCode;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\SwapMeeting;
use App\Models\SwapSession;
use App\Models\User;
use App\Models\UserSkill;
use App\Services\BattleArenaService;
use App\Services\SwapBotService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class WebAuthController extends Controller
{
    /**
     * Resolve authenticated user from Sanctum Bearer token or Web session cookie.
     */
    protected function currentUser(Request $request): ?User
    {
        if ($request->bearerToken() || $request->is('api/*')) {
            return $request->user('sanctum') ?? $request->user() ?? Auth::user();
        }

        return $request->user() ?? Auth::user() ?? $request->user('sanctum');
    }

    /**
     * Approximate geographical coordinates for Indonesian cities and regencies.
     */
    protected static array $cityCoordinates = [
        'karawang' => [-6.3073, 107.3075],
        'tangerang' => [-6.1783, 106.6319],
        'tangerang selatan' => [-6.2926, 106.7064],
        'tangsel' => [-6.2926, 106.7064],
        'jakarta' => [-6.2088, 106.8456],
        'jakarta barat' => [-6.1683, 106.7588],
        'jakarta pusat' => [-6.1805, 106.8284],
        'jakarta selatan' => [-6.2615, 106.8106],
        'jakarta timur' => [-6.2250, 106.9004],
        'jakarta utara' => [-6.1384, 106.8640],
        'bekasi' => [-6.2383, 106.9756],
        'depok' => [-6.4025, 106.7942],
        'bogor' => [-6.5971, 106.8060],
        'purwakarta' => [-6.5569, 107.4433],
        'subang' => [-6.5694, 107.7600],
        'bandung' => [-6.9175, 107.6191],
        'bandung barat' => [-6.8432, 107.5029],
        'cimahi' => [-6.8722, 107.5422],
        'cirebon' => [-6.7320, 108.5523],
        'sukabumi' => [-6.9277, 106.9298],
        'cianjur' => [-6.8222, 107.1394],
        'serang' => [-6.1200, 106.1500],
        'cilegon' => [-6.0174, 106.0538],
        'semarang' => [-6.9667, 110.4167],
        'yogyakarta' => [-7.7956, 110.3695],
        'jogja' => [-7.7956, 110.3695],
        'sleman' => [-7.7167, 110.3556],
        'bantul' => [-7.8833, 110.3333],
        'surakarta' => [-7.5755, 110.8243],
        'solo' => [-7.5755, 110.8243],
        'surabaya' => [-7.2575, 112.7521],
        'malang' => [-7.9666, 112.6326],
        'sidoarjo' => [-7.4478, 112.7183],
        'gresik' => [-7.1566, 112.6555],
        'denpasar' => [-8.6705, 115.2126],
        'bali' => [-8.6705, 115.2126],
        'medan' => [3.5952, 98.6722],
        'palembang' => [-2.9761, 104.7754],
        'lampung' => [-5.4500, 105.2667],
        'bandar lampung' => [-5.4500, 105.2667],
        'makassar' => [-5.1477, 119.4327],
    ];

    /**
     * Calculate approximate distance (in km) between two locations.
     */
    public static function calculateDistance(?string $loc1, ?string $loc2): float
    {
        if (empty($loc1) || empty($loc2)) {
            return 9999.0;
        }

        $clean = function (string $str): string {
            $str = strtolower(trim($str));
            $str = str_replace(['kabupaten', 'kab.', 'kota', 'adm.', 'provinsi'], '', $str);

            return trim(preg_replace('/\s+/', ' ', $str));
        };

        $c1 = $clean($loc1);
        $c2 = $clean($loc2);

        if ($c1 === $c2 || str_contains($c1, $c2) || str_contains($c2, $c1)) {
            return 0.0;
        }

        $coord1 = null;
        $coord2 = null;

        foreach (self::$cityCoordinates as $key => $coords) {
            if ($coord1 === null && (str_contains($c1, $key) || str_contains($key, $c1))) {
                $coord1 = $coords;
            }
            if ($coord2 === null && (str_contains($c2, $key) || str_contains($key, $c2))) {
                $coord2 = $coords;
            }
        }

        if ($coord1 && $coord2) {
            $latFrom = deg2rad($coord1[0]);
            $lonFrom = deg2rad($coord1[1]);
            $latTo = deg2rad($coord2[0]);
            $lonTo = deg2rad($coord2[1]);

            $latDelta = $latTo - $latFrom;
            $lonDelta = $lonTo - $lonFrom;

            $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
                cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));

            return round($angle * 6371, 1);
        }

        return 9999.0;
    }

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

            // Clear intended URL if it was the landing page root so user always lands on dashboard
            $intended = session()->get('url.intended');
            $intendedPath = $intended ? parse_url($intended, PHP_URL_PATH) : null;
            if ($intendedPath === '/' || $intendedPath === '' || $intendedPath === null) {
                session()->forget('url.intended');
            }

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
            'teachSkills.category',
            'learnSkills.category',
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

        $categories = SkillCategory::orderBy('id')->get();
        $allSkills = Skill::where('is_active', 1)->with('category')->orderBy('name')->get();

        return view('user.dashboard', compact('user', 'activeSwaps', 'recentBattles', 'categories', 'allSkills'));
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

        $userLoc = $currentUser?->location;

        $activeSwaps = $currentUser ? SwapSession::where(function ($q) use ($currentUser) {
            $q->where('requester_id', $currentUser->id)->orWhere('partner_id', $currentUser->id);
        })->whereIn('status', ['pending', 'accepted', 'ongoing'])->get() : collect();

        $swapsByPartner = [];
        foreach ($activeSwaps as $s) {
            $pId = ($s->requester_id === $currentUser->id) ? $s->partner_id : $s->requester_id;
            $swapsByPartner[$pId] = [
                'status' => $s->status,
                'is_requester' => ($s->requester_id === $currentUser->id),
                'swap_id' => $s->id,
            ];
        }

        // Ambil semua pengguna aktif (khusus role pengguna reguler, tidak menampilkan admin / super admin)
        $users = User::where('is_active', 1)
            ->where('role', 'user')
            ->when($currentUser, fn ($q) => $q->where('id', '!=', $currentUser->id))
            ->with(['teachSkills', 'learnSkills'])
            ->withCount('reviewsReceived')
            ->get()
            ->map(function ($u) use ($currentLearnIds, $currentTeachIds, $currentUser, $userLoc, $swapsByPartner) {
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

                $dist = self::calculateDistance($userLoc, $u->location);
                $u->distance_km = $dist;
                if ($dist === 0.0) {
                    $u->distance_text = 'Satu Kota (Terdekat)';
                    $u->is_nearby = true;
                } elseif ($dist < 1000) {
                    $u->distance_text = '~'.round($dist).' km';
                    $u->is_nearby = $dist <= 50;
                } else {
                    $u->distance_text = $u->location ?: 'Komunitas Global';
                    $u->is_nearby = false;
                }

                $u->swap_info = $swapsByPartner[$u->id] ?? null;

                return $u;
            })
            ->sortBy('distance_km')
            ->values();

        $totalUsersCount = User::where('is_active', 1)->where('role', 'user')->count();
        $allSkills = Skill::where('is_active', 1)->orderBy('name')->get();
        $locations = User::where('is_active', 1)
            ->where('role', 'user')
            ->whereNotNull('location')
            ->where('location', '!=', '')
            ->distinct()
            ->pluck('location')
            ->filter()
            ->values();

        if ($userLoc) {
            $locations = $locations->sortBy(function ($loc) use ($userLoc) {
                return strcasecmp($loc, $userLoc) === 0 ? 0 : 1;
            })->values();
        }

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
        $arenaService = app(BattleArenaService::class);

        if ($currentUser) {
            $currentUser->load(['teachSkills.category', 'learnSkills.category', 'badges']);
            $userSkills = $arenaService->getUserArenaSkills($currentUser);

            $recentBattles = Battle::where(function ($q) use ($currentUser): void {
                $q->where('player1_id', $currentUser->id)
                    ->orWhere('player2_id', $currentUser->id);
            })
                ->with(['player1', 'player2', 'skill', 'winner'])
                ->latest('id')
                ->limit(15)
                ->get();

            $incomingChallenges = BattleChallenge::with(['challenger', 'skill'])
                ->where('opponent_id', $currentUser->id)
                ->where('status', 'pending')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->get();

            $activeBattleId = $request->integer('battle_id');
            $activeBattle = $activeBattleId
                ? Battle::where('id', $activeBattleId)
                    ->where(fn ($q) => $q->where('player1_id', $currentUser->id)->orWhere('player2_id', $currentUser->id))
                    ->whereIn('status', ['ongoing', 'active'])
                    ->first()
                : Battle::where(fn ($q) => $q->where('player1_id', $currentUser->id)->orWhere('player2_id', $currentUser->id))
                    ->whereIn('status', ['ongoing', 'active'])
                    ->latest('id')
                    ->first();

            $activeBattlePayload = $activeBattle ? $arenaService->formatBattlePayload($activeBattle, $currentUser) : null;
        } else {
            $userSkills = collect();
            $recentBattles = collect();
            $incomingChallenges = collect();
            $activeBattlePayload = null;
        }

        $allSkills = Skill::where('is_active', 1)
            ->with('category')
            ->orderBy('name')
            ->get();

        return view('user.battle', [
            'user' => $currentUser,
            'userSkills' => $userSkills,
            'allSkills' => $allSkills,
            'recentBattles' => $recentBattles,
            'incomingChallenges' => $incomingChallenges,
            'activeBattlePayload' => $activeBattlePayload,
        ]);
    }

    public function quickAddSkill(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.'], 401);
            }

            return redirect()->route('login')->with('info', 'Silakan login terlebih dahulu untuk menambahkan skill.');
        }

        $validated = $request->validate([
            'skill_id' => 'required|exists:skills,id',
            'type' => 'nullable|in:teach,learn',
            'level' => 'nullable|in:beginner,intermediate,advanced',
        ]);

        UserSkill::updateOrCreate([
            'user_id' => $user->id,
            'skill_id' => $validated['skill_id'],
            'type' => $validated['type'] ?? 'teach',
        ], [
            'level' => $validated['level'] ?? 'beginner',
            'is_active' => 1,
            'is_verified' => 0,
        ]);

        if ($request->expectsJson()) {
            $skills = app(BattleArenaService::class)->getUserArenaSkills($user);

            return response()->json([
                'status' => 'success',
                'message' => 'Keahlian berhasil ditambahkan ke profilmu!',
                'data' => $skills,
            ]);
        }

        return redirect()->route('user.battle')
            ->with('success', 'Keahlian berhasil ditambahkan ke profilmu! Sekarang kamu siap berduel.');
    }

    public function createChallenge(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
            }

            return redirect()->route('login')->with('info', 'Silakan login terlebih dahulu untuk menantang lawan.');
        }

        $validated = $request->validate([
            'skill_id' => 'required|exists:skills,id',
            'opponent_id' => 'required|exists:users,id',
        ]);

        try {
            $challenge = app(BattleArenaService::class)->sendDirectChallenge(
                challenger: $user,
                opponentId: (int) $validated['opponent_id'],
                skillId: (int) $validated['skill_id'],
                platform: 'web'
            );
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?: 'Gagal mengirim tantangan duel.';
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }

            return redirect()->route('user.battle')->with('error', $msg);
        }

        $msg = 'Tantangan duel berhasil dikirim ke '.$challenge->opponent->name.'! Menunggu konfirmasi (berlaku 5 menit).';
        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $msg,
                'data' => $challenge,
            ], 201);
        }

        return redirect()->route('user.battle')->with('success', $msg);
    }

    public function battleMySkills(Request $request): JsonResponse
    {
        $user = $this->currentUser($request);
        if (! $user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        return response()->json([
            'status' => 'success',
            'data' => app(BattleArenaService::class)->getUserArenaSkills($user),
        ]);
    }

    public function battleOpponents(Request $request): JsonResponse
    {
        $user = $this->currentUser($request);
        if (! $user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'skill_id' => 'required|integer|exists:skills,id',
            'strict_level' => 'nullable|boolean',
        ]);

        $opponents = app(BattleArenaService::class)->getEligibleOpponents(
            user: $user,
            skillId: (int) $validated['skill_id'],
            strictLevel: (bool) ($validated['strict_level'] ?? false)
        );

        return response()->json([
            'status' => 'success',
            'data' => $opponents,
        ]);
    }

    public function battleQueueJoin(Request $request): JsonResponse
    {
        $user = $this->currentUser($request);
        if (! $user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'skill_id' => 'required|integer|exists:skills,id',
            'allow_bot_fallback' => 'nullable|boolean',
        ]);

        $res = app(BattleArenaService::class)->joinMatchmaking(
            user: $user,
            skillId: (int) $validated['skill_id'],
            platform: 'web',
            allowBotFallback: (bool) ($validated['allow_bot_fallback'] ?? false)
        );

        return response()->json([
            'status' => $res['status'],
            'message' => $res['message'],
            'is_bot_match' => $res['is_bot_match'] ?? false,
            'data' => [
                'battle_id' => $res['battle']['id'] ?? null,
                'battle' => $res['battle'] ?? null,
                'queue' => $res['queue'] ?? null,
            ],
        ]);
    }

    public function battleQueueStatus(Request $request): JsonResponse
    {
        $user = $this->currentUser($request);
        if (! $user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $arenaService = app(BattleArenaService::class);

        $activeBattle = Battle::where(function ($q) use ($user): void {
            $q->where('player1_id', $user->id)->orWhere('player2_id', $user->id);
        })
            ->whereIn('status', ['ongoing', 'active'])
            ->latest('id')
            ->first();

        if ($activeBattle) {
            return response()->json([
                'status' => 'matched',
                'battle' => $arenaService->formatBattlePayload($activeBattle, $user),
            ]);
        }

        $queued = BattleQueue::where('user_id', $user->id)
            ->where('status', 'waiting')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        return response()->json([
            'status' => $queued ? 'queued' : 'idle',
            'queue' => $queued,
        ]);
    }

    public function battleQueueCancel(Request $request): JsonResponse
    {
        $user = $this->currentUser($request);
        if (! $user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        BattleQueue::where('user_id', $user->id)
            ->where('status', 'waiting')
            ->update(['status' => 'cancelled']);

        return response()->json([
            'status' => 'success',
            'message' => 'Antrean battle dibatalkan.',
        ]);
    }

    public function battleChallengeRespond(Request $request, int $id): JsonResponse
    {
        $user = $this->currentUser($request);
        if (! $user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'action' => 'required|in:accept,decline',
        ]);

        $res = app(BattleArenaService::class)->respondDirectChallenge($user, $id, $validated['action']);

        return response()->json([
            'status' => 'success',
            'challenge_status' => $res['status'],
            'message' => $res['message'],
            'data' => $res,
        ]);
    }

    public function battleSync(Request $request, int $id): JsonResponse
    {
        $user = $this->currentUser($request);
        if (! $user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $battle = Battle::findOrFail($id);
        if ((int) $battle->player1_id !== (int) $user->id && (int) $battle->player2_id !== (int) $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Bukan peserta battle ini.'], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => app(BattleArenaService::class)->formatBattlePayload($battle, $user),
        ]);
    }

    public function battleSubmitAnswer(Request $request, int $id): JsonResponse
    {
        $user = $this->currentUser($request);
        if (! $user) {
            return response()->json(['status' => 'error', 'message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'round_no' => 'required|integer|min:1|max:10',
            'chosen_option' => 'nullable|integer|min:0|max:3',
            'time_taken_ms' => 'nullable|integer|min:0|max:60000',
            'response_time_ms' => 'nullable|integer|min:0|max:60000',
            'is_timeout' => 'nullable|boolean',
        ]);

        $res = app(BattleArenaService::class)->submitAnswer(
            user: $user,
            battleId: $id,
            roundNo: (int) $validated['round_no'],
            chosenOption: isset($validated['chosen_option']) ? (int) $validated['chosen_option'] : null,
            clientTimeMs: (int) ($validated['response_time_ms'] ?? $validated['time_taken_ms'] ?? 0),
            isTimeout: (bool) ($validated['is_timeout'] ?? ($validated['chosen_option'] === null))
        );

        return response()->json([
            'status' => 'success',
            'data' => $res,
        ]);
    }

    public function chat(Request $request): View
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();

        if ($currentUser) {
            $currentUser->load(['teachSkills', 'learnSkills']);
            $currentUser->update(['last_seen_at' => now(), 'is_online' => true]);
            $userId = $currentUser->id;

            // Ambil semua percakapan pengguna
            $conversations = Conversation::where('user_one_id', $userId)
                ->orWhere('user_two_id', $userId)
                ->with([
                    'userOne',
                    'userTwo',
                    'latestMessage',
                ])
                ->withCount([
                    'messages as unread_count' => fn ($q) => $q->where('sender_id', '!=', $userId)->whereNull('read_at'),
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

            // Bersihkan sesi calling stale
            CallSession::where('caller_id', $userId)
                ->where('status', 'calling')
                ->where('created_at', '<', now()->subSeconds(60))
                ->update(['status' => 'missed', 'ended_at' => now()]);

            // Panggilan video tanpa batas harian (unlimited)
            $todayCallsCount = CallSession::where('caller_id', $userId)
                ->whereDate('created_at', today())
                ->whereIn('status', ['calling', 'accepted', 'ended'])
                ->where(function ($q) {
                    $q->where('duration_seconds', '>', 0)
                        ->orWhereNotNull('started_at')
                        ->orWhere('status', 'calling');
                })
                ->count();
            $dailyCallLimit = null;
            $remainingCalls = 999;
        } else {
            $conversations = collect();
            $activeConnections = collect();
            $selectedConversation = null;
            $activeMessages = collect();
            $dailyCallLimit = null;
            $todayCallsCount = 0;
            $remainingCalls = 999;
        }

        return view('user.chat', [
            'user' => $currentUser,
            'conversations' => $conversations,
            'activeConnections' => $activeConnections,
            'selectedConversation' => $selectedConversation,
            'activeMessages' => $activeMessages,
            'dailyCallLimit' => $dailyCallLimit,
            'todayCallsCount' => $todayCallsCount,
            'remainingCalls' => $remainingCalls,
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

    public function getChatMessages(Request $request, int $id): JsonResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $this->currentUser($request);
        if (! $currentUser) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $currentUser->update(['last_seen_at' => now(), 'is_online' => true]);

        $conversation = Conversation::where('id', $id)
            ->where(fn ($q) => $q->where('user_one_id', $currentUser->id)->orWhere('user_two_id', $currentUser->id))
            ->with(['userOne', 'userTwo'])
            ->first();

        if (! $conversation) {
            return response()->json(['error' => 'Conversation not found'], 404);
        }

        $partner = $conversation->user_one_id === $currentUser->id ? $conversation->userTwo : $conversation->userOne;

        $messages = Message::where('conversation_id', $conversation->id)
            ->with('sender')
            ->orderBy('created_at', 'asc')
            ->get();

        // Mark as read
        Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $currentUser->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'status' => 'success',
            'data' => $messages,
            'partner' => [
                'id' => $partner->id,
                'name' => $partner->name,
                'avatar' => $partner->avatar,
                'is_online' => $partner->is_online_status,
                'last_seen_at' => $partner->last_seen_at?->toIso8601String(),
                'last_seen_formatted' => $partner->last_seen_formatted,
            ],
        ]);
    }

    /**
     * Real-time sync for Web Chat sidebar (Active Connections online dots, Discussions, Unread counts).
     */
    public function sidebarSync(Request $request): JsonResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $this->currentUser($request);
        if (! $currentUser) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $currentUser->update(['last_seen_at' => now(), 'is_online' => true]);
        $userId = $currentUser->id;

        $conversations = Conversation::where('user_one_id', $userId)
            ->orWhere('user_two_id', $userId)
            ->with(['userOne', 'userTwo', 'latestMessage'])
            ->withCount([
                'messages as unread_count' => fn ($q) => $q->where('sender_id', '!=', $userId)->whereNull('read_at'),
            ])
            ->orderBy('last_message_at', 'desc')
            ->get();

        $activeSwaps = SwapSession::where(function ($q) use ($userId) {
            $q->where('requester_id', $userId)
                ->orWhere('partner_id', $userId);
        })
            ->whereIn('status', ['accepted', 'ongoing'])
            ->with(['requester', 'partner'])
            ->get();

        $activeConnections = $activeSwaps->map(function ($swap) use ($userId) {
            return $swap->requester_id === $userId ? $swap->partner : $swap->requester;
        })->filter()->unique('id')->values()->map(function ($conn) {
            return [
                'id' => $conn->id,
                'name' => $conn->name,
                'short_name' => explode(' ', (string) $conn->name)[0],
                'avatar' => $conn->avatar ?: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100',
                'is_online' => (bool) $conn->is_online_status,
            ];
        });

        $totalUnread = 0;
        $convData = $conversations->map(function ($conv) use ($userId, &$totalUnread) {
            $partner = ($conv->user_one_id === $userId) ? $conv->userTwo : $conv->userOne;
            $lastMsg = $conv->latestMessage;
            $unread = (int) ($conv->unread_count ?? 0);
            $totalUnread += $unread;

            return [
                'id' => $conv->id,
                'partner' => [
                    'id' => $partner?->id,
                    'name' => $partner?->name ?? 'Pengguna SkillSwap',
                    'avatar' => $partner?->avatar ?: 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=100',
                    'is_online' => (bool) ($partner?->is_online_status ?? false),
                    'last_seen_formatted' => $partner?->last_seen_formatted ?? 'Offline',
                ],
                'snippet' => $lastMsg ? $lastMsg->snippet : 'Belum ada pesan terkirim.',
                'time_formatted' => $conv->last_message_at ? $conv->last_message_at->setTimezone('Asia/Jakarta')->format('H.i') : '',
                'unread_count' => $unread,
                'last_message_id' => $lastMsg?->id,
                'last_sender_id' => $lastMsg?->sender_id,
            ];
        });

        return response()->json([
            'status' => 'success',
            'total_unread' => $totalUnread,
            'active_connections' => $activeConnections,
            'conversations' => $convData,
        ]);
    }

    /**
     * Realtime Chat Presence Heartbeat for Web.
     */
    public function chatHeartbeat(Request $request): JsonResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $this->currentUser($request);
        if ($currentUser) {
            $currentUser->update([
                'last_seen_at' => now(),
                'is_online' => true,
            ]);
        }

        $partnerInfo = null;
        if ($request->filled('partner_id')) {
            $partner = User::find($request->input('partner_id'));
            if ($partner) {
                $partnerInfo = [
                    'id' => $partner->id,
                    'is_online' => $partner->is_online_status,
                    'last_seen_at' => $partner->last_seen_at?->toIso8601String(),
                    'last_seen_formatted' => $partner->last_seen_formatted,
                ];
            }
        }

        return response()->json([
            'status' => 'success',
            'is_online' => true,
            'partner' => $partnerInfo,
        ]);
    }

    /**
     * Mark User as Offline when closing browser or navigating away.
     */
    public function chatOffline(Request $request): JsonResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $this->currentUser($request);
        if ($currentUser) {
            $currentUser->update([
                'last_seen_at' => now(),
                'is_online' => false,
            ]);
        }

        return response()->json([
            'status' => 'success',
            'is_online' => false,
        ]);
    }

    public function sendChatMessage(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $this->currentUser($request);
        if (! $currentUser) {
            if ($request->wantsJson()) {
                return response()->json(['error' => 'Unauthenticated'], 401);
            }

            return redirect()->route('login');
        }

        $validated = $request->validate([
            'conversation_id' => 'required|exists:conversations,id',
            'body' => 'nullable|string|max:5000',
            'type' => 'nullable|string|in:text,image,document,file,audio,voice,video_call',
            'file' => 'nullable|file|max:102400',
            'audio' => 'nullable|file|max:20480',
            'duration' => 'nullable|integer',
        ], [
            'file.max' => 'Ukuran foto atau dokumen maksimal 100 MB.',
            'audio.max' => 'Ukuran rekaman voice note maksimal 20 MB.',
        ]);

        $conversation = Conversation::where('id', $validated['conversation_id'])
            ->where(fn ($q) => $q->where('user_one_id', $currentUser->id)->orWhere('user_two_id', $currentUser->id))
            ->first();

        if (! $conversation) {
            return response()->json([
                'status' => 'error',
                'message' => 'Percakapan tidak ditemukan untuk akun ini.',
            ], 404);
        }

        $type = $validated['type'] ?? 'text';
        $body = $validated['body'] ?? '';

        $uploadDir = public_path('uploads/chat');
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // 1. Handle File Attachment (Gambar atau Dokumen)
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $originalName = $file->getClientOriginalName() ?: 'lampiran';
            $mime = $file->getMimeType() ?: 'application/octet-stream';
            $size = (int) $file->getSize();
            $extension = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin'));

            $filename = 'att_'.time().'_'.uniqid().'.'.$extension;
            $file->move($uploadDir, $filename);

            $isImage = str_starts_with($mime, 'image/') || in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'heic'], true);
            $type = $isImage ? 'image' : 'document';

            $body = json_encode([
                'url' => '/uploads/chat/'.$filename,
                'name' => $originalName,
                'size' => $size,
                'extension' => $extension,
                'mime' => $mime,
                'caption' => $validated['body'] ?? '',
            ], JSON_UNESCAPED_SLASHES);
        }
        // 2. Handle Voice Note Audio
        elseif ($request->hasFile('audio') || $type === 'audio' || $type === 'voice') {
            $type = 'audio';
            if ($request->hasFile('audio')) {
                $audio = $request->file('audio');
                $mime = $audio->getMimeType() ?: 'audio/webm';
                $size = 0;
                try {
                    $size = (int) $audio->getSize();
                } catch (\Throwable) {
                    $size = 0;
                }

                $ext = strtolower((string) ($audio->getClientOriginalExtension() ?: $audio->extension() ?: 'webm'));
                $filename = 'vn_'.time().'_'.uniqid().'.'.$ext;
                $targetPath = $uploadDir.'/'.$filename;
                $audio->move($uploadDir, $filename);

                if ($size === 0 && file_exists($targetPath)) {
                    $size = (int) filesize($targetPath);
                }

                if ($size <= 0) {
                    @unlink($targetPath);

                    return $request->wantsJson()
                        ? response()->json(['error' => 'Rekaman suara kosong. Pastikan mikrofon aktif lalu rekam kembali.'], 422)
                        : back()->withErrors(['audio' => 'Rekaman suara kosong.']);
                }

                $duration = max(1, (int) ($request->input('duration', 1)));
                $body = json_encode([
                    'url' => '/uploads/chat/'.$filename,
                    'name' => 'Voice Note',
                    'duration' => $duration,
                    'size' => $size,
                    'mime' => $mime,
                ], JSON_UNESCAPED_SLASHES);
            }
        }
        // 3. Handle Video Call
        elseif ($type === 'video_call') {
            $durationSeconds = (int) $request->input('duration_seconds', 0);
            $minutes = floor($durationSeconds / 60);
            $seconds = $durationSeconds % 60;

            $body = json_encode([
                'call_status' => $request->input('call_status', 'completed'),
                'duration_seconds' => $durationSeconds,
                'duration_formatted' => sprintf('%02d:%02d', $minutes, $seconds),
                'room_id' => $request->input('room_id', 'room_'.$conversation->id),
            ], JSON_UNESCAPED_SLASHES);
        }

        if (empty($body)) {
            if ($request->wantsJson()) {
                return response()->json(['error' => 'Pesan atau file tidak boleh kosong.'], 422);
            }

            return back()->withErrors(['body' => 'Pesan tidak boleh kosong.']);
        }

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $currentUser->id,
            'body' => $body,
            'type' => $type,
        ]);

        $conversation->update(['last_message_at' => now()]);

        // Auto-Trigger SwapBot AI Facilitator Evaluation
        try {
            $swapBotService = app(SwapBotService::class);
            $botResult = $swapBotService->evaluate($conversation);
            if (! empty($botResult['should_send_message']) || ! empty($botResult['should_speak'])) {
                $botSenderId = ($conversation->user_two_id === $currentUser->id ? $conversation->user_one_id : $conversation->user_two_id);
                $botText = $botResult['message'] ?? $botResult['chat_message'] ?? '';
                $botResult['message'] = $botText;
                $botResult['chat_message'] = $botText;
                $botResult['should_speak'] = true;
                $botResult['should_send_message'] = true;

                Message::create([
                    'conversation_id' => $conversation->id,
                    'sender_id' => $botSenderId,
                    'body' => json_encode($botResult, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    'type' => 'swapbot',
                ]);
                $conversation->update(['last_message_at' => now()]);
            }
        } catch (\Throwable $e) {
            Log::warning('SwapBot auto-eval notice: '.$e->getMessage());
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => $message->load('sender'),
            ]);
        }

        return redirect()->route('user.chat', ['conversation_id' => $conversation->id]);
    }

    /**
     * Build ICE server configuration list (STUN + optional TURN) for WebRTC peers.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildWebRtcIceServers(): array
    {
        $stunUrls = config('services.webrtc.stun_urls', [
            'stun:stun.l.google.com:19302',
            'stun:stun1.l.google.com:19302',
        ]);

        $iceServers = [];
        foreach ((array) $stunUrls as $stunUrl) {
            if (is_string($stunUrl) && $stunUrl !== '') {
                $iceServers[] = ['urls' => $stunUrl];
            }
        }

        if ($iceServers === []) {
            $iceServers[] = ['urls' => 'stun:stun.l.google.com:19302'];
        }

        $turnUrls = (array) config('services.webrtc.turn_urls', []);
        $turnUsername = config('services.webrtc.turn_username');
        $turnCredential = config('services.webrtc.turn_credential');

        foreach ($turnUrls as $turnUrl) {
            if (! is_string($turnUrl) || $turnUrl === '') {
                continue;
            }

            $entry = ['urls' => $turnUrl];
            if (is_string($turnUsername) && $turnUsername !== '') {
                $entry['username'] = $turnUsername;
            }
            if (is_string($turnCredential) && $turnCredential !== '') {
                $entry['credential'] = $turnCredential;
            }
            $iceServers[] = $entry;
        }

        return $iceServers;
    }

    public function getVideoCallIceServers(Request $request): JsonResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $this->currentUser($request);
        if (! $currentUser) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        return response()->json([
            'status' => 'success',
            'ice_servers' => $this->buildWebRtcIceServers(),
            'has_turn' => count((array) config('services.webrtc.turn_urls', [])) > 0,
        ]);
    }

    public function initiateVideoCall(Request $request): JsonResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $this->currentUser($request);
        if (! $currentUser) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'conversation_id' => 'required|exists:conversations,id',
            'offer_sdp' => 'nullable|string',
        ]);

        $conversation = Conversation::where('id', $validated['conversation_id'])
            ->where(fn ($q) => $q->where('user_one_id', $currentUser->id)->orWhere('user_two_id', $currentUser->id))
            ->first();

        if (! $conversation) {
            return response()->json([
                'status' => 'error',
                'message' => 'Percakapan tidak ditemukan untuk akun ini.',
            ], 404);
        }

        $partnerId = $conversation->user_one_id === $currentUser->id
            ? $conversation->user_two_id
            : $conversation->user_one_id;

        $partner = User::findOrFail($partnerId);

        $call = DB::transaction(function () use ($currentUser, $conversation, $partner, $validated): CallSession {
            $recentCall = CallSession::where('conversation_id', $conversation->id)
                ->where('caller_id', $currentUser->id)
                ->where('status', 'calling')
                ->where('created_at', '>=', now()->subSeconds(3))
                ->latest('id')
                ->first();

            if ($recentCall) {
                if (! empty($validated['offer_sdp']) && empty($recentCall->offer_sdp)) {
                    $recentCall->update(['offer_sdp' => $validated['offer_sdp']]);
                }

                return $recentCall;
            }

            // Tutup panggilan stale di akun caller (> 60 detik) serta sesi calling lama pada percakapan yang sama
            CallSession::where('caller_id', $currentUser->id)
                ->where('status', 'calling')
                ->where('created_at', '<', now()->subSeconds(60))
                ->update(['status' => 'missed', 'ended_at' => now()]);

            CallSession::where('conversation_id', $conversation->id)
                ->where('status', 'calling')
                ->update(['status' => 'missed', 'ended_at' => now()]);

            return CallSession::create([
                'conversation_id' => $conversation->id,
                'caller_id' => $currentUser->id,
                'receiver_id' => $partner->id,
                'room_id' => 'room_'.$conversation->id.'_'.time(),
                'status' => 'calling',
                'offer_sdp' => $validated['offer_sdp'] ?? null,
                'started_at' => null,
            ]);
        });

        // Bebas kuota panggilan harian (Unlimited)
        $todayCallsCount = CallSession::where('caller_id', $currentUser->id)
            ->whereDate('created_at', today())
            ->whereIn('status', ['calling', 'accepted', 'ended'])
            ->where(function ($q) {
                $q->where('duration_seconds', '>', 0)
                    ->orWhereNotNull('started_at')
                    ->orWhere('status', 'calling');
            })
            ->count();

        Notification::create([
            'user_id' => $partner->id,
            'title' => 'Panggilan Video Masuk! 📹',
            'body' => "{$currentUser->name} sedang memanggilmu untuk sesi Video Call.",
            'is_read' => 0,
        ]);

        return response()->json([
            'status' => 'success',
            'call' => $call->load(['caller', 'receiver']),
            'max_duration_seconds' => 1800,
            'today_calls_count' => $todayCallsCount,
            'remaining_calls' => 999,
            'unlimited' => true,
        ]);
    }

    public function updateVideoCallOffer(Request $request, int $id): JsonResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $this->currentUser($request);
        if (! $currentUser) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'offer_sdp' => 'required|string',
        ]);

        return DB::transaction(function () use ($id, $currentUser, $validated): JsonResponse {
            $call = CallSession::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($call->caller_id !== $currentUser->id && $call->receiver_id !== $currentUser->id) {
                return response()->json(['error' => 'Forbidden'], 403);
            }

            if (in_array($call->status, ['rejected', 'ended', 'missed'], true)) {
                return response()->json([
                    'status' => 'error',
                    'call_status' => $call->status,
                    'message' => 'Panggilan sudah berakhir.',
                ], 409);
            }

            $call->update(['offer_sdp' => $validated['offer_sdp']]);

            return response()->json([
                'status' => 'success',
                'call' => $call,
            ]);
        });
    }

    public function checkIncomingCall(Request $request): JsonResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $this->currentUser($request);
        if (! $currentUser) {
            return response()->json(['incoming' => false]);
        }

        $call = CallSession::where('receiver_id', $currentUser->id)
            ->where('status', 'calling')
            ->where('created_at', '>=', now()->subSeconds(50))
            ->with(['caller', 'conversation'])
            ->latest('id')
            ->first();

        if ($call && $call->caller) {
            return response()->json([
                'incoming' => true,
                'call' => [
                    'id' => $call->id,
                    'conversation_id' => $call->conversation_id,
                    'room_id' => $call->room_id,
                    'offer_sdp' => $call->offer_sdp,
                    'caller' => [
                        'id' => $call->caller->id,
                        'name' => $call->caller->name,
                        'avatar' => $call->caller->avatar,
                    ],
                ],
            ]);
        }

        return response()->json(['incoming' => false]);
    }

    public function getCallStatus(Request $request, int $id): JsonResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $this->currentUser($request);
        if (! $currentUser) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $call = DB::transaction(function () use ($id, $currentUser): ?CallSession {
            $call = CallSession::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($call->caller_id !== $currentUser->id && $call->receiver_id !== $currentUser->id) {
                return null;
            }

            // Auto-terminate jika panggilan ongoing telah mencapai limit 30 menit (1800 detik)
            if ($call->status === 'accepted' && $call->started_at && now()->diffInSeconds($call->started_at) >= 1800) {
                $call->update([
                    'status' => 'ended',
                    'ended_at' => now(),
                    'duration_seconds' => 1800,
                ]);

                $body = json_encode([
                    'call_status' => 'completed',
                    'duration_seconds' => 1800,
                    'duration_formatted' => '30:00',
                    'room_id' => $call->room_id,
                ], JSON_UNESCAPED_SLASHES);

                Message::create([
                    'conversation_id' => $call->conversation_id,
                    'sender_id' => $call->caller_id,
                    'body' => $body,
                    'type' => 'video_call',
                ]);

                $call->conversation->update(['last_message_at' => now()]);
            }

            return $call;
        });

        if (! $call) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $elapsedSeconds = $call->started_at ? (int) max(0, now()->diffInSeconds($call->started_at)) : 0;

        return response()->json([
            'status' => 'success',
            'call_status' => $call->status,
            'offer_sdp' => $call->offer_sdp,
            'answer_sdp' => $call->answer_sdp,
            'candidates' => $call->candidates,
            'started_at' => $call->started_at,
            'elapsed_seconds' => min($elapsedSeconds, 1800),
            'duration_seconds' => $call->duration_seconds,
            'max_duration_seconds' => 1800,
        ]);
    }

    public function respondVideoCall(Request $request, int $id): JsonResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $this->currentUser($request);
        if (! $currentUser) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'action' => 'required|in:accept,reject,end',
            'answer_sdp' => 'nullable|string',
            'duration_seconds' => 'nullable|integer|min:0',
        ]);

        return DB::transaction(function () use ($id, $currentUser, $validated): JsonResponse {
            $call = CallSession::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($call->caller_id !== $currentUser->id && $call->receiver_id !== $currentUser->id) {
                return response()->json(['error' => 'Forbidden'], 403);
            }

            if ($validated['action'] === 'accept') {
                if (in_array($call->status, ['rejected', 'ended', 'missed'], true)) {
                    return response()->json([
                        'status' => 'error',
                        'call_status' => $call->status,
                        'message' => 'Panggilan sudah berakhir atau dibatalkan.',
                    ], 409);
                }

                $call->update([
                    'status' => 'accepted',
                    'started_at' => $call->started_at ?? now(),
                    'answer_sdp' => $validated['answer_sdp'] ?? $call->answer_sdp,
                ]);
            } elseif ($validated['action'] === 'reject') {
                if ($call->status === 'calling') {
                    $call->update([
                        'status' => 'rejected',
                        'ended_at' => now(),
                    ]);

                    $body = json_encode([
                        'call_status' => 'rejected',
                        'duration_seconds' => 0,
                        'duration_formatted' => '00:00',
                        'room_id' => $call->room_id,
                    ], JSON_UNESCAPED_SLASHES);

                    Message::create([
                        'conversation_id' => $call->conversation_id,
                        'sender_id' => $currentUser->id,
                        'body' => $body,
                        'type' => 'video_call',
                    ]);

                    $call->conversation->update(['last_message_at' => now()]);
                }
            } elseif ($validated['action'] === 'end') {
                if (! in_array($call->status, ['ended', 'rejected', 'missed'], true)) {
                    $computedElapsed = $call->started_at ? (int) max(0, now()->diffInSeconds($call->started_at)) : 0;
                    $rawDuration = (int) ($validated['duration_seconds'] ?? 0);
                    $duration = min(max($rawDuration, $computedElapsed), 1800);

                    $call->update([
                        'status' => 'ended',
                        'ended_at' => now(),
                        'duration_seconds' => $duration,
                    ]);

                    $minutes = floor($duration / 60);
                    $seconds = $duration % 60;
                    $timeFormatted = sprintf('%02d:%02d', $minutes, $seconds);
                    $callStatus = $duration > 0 ? 'completed' : 'missed';

                    $body = json_encode([
                        'call_status' => $callStatus,
                        'duration_seconds' => $duration,
                        'duration_formatted' => $timeFormatted,
                        'room_id' => $call->room_id,
                    ], JSON_UNESCAPED_SLASHES);

                    Message::create([
                        'conversation_id' => $call->conversation_id,
                        'sender_id' => $currentUser->id,
                        'body' => $body,
                        'type' => 'video_call',
                    ]);

                    $call->conversation->update(['last_message_at' => now()]);
                }
            }

            return response()->json([
                'status' => 'success',
                'call' => $call->fresh(),
            ]);
        });
    }

    public function sendIceCandidate(Request $request, int $id): JsonResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $this->currentUser($request);
        if (! $currentUser) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'candidate' => 'required',
        ]);

        return DB::transaction(function () use ($id, $currentUser, $validated): JsonResponse {
            $call = CallSession::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($call->caller_id !== $currentUser->id && $call->receiver_id !== $currentUser->id) {
                return response()->json(['error' => 'Forbidden'], 403);
            }

            if (in_array($call->status, ['rejected', 'ended', 'missed'], true)) {
                return response()->json([
                    'status' => 'ignored',
                    'call_status' => $call->status,
                ]);
            }

            $candidateData = $validated['candidate'];
            if (is_array($candidateData)) {
                $candidateData = json_encode($candidateData, JSON_UNESCAPED_SLASHES);
            }

            $candidates = is_array($call->candidates) ? $call->candidates : [];
            $candidates[] = [
                'sender_id' => $currentUser->id,
                'candidate' => $candidateData,
                'time' => now()->toISOString(),
            ];

            $call->update(['candidates' => $candidates]);

            return response()->json(['status' => 'success']);
        });
    }

    public function getMobileVideoCallRoomUrl(Request $request, int $id): JsonResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $this->currentUser($request);
        if (! $currentUser) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $call = CallSession::findOrFail($id);

        if ($call->caller_id !== $currentUser->id && $call->receiver_id !== $currentUser->id) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        if (in_array($call->status, ['rejected', 'ended', 'missed'], true)) {
            return response()->json([
                'status' => 'error',
                'call_status' => $call->status,
                'message' => 'Panggilan sudah berakhir.',
            ], 409);
        }

        $signedPath = URL::temporarySignedRoute(
            'mobile.videoCallRoom',
            now()->addMinutes(60),
            ['id' => $call->id, 'uid' => $currentUser->id],
            false
        );

        return response()->json([
            'status' => 'success',
            'signed_path' => $signedPath,
            'call_id' => $call->id,
        ]);
    }

    public function mobileVideoCallRoom(Request $request, int $id): View
    {
        if (! $request->hasValidSignature(false)) {
            abort(403, 'Tautan ruang video call tidak valid atau telah kedaluwarsa.');
        }

        $uid = (int) $request->query('uid', 0);
        $call = CallSession::with(['caller', 'receiver', 'conversation'])->findOrFail($id);

        if ($uid === 0 || ($call->caller_id !== $uid && $call->receiver_id !== $uid)) {
            abort(403, 'Akses ruang video call ditolak.');
        }

        $currentUser = User::findOrFail($uid);
        Auth::guard('web')->loginUsingId($currentUser->id);

        $role = $call->caller_id === $currentUser->id ? 'caller' : 'receiver';
        $partner = $role === 'caller' ? $call->receiver : $call->caller;

        return view('mobile.video-call-room', [
            'call' => $call,
            'user' => $currentUser,
            'partner' => $partner,
            'role' => $role,
            'iceServers' => $this->buildWebRtcIceServers(),
        ]);
    }

    public function logVideoCall(Request $request): JsonResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $this->currentUser($request);
        if (! $currentUser) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'conversation_id' => 'required|exists:conversations,id',
            'duration_seconds' => 'nullable|integer',
            'status' => 'nullable|string',
        ]);

        $conversation = Conversation::where('id', $validated['conversation_id'])
            ->where(fn ($q) => $q->where('user_one_id', $currentUser->id)->orWhere('user_two_id', $currentUser->id))
            ->first();

        if (! $conversation) {
            return response()->json([
                'status' => 'error',
                'message' => 'Percakapan tidak ditemukan untuk akun ini.',
            ], 404);
        }

        $duration = min((int) ($validated['duration_seconds'] ?? 0), 1800);
        $minutes = floor($duration / 60);
        $seconds = $duration % 60;
        $timeFormatted = sprintf('%02d:%02d', $minutes, $seconds);

        $body = json_encode([
            'call_status' => $validated['status'] ?? 'completed',
            'duration_seconds' => $duration,
            'duration_formatted' => $timeFormatted,
            'started_by' => $currentUser->name,
        ], JSON_UNESCAPED_SLASHES);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $currentUser->id,
            'body' => $body,
            'type' => 'video_call',
        ]);

        $conversation->update(['last_message_at' => now()]);

        return response()->json([
            'status' => 'success',
            'message' => $message->load('sender'),
        ]);
    }

    public function profile(Request $request): View
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();

        if (! $currentUser) {
            $currentUser = User::where('role', 'user')->first() ?? User::first();
        }

        $streakCalendarDays = [];
        if ($currentUser) {
            $currentUser->syncDailyStreakStatus();
            $currentUser->refresh();
            $currentUser->load([
                'teachSkills.category',
                'learnSkills.category',
                'badges',
                'xpTransactions' => fn ($q) => $q->latest()->limit(8),
                'reviewsReceived.reviewer',
                'activityDays' => fn ($q) => $q->latest('activity_date')->limit(14),
            ]);

            $activeDates = $currentUser->activityDays
                ->pluck('activity_date')
                ->map(fn ($d) => Carbon::parse($d)->toDateString())
                ->flip()
                ->all();

            $todayWib = Carbon::now('Asia/Jakarta')->startOfDay();
            $dayMap = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
            for ($offset = 6; $offset >= 0; $offset--) {
                $d = $todayWib->copy()->subDays($offset);
                $dateKey = $d->toDateString();
                $streakCalendarDays[] = [
                    'date' => $dateKey,
                    'label' => $dayMap[$d->dayOfWeek] ?? $d->format('D'),
                    'day_num' => $d->format('d'),
                    'is_today' => $offset === 0,
                    'is_active' => isset($activeDates[$dateKey]),
                ];
            }
        }

        $allSkills = Skill::where('is_active', 1)->with('category')->orderBy('name')->get();
        $allBadges = Badge::all();

        return view('user.profile', [
            'user' => $currentUser,
            'allSkills' => $allSkills,
            'allBadges' => $allBadges,
            'streakCalendarDays' => $streakCalendarDays,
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
            $filename = 'avatar_'.$currentUser->id.'_'.time().'.'.$ext;
            $file->move($uploadDir, $filename);

            $oldPath = User::normalizeStoredAvatarValue((string) $currentUser->getRawOriginal('avatar'));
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
            $finalAvatar = User::normalizeStoredAvatarValue((string) $currentUser->getRawOriginal('avatar'));
        }
        $validated['avatar'] = $finalAvatar;

        $tempCheck = clone $currentUser;
        $tempCheck->setRawAttributes(array_merge($currentUser->getAttributes(), ['avatar' => $finalAvatar]));
        if (! $tempCheck->has_profile_photo) {
            return redirect()->route('user.profile')
                ->withErrors(['avatar_file' => 'Foto profil wajib ditambahkan! Unggah foto pribadi atau masukkan URL foto yang valid.'])
                ->with('error', 'Foto profil wajib ditambahkan! Silakan unggah foto profilmu terlebih dahulu.');
        }

        $currentUser->update($validated);

        return redirect()->route('user.profile')
            ->with('success', 'Profil & foto profil berhasil diperbarui!');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        /** @var User|null $currentUser */
        $currentUser = Auth::user();
        if (! $currentUser) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.min' => 'Password baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (! Hash::check($validated['current_password'], $currentUser->password)) {
            return redirect()->route('user.profile')
                ->withErrors(['current_password' => 'Password saat ini tidak sesuai.'])
                ->with('error', 'Password saat ini tidak sesuai.');
        }

        $currentUser->password = Hash::make($validated['new_password']);
        $currentUser->save();

        return redirect()->route('user.profile')
            ->with('success', 'Password akun berhasil diperbarui!');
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
            'level' => 'nullable|in:beginner,intermediate,advanced',
        ]);

        UserSkill::updateOrCreate([
            'user_id' => $currentUser->id,
            'skill_id' => $validated['skill_id'],
            'type' => $validated['type'],
        ], [
            'level' => $validated['level'] ?? 'beginner',
            'is_active' => 1,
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

    public function requestSwap(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User|null $user */
        $user = $this->currentUser($request);
        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Silakan login terlebih dahulu untuk mengajukan swap.'], 401);
            }

            return redirect()->route('login')->with('info', 'Silakan login terlebih dahulu.');
        }

        $validated = $request->validate([
            'partner_id' => 'required|integer|exists:users,id|different:'.$user->id,
            'requester_skill_id' => 'required|integer|exists:skills,id',
            'partner_skill_id' => 'required|integer|exists:skills,id',
            'message' => 'nullable|string|max:1000',
        ]);

        $pairLow = min($user->id, (int) $validated['partner_id']);
        $pairHigh = max($user->id, (int) $validated['partner_id']);

        $existing = SwapSession::where('pair_low_id', $pairLow)
            ->where('pair_high_id', $pairHigh)
            ->whereIn('status', ['pending', 'accepted', 'ongoing'])
            ->first();

        if ($existing) {
            $msg = 'Sudah ada sesi swap yang sedang aktif atau menunggu persetujuan antara kamu dan pengguna ini.';
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }

            return back()->withErrors(['swap' => $msg]);
        }

        $partner = User::findOrFail($validated['partner_id']);
        $partnerSkill = Skill::findOrFail($validated['partner_skill_id']);
        $requesterSkill = Skill::findOrFail($validated['requester_skill_id']);

        $swap = SwapSession::create([
            'requester_id' => $user->id,
            'partner_id' => $partner->id,
            'requester_skill_id' => $requesterSkill->id,
            'partner_skill_id' => $partnerSkill->id,
            'message' => $validated['message'] ?: 'Hai, saya ingin mengajak swap skill dengan kamu!',
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
        ]);

        Notification::create([
            'user_id' => $partner->id,
            'type' => 'swap_request',
            'title' => 'Ajakan Swap Skill Baru! 🤝',
            'body' => "{$user->name} ingin bertukar keahlian denganmu! Ingin belajar {$partnerSkill->name} dan menawarkan {$requesterSkill->name}.",
            'reference_type' => 'swap_session',
            'reference_id' => $swap->id,
            'action_url' => '/chat',
            'is_read' => 0,
        ]);

        $successMsg = "Permintaan swap berhasil dikirim ke {$partner->name}! Notifikasi telah dikirimkan ke mitra untuk persetujuan.";

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $successMsg,
                'data' => $swap->load(['requester', 'partner', 'requesterSkill', 'partnerSkill']),
            ], 201);
        }

        return back()->with('success', $successMsg);
    }

    public function acceptSwap(Request $request, int $id): JsonResponse|RedirectResponse
    {
        /** @var User|null $user */
        $user = $this->currentUser($request);
        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login');
        }

        $swap = SwapSession::with(['requester', 'partner', 'requesterSkill', 'partnerSkill'])->find($id);
        if (! $swap) {
            $errMsg = 'Permintaan swap tidak ditemukan atau sudah dihapus.';

            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $errMsg], 404)
                : back()->with('error', $errMsg);
        }

        if ($swap->partner_id !== $user->id) {
            $errMsg = 'Anda tidak memiliki akses untuk menyetujui permintaan swap ini.';

            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $errMsg], 403)
                : back()->with('error', $errMsg);
        }

        if ($swap->status === 'accepted') {
            Notification::where('user_id', $user->id)
                ->where('type', 'swap_request')
                ->where('reference_id', $swap->id)
                ->update(['is_read' => 1]);

            $msg = 'Permintaan swap sudah disetujui sebelumnya! Ruang chat sudah aktif.';

            return $request->expectsJson()
                ? response()->json([
                    'status' => 'success',
                    'already_processed' => true,
                    'message' => $msg,
                    'data' => $swap->fresh(['meetings.skill', 'conversation']),
                ])
                : back()->with('info', $msg);
        }

        if ($swap->status !== 'pending') {
            $errMsg = "Permintaan swap sudah diproses dengan status {$swap->status}.";

            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $errMsg], 409)
                : back()->with('info', $errMsg);
        }

        DB::transaction(function () use ($swap, $user): void {
            $lockedSwap = SwapSession::whereKey($swap->id)->lockForUpdate()->first();
            if (! $lockedSwap || $lockedSwap->status !== 'pending') {
                return;
            }

            $userOneId = min($lockedSwap->requester_id, $lockedSwap->partner_id);
            $userTwoId = max($lockedSwap->requester_id, $lockedSwap->partner_id);

            $conversation = Conversation::firstOrCreate(
                ['user_one_id' => $userOneId, 'user_two_id' => $userTwoId],
                ['last_message_at' => now()]
            );

            $lockedSwap->update([
                'status' => 'accepted',
                'accepted_at' => now(),
                'conversation_id' => $conversation->id,
            ]);

            SwapMeeting::firstOrCreate(
                ['swap_id' => $lockedSwap->id, 'meeting_no' => 1],
                [
                    'teacher_id' => $lockedSwap->requester_id,
                    'learner_id' => $lockedSwap->partner_id,
                    'skill_id' => $lockedSwap->requester_skill_id,
                    'status' => 'scheduled',
                    'scheduled_at' => now()->addDay()->setHour(14)->setMinute(0),
                    'proposed_by' => $lockedSwap->requester_id,
                ]
            );

            SwapMeeting::firstOrCreate(
                ['swap_id' => $lockedSwap->id, 'meeting_no' => 2],
                [
                    'teacher_id' => $lockedSwap->partner_id,
                    'learner_id' => $lockedSwap->requester_id,
                    'skill_id' => $lockedSwap->partner_skill_id,
                    'status' => 'scheduled',
                    'scheduled_at' => now()->addDays(2)->setHour(14)->setMinute(0),
                    'proposed_by' => $lockedSwap->partner_id,
                ]
            );

            Notification::where('user_id', $user->id)
                ->where('type', 'swap_request')
                ->where('reference_id', $lockedSwap->id)
                ->update(['is_read' => 1]);

            Notification::create([
                'user_id' => $lockedSwap->requester_id,
                'title' => 'Ajakan Swap Disetujui! 🎉',
                'body' => "{$user->name} telah menyetujui permintaan swap skill kamu! Ruang chat dan sesi belajar telah aktif.",
                'is_read' => 0,
            ]);
        });

        $msg = 'Permintaan swap berhasil disetujui! Sesi belajar dan ruang chat telah aktif.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $msg,
                'data' => $swap->fresh(['meetings.skill', 'conversation']),
            ]);
        }

        return back()->with('success', $msg);
    }

    public function rejectSwap(Request $request, int $id): JsonResponse|RedirectResponse
    {
        /** @var User|null $user */
        $user = $this->currentUser($request);
        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login');
        }

        $swap = SwapSession::find($id);
        if (! $swap) {
            $errMsg = 'Permintaan swap tidak ditemukan atau sudah dihapus.';

            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $errMsg], 404)
                : back()->with('error', $errMsg);
        }

        if ($swap->partner_id !== $user->id) {
            $errMsg = 'Anda tidak memiliki akses untuk menolak permintaan swap ini.';

            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $errMsg], 403)
                : back()->with('error', $errMsg);
        }

        if ($swap->status === 'rejected') {
            Notification::where('user_id', $user->id)
                ->where('type', 'swap_request')
                ->where('reference_id', $swap->id)
                ->update(['is_read' => 1]);

            $msg = 'Permintaan swap sudah ditolak sebelumnya.';

            return $request->expectsJson()
                ? response()->json(['status' => 'success', 'already_processed' => true, 'message' => $msg])
                : back()->with('info', $msg);
        }

        if ($swap->status !== 'pending') {
            $errMsg = "Permintaan swap sudah diproses dengan status {$swap->status}.";

            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $errMsg], 409)
                : back()->with('info', $errMsg);
        }

        DB::transaction(function () use ($swap, $user): void {
            $lockedSwap = SwapSession::whereKey($swap->id)->lockForUpdate()->first();
            if (! $lockedSwap || $lockedSwap->status !== 'pending') {
                return;
            }

            $lockedSwap->update(['status' => 'rejected']);

            Notification::where('user_id', $user->id)
                ->where('type', 'swap_request')
                ->where('reference_id', $lockedSwap->id)
                ->update(['is_read' => 1]);

            Notification::create([
                'user_id' => $lockedSwap->requester_id,
                'title' => 'Permintaan Swap Ditolak',
                'body' => "{$user->name} belum dapat menerima ajakan swap skill saat ini.",
                'is_read' => 0,
            ]);
        });

        $msg = 'Permintaan swap telah ditolak.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $msg,
            ]);
        }

        return back()->with('info', $msg);
    }

    public function markAllNotificationsRead(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User|null $user */
        $user = $this->currentUser($request);
        if ($user) {
            Notification::where('user_id', $user->id)
                ->where('is_read', 0)
                ->update(['is_read' => 1]);
        }

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success']);
        }

        return back();
    }

    public function markNotificationRead(Request $request, int $id): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->currentUser($request);
        if ($user) {
            Notification::where('user_id', $user->id)
                ->where('id', $id)
                ->update(['is_read' => 1]);
        }

        return response()->json(['status' => 'success']);
    }

    public function pollNotifications(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->currentUser($request);
        if (! $user) {
            return response()->json(['status' => 'error', 'unread_count' => 0], 401);
        }

        $pendingSwaps = SwapSession::where('partner_id', $user->id)
            ->where('status', 'pending')
            ->with(['requester', 'partnerSkill', 'requesterSkill'])
            ->latest('id')
            ->get();

        $pendingChallenges = BattleChallenge::where('opponent_id', $user->id)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->with(['challenger', 'skill'])
            ->latest('id')
            ->get();

        $notifs = Notification::where('user_id', $user->id)
            ->latest('id')
            ->limit(15)
            ->get();

        $unreadCount = $pendingSwaps->count()
            + $pendingChallenges->count()
            + Notification::where('user_id', $user->id)->where('is_read', 0)->count();

        return response()->json([
            'status' => 'success',
            'unread_count' => $unreadCount,
            'pending_swaps' => $pendingSwaps,
            'pending_challenges' => $pendingChallenges,
            'notifications' => $notifs,
        ]);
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
