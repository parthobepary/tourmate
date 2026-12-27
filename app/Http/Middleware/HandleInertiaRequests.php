<?php

namespace App\Http\Middleware;

use App\Support\Plans;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            // The flash message, so the page can tell the person what
            // happened. Without this the message is written to the
            // session and never seen.
            // Whether the pricing and subscription pages exist.
            'subscriptionsEnabled' => Plans::enabled(),
            'flash' => [
                'success' => $request->session()->get('success'),
                'status' => $request->session()->get('status'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }
}
