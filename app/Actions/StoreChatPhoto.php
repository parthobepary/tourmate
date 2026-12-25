<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;

/**
 * Stores a photo posted in a chat room.
 */
class StoreChatPhoto
{
    public const MAX_WIDTH = 1400;

    /**
     * Scale an uploaded photo down so it fits, keep it, and return the
     * value to store.
     *
     * A chat photo is scaled, never cropped — cropping would cut off the
     * edges of a landscape shot.
     */
    public function __invoke(UploadedFile $file): string
    {
        $image = (new ImageManager(new Driver))
            ->decodePath($file->getPathname())
            ->scaleDown(width: self::MAX_WIDTH);

        return (new KeepImage)(
            (string) $image->encode(new JpegEncoder(quality: 85)),
            'chat-photos',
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
