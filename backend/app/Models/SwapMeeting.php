<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SwapMeeting extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'meeting_no' => 'integer',
        'scheduled_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'reminder_sent_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'valid_duration_seconds' => 'integer',
        'xp_awarded' => 'integer',
    ];

    public function swap(): BelongsTo
    {
        return $this->belongsTo(SwapSession::class, 'swap_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'learner_id');
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function noShowUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'no_show_user_id');
    }

    public function videoCalls(): HasMany
    {
        return $this->hasMany(VideoCall::class, 'meeting_id');
    }
}
