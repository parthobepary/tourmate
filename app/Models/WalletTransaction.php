<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of the wallet ledger.
 */
#[Fillable([
    'user_id',
    'type',
    'amount',
    'status',
    'method',
    'sender',
    'reference',
    'ad_id',
    'reviewed_by',
    'reviewed_at',
])]
class WalletTransaction extends Model
{
    public const TYPE_TOPUP = 'topup';

    public const TYPE_AD = 'ad';

    public const TYPE_REFUND = 'refund';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount' => 'integer', 'reviewed_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * What a person has to spend, in paisa.
     */
    public static function balanceOf(int $userId): int
    {
        return (int) self::query()
            ->where('user_id', $userId)
            ->where('status', self::STATUS_APPROVED)
            ->sum('amount');
    }

    /**
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            ...$this->only(['id', 'type', 'amount', 'status', 'method', 'sender', 'reference']),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
