<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\WebAuthController;
use App\Models\Battle;
use App\Models\Conversation;
use App\Models\Notification;
use App\Models\Review;
use App\Models\Skill;
use App\Models\SwapMeeting;
use App\Models\SwapSession;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SwapController extends Controller
{
    /**
     * Get complete dashboard summary for authenticated mobile user (parity with Web dashboard).
     */
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->syncDailyStreakStatus();
        $user->refresh();

        $user->load([
            'teachSkills.category',
            'learnSkills.category',
            'badges',
            'activityDays' => fn ($q) => $q->latest('activity_date')->limit(7),
        ]);

        $allSwaps = SwapSession::where(function ($q) use ($user) {
            $q->where('requester_id', $user->id)
                ->orWhere('partner_id', $user->id);
        })
            ->with(['requester', 'partner', 'requesterSkill', 'partnerSkill', 'meetings.skill', 'conversation'])
            ->orderBy('created_at', 'desc')
            ->get();

        $activeSwaps = $allSwaps->whereIn('status', ['accepted', 'ongoing'])->values();
        $pendingSwaps = $allSwaps->where('status', 'pending')->values();
        $incomingPendingSwaps = $pendingSwaps->where('partner_id', $user->id)->values();
        $completedSwapsCount = $allSwaps->where('status', 'completed')->count();

        $recentBattles = Battle::where(function ($q) use ($user) {
            $q->where('player1_id', $user->id)
                ->orWhere('player2_id', $user->id);
        })
            ->with(['player1', 'player2', 'skill', 'winner'])
            ->latest()
            ->limit(5)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'user' => $user,
                'active_swaps' => $activeSwaps,
                'pending_swaps' => $pendingSwaps,
                'incoming_pending_swaps' => $incomingPendingSwaps,
                'completed_swaps_count' => $completedSwapsCount,
                'recent_battles' => $recentBattles,
            ],
        ]);
    }

    public function matches(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->syncDailyStreakStatus();
        $user->refresh();

        // Cari rekomendasi partner yang mengajarkan apa yang ingin dipelajari user
        // dan ingin mempelajari apa yang diajarkan user
        $learnSkillIds = $user->learnSkills()->pluck('skills.id')->toArray();
        $teachSkillIds = $user->teachSkills()->pluck('skills.id')->toArray();

        $potentialPartners = User::where('id', '!=', $user->id)
            ->where('is_active', 1)
            ->where('role', 'user')
            ->with(['teachSkills', 'learnSkills'])
            ->get()
            ->map(function ($partner) use ($learnSkillIds, $teachSkillIds) {
                $partnerTeaches = $partner->teachSkills->pluck('id')->toArray();
                $partnerLearns = $partner->learnSkills->pluck('id')->toArray();

                $matchingTeach = array_intersect($learnSkillIds, $partnerTeaches);
                $matchingLearn = array_intersect($teachSkillIds, $partnerLearns);

                $matchScore = 60.0;
                if (! empty($matchingTeach)) {
                    $matchScore += 20.0;
                }
                if (! empty($matchingLearn)) {
                    $matchScore += 20.0;
                }

                return [
                    'partner' => $partner,
                    'matching_teach_skills' => $partner->teachSkills->whereIn('id', $matchingTeach)->values(),
                    'matching_learn_skills' => $partner->learnSkills->whereIn('id', $matchingLearn)->values(),
                    'match_score' => min(99.0, $matchScore + ($partner->rating * 2)),
                ];
            })
            ->sortByDesc('match_score')
            ->values();

        return response()->json([
            'status' => 'success',
            'data' => $potentialPartners,
        ]);
    }

    /**
     * Discover all registered users for exploration & matchmaking parity with Web.
     */
    public function discover(Request $request): JsonResponse
    {
        $currentUser = $request->user();

        $currentLearnIds = $currentUser ? $currentUser->learnSkills->pluck('id')->toArray() : [];
        $currentTeachIds = $currentUser ? $currentUser->teachSkills->pluck('id')->toArray() : [];

        $query = User::where('is_active', 1)
            ->where('role', 'user')
            ->when($currentUser, fn ($q) => $q->where('id', '!=', $currentUser->id))
            ->with(['teachSkills.category', 'learnSkills.category']);

        // Filter search keyword
        if ($request->filled('search')) {
            $s = trim($request->query('search'));
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('username', 'like', "%{$s}%")
                    ->orWhere('location', 'like', "%{$s}%")
                    ->orWhere('bio', 'like', "%{$s}%")
                    ->orWhereHas('teachSkills', fn ($sq) => $sq->where('name', 'like', "%{$s}%"))
                    ->orWhereHas('learnSkills', fn ($sq) => $sq->where('name', 'like', "%{$s}%"));
            });
        }

        // Filter by specific skill
        if ($request->filled('skill_id')) {
            $skillId = (int) $request->query('skill_id');
            $query->whereHas('teachSkills', fn ($q) => $q->where('skills.id', $skillId));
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

        $users = $query->orderBy('id', 'asc')
            ->get()
            ->map(function ($u) use ($currentLearnIds, $currentTeachIds, $currentUser, $userLoc, $swapsByPartner) {
                $teachIds = $u->teachSkills->pluck('id')->toArray();
                $learnIds = $u->learnSkills->pluck('id')->toArray();

                $matchScore = 60;
                if ($currentUser) {
                    $matchingTeach = array_intersect($currentLearnIds, $teachIds);
                    $matchingLearn = array_intersect($currentTeachIds, $learnIds);

                    if (! empty($matchingTeach)) {
                        $matchScore += 20;
                    }
                    if (! empty($matchingLearn)) {
                        $matchScore += 20;
                    }
                }

                $u->match_percentage = min(99, $matchScore + (int) round(($u->rating ?: 5.0) * 2));

                $dist = WebAuthController::calculateDistance($userLoc, $u->location);
                $u->distance_km = $dist;
                $u->distance_text = $dist === 0.0 ? 'Satu Kota (Terdekat)' : ($dist < 1000 ? '~'.round($dist).' km' : ($u->location ?: 'Komunitas Global'));
                $u->is_nearby = $dist <= 50;

                $u->swap_info = $swapsByPartner[$u->id] ?? null;

                return $u;
            })
            ->sortBy('distance_km')
            ->values();

        return response()->json([
            'status' => 'success',
            'total' => $users->count(),
            'data' => $users,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $swaps = SwapSession::where(function ($q) use ($userId) {
            $q->where('requester_id', $userId)
                ->orWhere('partner_id', $userId);
        })
            ->with(['requester', 'partner', 'requesterSkill', 'partnerSkill', 'meetings.skill', 'conversation'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $swaps,
        ]);
    }

    public function requestSwap(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->syncDailyStreakStatus();
        $user->refresh();

        $validated = $request->validate([
            'partner_id' => 'required|exists:users,id|different:'.$user->id,
            'requester_skill_id' => 'required|exists:skills,id',
            'partner_skill_id' => 'required|exists:skills,id',
            'message' => 'nullable|string',
        ]);

        $pairLow = min($user->id, $validated['partner_id']);
        $pairHigh = max($user->id, $validated['partner_id']);

        // Check active swap constraint
        $existing = SwapSession::where('pair_low_id', $pairLow)
            ->where('pair_high_id', $pairHigh)
            ->whereIn('status', ['pending', 'accepted', 'ongoing'])
            ->first();

        if ($existing) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sudah ada sesi swap yang sedang aktif antara kamu dan pengguna ini.',
            ], 422);
        }

        $swap = SwapSession::create([
            'pair_low_id' => $pairLow,
            'pair_high_id' => $pairHigh,
            'requester_id' => $user->id,
            'partner_id' => $validated['partner_id'],
            'requester_skill_id' => $validated['requester_skill_id'],
            'partner_skill_id' => $validated['partner_skill_id'],
            'message' => $validated['message'] ?? 'Hai, saya ingin mengajak swap skill dengan kamu!',
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
        ]);

        // Buat notifikasi untuk partner yang dituju
        $partner = User::find($validated['partner_id']);
        $partnerSkill = Skill::find($validated['partner_skill_id']);
        $requesterSkill = Skill::find($validated['requester_skill_id']);

        if ($partner && $partnerSkill && $requesterSkill) {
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
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Permintaan tukar skill berhasil dikirim',
            'data' => $swap->load(['requester', 'partner', 'requesterSkill', 'partnerSkill']),
        ], 201);
    }

    public function acceptSwap(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $user->syncDailyStreakStatus();
        $user->refresh();

        $swap = SwapSession::find($id);
        if (! $swap) {
            return response()->json([
                'status' => 'error',
                'message' => 'Permintaan swap tidak ditemukan atau sudah dihapus.',
            ], 404);
        }

        if ($swap->partner_id !== $user->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak memiliki akses untuk menyetujui permintaan swap ini.',
            ], 403);
        }

        if ($swap->status === 'accepted') {
            Notification::where('user_id', $user->id)
                ->where('type', 'swap_request')
                ->where('reference_id', $swap->id)
                ->update(['is_read' => 1]);

            return response()->json([
                'status' => 'success',
                'already_processed' => true,
                'message' => 'Permintaan swap sudah disetujui sebelumnya! Ruang chat sudah aktif.',
                'data' => $swap->fresh(['meetings.skill', 'conversation', 'requester']),
            ]);
        }

        if ($swap->status !== 'pending') {
            return response()->json([
                'status' => 'error',
                'message' => "Permintaan swap sudah diproses dengan status {$swap->status}.",
            ], 409);
        }

        DB::transaction(function () use ($swap, $user): void {
            $lockedSwap = SwapSession::whereKey($swap->id)->lockForUpdate()->first();
            if (! $lockedSwap || $lockedSwap->status !== 'pending') {
                return;
            }

            // Buat percakapan jika belum ada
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

            // Buat 2 sesi inti (Sesi 1: requester mengajar partner, Sesi 2: partner mengajar requester)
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

            // Buat notifikasi persetujuan untuk Requester
            Notification::create([
                'user_id' => $lockedSwap->requester_id,
                'title' => 'Ajakan Swap Disetujui! 🎉',
                'body' => "{$user->name} telah menyetujui permintaan swap skill kamu! Ruang chat dan sesi belajar telah aktif.",
                'is_read' => 0,
            ]);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Permintaan swap diterima! Sesi pertemuan telah dibuat.',
            'data' => $swap->fresh(['meetings.skill', 'conversation', 'requester']),
        ]);
    }

    public function rejectSwap(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $user->syncDailyStreakStatus();
        $user->refresh();

        $swap = SwapSession::find($id);
        if (! $swap) {
            return response()->json([
                'status' => 'error',
                'message' => 'Permintaan swap tidak ditemukan atau sudah dihapus.',
            ], 404);
        }

        if ($swap->partner_id !== $user->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak memiliki akses untuk menolak permintaan swap ini.',
            ], 403);
        }

        if ($swap->status === 'rejected') {
            Notification::where('user_id', $user->id)
                ->where('type', 'swap_request')
                ->where('reference_id', $swap->id)
                ->update(['is_read' => 1]);

            return response()->json([
                'status' => 'success',
                'already_processed' => true,
                'message' => 'Permintaan swap sudah ditolak sebelumnya.',
            ]);
        }

        if ($swap->status !== 'pending') {
            return response()->json([
                'status' => 'error',
                'message' => "Permintaan swap sudah diproses dengan status {$swap->status}.",
            ], 409);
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

            // Buat notifikasi penolakan untuk Requester
            Notification::create([
                'user_id' => $lockedSwap->requester_id,
                'title' => 'Permintaan Swap Ditolak',
                'body' => "{$user->name} belum dapat menerima ajakan swap skill saat ini.",
                'is_read' => 0,
            ]);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Permintaan swap ditolak',
        ]);
    }

    public function finishMeeting(Request $request, int $meetingId): JsonResponse
    {
        $user = $request->user();
        $user->syncDailyStreakStatus();
        $user->refresh();
        $meeting = SwapMeeting::with('swap')->findOrFail($meetingId);

        if ($meeting->teacher_id !== $user->id && $meeting->learner_id !== $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Tidak memiliki izin.'], 403);
        }

        $validated = $request->validate([
            'duration_seconds' => 'required|integer|min:600|max:1800', // Sesuai schema: 10-30 menit (600-1800s)
        ]);

        $duration = $validated['duration_seconds'];
        $xpAward = 40; // Default XP per user untuk sesi inti sah

        DB::transaction(function () use ($meeting, $duration, $xpAward) {
            $meeting->update([
                'status' => 'completed',
                'valid_duration_seconds' => $duration,
                'xp_awarded' => $xpAward,
                'completed_at' => now(),
            ]);

            // Award XP to teacher & learner
            $meeting->teacher->addXp($xpAward, 'meeting_completed', 'meeting', $meeting->id);
            $meeting->learner->addXp($xpAward, 'meeting_completed', 'meeting', $meeting->id);

            // Record swap activity & update streak for both users (Asia/Jakarta)
            $meeting->teacher->recordSwapActivity();
            $meeting->learner->recordSwapActivity();

            // Cek apakah kedua sesi inti (meeting 1 & 2) sudah selesai
            $completedMeetingsCount = SwapMeeting::where('swap_id', $meeting->swap_id)
                ->where('status', 'completed')
                ->count();

            if ($completedMeetingsCount >= 2) {
                $meeting->swap->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);

                $meeting->teacher->increment('total_swaps');
                $meeting->learner->increment('total_swaps');
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => "Sesi video call selesai ({$duration} detik). Masing-masing pengguna mendapatkan {$xpAward} XP dan streak aktif!",
            'data' => $meeting->fresh(),
        ]);
    }

    public function storeReview(Request $request, int $swapId): JsonResponse
    {
        $user = $request->user();
        $user->syncDailyStreakStatus();
        $user->refresh();
        $swap = SwapSession::find($swapId);
        if (! $swap) {
            return response()->json(['status' => 'error', 'message' => 'Sesi swap tidak ditemukan.'], 404);
        }

        if ($swap->requester_id !== $user->id && $swap->partner_id !== $user->id) {
            return response()->json(['status' => 'error', 'message' => 'Bukan partisipan swap ini.'], 403);
        }

        $revieweeId = ($swap->requester_id === $user->id) ? $swap->partner_id : $swap->requester_id;

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string',
        ]);

        $review = Review::updateOrCreate(
            ['session_id' => $swap->id, 'reviewer_id' => $user->id],
            [
                'reviewee_id' => $revieweeId,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]
        );

        // Update target user's average rating
        $avg = Review::where('reviewee_id', $revieweeId)->avg('rating');
        User::where('id', $revieweeId)->update(['rating' => round($avg, 2)]);

        return response()->json([
            'status' => 'success',
            'message' => 'Review berhasil dikirim!',
            'data' => $review,
        ]);
    }
}
