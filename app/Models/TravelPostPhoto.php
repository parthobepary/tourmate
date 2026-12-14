<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'travel_post_id',
    'path',
    'position',
])]
class TravelPostPhoto extends Model
{
    /**
     * Public URL of the photo.
     */
    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => Storage::disk('public')->url($this->path));
    }

    /**
     * @return BelongsTo<TravelPost, $this>
     */
    public function travelPost(): BelongsTo
    {
        return $this->belongsTo(TravelPost::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
        ];
    }
}
