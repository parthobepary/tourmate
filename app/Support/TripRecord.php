<?php

namespace App\Support;

use App\Models\Interest;
use App\Models\TourPlan;
use App\Models\TripCompletion;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * How many trips a traveller has actually seen through.
 *
 * This is the number other people judge somebody by before agreeing to
 * travel with them, so what it counts matters more than that it is
 * cheap to compute.
 *
 *   completed — trips closed off where a planner confirmed they went
 *   finished  — trips they were on that were closed off at all
 *   rate      — completed out of finished
 *
 * The denominator is **finished** trips rather than every trip joined,
 * and that is deliberate. A trip nobody ever closed off counts for
 * neither side. Otherwise one planner forgetting the paperwork would
 * quietly lower the standing of every traveller who went with them —
 * punishing people for somebody else's inaction.
 *
 * An upcoming trip is not in it either: a trip that has not happened
 * yet cannot have been abandoned.
 */
final class TripRecord
{
    /**
     * A traveller is shown as trusted once they have a real history
     * rather than one lucky trip. Two numbers, both of which have to
     * hold: enough trips to mean something, and a rate that says they
     * see them through.
     */
    public const TRUSTED_FROM = 5;

    public const TRUSTED_RATE = 80;

    private function __construct(
        private readonly int $completed,
        private readonly int $finished,
    ) {}

    /**
     * Work out one person's record.
     */
    public static function for(User $user): self
    {
        return new self(
            TripCompletion::query()->where('user_id', $user->id)->count(),
            self::finishedTripsQuery($user)->count(),
        );
    }

    /**
     * The trips this person was on that have been closed off.
     *
     * Being "on" a trip means any of the three ways somebody travels:
     * they posted it, they helped plan it, or they applied and were
     * accepted.
     *
     * @return Builder<TourPlan>
     */
    public static function finishedTripsQuery(User $user): Builder
    {
        return TourPlan::query()
            ->whereNotNull('completed_at')
            ->where(function (Builder $query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->orWhereHas('planners', fn (Builder $planners) => $planners->where('users.id', $user->id))
                    ->orWhereHas(
                        'interests',
                        fn (Builder $interests) => $interests
                            ->where('user_id', $user->id)
                            ->where('status', Interest::STATUS_ACCEPTED)
                    );
            });
    }

    /**
     * Trips they travelled on.
     */
    public function completed(): int
    {
        return $this->completed;
    }

    /**
     * Trips they were on that were closed off.
     */
    public function finished(): int
    {
        return $this->finished;
    }

    /**
     * The share of their finished trips they saw through, as a whole
     * percentage.
     *
     * Null rather than zero when nothing has finished yet. A new
     * traveller has not failed at anything, and showing them "0%"
     * would say they had.
     */
    public function rate(): ?int
    {
        if ($this->finished === 0) {
            return null;
        }

        return (int) round($this->completed / $this->finished * 100);
    }

    /**
     * Whether this person has earned the badge.
     */
    public function isTrusted(): bool
    {
        return $this->completed >= self::TRUSTED_FROM
            && ($this->rate() ?? 0) >= self::TRUSTED_RATE;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'completed' => $this->completed,
            'finished' => $this->finished,
            'rate' => $this->rate(),
            'is_trusted' => $this->isTrusted(),
            'trusted_from' => self::TRUSTED_FROM,
            'trusted_rate' => self::TRUSTED_RATE,
        ];
    }
}
