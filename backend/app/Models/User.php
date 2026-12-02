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

    protected $guarded = ['id', 'xp_tier', 'created_at', 'updated_at'];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = [
        'is_online_status',
        'last_seen_formatted',
    ];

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
            ->withPivot(['id', 'type', 'level', 'is_verified', 'created_at']);
    }

    public function teachSkills(): BelongsToMany
    {
        return $this->skills()->wherePivot('type', 'teach');
    }

    public function learnSkills(): BelongsToMany
    {
        return $this->skills()->wherePivot('type', 'learn');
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
     * Record swap activity for streaks based on Asia/Jakarta timezone.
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
            $diffDays = $lastDate->diffInDays($currentDate);

            if ($diffDays === 0) {
                // Same day, streak already counted
            } elseif ($diffDays <= 3) {
                // Streak continued
                $this->streak_count++;
            } else {
                // 3 full consecutive empty days (diff >= 4), reset to 1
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
     * Award XP and create an audit transaction.
     */
    public function addXp(int $amount, string $reason, ?string $refType = null, ?int $refId = null): void
    {
        if ($amount <= 0) {
            return;
        }

        // Avoid duplicate transaction for one-time events (badges, specific battle match IDs, etc.)
        if ($refType && $refId && ! in_array($refType, ['practice', 'skill_practice'])) {
            $exists = XpTransaction::where('user_id', $this->id)
                ->where('reason', $reason)
                ->where('ref_type', $refType)
                ->where('ref_id', $refId)
                ->exists();
            if ($exists) {
                return;
            }
        }

        XpTransaction::create([
            'user_id' => $this->id,
            'amount' => $amount,
            'reason' => $reason,
            'ref_type' => $refType,
            'ref_id' => $refId,
        ]);

        $this->increment('xp', $amount);
        $this->refresh();

        // Level formula: level = floor(xp / 300) + 1 (300 XP per level sesuai UI & gamifikasi)
        $newLevel = (int) floor($this->xp / 300) + 1;
        if ($newLevel !== $this->level) {
            $this->update(['level' => $newLevel]);
        }
    }
}
