<?php

namespace App\Actions;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sending an image to ImgBB and getting its address back.
 *
 * ImgBB is a **public** host: the URL it returns works for anybody who
 * has it, with no sign-in. That is right for the things this app sends
 * there — a trip cover, an avatar, a photo on a post — all of which are
 * already shown publicly. It is the reason the private vault, the
 * expense receipts and trip documents, is never sent here.
 *
 * The upload happens while somebody is saving a form, so a failure must
 * not take the save down with it. Every failure returns null and the
 * caller falls back to the local disk: the image is still kept and the
 * form still saves. The log records what went wrong.
 */
class UploadToImgbb
{
    /**
     * Upload the raw bytes of an image. Returns the public URL, or null
     * if the upload could not be made.
     */
    public function __invoke(string $contents, string $name): ?string
    {
        $key = config('images.imgbb.key');

        if (! is_string($key) || $key === '') {
            // Not configured. The caller keeps the image locally, which
            // is what this app did before there was a host at all.
            return null;
        }

        try {
            $response = Http::timeout((int) config('images.imgbb.timeout', 15))
                ->asMultipart()
                ->attach('image', $contents, $name)
                ->post(config('images.imgbb.endpoint'), array_filter([
                    'key' => $key,
                    'name' => pathinfo($name, PATHINFO_FILENAME),
                    'expiration' => config('images.imgbb.expiration'),
                ], fn (mixed $value): bool => $value !== null));
        } catch (Throwable $e) {
            Log::warning('The image host could not be reached.', [
                'message' => $e->getMessage(),
            ]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('The image host refused an upload.', [
                'status' => $response->status(),
            ]);

            return null;
        }

        // `display_url` is the image itself. `url` is usually the same,
        // but `data.url_viewer` is an HTML page — putting that in an
        // <img> would show nothing at all, so it is never used.
        $url = $response->json('data.display_url') ?? $response->json('data.url');

        if (! is_string($url) || $url === '') {
            Log::warning('The image host returned no address for an upload.');

            return null;
        }

        return $url;
    }
}
