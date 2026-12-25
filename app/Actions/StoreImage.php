<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;

/**
 * Cropping an uploaded image to a fixed shape and keeping it.
 *
 * Where it is kept — the local public disk or an image host — is
 * `KeepImage`'s decision, shared with the other three photo actions.
 * What comes back is the value to store on the model: a path for a
 * local image, a full URL for a hosted one.
 */
class StoreImage
{
    public function __construct(
        private readonly int $width,
        private readonly int $height,
        private readonly string $directory,
        private readonly int $quality = 85,
    ) {}

    /**
     * Crop an uploaded image to the given size, keep it, and return the
     * value to store. Any previous image is removed once the new one is
     * safely written.
     */
    public function __invoke(UploadedFile $file, ?string $replacing = null): string
    {
        // Intervention 4 decodes by path and encodes through an encoder object;
        // there is no read()/toJpeg() shorthand.
        $image = (new ImageManager(new Driver))
            ->decodePath($file->getPathname())
            ->cover($this->width, $this->height);

        $stored = (new KeepImage)(
            (string) $image->encode(new JpegEncoder(quality: $this->quality)),
            $this->directory,
            Str::uuid()->toString().'.jpg',
        );

        $this->delete($replacing);

        return $stored;
    }

    /**
     * Remove a stored image.
     */
    public function delete(?string $path): void
    {
        (new KeepImage)->delete($path);
    }
}
