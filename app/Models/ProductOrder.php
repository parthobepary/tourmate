<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * An order from the shop, paid for in cash on delivery.
 */
#[Fillable([
    'user_id',
    'product_id',
    'product_name',
    'unit_price',
    'quantity',
    'total',
    'name',
    'phone',
    'address',
    'note',
    'status',
])]
class ProductOrder extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * What an order may become next. A delivered or cancelled order is
     * finished.
     *
     * @var array<string, list<string>>
     */
    public const NEXT = [
        self::STATUS_PENDING => [self::STATUS_CONFIRMED, self::STATUS_CANCELLED],
        self::STATUS_CONFIRMED => [self::STATUS_DELIVERED, self::STATUS_CANCELLED],
        self::STATUS_DELIVERED => [],
        self::STATUS_CANCELLED => [],
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['unit_price' => 'integer', 'quantity' => 'integer', 'total' => 'integer'];
    }

    /**
     * Move the order on, and put the stock back if it is cancelled.
     *
     * The row is locked and read again, so two people pressing at once
     * cannot put the same stock back twice.
     */
    public function moveTo(string $status): bool
    {
        return DB::transaction(function () use ($status): bool {
            $order = self::query()->lockForUpdate()->findOrFail($this->id);

            if (! in_array($status, self::NEXT[$order->status] ?? [], true)) {
                return false;
            }

            $order->update(['status' => $status]);

            if ($status === self::STATUS_CANCELLED && $order->product_id !== null) {
                Product::query()->whereKey($order->product_id)->increment('stock', $order->quantity);
            }

            return true;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            ...$this->only(['id', 'product_name', 'unit_price', 'quantity', 'total', 'name', 'phone', 'address', 'note', 'status']),
            'next' => self::NEXT[$this->status] ?? [],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
