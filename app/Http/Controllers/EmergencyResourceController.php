<?php

namespace App\Http\Controllers;

use App\Models\TourPlan;
use App\Support\EmergencyResources;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The emergency numbers and services for a destination.
 *
 * **Everything comes from `config/safety.php`.** Nothing is fetched
 * live, because a number that cannot be checked at the moment it is
 * needed is worse than one a person checked and dated.
 *
 * The date the numbers were reviewed travels with them, and the page
 * shows it. So does the source. A traveller in a strange place is
 * entitled to know when the number was last checked and by what.
 */
class EmergencyResourceController extends Controller
{
    /**
     * The resources for a trip's destination.
     *
     * The trip page carries these in its own safety panel, so this
     * route exists for the trip's own emergency page — a traveller who
     * wants the numbers on their own, without the rest of the panel.
     */
    public function show(Request $request, TourPlan $tour): Response
    {
        return Inertia::render('Emergency/Index', [
            'resources' => EmergencyResources::forDestination($tour->destination),
            'destination' => $tour->destination,
        ]);
    }

    /**
     * The resources for a place, chosen by hand.
     *
     * This is the panel that a traveller can open without a trip, for
     * somewhere they are about to go. It needs no account — the last
     * thing a traveller should have to do in a strange place is sign
     * in.
     */
    public function index(Request $request): Response
    {
        $destination = $request->query('destination');

        $destination = is_string($destination) && trim($destination) !== ''
            ? trim($destination)
            : null;

        return Inertia::render('Emergency/Index', [
            'resources' => EmergencyResources::forDestination($destination),
            'destination' => $destination,
        ]);
    }
}
