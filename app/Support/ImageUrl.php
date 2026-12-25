<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Turning a stored image value into something a browser can load.
 *
 * Images come from two places now. A local upload is stored as a path
 * on the public disk — `tour-covers/<uuid>.jpg` — and a hosted one is
 * stored as the whole URL the host gave back.
 *
 * The stored value says which it is, so switching the driver does not
 * strand the images uploaded before the switch. Both kinds keep working
 * side by side, for as long as the old ones are around.
 */
final class ImageUrl
{
    /**
     * The URL for a stored image, or null when there is no image.
     */
    public static function for(?string $stored): ?string
    {
        if ($stored === null || $stored === '') {
            return null;
        }

        // Already a URL: it was uploaded to a host, and the value is the
        // address itself rather than a key into a disk.
        if (self::isRemote($stored)) {
            return $stored;
        }

        return Storage::disk('public')->url($stored);
    }

    /**
     * Whether a stored value is a hosted image rather than a local path.
     */
    public static function isRemote(?string $stored): bool
    {
        return $stored !== null
            && (Str::startsWith($stored, 'https://') || Str::startsWith($stored, 'http://'));
    }
}
