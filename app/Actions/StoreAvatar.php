<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;

class StoreAvatar
{
    public const SIZE = 400;

    /**
     * Square-crop an uploaded avatar to 400x400, store it on the public disk
     * and return its path. Any previous avatar is deleted once the new one is
     * safely written.
     */
    public function __invoke(UploadedFile $file, ?string $replacing = null): string
    {
        return (new StoreImage(self::SIZE, self::SIZE, 'avatars'))($file, $replacing);
    }
}
