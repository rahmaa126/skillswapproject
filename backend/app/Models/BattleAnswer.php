<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BattleAnswer extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'round_no' => 'integer',
        'chosen_option' => 'integer',
        'is_correct' => 'boolean',
        'is_timeout' => 'boolean',
        'points_earned' => 'integer',
        'time_taken_ms' => 'integer',
        'response_time_ms' => 'integer',
        'answered_at' => 'datetime',
    ];

    public function battle(): BelongsTo
    {
        return $this->belongsTo(Battle::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(BattleQuestion::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
