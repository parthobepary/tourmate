<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'avatar', 'bio', 'phone', 'gender', 'city'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The genders a user may pick. Kept here so the form request and the
     * profile form stay in step with one another.
     *
     * @var list<string>
     */
    public const GENDERS = ['male', 'female', 'other'];

    /**
     * @var list<string>
     */
    protected $appends = ['avatar_url', 'initials'];

    /**
     * The trips this user has posted.
     *
     * @return HasMany<TourPlan, $this>
     */
    public function tourPlans(): HasMany
    {
        return $this->hasMany(TourPlan::class);
    }

    /**
     * The trips this user helps plan, but does not own.
     *
     * @return BelongsToMany<TourPlan, $this>
     */
    public function coPlannedTours(): BelongsToMany
    {
        return $this->belongsToMany(TourPlan::class, 'trip_planners')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * The bus bookings this person is keeping track of.
     *
     * @return HasMany<BusBooking, $this>
     */
    public function busBookings(): HasMany
    {
        return $this->hasMany(BusBooking::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Public URL of the uploaded avatar, or null when there isn't one.
     * The front end falls back to initials rather than a placeholder image.
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->avatar
            ? Storage::disk('public')->url($this->avatar)
            : null);
    }

    /**
     * Up to two initials, used by the avatar fallback.
     */
    protected function initials(): Attribute
    {
        return Attribute::get(function (): string {
            // Str::initials() takes the first letter of every word, but the
            // avatar only has room for two.
            $initials = Str::upper(Str::limit(Str::initials((string) $this->name), 2, ''));

            return $initials !== '' ? $initials : '?';
        });
    }

    /**
     * This person, as the front end needs them: enough to draw an avatar
     * and put a name on it.
     *
     * @return array<string, mixed>
     */
    public function toSummaryArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'avatar_url' => $this->avatar_url,
            'initials' => $this->initials,
        ];
    }
}
