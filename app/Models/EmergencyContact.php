<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Somebody to call if a trip goes wrong.
 *
 * The contact belongs to the traveller who named it and is private to
 * them. It is shown only to the people they have chosen, and never on
 * a public profile or in the traveller directory.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $phone
 * @property string|null $relationship
 * @property int $position
 */
#[Fillable(['user_id', 'name', 'phone', 'relationship', 'position'])]
class EmergencyContact extends Model
{
    use HasFactory;

    /**
     * Whose contact this is.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The contact, as the person who named it sees it.
     *
     * The phone number is only here because the person who named it
     * may read it back. It is never included in anybody else's copy.
     *
     * @return array<string, mixed>
     */
    public function toOwnArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'relationship' => $this->relationship,
            'position' => $this->position,
        ];
    }
}
