<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;

class StoreTourCover
{
    public const WIDTH = 1200;

    public const HEIGHT = 800;

    /**
     * Resize an uploaded cover image to a fixed landscape size, store it on
     * the public disk and return its path. Any previous cover is deleted once
     * the new one is safely written.
     */
    public function __invoke(UploadedFile $file, ?string $replacing = null): string
    {
        return (new StoreImage(self::WIDTH, self::HEIGHT, 'tour-covers'))($file, $replacing);
    }

    /**
     * Remove a stored cover image from the public disk.
     */
    public function delete(?string $path): void
    {
        (new StoreImage(self::WIDTH, self::HEIGHT, 'tour-covers'))->delete($path);
    }
}
