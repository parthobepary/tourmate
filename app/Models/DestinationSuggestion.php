<?php

namespace App\Models;

use App\Support\ImageUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something a reader wants to add to a destination.
 */
#[Fillable([
    'destination_id',
    'user_id',
    'contributor_name',
    'contributor_email',
    'body',
    'photos',
    'status',
    'reviewed_by',
    'reviewed_at',
])]
class DestinationSuggestion extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['photos' => 'array', 'reviewed_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Destination, $this>
     */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toModerationArray(): array
    {
        return [
            'id' => $this->id,
            'destination' => $this->destination?->only(['name', 'slug']),
            'contributor_name' => $this->contributor_name,
            'contributor_email' => $this->contributor_email,
            'body' => $this->body,
            'photo_urls' => array_map(ImageUrl::for(...), $this->photos ?? []),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
