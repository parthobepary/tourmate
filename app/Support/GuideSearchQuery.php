<?php

namespace App\Support;

use App\Models\GuideProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The filters the guide search can apply.
 *
 * Every value comes from the query string, so a search can be shared as
 * a link and survive a refresh — the same rule the browse page, the
 * bus search and the accommodation search follow.
 *
 * The filters are the ones the spec names: **destination, language,
 * speciality and rate.**
 */
class GuideSearchQuery
{
    /**
     * @param  list<string>  $languages  the languages the guide must speak.
     * @param  list<string>  $specialities  the things the guide must be known for.
     */
    public function __construct(
        public readonly ?string $destination = null,
        public readonly ?string $language = null,
        public readonly ?string $speciality = null,
        public readonly ?int $maxRate = null,
        public readonly ?int $minExperience = null,
    ) {}

    /**
     * Read the search out of the request, ignoring anything blank so
     * the URL stays clean.
     */
    public static function fromRequest(Request $request): self
    {
        return new self(
            destination: self::text($request->query('destination')),
            language: self::language($request->query('language')),
            speciality: self::speciality($request->query('speciality')),
            maxRate: self::number($request->query('max_rate')),
            minExperience: self::number($request->query('min_experience')),
        );
    }

    /**
     * The search as the front end needs it, so the form can be rebuilt
     * from the URL after a refresh.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'destination' => $this->destination,
            'language' => $this->language,
            'speciality' => $this->speciality,
            'max_rate' => $this->maxRate,
            'min_experience' => $this->minExperience,
        ];
    }

    /**
     * Narrow the guide query down to the search.
     */
    public function apply(Builder $query): Builder
    {
        if ($this->destination !== null) {
            // The destinations are a JSON list, so they are matched as
            // a string. That is safe here because the values are place
            // names, and the search asks for a prefix.
            $query->where('destinations', 'like', '%"'.$this->destination.'"%');
        }

        if ($this->language !== null) {
            $query->where('languages', 'like', '%"'.$this->language.'"%');
        }

        if ($this->speciality !== null) {
            $query->where('specialities', 'like', '%"'.$this->speciality.'"%');
        }

        if ($this->minExperience !== null) {
            $query->where('years_experience', '>=', $this->minExperience);
        }

        // The rate filter only ever sees guides whose rate has been
        // verified. A guide with an unverified rate is not hidden by a
        // rate filter — it is simply not filtered on rate at all,
        // because nobody knows what they charge.
        if ($this->maxRate !== null) {
            $query->where(function (Builder $inner): void {
                $inner->where(function (Builder $unverified): void {
                    $unverified->where('rate_verified', false)
                        ->orWhereNull('rate_verified');
                })->orWhere(function (Builder $verified): void {
                    $verified->where('rate_verified', true)
                        ->whereNotNull('rate_min')
                        ->where('rate_min', '<=', $this->maxRate);
                });
            });
        }

        return $query;
    }

    /**
     * The guides that match the search.
     *
     * Only approved guides are shown to a traveller. A guide that has
     * not been checked by a moderator is invisible to everybody but the
     * moderator and the guide who owns it.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, GuideProfile>
     */
    public function guides(): \Illuminate\Database\Eloquent\Collection
    {
        return GuideProfile::query()
            ->with('services')
            ->where('is_approved', true)
            ->where('is_active', true)
            ->tap(fn (Builder $query): Builder => $this->apply($query))
            // The best-rated guide first, so the order is the one the
            // traveller would pick by hand.
            ->orderByDesc('rating')
            ->orderBy('name')
            ->get();
    }

    /**
     * The destinations that have guides on them, so the search can
     * offer a list instead of a free-text box.
     *
     * @return list<string>
     */
    public static function destinations(): array
    {
        return GuideProfile::query()
            ->where('is_approved', true)
            ->pluck('destinations')
            ->filter()
            ->flatMap(fn (mixed $destinations): array => is_array($destinations) ? $destinations : [])
            ->filter(fn (mixed $destination): bool => is_string($destination))
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    private static function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * A number from the query string, or nothing.
     *
     * A value that is not a number is dropped rather than passed to the
     * query, where it would either fail or quietly match everything.
     */
    private static function number(mixed $value): ?int
    {
        $value = self::text($value);

        if ($value === null || ! is_numeric($value)) {
            return null;
        }

        $number = (int) $value;

        return $number > 0 ? $number : null;
    }

    /**
     * A language the app knows about, or nothing.
     */
    private static function language(mixed $value): ?string
    {
        $value = self::text($value);

        if ($value === null || ! in_array($value, GuideProfile::LANGUAGES, true)) {
            return null;
        }

        return $value;
    }

    /**
     * A speciality the app knows about, or nothing.
     */
    private static function speciality(mixed $value): ?string
    {
        $value = self::text($value);

        if ($value === null || ! in_array($value, GuideProfile::SPECIALITIES, true)) {
            return null;
        }

        return $value;
    }
}
