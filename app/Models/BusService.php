<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @use HasFactory<\Database\Factories\BusServiceFactory>
 */
#[Fillable([
    'provider_id',
    'from_terminal',
    'to_terminal',
    'departure_time',
    'duration_minutes',
    'class',
    'fare_min',
    'fare_max',
    'source_url',
    'last_verified_at',
])]
class BusService extends Model
{
    use HasFactory;

    /**
     * The classes a service can be.
     *
     * @var list<string>
     */
    public const CLASSES = [
        self::CLASS_AC,
        self::CLASS_NON_AC,
        self::CLASS_SLEEPER,
    ];

    public const CLASS_AC = 'ac';

    public const CLASS_NON_AC = 'non_ac';

    public const CLASS_SLEEPER = 'sleeper';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'departure_time' => 'datetime:H:i',
            'duration_minutes' => 'integer',
            'fare_min' => 'integer',
            'fare_max' => 'integer',
            'last_verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<BusProvider, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(BusProvider::class);
    }

    /**
     * @return HasMany<BusBooking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(BusBooking::class);
    }

    /**
     * The operator's own booking site, with the search filled in.
     *
     * Each operator's site expects its own query keys, so the values are
     * offered under several names and the template picks the ones it
     * names. Green Line, for instance, wants `from_city`, `to_city` and
     * `departure_date` in `d-m-Y`; most others want `from`, `to` and
     * `date` in `Y-m-d`.
     */
    public function bookingUrl(?string $date = null): string
    {
        return $this->provider->bookingUrl($this->bookingParams($date));
    }

    /**
     * Where to send the traveller to book this service.
     *
     * The operator's own booking site when it has one, and the counter's
     * phone number when it does not.
     *
     * @return array{url: string|null, phone: string|null}
     */
    public function bookingLink(?string $date = null): array
    {
        return $this->provider->bookingLink($this->bookingParams($date));
    }

    /**
     * The values a booking URL template can fill itself from.
     *
     * @return array<string, string>
     */
    private function bookingParams(?string $date): array
    {
        return [
            'from' => $this->from_terminal,
            'to' => $this->to_terminal,
            'date' => $date ?? now()->toDateString(),
        ];
    }

    /**
     * The service as the search card needs it.
     *
     * @return array<string, mixed>
     */
    public function toSearchArray(): array
    {
        return [
            'id' => $this->id,
            'provider' => $this->provider->name,
            'from' => $this->from_terminal,
            'to' => $this->to_terminal,
            'departure_time' => $this->departure_time?->format('H:i'),
            'duration_minutes' => $this->duration_minutes,
            'class' => $this->class,
            'fare_min' => $this->fare_min,
            'fare_max' => $this->fare_max,
            'last_verified_at' => $this->last_verified_at?->toDateString(),
        ];
    }

    /**
     * The service as the search card needs it, plus the outbound link.
     *
     * @return array<string, mixed>
     */
    public function toListArray(?string $date = null): array
    {
        return [
            ...$this->toSearchArray(),
            ...$this->bookingLink($date),
            'source_url' => $this->source_url,
            'provider_id' => $this->provider_id,
        ];
    }
}
