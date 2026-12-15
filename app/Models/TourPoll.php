<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A question put to the group on a trip.
 *
 * A poll is a real table rather than a JSON blob because it has to be
 * listed with the other polls on the trip, joined to the votes, and
 * counted — none of which a JSON column can do without a full scan.
 */
#[Fillable([
    'tour_plan_id',
    'created_by',
    'question',
    'category',
    'type',
    'is_anonymous',
    'closes_at',
    'closed_at',
    'decided_option_id',
])]
class TourPoll extends Model
{
    public const TYPE_SINGLE = 'single';

    public const TYPE_MULTIPLE = 'multiple';

    /**
     * The kinds of decision a trip makes again and again.
     *
     * @var list<string>
     */
    public const CATEGORIES = [
        'general',
        'destination',
        'dates',
        'transport',
        'accommodation',
        'activities',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_anonymous' => 'boolean',
            'closes_at' => 'datetime',
            'closed_at' => 'datetime',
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
     * Who asked the question.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The answers the group picks between.
     *
     * @return HasMany<TourPollOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(TourPollOption::class)->orderBy('position');
    }

    /**
     * Every vote cast on this poll.
     *
     * @return HasMany<TourPollVote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(TourPollVote::class);
    }

    /**
     * The option the group settled on.
     *
     * @return BelongsTo<TourPollOption, $this>
     */
    public function decidedOption(): BelongsTo
    {
        return $this->belongsTo(TourPollOption::class, 'decided_option_id');
    }

    /**
     * Whether the poll is still open for votes.
     *
     * A poll closes when the creator closes it by hand, or when the
     * deadline it was given has passed. A poll that has already been
     * decided is closed as well.
     */
    public function isOpen(): bool
    {
        if ($this->closed_at !== null) {
            return false;
        }

        if ($this->decided_option_id !== null) {
            return false;
        }

        if ($this->closes_at !== null && $this->closes_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Whether a person may cast a vote on this poll.
     *
     * The poll has to be open, and a single-choice poll accepts one
     * answer per person.
     */
    public function acceptsVotesFrom(User $user): bool
    {
        if (! $this->isOpen()) {
            return false;
        }

        if ($this->type === self::TYPE_SINGLE) {
            return ! $this->hasVoted($user);
        }

        return true;
    }

    /**
     * Whether this person has already voted on this poll.
     */
    public function hasVoted(User $user): bool
    {
        return $this->relationLoaded('votes')
            ? $this->votes->contains('user_id', $user->id)
            : $this->votes()->where('user_id', $user->id)->exists();
    }

    /**
     * The options this person has voted for.
     *
     * @return list<int>
     */
    public function optionIdsVotedBy(User $user): array
    {
        // The votes are read once for the page when they are loaded.
        return ($this->relationLoaded('votes') ? $this->votes : $this->votes())
            ->where('user_id', $user->id)
            ->pluck('tour_poll_option_id')
            ->values()
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * How many people have taken part in this poll.
     *
     * A multiple-choice poll counts the people, not the votes, so one
     * person picking three options still counts once.
     */
    public function participantCount(): int
    {
        return $this->relationLoaded('votes')
            ? $this->votes->unique('user_id')->count()
            : $this->votes()->distinct()->count('user_id');
    }

    /**
     * The poll as the front end needs it.
     *
     * This is the shape everybody sees, so it carries no reader-specific
     * data — the broadcast uses it too, and the broadcast goes to every
     * member of the trip at once.
     *
     * An anonymous poll still shows the tally, but never the names of
     * the people behind it.
     *
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        $votes = $this->relationLoaded('votes')
            ? $this->votes
            : $this->votes()->get();

        $participants = $votes
            ->pluck('user_id')
            ->unique()
            ->count();

        return [
            'id' => $this->id,
            'question' => $this->question,
            'category' => $this->category,
            'type' => $this->type,
            'is_anonymous' => $this->is_anonymous,
            'closes_at' => $this->closes_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'decided_option_id' => $this->decided_option_id,
            'is_open' => $this->isOpen(),
            'participant_count' => $participants,
            'created_by' => $this->created_by,
            'creator' => $this->creator?->toSummaryArray(),
            'options' => $this->options->map(fn (TourPollOption $option): array => [
                ...$option->toListArray(),
                'vote_count' => $this->votesFor($option),
                // On an anonymous poll the names are never sent, so the
                // front end has nothing to show even by accident.
                'voters' => $this->is_anonymous
                    ? []
                    : $this->votersFor($option),
            ])->all(),
        ];
    }

    /**
     * The poll as one particular person needs it.
     *
     * The only difference is which options this person has picked, so
     * they can see their own vote on an anonymous poll without the poll
     * ever naming anybody else.
     *
     * @return array<string, mixed>
     */
    public function toReaderArray(User $user): array
    {
        return [
            ...$this->toListArray(),
            'my_option_ids' => $this->optionIdsVotedBy($user),
        ];
    }

    /**
     * How many votes an option has.
     */
    private function votesFor(TourPollOption $option): int
    {
        $votes = $this->relationLoaded('votes')
            ? $this->votes
            : $this->votes()->get();

        return $votes
            ->filter(fn (TourPollVote $vote): bool => (int) $vote->tour_poll_option_id === $option->id)
            ->count();
    }

    /**
     * The people who voted for an option.
     *
     * @return list<array<string, mixed>>
     */
    private function votersFor(TourPollOption $option): array
    {
        $votes = $this->relationLoaded('votes')
            ? $this->votes
            : $this->votes()->get();

        $ids = $votes
            ->filter(fn (TourPollVote $vote): bool => (int) $vote->tour_poll_option_id === $option->id)
            ->pluck('user_id')
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return [];
        }

        return User::query()
            ->whereIn('id', $ids)
            ->get()
            ->map(fn (User $user): array => $user->toSummaryArray())
            ->all();
    }
}
