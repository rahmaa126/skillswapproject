<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public ?array $lastLevelUpEvent = null;

    protected $guarded = ['id', 'xp_tier', 'created_at', 'updated_at'];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = [
        'is_online_status',
        'last_seen_formatted',
        'has_profile_photo',
        'is_streak_active_today',
        'streak_status',
    ];

    /**
     * Resolve local or ephemeral tunnel avatar URLs dynamically to the active host.
     */
    public function getAvatarAttribute(?string $value): ?string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return $value;
        }

        if (str_starts_with($raw, '/uploads/') || str_starts_with($raw, 'uploads/')) {
            return url('/'.ltrim($raw, '/'));
        }

        if (preg_match('#^https?://(?:localhost|127\.0\.0\.1|192\.168\.\d+\.\d+|10\.\d+\.\d+\.\d+|[a-z0-9-]+\.trycloudflare\.com)(?::\d+)?(/uploads/.+)$#i', $raw, $matches)) {
            return url($matches[1]);
        }

        return $raw;
    }

    /**
     * Normalize any uploaded avatar URL back into a portable relative /uploads/... path when possible.
     */
    public static function normalizeStoredAvatarValue(?string $value): string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return '';
        }

        if (str_starts_with($raw, '/uploads/') || str_starts_with($raw, 'uploads/')) {
            return '/'.ltrim($raw, '/');
        }

        if (preg_match('#^https?://(?:localhost|127\.0\.0\.1|192\.168\.\d+\.\d+|10\.\d+\.\d+\.\d+|[a-z0-9-]+\.trycloudflare\.com)(?::\d+)?(/uploads/.+)$#i', $raw, $matches)) {
            return $matches[1];
        }

        return $raw;
    }

    /**
     * Determine whether the user has uploaded or set a custom profile photo (not empty or stock placeholder).
     */
    public function getHasProfilePhotoAttribute(): bool
    {
        $avatar = trim((string) ($this->getRawOriginal('avatar') ?? $this->avatar ?? ''));
        if ($avatar === '') {
            return false;
        }

        $stockDefaults = [
            'photo-1535713875002-d1d0cf377fde',
            'photo-1534528741775-53994a69daeb',
            'default-avatar',
            'ui-avatars.com',
        ];

        foreach ($stockDefaults as $needle) {
            if (str_contains($avatar, $needle)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if the user's daily streak is currently lit today (Asia/Jakarta).
     */
    public function getIsStreakActiveTodayAttribute(): bool
    {
        if (! $this->last_activity_date || (int) ($this->streak_count ?? 0) <= 0) {
            return false;
        }

        $todayWib = Carbon::now('Asia/Jakarta')->startOfDay();
        $lastDate = Carbon::parse($this->last_activity_date)->startOfDay();

        return (int) $lastDate->diffInDays($todayWib, false) === 0;
    }

    /**
     * Daily streak state: 'lit' (active today), 'at_risk' (did yesterday, waiting today), or 'lost' (missed H+1).
     */
    public function getStreakStatusAttribute(): string
    {
        if (! $this->last_activity_date || (int) ($this->streak_count ?? 0) <= 0) {
            return 'lost';
        }

        $todayWib = Carbon::now('Asia/Jakarta')->startOfDay();
        $lastDate = Carbon::parse($this->last_activity_date)->startOfDay();
        $diffDays = (int) $lastDate->diffInDays($todayWib, false);

        if ($diffDays === 0) {
            return 'lit';
        }

        if ($diffDays === 1) {
            return 'at_risk';
        }

        return 'lost';
    }

    /**
     * Determine if user is actively online in realtime (within last 45 seconds).
     */
    public function getIsOnlineStatusAttribute(): bool
    {
        if (! $this->last_seen_at) {
            return false;
        }

        return (bool) ($this->is_online && $this->last_seen_at->gte(now()->subSeconds(45)));
    }

    /**
     * Human-friendly formatted last seen time.
     */
    public function getLastSeenFormattedAttribute(): string
    {
        if (! $this->last_seen_at) {
            return 'Terakhir terlihat beberapa saat lalu';
        }

        $seen = $this->last_seen_at->copy()->setTimezone('Asia/Jakarta');
        $timeStr = $seen->format('H.i');

        if ($seen->isToday()) {
            return "Terakhir terlihat pada jam {$timeStr}";
        } elseif ($seen->isYesterday()) {
            return "Terakhir terlihat kemarin pada jam {$timeStr}";
        } else {
            $dateStr = $seen->format('d/m/Y');

            return "Terakhir terlihat {$dateStr} pada jam {$timeStr}";
        }
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'last_activity_date' => 'date',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_online' => 'boolean',
            'rating' => 'decimal:2',
            'xp' => 'integer',
            'level' => 'integer',
            'xp_tier' => 'integer',
            'streak_count' => 'integer',
            'longest_streak' => 'integer',
            'total_swaps' => 'integer',
        ];
    }

    public function userSkills(): HasMany
    {
        return $this->hasMany(UserSkill::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'user_skills')
            ->withPivot(['id', 'type', 'level', 'is_active', 'is_verified', 'created_at']);
    }

    public function activeSkills(): BelongsToMany
    {
        return $this->skills()->wherePivot('is_active', 1);
    }

    public function teachSkills(): BelongsToMany
    {
        return $this->skills()->wherePivot('type', 'teach')->wherePivot('is_active', 1);
    }

    public function learnSkills(): BelongsToMany
    {
        return $this->skills()->wherePivot('type', 'learn')->wherePivot('is_active', 1);
    }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'user_badges')
            ->withPivot('earned_at')
            ->withTimestamps();
    }

    public function xpTransactions(): HasMany
    {
        return $this->hasMany(XpTransaction::class);
    }

    public function activityDays(): HasMany
    {
        return $this->hasMany(UserActivityDay::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function reviewsReceived(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewee_id');
    }

    public function reviewsGiven(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function canBattle(): bool
    {
        return ($this->xp_tier ?? 0) >= 50;
    }

    /**
     * Reset streak_count to 0 at H+1 if user skipped yesterday without practice or swap (Asia/Jakarta).
     */
    public function syncDailyStreakStatus(): void
    {
        if ((int) ($this->streak_count ?? 0) <= 0) {
            return;
        }

        if (! $this->last_activity_date) {
            $this->update(['streak_count' => 0]);

            return;
        }

        $todayWib = Carbon::now('Asia/Jakarta')->startOfDay();
        $lastDate = Carbon::parse($this->last_activity_date)->startOfDay();
        $diffDays = (int) $lastDate->diffInDays($todayWib, false);

        // If user missed an entire calendar day (yesterday -> diffDays >= 2), streak is lost on H+1!
        if ($diffDays >= 2) {
            $this->update(['streak_count' => 0]);
        }
    }

    /**
     * Record daily learning/swap activity and ignite/increment streak (resets on H+1 miss).
     */
    public function recordSwapActivity(): void
    {
        $todayWib = Carbon::now('Asia/Jakarta')->toDateString();

        UserActivityDay::firstOrCreate([
            'user_id' => $this->id,
            'activity_date' => $todayWib,
        ]);

        if (! $this->last_activity_date) {
            $this->streak_count = 1;
        } else {
            $lastDate = Carbon::parse($this->last_activity_date)->startOfDay();
            $currentDate = Carbon::parse($todayWib)->startOfDay();
            $diffDays = (int) $lastDate->diffInDays($currentDate, false);

            if ($diffDays === 0) {
                $this->streak_count = max(1, (int) $this->streak_count);
            } elseif ($diffDays === 1) {
                $this->streak_count = max(0, (int) $this->streak_count) + 1;
            } else {
                // Missed H+1 -> previous streak was lost; today starts fresh at 1
                $this->streak_count = 1;
            }
        }

        if ($this->streak_count > $this->longest_streak) {
            $this->longest_streak = $this->streak_count;
        }

        $this->last_activity_date = $todayWib;
        $this->save();

        // Check for streak badges
        if ($this->streak_count >= 7) {
            $badge7 = Badge::where('criteria_key', 'streak_7')->first();
            if ($badge7 && ! $this->badges()->where('badge_id', $badge7->id)->exists()) {
                $this->badges()->attach($badge7->id, ['earned_at' => now()]);
            }
        }
        if ($this->streak_count >= 30) {
            $badge30 = Badge::where('criteria_key', 'streak_30')->first();
            if ($badge30 && ! $this->badges()->where('badge_id', $badge30->id)->exists()) {
                $this->badges()->attach($badge30->id, ['earned_at' => now()]);
            }
        }
    }

    /**
     * Award XP, create an audit transaction, and reward +50 XP bonus + notification on every level-up.
     */
    public function addXp(int $amount, string $reason, ?string $refType = null, ?int $refId = null): void
    {
        if ($amount <= 0) {
            return;
        }

        // Avoid duplicate transaction for one-time events (badges, specific battle match IDs, etc.)
        if ($refType && $refId && ! in_array($refType, ['practice', 'skill_practice'], true)) {
            $exists = XpTransaction::where('user_id', $this->id)
                ->where('reason', $reason)
                ->where('ref_type', $refType)
                ->where('ref_id', $refId)
                ->exists();
            if ($exists) {
                return;
            }
        }

        $oldLevel = max(1, (int) ($this->level ?: ((int) floor(((int) $this->xp) / 300) + 1)));

        XpTransaction::create([
            'user_id' => $this->id,
            'amount' => $amount,
            'reason' => $reason,
            'ref_type' => $refType,
            'ref_id' => $refId,
        ]);

        $this->increment('xp', $amount);
        $this->refresh();

        // Level formula: level = floor(xp / 300) + 1 (300 XP per level across Web & Mobile)
        $newLevel = (int) floor(((int) $this->xp) / 300) + 1;

        if ($newLevel > $oldLevel) {
            $levelsGained = $newLevel - $oldLevel;
            $bonusXp = 50 * $levelsGained;

            XpTransaction::create([
                'user_id' => $this->id,
                'amount' => $bonusXp,
                'reason' => "Bonus Naik Level {$newLevel}",
                'ref_type' => 'level_up',
                'ref_id' => $newLevel,
            ]);

            $this->increment('xp', $bonusXp);
            $this->refresh();

            $finalLevel = (int) floor(((int) $this->xp) / 300) + 1;
            $this->update(['level' => $finalLevel]);

            $notif = Notification::create([
                'user_id' => $this->id,
                'type' => 'level_up',
                'title' => "Naik ke Level {$finalLevel}! 🎉",
                'body' => "Selamat! Kamu naik dari Level {$oldLevel} ke Level {$finalLevel} dan mendapatkan bonus +{$bonusXp} XP!",
                'reference_type' => 'level_up',
                'reference_id' => $finalLevel,
                'action_url' => route('user.profile', [], false),
                'is_read' => 0,
            ]);

            $eventData = [
                'notification_id' => $notif->id,
                'old_level' => $oldLevel,
                'new_level' => $finalLevel,
                'bonus_xp' => $bonusXp,
                'new_xp' => (int) $this->xp,
            ];
            $this->lastLevelUpEvent = $eventData;

            try {
                if (app()->bound('session.store') && request()->hasSession()) {
                    session()->flash('level_up_event', $eventData);
                }
            } catch (\Throwable $e) {
            }
        } elseif ($newLevel !== (int) $this->level) {
            $this->update(['level' => $newLevel]);
        }
    }
}
