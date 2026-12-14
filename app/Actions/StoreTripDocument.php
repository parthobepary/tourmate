<?php

namespace App\Actions;

use App\Models\TripDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Puts a travel document on the private disk.
 *
 * A travel document is not a photo — it is a ticket, a confirmation, a
 * passport scan. It belongs to the people on the trip and to nobody
 * else, so it goes on the **private** disk, where it has no public URL,
 * and it is only ever served through a route that checks who is asking.
 *
 * The client never names the file. The name on disk is generated, and
 * the uploaded name is kept only as a label to show the user — so a
 * name with a path separator in it cannot escape the disk.
 *
 * **The extension is checked twice**: once by the form request, and
 * once here. The request can be bypassed by anything that calls this
 * action directly, so the action does not trust it.
 */
class StoreTripDocument
{
    /**
     * The largest document this action accepts, in kilobytes.
     */
    public const MAX_KILOBYTES = 10240;

    /**
     * The extensions a travel document may have.
     *
     * @var list<string>
     */
    public const ALLOWED = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    /**
     * Store the document and return the details to keep on the record.
     *
     * The keys are the document's own column names, so the result can
     * be merged straight into the record.
     *
     * @return array{path: string, original_name: string, size: int, mime_type: ?string}
     */
    public function __invoke(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, self::ALLOWED, true)) {
            abort(422, 'That file type cannot be stored as a travel document.');
        }

        // A file that claims to be small but is not is refused here.
        // The kilobytes are read from the file itself, not from the
        // client.
        $size = (int) $file->getSize();

        if ($size > self::MAX_KILOBYTES * 1024) {
            abort(422, 'That file is too large to store as a travel document.');
        }

        $path = 'trip-documents/'.Str::uuid()->toString().'.'.$extension;

        // The disk is private, so the file is not reachable through a
        // URL and is only served through the authorized download route.
        Storage::disk('private')->put($path, (string) file_get_contents($file->getRealPath()));

        return [
            'path' => $path,
            // The name is only a label. It is never used to build a path.
            'original_name' => Str::limit($file->getClientOriginalName(), 120, ''),
            'size' => $size,
            'mime_type' => $file->getClientMimeType(),
        ];
    }

    /**
     * Whether a category's documents are sensitive.
     *
     * A sensitive document proves who somebody is, so the offline layer
     * will not cache one of them by default.
     */
    public static function isSensitiveCategory(string $category): bool
    {
        return in_array($category, TripDocument::SENSITIVE_CATEGORIES, true);
    }
}
