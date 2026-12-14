<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Finds the people a piece of text mentions.
 *
 * A mention is written as `@name`. The name is matched against the
 * people who are actually on the trip or in the conversation, so a
 * mention can never reach somebody who is not there — the name is
 * looked up, not taken at face value.
 */
class Mentions
{
    /**
     * The names in a piece of text, without the `@`.
     *
     * @return list<string>
     */
    public static function names(string $text): array
    {
        preg_match_all('/@([A-Za-z0-9_.\-]{2,40})/u', $text, $matches);

        return array_values(array_unique(array_map(
            fn (string $name): string => mb_strtolower(trim($name)),
            $matches[1] ?? []
        )));
    }

    /**
     * The people mentioned in a piece of text, out of the candidates.
     *
     * The candidates are the people who are actually in the room, so a
     * mention cannot reach anybody who is not there. A name is matched
     * on the person's display name, with or without spaces.
     *
     * @param  Collection<int, User>  $candidates
     * @return Collection<int, User>
     */
    public static function usersIn(string $text, Collection $candidates): Collection
    {
        $names = self::names($text);

        if ($names === []) {
            return collect();
        }

        return $candidates->filter(function (User $user) use ($names): bool {
            $candidates_ = array_map(
                fn (string $name): string => mb_strtolower(str_replace(' ', '', $name)),
                $names
            );

            $name = mb_strtolower(str_replace(' ', '', (string) $user->name));

            return in_array($name, $candidates_, true);
        })->values();
    }
}
