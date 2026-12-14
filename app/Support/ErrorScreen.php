<?php

namespace App\Support;

use Throwable;

/**
 * The wording of the error screen.
 *
 * The app shows its own error page rather than Laravel's, so a reader
 * never sees an exception class name, a file path or a stack trace. The
 * exception's own message is only used when it reads like a sentence a
 * traveller would understand.
 */
class ErrorScreen
{
    /**
     * The heading for a status.
     */
    public static function title(int $status): string
    {
        return match ($status) {
            403 => 'You cannot see this',
            404 => 'That page is not here',
            405 => 'That is not something you can do here',
            419 => 'Your session has expired',
            429 => 'Too many requests',
            503 => 'Back in a moment',
            default => 'Something went wrong',
        };
    }

    /**
     * The line under the heading.
     *
     * Symfony's own messages are things like "The GET method is not
     * supported for route ..." — they name internals that mean nothing to
     * the reader, and some carry the exception class name as the whole
     * message. Those are replaced with a plain explanation instead.
     */
    public static function message(Throwable $throwable, int $status): string
    {
        $message = trim($throwable->getMessage());

        // A message that is nothing but a class name carries no information.
        $isClassName = $message !== ''
            && (str_contains($message, 'Exception') || str_contains($message, 'Error\\'));

        // A message that names a route or a file is about the app's insides.
        $isInternal = str_contains($message, 'route ')
            || str_contains($message, '/app/')
            || str_contains($message, 'SQLSTATE');

        if ($message === '' || $isClassName || $isInternal) {
            return self::fallback($status);
        }

        return $message;
    }

    /**
     * The plain explanation of a status, used when the exception's own
     * message is not fit to show.
     */
    public static function fallback(int $status): string
    {
        return match ($status) {
            403 => 'This page belongs to somebody else.',
            404 => 'The page may have been moved, or the link may be wrong.',
            405 => 'That link does not do anything on this page. Head back and try again.',
            419 => 'Your session has expired, so the page was not sent. Reload and try once more.',
            429 => 'You have done that a lot in a short time. Wait a moment and try again.',
            503 => 'The app is down for maintenance. Try again shortly.',
            default => 'The problem has been logged. Try again in a moment.',
        };
    }
}
