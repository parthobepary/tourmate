<?php

namespace App\Providers;

use App\Models\TourPlan;
use App\Support\AnthropicClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The client reads its key and model from the config, so nothing
        // outside the config ever touches env().
        $this->app->singleton(AnthropicClient::class, fn (): AnthropicClient => new AnthropicClient(
            apiKey: config('services.anthropic.key'),
            model: (string) config('services.anthropic.model'),
            version: (string) config('services.anthropic.version'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Trips are addressed by their slug in the URL, so /tours/sajek-hill-trek
        // resolves to the row whose slug is "sajek-hill-trek".
        Route::bind('tour', fn (string $value): ?TourPlan => TourPlan::where('slug', $value)->first());

        // Chatting is fast, but not that fast. Twenty messages a minute is
        // plenty for a person and stops a script going through the room.
        RateLimiter::for('chat', fn (Request $request) => Limit::perMinute(20)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are sending messages too quickly. Wait a moment.')
                ->withHeaders($headers)));

        // Applying to a trip is rare. Ten an hour stops somebody filling
        // up every trip on the site.
        RateLimiter::for('interests', fn (Request $request) => Limit::perHour(10)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'Too many applications from you. Try again later.')
                ->withHeaders($headers)));

        // Looking after a group — renaming it, muting it, removing somebody
        // — happens a handful of times per trip, so a small number a minute
        // is generous.
        RateLimiter::for('chat-manage', fn (Request $request) => Limit::perMinute(10)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are changing too many things at once. Wait a moment.')
                ->withHeaders($headers)));

        // The AI costs money on every call, so the bus search is limited
        // hard. Ten an hour is plenty for somebody planning a trip.
        RateLimiter::for('bus-search', fn (Request $request) => Limit::perHour(10)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => response()
                ->json(['error' => 'You are searching too often. Try again later.'], 429)
                ->withHeaders($headers)));
    }
}
