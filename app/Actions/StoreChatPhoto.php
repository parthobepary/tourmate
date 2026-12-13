<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
     * Scale an uploaded photo down so it fits, store it on the public disk
     * and return its path.
     *
     * A chat photo is scaled, never cropped — cropping would cut off the
     * edges of a landscape shot.
     */
    public function __invoke(UploadedFile $file): string
    {
        $image = (new ImageManager(new Driver))
            ->decodePath($file->getPathname())
            ->scaleDown(width: self::MAX_WIDTH);

        $path = 'chat-photos/'.Str::uuid()->toString().'.jpg';

        Storage::disk('public')->put($path, (string) $image->encode(new JpegEncoder(quality: 85)));

        return $path;
    }

    /**
     * Remove a stored photo from the public disk.
     */
    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk('public')->delete($path);
        }
    }
}
