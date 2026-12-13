<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;

class StoreImage
{
    public function __construct(
        private readonly int $width,
        private readonly int $height,
        private readonly string $directory,
        private readonly int $quality = 85,
    ) {}

    /**
     * Crop an uploaded image to the given size, store it on the public disk
     * and return its path. Any previous image is deleted once the new one is
     * safely written.
     */
    public function __invoke(UploadedFile $file, ?string $replacing = null): string
    {
        // Intervention 4 decodes by path and encodes through an encoder object;
        // there is no read()/toJpeg() shorthand.
        $image = (new ImageManager(new Driver))
            ->decodePath($file->getPathname())
            ->cover($this->width, $this->height);

        $path = $this->directory.'/'.Str::uuid()->toString().'.jpg';

        Storage::disk('public')->put($path, (string) $image->encode(new JpegEncoder(quality: $this->quality)));

        $this->delete($replacing);

        return $path;
    }

    /**
     * Remove a stored image from the public disk.
     */
    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk('public')->delete($path);
        }
    }
}
