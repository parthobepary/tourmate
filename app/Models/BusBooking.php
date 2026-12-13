<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @use HasFactory<\Database\Factories\BusBookingFactory>
 */
#[Fillable([
    'user_id',
    'bus_service_id',
    'provider_id',
    'status',
    'travel_date',
    'seats',
    'reference',
    'notes',
])]
class BusBooking extends Model
{
    use HasFactory;

    /**
     * The states a booking can be in.
     *
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_PLANNED,
        self::STATUS_BOOKED,
        self::STATUS_CANCELLED,
    ];

    public const STATUS_PLANNED = 'planned';

    public const STATUS_BOOKED = 'booked';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'travel_date' => 'date',
            'seats' => 'integer',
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
     * @return BelongsTo<BusService, $this>
     */
    public function busService(): BelongsTo
    {
        return $this->belongsTo(BusService::class);
    }

    /**
     * @return BelongsTo<BusProvider, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(BusProvider::class);
    }

    /**
     * The booking as the panel needs it.
     *
     * @return array<string, mixed>
     */
    public function toPanelArray(): array
    {
        $service = $this->busService;

        return [
            'id' => $this->id,
            'status' => $this->status,
            'travel_date' => $this->travel_date?->toDateString(),
            'seats' => $this->seats,
            'reference' => $this->reference,
            'notes' => $this->notes,
            'provider' => $this->provider->name,
            'from' => $service?->from_terminal,
            'to' => $service?->to_terminal,
            'departure_time' => $service?->departure_time?->format('H:i'),
            'class' => $service?->class,
            'fare_min' => $service?->fare_min,
            'fare_max' => $service?->fare_max,
            ...($service?->bookingLink($this->travel_date?->toDateString()) ?? ['url' => null, 'phone' => null]),
        ];
    }
}
