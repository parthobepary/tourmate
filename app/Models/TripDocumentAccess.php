<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One person's access to one document.
 *
 * The grant is explicit and it is recorded — who was given access, and
 * who gave it. A grant is removed by deleting the row, so access can be
 * taken back, and the row is the audit trail.
 */
#[Fillable([
    'trip_document_id',
    'user_id',
    'granted_by',
])]
class TripDocumentAccess extends Model
{
    /**
     * The table this model lives in.
     *
     * Laravel would resolve `TripDocumentAccess` to
     * `trip_document_accesses`, but the pivot is named
     * `trip_document_access` — so the name is stated here rather than
     * left to the guesswork.
     */
    protected $table = 'trip_document_access';

    /**
     * @return BelongsTo<TripDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(TripDocument::class);
    }

    /**
     * The person who was given access.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The person who granted the access.
     *
     * @return BelongsTo<User, $this>
     */
    public function granter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
