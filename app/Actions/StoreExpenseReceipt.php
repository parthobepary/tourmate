<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Puts an expense receipt on the private disk.
 *
 * A receipt is not a photo — it is often a ticket or a till slip, and it
 * belongs to the people on the trip. So it goes on the **private** disk,
 * where it has no public URL, and it is only ever served through a
 * route that checks who is asking.
 *
 * The client never names the file. The name on disk is generated, and
 * the original name is kept only as a label to show the user.
 */
class StoreExpenseReceipt
{
    /**
     * The largest receipt this action accepts, in kilobytes.
     */
    public const MAX_KILOBYTES = 5120;

    /**
     * The extensions a receipt may have.
     *
     * @var list<string>
     */
    public const ALLOWED = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    /**
     * Store the receipt and return the details to keep on the expense.
     *
     * The keys are the expense's own column names, so the result can be
     * merged straight into the record.
     *
     * @return array{receipt_path: string, receipt_name: string, receipt_size: int}
     */
    public function __invoke(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, self::ALLOWED, true)) {
            abort(422, 'That file type cannot be used as a receipt.');
        }

        $path = 'trip-receipts/'.Str::uuid()->toString().'.'.$extension;

        // The disk is private, so the file is not reachable through a
        // URL and is only served through the authorized download route.
        Storage::disk('private')->put($path, (string) file_get_contents($file->getRealPath()));

        return [
            'receipt_path' => $path,
            // The name is only a label. It is never used to build a path,
            // so a name with a path separator in it cannot escape the
            // disk.
            'receipt_name' => Str::limit($file->getClientOriginalName(), 120, ''),
            'receipt_size' => (int) $file->getSize(),
        ];
    }
}
