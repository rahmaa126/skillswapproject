<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Message extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    protected $appends = [
        'attachment',
        'display_body',
        'snippet',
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

    public function isSwapBot(): bool
    {
        return $this->type === 'swapbot' || (is_string($this->body) && (str_contains($this->body, '"action_triggered"') || str_contains($this->body, '"phase":')));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getAttachmentAttribute(): ?array
    {
        if (in_array($this->type, ['image', 'document', 'file', 'audio', 'voice', 'video_call', 'swapbot'], true) || $this->isSwapBot()) {
            $decoded = json_decode((string) $this->body, true);
            if (is_array($decoded)) {
                if (! empty($decoded['url']) && is_string($decoded['url'])) {
                    $normalized = User::normalizeStoredAvatarValue($decoded['url']);
                    if (str_starts_with($normalized, '/uploads/')) {
                        $decoded['url'] = url($normalized);
                    }
                }

                return $decoded;
            }
        }

        return null;
    }

    public function getDisplayBodyAttribute(): string
    {
        if ($this->isSwapBot()) {
            $att = $this->attachment;
            if (is_array($att)) {
                $candidate = $att['message'] ?? $att['chat_message'] ?? null;
                if (! empty($candidate)) {
                    return (string) $candidate;
                }
                if (! empty($att['action_triggered'])) {
                    if ($att['action_triggered'] === 'AI_BATTLE_CHALLENGE') {
                        return '⚔️ Tantangan Duel 1v1 disiapkan oleh AI';
                    }
                    if ($att['action_triggered'] === 'SESSION_COMPLETION' || $att['action_triggered'] === 'AI_SUMMARY_NOTE') {
                        return '📝 Rangkuman materi belajar';
                    }
                    if ($att['action_triggered'] === 'SMART_SCHEDULING') {
                        return '📅 Jadwal sesi swap belajar';
                    }
                }
            }
        }

        $raw = (string) $this->body;
        if (str_starts_with(trim($raw), '{') && (str_contains($raw, '"phase"') || str_contains($raw, '"call_status"'))) {
            $dec = json_decode($raw, true);
            if (is_array($dec)) {
                if (isset($dec['call_status'])) {
                    return $dec['call_status'] === 'missed' ? 'Panggilan tak terjawab' : 'Panggilan Video';
                }
                if (! empty($dec['message'])) {
                    return (string) $dec['message'];
                }
                if (! empty($dec['chat_message'])) {
                    return (string) $dec['chat_message'];
                }
            }
        }

        return $raw;
    }

    public function getSnippetAttribute(): string
    {
        if ($this->isVideoCall()) {
            $att = $this->attachment;
            if ($att && ($att['call_status'] ?? '') === 'missed') {
                return '📞 Panggilan tak terjawab';
            }

            return '📹 Panggilan Video';
        }

        if ($this->type === 'image') {
            return '📷 Foto';
        }
        if ($this->type === 'audio' || $this->type === 'voice') {
            return '🎤 Pesan Suara';
        }
        if ($this->type === 'document' || $this->type === 'file') {
            return '📄 Dokumen';
        }

        if ($this->isSwapBot()) {
            $att = $this->attachment;
            if (is_array($att)) {
                if (! empty($att['action_triggered'])) {
                    if ($att['action_triggered'] === 'AI_BATTLE_CHALLENGE') {
                        return '⚔️ Tantangan Battle 1v1';
                    }
                    if ($att['action_triggered'] === 'SESSION_COMPLETION' || $att['action_triggered'] === 'AI_SUMMARY_NOTE') {
                        return '📝 Rangkuman Materi Sesi';
                    }
                    if ($att['action_triggered'] === 'SMART_SCHEDULING') {
                        return '📅 Jadwal Sesi Belajar';
                    }
                }
                if (! empty($att['message'])) {
                    return '🤖 '.Str::limit(strip_tags((string) $att['message']), 42);
                }
                if (! empty($att['chat_message'])) {
                    return '🤖 '.Str::limit(strip_tags((string) $att['chat_message']), 42);
                }
            }

            return '🤖 SwapBot AI';
        }

        $body = (string) $this->body;
        if (str_starts_with(trim($body), '{') && (str_contains($body, '"phase"') || str_contains($body, '"call_status"'))) {
            $dec = json_decode($body, true);
            if (is_array($dec)) {
                if (isset($dec['call_status'])) {
                    return $dec['call_status'] === 'missed' ? '📞 Panggilan tak terjawab' : '📹 Panggilan Video';
                }
                if (! empty($dec['message'])) {
                    return '🤖 '.Str::limit(strip_tags((string) $dec['message']), 42);
                }
                if (! empty($dec['chat_message'])) {
                    return '🤖 '.Str::limit(strip_tags((string) $dec['chat_message']), 42);
                }
            }

            return '🤖 SwapBot AI';
        }

        return Str::limit($body, 42);
    }
}
