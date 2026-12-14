<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\PartnerFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Finding other travellers.
 *
 * The directory is the other half of the trip search: a trip is a place
 * to go, and this is the place to find out who is going.
 *
 * **The rules it works by:**
 *
 * - A person who turns off discovery is not in the directory and not in
 *   anybody's results.
 * - A person who has blocked somebody — or whom somebody has blocked —
 *   is not in the other's results, in either direction.
 * - Only the preferences are public. The email, the phone number and
 *   the exact budget are never sent; a traveller's budget range is shown
 *   as a band, and their contact details are not sent at all.
 * - Nothing protected is matched on, and nothing protected is inferred.
 */
class PartnerController extends Controller
{
    /**
     * The traveller directory.
     */
    public function index(Request $request): Response
    {
        $filters = PartnerFilters::fromRequest($request);

        $viewer = $request->user();

        $travellers = User::query()
            ->tap(fn (Builder $query) => $filters->apply($query))
            ->discoverable()
            ->visibleTo($viewer)
            ->with('travelInterests')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        // The directory reads the travellers through their own shape.
        // The row itself carries the email, the phone number and the
        // password hash, and none of those may ever reach a page that
        // somebody else is reading.
        $travellers->setCollection(
            $travellers->getCollection()
                ->map(fn (User $traveller): array => $this->toDirectoryArray($traveller)),
        );

        return Inertia::render('Partners/Index', [
            'travellers' => $travellers,
            'filters' => $filters->toArray(),
            'travelStyles' => User::travelStyleLabels(),
            'paces' => User::paceLabels(),
            'interests' => PartnerFilters::interests(),
            'cities' => PartnerFilters::cities(),
        ]);
    }

    /**
     * One traveller, as the directory shows them.
     *
     * The name, the city, the photo and the travel preferences are
     * public. The email, the phone number and the password hash are
     * not, and neither is anything else the row happens to carry.
     *
     * @return array<string, mixed>
     */
    private function toDirectoryArray(User $traveller): array
    {
        return [
            ...$traveller->toSummaryArray(),
            'city' => $traveller->city,
            'bio' => $traveller->bio,
            ...$traveller->toPreferencesArray(),
        ];
    }
}
