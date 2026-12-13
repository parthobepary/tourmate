<?php

namespace App\Models;

use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'conversation_id',
    'sender_id',
    'body',
    'type',
    'meta',
])]
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    public const TYPE_TEXT = 'text';

    public const TYPE_SYSTEM = 'system';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * A system message has no sender.
     *
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The photos posted with this message.
     *
     * @return HasMany<MessageAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(MessageAttachment::class)->orderBy('position');
    }

    public function isSystem(): bool
    {
        return $this->type === self::TYPE_SYSTEM;
    }

    /**
     * The short version shown in the inbox.
     *
     * This is mirrored by `messagePreview()` on the front end, so a
     * message that arrives over the websocket reads the same as one that
     * came with the page.
     */
    public function preview(): string
    {
        // A photo post or a poll has no text of its own, so the inbox
        // needs something to show.
        if (filled($this->body)) {
            return Str::limit((string) $this->body, 60);
        }

        if ($this->relationLoaded('attachments') && $this->attachments->isNotEmpty()) {
            return 'Sent a photo';
        }

        if (isset($this->meta['poll']['question'])) {
            return Str::limit((string) $this->meta['poll']['question'], 60);
        }

        return 'Sent a message';
    }

    /**
     * The message as the room needs it.
     *
     * This is the single wire format: the page load and the websocket
     * broadcast both go through here, so a change reaches both.
     *
     * @return array<string, mixed>
     */
    public function toRoomArray(): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'type' => $this->type,
            'created_at' => $this->created_at?->toIso8601String(),
            'sender' => $this->sender?->toSummaryArray(),
            'attachments' => $this->relationLoaded('attachments')
                ? $this->attachments->map(fn (MessageAttachment $attachment): array => $attachment->toListArray())->all()
                : [],
            'meta' => $this->meta,
        ];
    }
}
