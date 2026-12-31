<?php

namespace App\Models;

use App\Support\ImageUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Something sold in the shop.
 */
#[Fillable([
    'name',
    'slug',
    'description',
    'photo',
    'price',
    'stock',
    'is_active',
])]
class Product extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['price' => 'integer', 'stock' => 'integer', 'is_active' => 'boolean'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toCardArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'photo_url' => ImageUrl::for($this->photo),
            'price' => $this->price,
            'stock' => $this->stock,
            'is_active' => $this->is_active,
        ];
    }
}
