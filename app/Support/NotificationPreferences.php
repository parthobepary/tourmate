<?php

namespace App\Support;

use App\Models\AppNotification;
use App\Models\User;

/**
 * What a person wants to be told about.
 *
 * **Every switch is on unless the person turned it off.** A traveller
 * who has never opened the settings page must not be silently missing
 * an application, a message or an SOS. Silence is a decision somebody
 * made, never a default the app made for them.
 *
 * There are two levels, and they are not the same thing:
 *
 * - **In-app.** Every category produces a row. This is the bell, and
 *   it is cheap — a row in a table the person opens when they want to.
 * - **Email.** Only some categories, and only if the person has not
 *   turned that category's email off. An email reaches a phone that is
 *   not looking at the app, which is exactly what somebody wants for
 *   a message and exactly what they do not want for a like.
 */
final class NotificationPreferences
{
    /**
     * The preferences a person has who has never touched the page.
     *
     * @return array<string, bool>
     */
    public static function defaults(): array
    {
        $preferences = [];

        foreach (AppNotification::CATEGORIES as $category) {
            $preferences[$category] = [
                'in_app' => true,
                'email' => in_array($category, AppNotification::EMAIL_CATEGORIES, true),
            ];
        }

        return $preferences;
    }

    /**
     * The person's preferences, filled out.
     *
     * A person who has never set any gets the defaults. A person who
     * has set some gets those, with any category that was added since
     * they last looked filled in from the defaults — so a new category
     * is **on** for everybody, including the people who were not there
     * when it was added.
     *
     * @return array<string, array<string, bool>>
     */
    public static function for(User $user): array
    {
        $stored = $user->notification_preferences;
        $stored = is_array($stored) ? $stored : [];

        $preferences = static::defaults();

        foreach ($preferences as $category => $defaults) {
            $chosen = $stored[$category] ?? null;

            if (! is_array($chosen)) {
                continue;
            }

            foreach (['in_app', 'email'] as $channel) {
                if (array_key_exists($channel, $chosen)) {
                    $preferences[$category][$channel] = (bool) $chosen[$channel];
                }
            }
        }

        return $preferences;
    }

    /**
     * Whether this category should produce an in-app notification.
     */
    public static function wantsInApp(User $user, string $category): bool
    {
        $preferences = static::for($user);

        return (bool) ($preferences[$category]['in_app'] ?? true);
    }

    /**
     * Whether this category should produce an email.
     */
    public static function wantsEmail(User $user, string $category): bool
    {
        $preferences = static::for($user);

        return (bool) ($preferences[$category]['email'] ?? false);
    }

    /**
     * The person's preferences, cleaned up for storage.
     *
     * Only the categories the app knows about are kept, so a category
     * that is removed from the code does not linger in the row forever.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, array<string, bool>>
     */
    public static function clean(array $input): array
    {
        $clean = [];

        foreach (AppNotification::CATEGORIES as $category) {
            $chosen = $input[$category] ?? null;

            if (! is_array($chosen)) {
                continue;
            }

            $clean[$category] = [
                'in_app' => (bool) ($chosen['in_app'] ?? true),
                'email' => (bool) ($chosen['email'] ?? false),
            ];
        }

        return $clean;
    }

    /**
     * The preferences as the settings page shows them.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function toArray(User $user): array
    {
        $preferences = static::for($user);
        $labels = AppNotification::categoryLabels();

        $categories = [];

        foreach ($preferences as $category => $channels) {
            $categories[] = [
                'key' => $category,
                'label' => $labels[$category] ?? $category,
                'in_app' => $channels['in_app'],
                'email' => $channels['email'],
            ];
        }

        return $categories;
    }
}
