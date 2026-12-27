<?php

namespace App\Support;

/**
 * The plans, read from `config/plans.php`.
 *
 * The plans are **product decisions, not data**. A traveller does not
 * create a plan, edit a plan or delete a plan — so the plans live in a
 * config file where a stray SQL statement cannot quietly change what
 * somebody is entitled to.
 *
 * Everything that answers "what may this person do" reads the limits
 * from here. The pricing page reads them from here. The server-side
 * enforcement reads them from here. **One source**, so the page and
 * the check cannot disagree.
 *
 * A limit is an integer count, or `null` for no limit. A limit of `0`
 * means the feature is off on that plan — which is why `null` and `0`
 * are not the same value and must not be confused.
 */
final class Plans
{
    /**
     * The key of the plan everybody is on unless a subscription says
     * otherwise.
     */
    public const FREE = 'free';

    /**
     * The key of the paid plan.
     */
    public const PREMIUM = 'premium';

    /**
     * The plan a person is on when they have no subscription.
     */
    public const DEFAULT = self::FREE;

    /**
     * Whether subscriptions are switched on. When they are off, every
     * person is on the Premium plan.
     */
    public static function enabled(): bool
    {
        return (bool) config('plans.enabled', false);
    }

    /**
     * Every plan, keyed by its key.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        $plans = config('plans.plans', []);

        return is_array($plans) ? $plans : [];
    }

    /**
     * One plan's definition, or null when there is no such plan.
     *
     * @return array<string, mixed>|null
     */
    public static function definition(string $key): ?array
    {
        $plan = self::all()[$key] ?? null;

        return is_array($plan) ? $plan : null;
    }

    /**
     * Whether this key names a plan the app knows about.
     */
    public static function exists(string $key): bool
    {
        return self::definition($key) !== null;
    }

    /**
     * The plan keys, in the order the pricing page shows them.
     *
     * @return list<string>
     */
    public static function order(): array
    {
        $order = config('plans.order', []);

        if (! is_array($order) || $order === []) {
            return array_keys(self::all());
        }

        $keys = [];

        foreach ($order as $key) {
            if (is_string($key) && self::exists($key)) {
                $keys[] = $key;
            }
        }

        // Any plan that was added to the config but not to the order
        // list still appears — at the end — rather than disappearing.
        foreach (array_keys(self::all()) as $key) {
            if (! in_array($key, $keys, true)) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /**
     * The plans, in the order the pricing page shows them.
     *
     * @return list<array<string, mixed>>
     */
    public static function ordered(): array
    {
        $plans = [];

        foreach (self::order() as $key) {
            $plans[] = self::withKey($key, self::all()[$key]);
        }

        return $plans;
    }

    /**
     * The limits of a plan.
     *
     * @return array<string, int|bool|null>
     */
    public static function limits(string $key): array
    {
        $limits = self::definition($key)['limits'] ?? [];

        return is_array($limits) ? $limits : [];
    }

    /**
     * One limit of a plan.
     *
     * `null` means no limit. A plan that does not mention the limit
     * at all also reads as `null` — a feature nobody has restricted is
     * not restricted.
     *
     * **A `null` in the config is a `null` here, not a zero.** A zero
     * means the feature is off on that plan, which is a different
     * thing from "unlimited", and the two must never be confused.
     */
    public static function limit(string $plan, string $limit): int|bool|null
    {
        $limits = self::limits($plan);

        if (! array_key_exists($limit, $limits)) {
            return null;
        }

        $value = $limits[$limit];

        if (is_bool($value) || $value === null) {
            return $value;
        }

        return (int) $value;
    }

    /**
     * The price of a plan, in minor units.
     */
    public static function price(string $key): int
    {
        $price = self::definition($key)['price'] ?? 0;

        return is_int($price) ? $price : (int) $price;
    }

    /**
     * The currency the plans are priced in.
     */
    public static function currency(): string
    {
        return (string) config('plans.currency', Money::DEFAULT_CURRENCY);
    }

    /**
     * The price as a readable amount.
     */
    public static function priceLabel(string $key): string
    {
        return Money::display(self::price($key), self::currency());
    }

    /**
     * How long the trial runs, in days.
     */
    public static function trialDays(): int
    {
        return (int) config('plans.trial_days', 0);
    }

    /**
     * How long the grace period runs, in days.
     */
    public static function graceDays(): int
    {
        return (int) config('plans.grace_days', 0);
    }

    /**
     * The plan, with its key added, as the pricing page needs it.
     *
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    private static function withKey(string $key, array $plan): array
    {
        return [
            'key' => $key,
            'name' => $plan['name'] ?? $key,
            'blurb' => $plan['blurb'] ?? '',
            'price' => self::price($key),
            'price_label' => self::priceLabel($key),
            'currency' => self::currency(),
            'interval' => $plan['interval'] ?? 'month',
            'interval_label' => ($plan['interval'] ?? 'month') === 'year' ? 'year' : 'month',
            'limits' => self::limits($key),
            'features' => array_values((array) ($plan['features'] ?? [])),
            'is_free' => self::price($key) === 0,
        ];
    }

    /**
     * Every plan, as the pricing page needs it.
     *
     * @return list<array<string, mixed>>
     */
    public static function toPricingArray(): array
    {
        return self::ordered();
    }
}
