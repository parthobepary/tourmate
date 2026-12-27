<?php

namespace App\Support;

use App\Models\Subscription;
use App\Models\User;

/**
 * What this person is allowed to do, right now.
 *
 * **This is the only place that answers the question.** The pricing
 * page does not ask the database whether a limit has been reached —
 * it asks this class, so the page and the check cannot disagree. And
 * the check is **server-side**: a browser that never loads the
 * pricing page, or that lies about what it loaded, gains nothing.
 *
 * The rules are:
 *
 * - A person with no subscription is on the **free** plan.
 * - A person whose subscription is `trialing`, `active`, `grace` or
 *   `cancelled` (and whose paid period has not run out) is on the
 *   plan their subscription names.
 * - Anything else — `past_due`, `expired`, or a subscription whose
 *   period has ended — is back on the **free** plan.
 *
 * A plan that is not in the config falls back to the free plan. A
 * person must never be left with no plan because of a config change.
 */
final class Entitlements
{
    /**
     * The person's current plan key.
     */
    public static function planFor(User $user): string
    {
        // Subscriptions are switched off: everybody gets full access.
        if (! Plans::enabled()) {
            return Plans::exists(Plans::PREMIUM) ? Plans::PREMIUM : Plans::DEFAULT;
        }

        $subscription = self::subscriptionFor($user);

        if ($subscription === null || ! $subscription->isPaid()) {
            return Plans::DEFAULT;
        }

        if (! Plans::exists($subscription->plan)) {
            return Plans::DEFAULT;
        }

        return $subscription->plan;
    }

    /**
     * The person's subscription, if they have one.
     */
    public static function subscriptionFor(User $user): ?Subscription
    {
        // The relation is used when it has been loaded, so a page that
        // already has the subscription does not ask again.
        if ($user->relationLoaded('subscription')) {
            $subscription = $user->getRelation('subscription');

            return $subscription instanceof Subscription ? $subscription : null;
        }

        return Subscription::query()->where('user_id', $user->id)->first();
    }

    /**
     * Whether the person is on a paid plan.
     */
    public static function isPremium(User $user): bool
    {
        return self::planFor($user) !== Plans::FREE;
    }

    /**
     * The person's limits, from their plan.
     *
     * @return array<string, int|bool|null>
     */
    public static function limitsFor(User $user): array
    {
        return Plans::limits(self::planFor($user));
    }

    /**
     * One limit for the person.
     *
     * `null` means no limit. A boolean limit is a switch: `true` is
     * on, `false` is off.
     */
    public static function limitFor(User $user, string $limit): int|bool|null
    {
        return Plans::limit(self::planFor($user), $limit);
    }

    /**
     * How many of a thing the person may have.
     *
     * `null` means no limit at all.
     */
    public static function allowanceFor(User $user, string $limit): ?int
    {
        $value = self::limitFor($user, $limit);

        if (is_bool($value)) {
            // A switch that is on means no count limit; a switch that
            // is off means zero.
            return $value ? null : 0;
        }

        return $value;
    }

    /**
     * Whether the person may add one more of a thing.
     *
     * This is the check that is actually enforced. It is a server-side
     * count against the person's own rows, so it cannot be fooled by
     * the browser.
     */
    public static function allows(User $user, string $limit, int $current): bool
    {
        $allowance = self::allowanceFor($user, $limit);

        if ($allowance === null) {
            return true;
        }

        return $current < $allowance;
    }

    /**
     * How many of a thing the person has left.
     *
     * `null` means no limit, so the answer is "as many as you like".
     */
    public static function remaining(User $user, string $limit, int $current): ?int
    {
        $allowance = self::allowanceFor($user, $limit);

        if ($allowance === null) {
            return null;
        }

        return max(0, $allowance - $current);
    }

    /**
     * Whether the person may use a feature that is on or off.
     */
    public static function featureEnabled(User $user, string $feature): bool
    {
        $value = self::limitFor($user, $feature);

        if (is_bool($value)) {
            return $value;
        }

        // A feature that is a count rather than a switch is on when
        // the allowance is above zero.
        return $value === null || $value > 0;
    }

    /**
     * The message a person is shown when they have hit a limit.
     *
     * The message says what the limit is, what the plan allows and
     * where to go next. It never says "upgrade to Premium" when the
     * person is already on Premium.
     */
    public static function limitMessage(User $user, string $limit, int $current): string
    {
        $plan = self::planFor($user);
        $allowance = self::allowanceFor($user, $limit);

        if ($allowance === null) {
            return '';
        }

        $label = self::limitLabels()[$limit] ?? str_replace('_', ' ', $limit);

        if ($plan === Plans::FREE) {
            return sprintf(
                'You have used all %d of your %s on the Free plan. Premium removes this limit.',
                $allowance,
                $label,
            );
        }

        return sprintf(
            'You have used all %d of your %s. Cancel a plan that is not being used, or ask us for a bigger limit.',
            $allowance,
            $label,
        );
    }

    /**
     * The labels the limit messages use.
     *
     * @return array<string, string>
     */
    public static function limitLabels(): array
    {
        return [
            'trips' => 'trips',
            'travellers_per_trip' => 'travellers per trip',
            'photos_per_trip' => 'photos per trip',
            'documents_per_trip' => 'documents per trip',
            'guide_profiles' => 'guide profiles',
            'accommodation_listings' => 'property listings',
        ];
    }

    /**
     * The person's plan and limits, as the interface needs them.
     *
     * @return array<string, mixed>
     */
    public static function toArray(User $user): array
    {
        $plan = self::planFor($user);
        $subscription = self::subscriptionFor($user);

        return [
            'plan' => $plan,
            'plan_name' => Plans::definition($plan)['name'] ?? $plan,
            'is_premium' => $plan !== Plans::FREE,
            'limits' => self::limitsFor($user),
            'subscription' => $subscription?->toArray(),
        ];
    }
}
