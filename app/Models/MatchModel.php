<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchModel extends Model
{
    use HasFactory;

    protected $table = 'matches';

    public const UPDATED_AT = null;

    protected $guarded = ['id', 'created_at'];

    protected $casts = [
        'match_score' => 'decimal:2',
        'score_breakdown' => 'array',
    ];

    public function userA(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_a_id');
    }

    public function userB(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_b_id');
    }

    public function skillA(): BelongsTo
    {
        return $this->belongsTo(Skill::class, 'skill_a_id');
    }

    public function skillB(): BelongsTo
    {
        return $this->belongsTo(Skill::class, 'skill_b_id');
    }
}
