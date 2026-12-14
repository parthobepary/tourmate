<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'travel_post_id',
    'user_id',
    'parent_id',
    'body',
])]
class PostComment extends Model
{
    /** @use HasFactory<\Database\Factories\PostCommentFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return BelongsTo<TravelPost, $this>
     */
    public function travelPost(): BelongsTo
    {
        return $this->belongsTo(TravelPost::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The comment this one answers.
     *
     * @return BelongsTo<PostComment, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * The replies to this comment.
     *
     * @return HasMany<PostComment, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->oldest();
    }

    /**
     * Whether the comment is a reply rather than a top-level one.
     */
    public function isReply(): bool
    {
        return $this->parent_id !== null;
    }

    /**
     * The comment as the front end needs it.
     *
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'parent_id' => $this->parent_id,
            'created_at' => $this->created_at?->toIso8601String(),
            'edited_at' => $this->edited_at?->toIso8601String(),
            'author' => $this->author?->toSummaryArray(),
            'replies' => $this->relationLoaded('replies')
                ? $this->replies->map(fn (PostComment $reply): array => $reply->toListArray())->all()
                : [],
        ];
    }
}
