<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;

/**
 * Stores a photo in the trip's gallery.
 */
class StoreTourPhoto
{
    public const MAX_WIDTH = 1600;

    /**
     * Scale an uploaded photo down so it fits, keep it, and return the
     * value to store.
     *
     * Unlike the cover photo, a gallery photo is not cropped — cropping
     * would cut off the edges of a landscape shot.
     */
    public function __invoke(UploadedFile $file): string
    {
        // Intervention 4 decodes by path and encodes through an encoder
        // object; there is no read()/toJpeg() shorthand.
        $image = (new ImageManager(new Driver))
            ->decodePath($file->getPathname())
            ->scaleDown(width: self::MAX_WIDTH);

        return (new KeepImage)(
            (string) $image->encode(new JpegEncoder(quality: 85)),
            'tour-photos',
            Str::uuid()->toString().'.jpg',
        );
    }

    /**
     * Remove a stored photo.
     */
    public function delete(?string $path): void
    {
        (new KeepImage)->delete($path);
    }
}
