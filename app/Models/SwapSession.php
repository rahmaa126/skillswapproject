<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SwapSession extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'active_flag', 'created_at', 'updated_at'];

    protected $casts = [
        'accepted_at' => 'datetime',
        'expires_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if ($model->requester_id && $model->partner_id) {
                $model->pair_low_id = min((int) $model->requester_id, (int) $model->partner_id);
                $model->pair_high_id = max((int) $model->requester_id, (int) $model->partner_id);
            }
        });
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'partner_id');
    }

    public function requesterSkill(): BelongsTo
    {
        return $this->belongsTo(Skill::class, 'requester_skill_id');
    }

    public function partnerSkill(): BelongsTo
    {
        return $this->belongsTo(Skill::class, 'partner_skill_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(SwapMeeting::class, 'swap_id')->orderBy('meeting_no');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'session_id');
    }
}
