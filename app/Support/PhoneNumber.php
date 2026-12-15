<?php

namespace App\Support;

/**
 * One way of writing a phone number.
 *
 * People write the same number as 01712-345678, +880 1712 345678 or
 * 8801712345678. A Bangladeshi mobile is always stored as 01XXXXXXXXX and
 * any other country's number as +XXXXXXXX, so the same number is found
 * again however it was typed.
 */
final class PhoneNumber
{
    /**
     * The number in its stored form, or null when it is not one.
     */
    public static function normalize(?string $value): ?string
    {
        $bangla = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

        $value = str_replace($bangla, range(0, 9), (string) $value);
        $value = (string) preg_replace('/[\s\-().]+/', '', $value);

        if (preg_match('/^(?:\+?88|0088)?(01[3-9]\d{8})$/', $value, $match)) {
            return $match[1];
        }

        // A Bangladeshi number that is not a valid mobile is a typing
        // mistake, not a foreign number.
        if (str_starts_with($value, '+880')) {
            return null;
        }

        return preg_match('/^\+[1-9]\d{7,14}$/', $value) ? $value : null;
    }
}
