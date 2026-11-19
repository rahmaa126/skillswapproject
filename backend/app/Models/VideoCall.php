<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VideoCall extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $guarded = ['id', 'created_at'];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'duration_seconds' => 'integer',
    ];

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(SwapMeeting::class, 'meeting_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(VideoCallParticipant::class, 'call_id');
    }
}
