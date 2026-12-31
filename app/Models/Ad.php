<?php

namespace App\Models;

use App\Support\ImageUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A banner somebody paid for from their wallet.
 */
#[Fillable([
    'user_id',
    'title',
    'image',
    'link',
    'days',
    'price',
    'status',
    'review_note',
    'starts_at',
    'ends_at',
])]
class Ad extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'days' => 'integer',
            'price' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * One of the ads that is running now, or nothing.
     *
     * @return array<string, mixed>|null
     */
    public static function pick(): ?array
    {
        return self::query()
            ->where('status', self::STATUS_APPROVED)
            ->where('ends_at', '>', now())
            ->inRandomOrder()
            ->first()
            ?->toBannerArray();
    }

    /**
     * @return array<string, mixed>
     */
    public function toBannerArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'image_url' => ImageUrl::for($this->image),
            'link' => $this->link,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toOwnerArray(): array
    {
        return [
            ...$this->toBannerArray(),
            ...$this->only(['days', 'price', 'status', 'review_note']),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'is_over' => $this->ends_at !== null && $this->ends_at->isPast(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
