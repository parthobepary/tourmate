<?php

namespace App\Actions;

use App\Support\ImageUrl;
use Illuminate\Support\Facades\Storage;

/**
 * Where a finished public image is kept.
 *
 * Four actions crop or scale images in different ways — a cover is
 * cropped to a fixed shape, a gallery photo is only scaled down — but
 * they all end up with JPEG bytes and the same question: where do these
 * go? That question is answered once, here.
 *
 * What comes back is what gets stored on the model: a path for a local
 * image, a full URL for a hosted one. `ImageUrl` reads both, so turning
 * the host on does not strand the images uploaded before it.
 *
 * The private vault — expense receipts and trip documents — does not
 * come through here and is never sent to a host. Those are somebody's
 * tickets and their money, and a hosted address is readable by anybody
 * holding it.
 */
class KeepImage
{
    /**
     * Keep the image and return the value to store on the model.
     *
     * A host that cannot be reached falls back to the local disk rather
     * than failing. Somebody saving a trip should not lose the whole
     * form because an image host was having a bad minute, and an image
     * on the wrong disk is a much smaller problem than a lost save.
     */
    public function __invoke(string $contents, string $directory, string $name): string
    {
        if (config('images.driver') === 'imgbb') {
            $url = (new UploadToImgbb)($contents, $name);

            if ($url !== null) {
                return $url;
            }
        }

        $path = $directory.'/'.$name;

        Storage::disk('public')->put($path, $contents);

        return $path;
    }

    /**
     * Remove a stored image.
     *
     * Only a local image can actually be removed. ImgBB's free API hands
     * back a delete *page* for a person to click, not an endpoint a
     * server can call, so a hosted image stays where it is. Saying so
     * here is better than a silent no-op that reads like a bug later.
     */
    public function delete(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        if (ImageUrl::isRemote($path)) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
