<?php

namespace App\Http\Controllers;

use App\Models\TourPlan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * The landing page: a short pitch and the newest open trips.
     */
    public function __invoke(Request $request): Response
    {
        $trips = TourPlan::query()
            ->open()
            ->forListing()
            ->latest('created_at')
            ->limit(6)
            ->get();

        return Inertia::render('Welcome', [
            'trips' => $trips,
            'isLoggedIn' => $request->user() !== null,
        ]);
    }
}
