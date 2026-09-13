<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;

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
        // Intervention 4 decodes by path and encodes through an encoder object;
        // there is no read()/toJpeg() shorthand.
        $image = (new ImageManager(new Driver()))
            ->decodePath($file->getPathname())
            ->cover(self::SIZE, self::SIZE);

        $path = 'avatars/'.Str::uuid()->toString().'.jpg';

        Storage::disk('public')->put($path, (string) $image->encode(new JpegEncoder(quality: 85)));

        if ($replacing !== null && $replacing !== '') {
            Storage::disk('public')->delete($replacing);
        }

        return $path;
    }
}
