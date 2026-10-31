<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BattleQuestion extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $guarded = ['id', 'question_hash', 'created_at'];

    protected $casts = [
        'options' => 'array',
        'correct_option' => 'integer',
        'points' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(BattleRound::class, 'question_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(BattleAnswer::class, 'question_id');
    }
}
