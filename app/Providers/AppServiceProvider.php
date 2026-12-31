<?php

namespace App\Providers;

use App\Billing\ManualBillingProvider;
use App\Contracts\BillingProvider;
use App\Models\AccommodationListing;
use App\Models\GuideProfile;
use App\Models\TourPlan;
use App\Models\User;
use App\Support\AnthropicClient;
use App\Support\NearbyServiceProvider;
use App\Support\PlaceProvider;
use App\Support\WeatherProvider;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        // The billing provider. Everything above it — the plans, the
        // entitlements, the limits, the webhook — is provider-agnostic,
        // so a real provider is a change of one line here.
        $this->app->singleton(BillingProvider::class, fn (): BillingProvider => new ManualBillingProvider(
            secret: config('billing.secret'),
        ));

        // The client reads its key and model from the config, so nothing
        // outside the config ever touches env().
        $this->app->singleton(AnthropicClient::class, fn (): AnthropicClient => new AnthropicClient(
            apiKey: config('services.anthropic.key'),
            model: (string) config('services.anthropic.model'),
            version: (string) config('services.anthropic.version'),
        ));

        // The place, weather and nearby-service providers all reach the
        // same client. Each one caches what it is told, so a repeated
        // question costs nothing.
        $this->app->singleton(PlaceProvider::class, fn ($app): PlaceProvider => new PlaceProvider(
            client: $app->make(AnthropicClient::class),
        ));

        $this->app->singleton(WeatherProvider::class, fn ($app): WeatherProvider => new WeatherProvider(
            client: $app->make(AnthropicClient::class),
        ));

        $this->app->singleton(NearbyServiceProvider::class, fn ($app): NearbyServiceProvider => new NearbyServiceProvider(
            client: $app->make(AnthropicClient::class),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Somebody already signed in who opens /login or /register is sent
        // to the feed — the same place signing in lands them. Laravel's own
        // default looks for a route named "dashboard" and finds one, so
        // without this the three ways in disagree with each other.
        RedirectIfAuthenticated::redirectUsing(fn (): string => route('posts.index'));

        // The moderator's pages that have no policy of their own.
        Gate::define('moderate', fn (User $user): bool => $user->isModerator());

        // Adding a place, a suggestion, a review, an order, a top-up, an
        // ad or a message. Some of these need no account, so they are
        // held to twenty an hour.
        RateLimiter::for('community', fn (Request $request) => Limit::perHour(20)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are sending too many things at once. Try again later.')
                ->withHeaders($headers)));

        // Trips are addressed by their slug in the URL, so /tours/sajek-hill-trek
        // resolves to the row whose slug is "sajek-hill-trek".
        Route::bind('tour', fn (string $value): ?TourPlan => TourPlan::where('slug', $value)->first());

        // A property is addressed by its slug too, so
        // /accommodations/hotel-valley-view resolves to the listing whose
        // slug is "hotel-valley-view" rather than to a row id.
        Route::bind('property', fn (string $value): ?AccommodationListing => AccommodationListing::where('slug', $value)->first());

        // A guide is addressed by its slug too, so
        // /guides/rahim-ud-doullah resolves to the guide whose slug is
        // "rahim-ud-doullah" rather than to a row id.
        Route::bind('guide', fn (string $value): ?GuideProfile => GuideProfile::where('slug', $value)->first());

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

        // Recording an expense is a write, and a trip's money is shared,
        // so it is limited like the other writes. Thirty an hour is
        // plenty for a group splitting up a trip's costs.
        RateLimiter::for('expenses', fn (Request $request) => Limit::perHour(30)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are adding too many expenses at once. Wait a moment.')
                ->withHeaders($headers)));

        // The itinerary draft costs money on every call, and one draft is
        // plenty for a trip — so five an hour is generous without
        // letting a script run up a bill.
        RateLimiter::for('itinerary-ai', fn (Request $request) => Limit::perHour(5)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => response()
                ->json(['error' => 'You are asking for too many drafts. Try again later.'], 429)
                ->withHeaders($headers)));

        // Writing a post. Ten an hour is plenty for somebody sharing
        // their travels, and it stops a script filling the feed.
        RateLimiter::for('posts', fn (Request $request) => Limit::perHour(10)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are posting too often. Wait a moment.')
                ->withHeaders($headers)));

        // Liking a post is a single tap, so it is easy to tap a hundred
        // times. Sixty an hour is generous and still stops a script.
        RateLimiter::for('likes', fn (Request $request) => Limit::perMinute(40)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are reacting too often. Wait a moment.')
                ->withHeaders($headers)));

        // Writing a comment.
        RateLimiter::for('comments', fn (Request $request) => Limit::perHour(30)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are commenting too often. Wait a moment.')
                ->withHeaders($headers)));

        // Following, unfollowing, blocking and unblocking. These are
        // rare, and a burst of them is either a mistake or a script.
        RateLimiter::for('social', fn (Request $request) => Limit::perHour(30)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are doing too many things at once. Wait a moment.')
                ->withHeaders($headers)));

        // Reporting. Three an hour is plenty — a person who has reported
        // three things in an hour is either in trouble or running a
        // script.
        RateLimiter::for('reports', fn (Request $request) => Limit::perHour(3)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are reporting too often. Try again later.')
                ->withHeaders($headers)));

        // Asking a question and voting on one. Asking is rare — a trip
        // makes a handful of decisions — but voting is a single tap, so
        // it is generous. Sixty an hour covers a group that is choosing
        // between a dozen options and still stops a script.
        RateLimiter::for('polls', fn (Request $request) => Limit::perHour(60)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are answering too many polls at once. Wait a moment.')
                ->withHeaders($headers)));

        // ---- Safety ----------------------------------------------------
        //
        // The help button is the one place where a rate limit must not
        // get in the way. A person in trouble pressing "help" and being
        // told to wait is a failure of the feature, so the limit here
        // is generous enough that no real person will ever reach it —
        // it exists only to stop a script from filling the queue with
        // thousands of alerts.
        RateLimiter::for('sos', fn (Request $request) => Limit::perHour(30)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You have sent a lot of alerts. If this is an emergency, please call the emergency number.')
                ->withHeaders($headers)));

        // Sharing a location writes a position. It is limited tightly,
        // because a position is the most sensitive thing in the app and
        // a script must not be able to write one every second.
        RateLimiter::for('location-share', fn (Request $request) => Limit::perHour(60)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => response()
                ->json(['error' => 'You are updating your location too often. Wait a moment.'], 429)
                ->withHeaders($headers)));

        // Checking in is one tap and people check in often — on arrival,
        // after a walk, before bed. Sixty an hour is generous and still
        // stops a script.
        RateLimiter::for('checkins', fn (Request $request) => Limit::perHour(60)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are checking in too often. Wait a moment.')
                ->withHeaders($headers)));

        // The emergency contact list. It is private, and it changes
        // rarely, so a handful an hour is plenty.
        RateLimiter::for('emergency-contacts', fn (Request $request) => Limit::perHour(20)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are changing your contacts too often. Wait a moment.')
                ->withHeaders($headers)));

        // Looking a place up costs a provider call, and a traveller
        // typing "s" then "sy" then "syl" should not pay for three of
        // them. Twenty an hour is generous for a person and stops a
        // script.
        RateLimiter::for('place-search', fn (Request $request) => Limit::perHour(20)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are searching too often. Wait a moment.')
                ->withHeaders($headers)));

        // Shortlisting a place to stay on a trip is a write, and it is
        // a write that other people on the trip will see. Thirty an
        // hour is generous for a person and stops a script.
        RateLimiter::for('accommodations', fn (Request $request) => Limit::perHour(30)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are changing the shortlist too often. Wait a moment.')
                ->withHeaders($headers)));

        // Asking a guide for a job, cancelling one, writing a review or
        // reporting a guide. These are rare — a trip needs a handful of
        // guides, not a hundred — so a small number a day is plenty.
        // The limit exists mostly to stop a script filling a guide's
        // inbox with requests.
        RateLimiter::for('guide-requests', fn (Request $request) => Limit::perHour(20)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are contacting guides too often. Wait a moment.')
                ->withHeaders($headers)));

        // Putting documents into a trip's vault and sharing them.
        // A trip needs a handful of documents — a ticket, a booking
        // confirmation, a voucher — so thirty an hour is generous for a
        // person and stops a script filling the vault.
        RateLimiter::for('documents', fn (Request $request) => Limit::perHour(30)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn (Request $request, array $headers) => redirect()
                ->back()
                ->with('error', 'You are adding documents too often. Wait a moment.')
                ->withHeaders($headers)));
    }
}
