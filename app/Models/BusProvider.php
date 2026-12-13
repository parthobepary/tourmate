<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @use HasFactory<\Database\Factories\BusProviderFactory>
 */
#[Fillable([
    'name',
    'slug',
    'booking_url_template',
    'phone',
    'logo_url',
])]
class BusProvider extends Model
{
    use HasFactory;

    /**
     * @return HasMany<BusService, $this>
     */
    public function services(): HasMany
    {
        // The column is `provider_id`, not the `bus_provider_id` Laravel
        // would infer from the model name, so it is named explicitly.
        return $this->hasMany(BusService::class, 'provider_id');
    }

    /**
     * The operator's own booking site, with the search filled in.
     *
     * The template comes from our own table, so it is trusted — but the
     * URL is built on the server and the client only renders it.
     *
     * The placeholder names are the operator's own, because each site
     * expects its own query keys — Green Line wants `from_city` and
     * `departure_date`, everyone else wants `from` and `date`. Whatever
     * the template asks for is filled from the values passed in.
     *
     * @param  array<string, mixed>  $params
     */
    public function bookingUrl(array $params): string
    {
        $replacements = [];

        foreach ($this->bookingParams($params) as $key => $value) {
            $replacements['{'.$key.'}'] = rawurlencode((string) $value);
        }

        return strtr($this->booking_url_template, $replacements);
    }

    /**
     * The values a booking URL template can fill itself from.
     *
     * Every operator's placeholders are offered here, so a template only
     * has to name the ones its own site uses.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, string>
     */
    public function bookingParams(array $params): array
    {
        $from = (string) ($params['from'] ?? '');
        $to = (string) ($params['to'] ?? '');
        $date = (string) ($params['date'] ?? now()->toDateString());

        return [
            ...$params,
            'from' => $from,
            'to' => $to,
            'date' => $date,
            'from_city' => $from,
            'to_city' => $to,
            'departure_date' => date('d-m-Y', strtotime($date)),
            'transport_type' => '1',
        ];
    }

    /**
     * Whether the operator has a website to book on.
     *
     * Not every operator in the catalogue sells tickets online. The ones
     * that do not are booked at the counter, so the app links to their
     * phone number instead of to a page that does not exist.
     */
    public function hasBookingSite(): bool
    {
        return filled($this->booking_url_template);
    }

    /**
     * Where to send the traveller to book.
     *
     * The operator's own booking site when it has one, and the counter's
     * phone number when it does not.
     *
     * @param  array<string, mixed>  $params
     * @return array{url: string|null, phone: string|null}
     */
    public function bookingLink(array $params): array
    {
        if ($this->hasBookingSite()) {
            return [
                'url' => $this->bookingUrl($params),
                'phone' => null,
            ];
        }

        return [
            'url' => null,
            'phone' => $this->phone,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toListArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'phone' => $this->phone,
            'logo_url' => $this->logo_url,
        ];
    }
}
