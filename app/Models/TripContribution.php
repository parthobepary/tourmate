<?php

namespace App\Models;

use App\Support\Money;
use Database\Factories\TripContributionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Money a traveller has put into the trip's common fund.
 *
 * This is the other half of the book. An expense records money going
 * out; a contribution records money coming in. They are kept apart on
 * purpose — a contribution is not spending, and folding the two into
 * one table would make every total mean two things at once.
 */
#[Fillable([
    'tour_plan_id',
    'user_id',
    'recorded_by_id',
    'amount',
    'currency',
    'method',
    'paid_on',
    'note',
])]
class TripContribution extends Model
{
    /** @use HasFactory<TripContributionFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * How the money changed hands.
     *
     * @var list<string>
     */
    public const METHODS = [
        self::METHOD_CASH,
        self::METHOD_BKASH,
        self::METHOD_NAGAD,
        self::METHOD_ROCKET,
        self::METHOD_BANK,
        self::METHOD_OTHER,
    ];

    public const METHOD_CASH = 'cash';

    public const METHOD_BKASH = 'bkash';

    public const METHOD_NAGAD = 'nagad';

    public const METHOD_ROCKET = 'rocket';

    public const METHOD_BANK = 'bank';

    public const METHOD_OTHER = 'other';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<TourPlan, $this>
     */
    public function tourPlan(): BelongsTo
    {
        return $this->belongsTo(TourPlan::class);
    }

    /**
     * Whose money it is.
     *
     * @return BelongsTo<User, $this>
     */
    public function contributor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Who wrote the row down.
     *
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_id');
    }

    /**
     * The amount as it should be shown.
     */
    public function formattedAmount(): string
    {
        return Money::display($this->amount, $this->currency);
    }

    /**
     * Narrow a query to one trip's fund.
     *
     * @param  Builder<TripContribution>  $query
     */
    #[Scope]
    protected function forTrip(Builder $query, TourPlan $tour): void
    {
        $query->where('tour_plan_id', $tour->id);
    }

    /**
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'amount' => $this->amount,
            'amount_display' => $this->formattedAmount(),
            // The amount a form field can hold. `amount_display` carries
            // a symbol and thousands separators, which a number input
            // rejects outright — editing one would blank the field.
            'amount_value' => Money::toMajor($this->amount, $this->currency),
            'currency' => $this->currency,
            'method' => $this->method,
            'paid_on' => $this->paid_on?->toDateString(),
            'note' => $this->note,
            'contributor' => $this->contributor?->toSummaryArray(),
            'recorded_by' => $this->recorder?->toSummaryArray(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
