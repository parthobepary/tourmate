<?php

namespace App\Models;

use App\Support\ImageUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * A photo of a destination.
 */
#[Fillable([
    'destination_id',
    'path',
    'position',
])]
class DestinationPhoto extends Model
{
    /**
     * Public URL of the photo.
     */
    protected function url(): Attribute
    {
        return Attribute::get(fn (): ?string => ImageUrl::for($this->path));
    }

    /**
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return ['id' => $this->id, 'url' => $this->url];
    }
}
