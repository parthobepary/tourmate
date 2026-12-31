<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;

/**
 * Stores a photo scaled down to fit, without cropping it, in a folder
 * the caller names.
 */
class StoreScaledPhoto
{
    public const MAX_WIDTH = 1600;

    public function __invoke(UploadedFile $file, string $directory): string
    {
        $image = (new ImageManager(new Driver))
            ->decodePath($file->getPathname())
            ->scaleDown(width: self::MAX_WIDTH);

        return (new KeepImage)(
            (string) $image->encode(new JpegEncoder(quality: 85)),
            $directory,
            Str::uuid()->toString().'.jpg',
        );
    }
}
