<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BattleRound extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'round_no' => 'integer',
        'time_limit_seconds' => 'integer',
        'started_at' => 'datetime',
        'question_started_at' => 'datetime',
        'question_ended_at' => 'datetime',
    ];

    public function battle(): BelongsTo
    {
        return $this->belongsTo(Battle::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(BattleQuestion::class);
    }
}
