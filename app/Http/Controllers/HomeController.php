<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\BlogPost;
use App\Models\Destination;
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
            // These are extras under the trips. If one cannot be read,
            // the home page still opens, without them.
            ...rescue(fn (): array => $this->community(), []),
        ]);
    }

    /**
     * The places people wrote about, and the blog.
     *
     * @return array<string, mixed>
     */
    private function community(): array
    {
        $card = fn (Destination $destination): array => $destination->toCardArray();

        return [
            'featured' => Destination::query()->approved()->forCards()
                ->where('is_featured', true)->latest('reviewed_at')->limit(3)->get()->map($card)->all(),
            'popular' => Destination::query()->approved()->forCards()
                ->orderByDesc('views')->limit(6)->get()->map($card)->all(),
            'blogPosts' => BlogPost::query()->published()->latest('published_at')->limit(3)->get()
                ->map(fn (BlogPost $post): array => $post->toCardArray())->all(),
            'ad' => Ad::pick(),
        ];
    }
}
