<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function isImage(): bool
    {
        return $this->type === 'image';
    }

    public function isDocument(): bool
    {
        return $this->type === 'document' || $this->type === 'file';
    }

    public function isAudio(): bool
    {
        return $this->type === 'audio' || $this->type === 'voice';
    }

    public function isVideoCall(): bool
    {
        return $this->type === 'video_call';
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getAttachmentAttribute(): ?array
    {
        if (in_array($this->type, ['image', 'document', 'file', 'audio', 'voice', 'video_call'], true)) {
            $decoded = json_decode((string) $this->body, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}
