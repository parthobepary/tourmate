<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'tour_plan_id',
    'user_id',
    'title',
    'amount',
    'currency',
    'paid_from_fund',
    'category',
    'spent_on',
    'note',
    'receipt_path',
    'receipt_name',
    'receipt_size',
])]
class TripExpense extends Model
{
    use SoftDeletes;

    /**
     * The categories an expense can fall into.
     *
     * @var list<string>
     */
    public const CATEGORIES = [
        self::CATEGORY_TRANSPORT,
        self::CATEGORY_ACCOMMODATION,
        self::CATEGORY_FOOD,
        self::CATEGORY_TICKETS,
        self::CATEGORY_SHOPPING,
        self::CATEGORY_OTHER,
    ];

    public const CATEGORY_TRANSPORT = 'transport';

    public const CATEGORY_ACCOMMODATION = 'accommodation';

    public const CATEGORY_FOOD = 'food';

    public const CATEGORY_TICKETS = 'tickets';

    public const CATEGORY_SHOPPING = 'shopping';

    public const CATEGORY_OTHER = 'other';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_from_fund' => 'boolean',
            'spent_on' => 'date',
            'receipt_size' => 'integer',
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
     * The person who paid.
     *
     * @return BelongsTo<User, $this>
     */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The people this expense is split between.
     *
     * @return HasMany<TripExpenseParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(TripExpenseParticipant::class);
    }

    /**
     * The receipts live on a private disk, so the file is never served
     * from a public URL — it goes through an authorized download route.
     */
    public function hasReceipt(): bool
    {
        return $this->receipt_path !== null;
    }

    /**
     * The amount as it should be shown.
     */
    public function formattedAmount(): string
    {
        return Money::display($this->amount, $this->currency);
    }

    /**
     * Narrow a query to one trip's expenses.
     *
     * @param  Builder<TripExpense>  $query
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
            'title' => $this->title,
            'amount' => $this->amount,
            'amount_display' => $this->formattedAmount(),
            // The amount a form field can hold. `amount_display` carries
            // a symbol and thousands separators, which a number input
            // rejects outright — editing one would blank the field.
            'amount_value' => Money::toMajor($this->amount, $this->currency),
            'currency' => $this->currency,
            'category' => $this->category,
            'paid_from_fund' => (bool) $this->paid_from_fund,
            'spent_on' => $this->spent_on?->toDateString(),
            'note' => $this->note,
            'payer' => $this->payer?->toSummaryArray(),
            'participants' => $this->relationLoaded('participants')
                ? $this->participants->map(fn (TripExpenseParticipant $participant): array => [
                    'user_id' => $participant->user_id,
                    'name' => $participant->user?->name,
                    'avatar_url' => $participant->user?->avatar_url,
                    'initials' => $participant->user?->initials,
                    'share' => $participant->share,
                    'share_display' => Money::display($participant->share, $this->currency),
                ])->all()
                : [],
            'has_receipt' => $this->hasReceipt(),
            'receipt_name' => $this->receipt_name,
            'receipt_path' => $this->receipt_path,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * Write the shares for this expense, splitting it equally among the
     * people named.
     *
     * The split is deterministic: the remainder — the part that does not
     * divide evenly — goes one minor unit at a time to the first people
     * in the list, so the shares always add up to exactly the amount.
     * A group of six sharing 100 paisa gets 17, 17, 17, 17, 16, 16.
     *
     * @param  list<int>  $userIds  The people the expense is split between.
     */
    public function saveShares(array $userIds): void
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));

        $shares = Money::split((int) $this->amount, count($userIds));

        $this->participants()->delete();

        foreach ($userIds as $index => $userId) {
            $this->participants()->create([
                'user_id' => $userId,
                'share' => $shares[$index],
            ]);
        }
    }

    /**
     * The sum of the shares on this expense.
     *
     * It must equal the amount. A mismatch means the split was written
     * incorrectly, and the whole balance rests on it.
     */
    public function sharedTotal(): int
    {
        return (int) $this->participants()->sum('share');
    }

    /**
     * Remove the receipt from disk when the expense is deleted.
     */
    protected static function booted(): void
    {
        static::deleting(function (TripExpense $expense): void {
            if ($expense->receipt_path !== null) {
                Storage::disk('private')->delete($expense->receipt_path);
            }
        });
    }
}
