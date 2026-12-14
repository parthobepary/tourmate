<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * A document in a trip's vault.
 *
 * **The file lives on the private disk.** It has no public URL — there is
 * no `Storage::url()` for it anywhere, and the public disk is never
 * written to. A document is only ever served through the download
 * route, and that route checks who is asking, every single time.
 *
 * **The category decides the sensitivity.** A passport, a visa or an
 * identity document is *sensitive*, and the offline layer will not cache
 * one by default. That is not a setting the traveller can accidentally
 * leave on — it is the category's own meaning.
 */
#[Fillable([
    'tour_plan_id',
    'user_id',
    'title',
    'label',
    'category',
    'path',
    'original_name',
    'size',
    'mime_type',
    'is_sensitive',
    'is_offline_enabled',
])]
class TripDocument extends Model
{
    /** @use HasFactory<\Database\Factories\TripDocumentFactory> */
    use HasFactory;

    /**
     * The categories a document can fall into.
     *
     * @var list<string>
     */
    public const CATEGORIES = [
        self::CATEGORY_TICKET,
        self::CATEGORY_BOOKING,
        self::CATEGORY_ITINERARY,
        self::CATEGORY_IDENTITY,
        self::CATEGORY_INSURANCE,
        self::CATEGORY_VOUCHER,
        self::CATEGORY_OTHER,
    ];

    /**
     * A ticket for a bus, a train, a flight or a park.
     */
    public const CATEGORY_TICKET = 'ticket';

    /**
     * A booking confirmation from a hotel, a guesthouse or a guide.
     */
    public const CATEGORY_BOOKING = 'booking';

    /**
     * A printed itinerary, a schedule, a pickup plan.
     */
    public const CATEGORY_ITINERARY = 'itinerary';

    /**
     * A passport, a visa, a permit, an identity document.
     *
     * **These are sensitive.** They are never cached offline by
     * default.
     */
    public const CATEGORY_IDENTITY = 'identity';

    /**
     * An insurance policy.
     */
    public const CATEGORY_INSURANCE = 'insurance';

    /**
     * A voucher, a coupon, a tour credit.
     */
    public const CATEGORY_VOUCHER = 'voucher';

    /**
     * Anything else.
     */
    public const CATEGORY_OTHER = 'other';

    /**
     * The categories whose contents prove who somebody is.
     *
     * A document in one of these is **sensitive**: the offline layer
     * will not cache it unless the traveller asks for it by name, and
     * the vault says so in as many words.
     *
     * @var list<string>
     */
    public const SENSITIVE_CATEGORIES = [
        self::CATEGORY_IDENTITY,
    ];

    /**
     * The labels the category list is shown with.
     *
     * @return array<string, string>
     */
    public static function categoryLabels(): array
    {
        return [
            self::CATEGORY_TICKET => 'Ticket',
            self::CATEGORY_BOOKING => 'Booking confirmation',
            self::CATEGORY_ITINERARY => 'Itinerary',
            self::CATEGORY_IDENTITY => 'Passport or identity document',
            self::CATEGORY_INSURANCE => 'Insurance',
            self::CATEGORY_VOUCHER => 'Voucher',
            self::CATEGORY_OTHER => 'Other',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'is_sensitive' => 'boolean',
            'is_offline_enabled' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<TourPlan, $this>
     */
    public function tourPlan(): BelongsTo
    {
        return $this->belongsTo(TourPlan::class);
    }

    /**
     * The person who put the document in the vault.
     *
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The people who were explicitly given access to this document.
     *
     * @return BelongsToMany<User, $this>
     */
    public function authorisedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'trip_document_access')
            ->withPivot('granted_by')
            ->withTimestamps();
    }

    /**
     * The grants on this document.
     *
     * @return HasMany<\App\Models\TripDocumentAccess, $this>
     */
    public function grants(): HasMany
    {
        return $this->hasMany(TripDocumentAccess::class);
    }

    /**
     * Whether this document's category proves who somebody is.
     */
    public function isSensitive(): bool
    {
        return $this->is_sensitive;
    }

    /**
     * Whether the file is still on the disk.
     *
     * A row can outlive its file — the disk is wiped, a restore fails —
     * so this is asked of the disk rather than assumed from the row.
     */
    public function fileExists(): bool
    {
        return $this->path !== null && Storage::disk('private')->exists($this->path);
    }

    /**
     * The size as it should be shown.
     */
    public function formattedSize(): string
    {
        return static::formatSize((int) $this->size);
    }

    /**
     * A file size a person can read.
     */
    public static function formatSize(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return round($bytes / (1024 * 1024), 1).' MB';
    }

    /**
     * Narrow a query to one trip's documents.
     *
     * @param  Builder<TripDocument>  $query
     */
    #[Scope]
    protected function forTrip(Builder $query, TourPlan $tour): void
    {
        $query->where('tour_plan_id', $tour->id);
    }

    /**
     * The document as the list shows it.
     *
     * The path is **not** in the array. There is no URL to leak, because
     * the file is only ever reached through the download route.
     *
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'label' => $this->label,
            'category' => $this->category,
            'category_label' => self::categoryLabels()[$this->category] ?? $this->category,
            'original_name' => $this->original_name,
            'size' => (int) $this->size,
            'size_display' => $this->formattedSize(),
            'mime_type' => $this->mime_type,
            'is_sensitive' => (bool) $this->is_sensitive,
            'is_offline_enabled' => (bool) $this->is_offline_enabled,
            'uploader' => $this->relationLoaded('uploader')
                ? $this->uploader?->toSummaryArray()
                : null,
            'authorised_user_ids' => $this->relationLoaded('grants')
                ? $this->grants->pluck('user_id')->values()->all()
                : [],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * Remove the file from the disk when the document is deleted.
     *
     * A row without its file is a document that 404s for everybody —
     * and the file itself would sit on the disk forever, holding a
     * passport scan nobody can reach and nobody can remove.
     */
    protected static function booted(): void
    {
        static::deleting(function (TripDocument $document): void {
            if ($document->path !== null) {
                Storage::disk('private')->delete($document->path);
            }
        });
    }
}
