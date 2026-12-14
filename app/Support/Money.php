<?php

namespace App\Support;

/**
 * Money, handled as integers.
 *
 * The rule the whole project follows: **money is never a float.** Every
 * amount is stored as an integer count of the currency's minor unit —
 * paisa for the taka, cents for most others — and every calculation is
 * integer arithmetic. A float cannot represent 0.10 exactly, so a
 * balance that goes through one can end up a fraction of a paisa out,
 * and a group of six people does not divide evenly by six.
 *
 * One trip has one currency. Mixing currencies inside a single balance
 * calculation needs a conversion model, and there is no rate source in
 * this project, so the model forbids it outright rather than inventing
 * a rate.
 */
final class Money
{
    /**
     * The currencies a trip may be priced in.
     *
     * Each entry is the ISO-4217 code and the number of minor units in
     * one major unit. `BDT` is the taka, which has 100 paisa.
     *
     * @var array<string, int>
     */
    public const SCALES = [
        'BDT' => 100,
        'INR' => 100,
        'NPR' => 100,
        'PKR' => 100,
        'LKR' => 100,
        'USD' => 100,
        'EUR' => 100,
        'GBP' => 100,
        'THB' => 100,
        'AED' => 100,
    ];

    /**
     * The currency a trip uses when nobody says otherwise.
     */
    public const DEFAULT_CURRENCY = 'BDT';

    /**
     * The currencies the interface offers, in a readable order.
     *
     * @return list<string>
     */
    public static function currencies(): array
    {
        return array_keys(self::SCALES);
    }

    /**
     * Whether a currency code is one this project understands.
     */
    public static function supports(string $currency): bool
    {
        return isset(self::SCALES[strtoupper($currency)]);
    }

    /**
     * How many minor units make up one major unit of a currency.
     *
     * @throws \InvalidArgumentException when the currency is not supported
     */
    public static function scale(string $currency): int
    {
        $currency = strtoupper($currency);

        if (! isset(self::SCALES[$currency])) {
            throw new \InvalidArgumentException("Unsupported currency [{$currency}].");
        }

        return self::SCALES[$currency];
    }

    /**
     * Turn a major-unit amount into minor units.
     *
     * This is the only place a decimal becomes an integer, and it
     * rounds rather than truncates, so 10.005 taka is 1001 paisa and
     * not 1000.
     *
     * @param  float|string|int  $amount  The amount in major units.
     */
    public static function toMinor(float|string|int $amount, string $currency = self::DEFAULT_CURRENCY): int
    {
        $scale = self::scale($currency);

        return (int) round(((float) $amount) * $scale);
    }

    /**
     * Turn minor units back into a major-unit number.
     */
    public static function toMajor(int $amount, string $currency = self::DEFAULT_CURRENCY): float
    {
        return $amount / self::scale($currency);
    }

    /**
     * The amount as a plain decimal string, ready to be shown.
     *
     * A string rather than a float, because the display must not pick
     * up a float's imprecision — 1/3 of 100 paisa has to read as
     * "0.33", not "0.3333333333333333".
     */
    public static function format(int $amount, string $currency = self::DEFAULT_CURRENCY): string
    {
        $scale = self::scale($currency);
        $sign = $amount < 0 ? '-' : '';
        $absolute = abs($amount);

        $major = intdiv($absolute, $scale);
        $minor = $absolute % $scale;

        return $sign.number_format($major).'.'.str_pad((string) $minor, strlen((string) $scale) - 1, '0', STR_PAD_LEFT);
    }

    /**
     * The amount with the currency's symbol, ready to be shown.
     */
    public static function display(int $amount, string $currency = self::DEFAULT_CURRENCY): string
    {
        return self::symbol($currency).' '.self::format($amount, $currency);
    }

    /**
     * The symbol for a currency.
     */
    public static function symbol(string $currency): string
    {
        return match (strtoupper($currency)) {
            'BDT' => '৳',
            'INR' => '₹',
            'NPR' => 'रू',
            'PKR' => '₨',
            'LKR' => 'Rs',
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'THB' => '฿',
            'AED' => 'د.إ',
            default => strtoupper($currency).' ',
        };
    }

    /**
     * Split an amount into shares, so the shares always add up to the
     * amount.
     *
     * The remainder — the part that does not divide evenly — is handed
     * out one minor unit at a time to the first people in the list. Six
     * people sharing 100 paisa get 17, 17, 17, 17, 16, 16, which adds
     * up to exactly 100. Without this, the last person is short a paisa
     * and the balance never closes.
     *
     * @param  int  $amount  The amount in minor units.
     * @param  int  $between  How many people it is split between.
     * @return list<int> The share for each person, in order.
     */
    public static function split(int $amount, int $between): array
    {
        if ($between < 1) {
            return [];
        }

        // A negative amount splits the same way — the sign is carried on
        // each share rather than on the total.
        $sign = $amount < 0 ? -1 : 1;
        $absolute = abs($amount);

        $base = intdiv($absolute, $between);
        $remainder = $absolute % $between;

        $shares = [];

        for ($index = 0; $index < $between; $index++) {
            $shares[] = $sign * ($base + ($index < $remainder ? 1 : 0));
        }

        return $shares;
    }
}
