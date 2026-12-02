<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Battle extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'tier' => 'integer',
        'is_bot_match' => 'boolean',
        'is_draw' => 'boolean',
        'current_round_no' => 'integer',
        'total_rounds' => 'integer',
        'player1_score' => 'integer',
        'player2_score' => 'integer',
        'player1_correct' => 'integer',
        'player2_correct' => 'integer',
        'player1_total_time_ms' => 'integer',
        'player2_total_time_ms' => 'integer',
        'xp_pool' => 'integer',
        'player1_xp_gain' => 'integer',
        'player2_xp_gain' => 'integer',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function player1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'player1_id');
    }

    public function player2(): BelongsTo
    {
        return $this->belongsTo(User::class, 'player2_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(BattleRound::class)->orderBy('round_no');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(BattleAnswer::class);
    }
}
