<?php

use App\Http\Controllers\AccommodationAdminController;
use App\Http\Controllers\AccommodationController;
use App\Http\Controllers\AccommodationProviderController;
use App\Http\Controllers\AccommodationReportController;
use App\Http\Controllers\AdController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BusBookingController;
use App\Http\Controllers\BusServiceController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\EmergencyContactController;
use App\Http\Controllers\EmergencyResourceController;
use App\Http\Controllers\GuideAdminController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\GuideOwnerController;
use App\Http\Controllers\GuideReportController;
use App\Http\Controllers\GuideRequestController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InterestController;
use App\Http\Controllers\LocationShareController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\PostCommentController;
use App\Http\Controllers\PostReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SafetyCheckinController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SiteModerationController;
use App\Http\Controllers\SitePageController;
use App\Http\Controllers\SocialController;
use App\Http\Controllers\SosController;
use App\Http\Controllers\TourPlanController;
use App\Http\Controllers\TravelPostController;
use App\Http\Controllers\TripCompletionController;
use App\Http\Controllers\TripContentController;
use App\Http\Controllers\TripContributionController;
use App\Http\Controllers\TripDocumentController;
use App\Http\Controllers\TripExpenseController;
use App\Http\Controllers\TripItineraryController;
use App\Http\Controllers\TripMapController;
use App\Http\Controllers\TripOfflineController;
use App\Http\Controllers\TripPlannerController;
use App\Http\Controllers\TripPollController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\WeatherController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// The pricing page. Public, because a traveller deciding whether to
// pay for the app must be able to see what the plans are before they
// make an account.
if (config('plans.enabled')) {
    Route::get('/pricing', [BillingController::class, 'index'])->name('pricing.index');
}

/*
|--------------------------------------------------------------------------
| The billing webhook
|--------------------------------------------------------------------------
|
| The provider calls this when something happens with a payment. It is
| **not** behind the sign-in middleware — the provider is not signed in
| — and it is exempt from the CSRF token, because a CSRF token is a
| thing a browser has and a webhook does not.
|
| What protects it is the **signature**: the callback is refused
| unless it carries a valid signature over the raw body. A callback
| without one is refused with a 403 and nothing is written.
|
| It lives outside the `auth` group on purpose. A route that required
| a sign-in would mean the provider could never reach it.
|
*/
Route::post('/billing/webhook', [BillingController::class, 'webhook'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('billing.webhook');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Browsing trips is public.
Route::get('/tours', [TourPlanController::class, 'index'])->name('tours.index');

// The traveller directory. It is public — a traveller looking for
// somebody to go with does not need an account to read the list — but
// every profile in it is filtered by its own discovery setting.
Route::get('/travellers', [PartnerController::class, 'index'])->name('partners.index');

// The bus catalogue. Public, because a traveller looking for a bus does
// not need an account to read the timetable.
Route::get('/buses', [BusServiceController::class, 'index'])->name('buses.index');

// The emergency numbers. Public, because the last thing a traveller
// should have to do in a strange place is sign in. They come from the
// config and carry the date they were last checked.
Route::get('/emergency', [EmergencyResourceController::class, 'index'])
    ->name('emergency.index');

// The travel feed. It is public — a traveller looking for stories does
// not need an account to read them — but every post in it is filtered
// by its own visibility before it is shown.
Route::get('/feed', [TravelPostController::class, 'index'])->name('posts.index');

// ---- Places and weather ----------------------------------------------
//
// Finding places, and the weather for where the trip is going.
//
// The place search is public, because a traveller looking for a place
// to visit does not need an account to read about it. Saving a place
// does need one — the wishlist belongs to somebody.
Route::get('/places', [PlaceController::class, 'index'])->name('places.index');
Route::get('/places/{name}', [PlaceController::class, 'show'])->name('places.show');

// The forecast. Public for the same reason the search is.
Route::get('/weather', [WeatherController::class, 'show'])->name('weather.show');

// ---- Accommodation ---------------------------------------------------
//
// Somewhere to stay.
//
// The search is public, because a traveller looking for a place to
// sleep does not need an account to read about it. Shortlisting it on
// a trip does need one — the shortlist belongs to a group.
//
// A listing that a moderator has not approved is never in the search
// and never at a direct link.
Route::get('/accommodations', [AccommodationController::class, 'index'])
    ->name('accommodations.index');
// The property is addressed by its slug, the same way a trip is. The
// parameter is named `property` rather than `listing` so that the
// moderation routes below can keep using the row id.
Route::get('/accommodations/{property}', [AccommodationController::class, 'show'])
    ->name('accommodations.show');

// ---- Local tour guides ------------------------------------------------
//
// The search is public, because a traveller looking for somebody to show
// them around does not need an account to read about them. Sending a
// request does need one.
//
// A guide that a moderator has not approved is never in the search and
// never at a direct link.
//
// The guide is addressed by its slug. The parameter is named `guide`
// rather than `profile` so that the moderation routes below can keep
// using the row id.
Route::get('/guides', [GuideController::class, 'index'])
    ->name('guides.index');
Route::get('/guides/{guide}', [GuideController::class, 'show'])
    ->name('guides.show');

Route::middleware('auth')->group(function () {
    // Declared before /tours/{tour} so the literal path wins over the slug.
    Route::get('/tours/create', [TourPlanController::class, 'create'])->name('tours.create');
    Route::post('/tours', [TourPlanController::class, 'store'])->name('tours.store');
    Route::get('/tours/{tour}/edit', [TourPlanController::class, 'edit'])->name('tours.edit');
    Route::patch('/tours/{tour}', [TourPlanController::class, 'update'])->name('tours.update');
    Route::delete('/tours/{tour}', [TourPlanController::class, 'destroy'])->name('tours.destroy');

    // The trip's board: ticking off the checklist and claiming a job.
    Route::patch('/tours/{tour}/checklist/{item}', [TripContentController::class, 'toggleChecklist'])
        ->name('tours.checklist.toggle');
    Route::patch('/tours/{tour}/tasks/{task}', [TripContentController::class, 'updateTask'])
        ->name('tours.tasks.update');

    // The questions put to the group. Only a planner may ask one; the
    // whole trip may answer it.
    Route::post('/tours/{tour}/polls', [TripPollController::class, 'store'])
        ->middleware('throttle:polls')
        ->name('tours.polls.store');
    Route::patch('/tours/{tour}/polls/{poll}/vote', [TripPollController::class, 'vote'])
        ->middleware('throttle:polls')
        ->name('tours.polls.vote');
    Route::patch('/tours/{tour}/polls/{poll}/close', [TripPollController::class, 'close'])
        ->name('tours.polls.close');
    Route::delete('/tours/{tour}/polls/{poll}', [TripPollController::class, 'destroy'])
        ->name('tours.polls.destroy');

    // The trip's plan: the day-by-day itinerary, the stops inside each
    // day, the budget the group expects and the remarks on it.
    Route::get('/tours/{tour}/itinerary', [TripItineraryController::class, 'index'])
        ->name('tours.itinerary.index');
    Route::post('/tours/{tour}/itinerary/days/{day}/stops', [TripItineraryController::class, 'storeStop'])
        ->name('tours.itinerary.stops.store');
    Route::patch('/tours/{tour}/itinerary/stops/{stop}', [TripItineraryController::class, 'updateStop'])
        ->name('tours.itinerary.stops.update');
    Route::delete('/tours/{tour}/itinerary/stops/{stop}', [TripItineraryController::class, 'destroyStop'])
        ->name('tours.itinerary.stops.destroy');
    Route::patch('/tours/{tour}/itinerary/stops/{stop}/move', [TripItineraryController::class, 'moveStop'])
        ->name('tours.itinerary.stops.move');
    Route::post('/tours/{tour}/itinerary/comments', [TripItineraryController::class, 'storeComment'])
        ->name('tours.itinerary.comments.store');
    Route::patch('/tours/{tour}/itinerary/comments/{comment}', [TripItineraryController::class, 'resolveComment'])
        ->name('tours.itinerary.comments.resolve');
    Route::delete('/tours/{tour}/itinerary/comments/{comment}', [TripItineraryController::class, 'destroyComment'])
        ->name('tours.itinerary.comments.destroy');
    Route::post('/tours/{tour}/itinerary/budget', [TripItineraryController::class, 'saveEstimate'])
        ->name('tours.itinerary.budget.store');
    Route::delete('/tours/{tour}/itinerary/budget', [TripItineraryController::class, 'destroyEstimate'])
        ->name('tours.itinerary.budget.destroy');

    // The AI that drafts a plan. It runs on a separate POST so a page
    // refresh does not spend a call, and what it returns is a draft —
    // nothing is saved without the user confirming it.
    Route::post('/tours/{tour}/itinerary/suggest', [TripItineraryController::class, 'suggest'])
        ->middleware('throttle:itinerary-ai')
        ->name('tours.itinerary.suggest');

    // Handing a draft to the composer. The draft waits in the session
    // for one request, and the edit page picks it up. Nothing is saved
    // to the trip until the user saves the form.
    Route::post('/tours/{tour}/itinerary/draft', [TripItineraryController::class, 'keepDraft'])
        ->name('tours.itinerary.draft');

    // The trip's shared money. The list, the balances and the
    // settlements, plus adding, changing and removing an expense.
    Route::get('/tours/{tour}/expenses', [TripExpenseController::class, 'index'])
        ->name('tours.expenses.index');
    Route::post('/tours/{tour}/expenses', [TripExpenseController::class, 'store'])
        ->middleware('throttle:expenses')
        ->name('tours.expenses.store');
    Route::patch('/tours/{tour}/expenses/{expense}', [TripExpenseController::class, 'update'])
        ->middleware('throttle:expenses')
        ->name('tours.expenses.update');
    Route::delete('/tours/{tour}/expenses/{expense}', [TripExpenseController::class, 'destroy'])
        ->name('tours.expenses.destroy');

    // The receipt and the spreadsheet. The receipt is on the private
    // disk, so it is served through a route that checks who is asking.
    Route::get('/tours/{tour}/expenses/{expense}/receipt', [TripExpenseController::class, 'receipt'])
        ->name('tours.expenses.receipt');
    Route::get('/tours/{tour}/expenses-export', [TripExpenseController::class, 'export'])
        ->name('tours.expenses.export');

    // ---- The common fund ------------------------------------------------
    //
    // The jomar khata: money the group hands in, as opposed to money it
    // spends. It is shown on the expense page beside the spending, and
    // it is gated by the same trip policy.
    Route::post('/tours/{tour}/contributions', [TripContributionController::class, 'store'])
        ->middleware('throttle:expenses')
        ->name('tours.contributions.store');
    Route::patch('/tours/{tour}/contributions/{contribution}', [TripContributionController::class, 'update'])
        ->middleware('throttle:expenses')
        ->name('tours.contributions.update');
    Route::delete('/tours/{tour}/contributions/{contribution}', [TripContributionController::class, 'destroy'])
        ->name('tours.contributions.destroy');

    // ---- Closing a trip off ---------------------------------------------
    //
    // The planner says the trip happened and confirms who actually
    // travelled. Those confirmations are what the standing on a
    // traveller's profile is counted from.
    Route::post('/tours/{tour}/complete', [TripCompletionController::class, 'store'])
        ->name('tours.complete.store');
    Route::delete('/tours/{tour}/complete', [TripCompletionController::class, 'destroy'])
        ->name('tours.complete.destroy');

    // ---- Travel documents ----------------------------------------------
    //
    // The trip's private vault: tickets, booking confirmations, PDFs
    // and images.
    //
    // The file is on the private disk, so it has no public URL. Every
    // read goes through a route that checks who is asking, and the
    // check happens again on every download.
    Route::get('/tours/{tour}/documents', [TripDocumentController::class, 'index'])
        ->name('tours.documents.index');
    Route::post('/tours/{tour}/documents', [TripDocumentController::class, 'store'])
        ->middleware('throttle:documents')
        ->name('tours.documents.store');
    Route::patch('/tours/{tour}/documents/{document}', [TripDocumentController::class, 'update'])
        ->middleware('throttle:documents')
        ->name('tours.documents.update');
    Route::delete('/tours/{tour}/documents/{document}', [TripDocumentController::class, 'destroy'])
        ->name('tours.documents.destroy');

    // The download. The authorization is re-checked on every request.
    Route::get('/tours/{tour}/documents/{document}/download', [TripDocumentController::class, 'download'])
        ->name('tours.documents.download');

    // Who may open it. A grant is explicit and it can be taken back.
    Route::post('/tours/{tour}/documents/{document}/share', [TripDocumentController::class, 'share'])
        ->middleware('throttle:documents')
        ->name('tours.documents.share');
    Route::delete('/tours/{tour}/documents/{document}/share/{user}', [TripDocumentController::class, 'unshare'])
        ->name('tours.documents.unshare');

    // ---- Offline access -----------------------------------------------
    //
    // The trip's plan, in a shape the client may cache.
    //
    // The **server** decides what may be cached: the itinerary, the
    // places, the tasks, the checklist, and the non-sensitive
    // documents the traveller asked for. A passport scan is never in
    // the bundle, and the client is not asked to filter one out — the
    // bundle never contains it in the first place.
    Route::get('/tours/{tour}/offline', [TripOfflineController::class, 'show'])
        ->name('tours.offline.show');
    Route::post('/tours/{tour}/offline/sync', [TripOfflineController::class, 'sync'])
        ->name('tours.offline.sync');
    Route::get('/tours/{tour}/offline/status', [TripOfflineController::class, 'status'])
        ->name('tours.offline.status');
    Route::delete('/tours/{tour}/offline', [TripOfflineController::class, 'destroy'])
        ->name('tours.offline.destroy');

    // Who is helping to plan the trip.
    Route::post('/tours/{tour}/planners', [TripPlannerController::class, 'store'])
        ->name('tours.planners.store');
    Route::delete('/tours/{tour}/planners/{user}', [TripPlannerController::class, 'destroy'])
        ->name('tours.planners.destroy');
    Route::get('/tours/{tour}/planners/search', [TripPlannerController::class, 'search'])
        ->name('tours.planners.search');

    // ---- Safety -------------------------------------------------------
    //
    // Where somebody is, for a while, for the people they name.
    //
    // The share is written by the server with an expiry the browser
    // does not choose, and the people who may read it are the ones
    // the traveller named. Starting a share again updates the same
    // row, so there is never a trail of where somebody has been.
    Route::get('/tours/{tour}/location', [LocationShareController::class, 'index'])
        ->name('tours.location.index');
    Route::get('/tours/{tour}/location/mine', [LocationShareController::class, 'show'])
        ->name('tours.location.mine');
    Route::post('/tours/{tour}/location', [LocationShareController::class, 'store'])
        ->middleware('throttle:location-share')
        ->name('tours.location.store');
    Route::delete('/tours/{tour}/location', [LocationShareController::class, 'destroy'])
        ->name('tours.location.destroy');

    // "Did you get there?" — one tap, and three answers.
    Route::get('/tours/{tour}/checkins', [SafetyCheckinController::class, 'index'])
        ->name('tours.checkins.index');
    Route::post('/tours/{tour}/checkins', [SafetyCheckinController::class, 'store'])
        ->middleware('throttle:checkins')
        ->name('tours.checkins.store');

    // The help button. It tells the people the traveller names. It
    // does not contact anybody outside the app, and the page says so.
    Route::get('/tours/{tour}/sos', [SosController::class, 'index'])
        ->name('tours.sos.index');
    Route::post('/tours/{tour}/sos', [SosController::class, 'store'])
        ->middleware('throttle:sos')
        ->name('tours.sos.store');
    Route::post('/tours/{tour}/sos/resolve', [SosController::class, 'resolve'])
        ->name('tours.sos.resolve');

    // The emergency numbers for a destination. They come from the
    // config and carry the date they were last checked.
    Route::get('/tours/{tour}/emergency', [EmergencyResourceController::class, 'show'])
        ->name('tours.emergency.show');

    // ---- Places and the map -------------------------------------------
    //
    // The trip on a map, and the places on it.
    //
    // The map is drawn from the trip's own places. A place with no
    // position is not given a made-up one — it is simply not pinned.
    Route::get('/tours/{tour}/map', [TripMapController::class, 'show'])
        ->name('tours.map.show');
    Route::post('/tours/{tour}/map/enrich', [TripMapController::class, 'enrich'])
        ->middleware('throttle:place-search')
        ->name('tours.map.enrich');

    // The weather for where the trip is going, over the trip's dates.
    Route::get('/tours/{tour}/weather', [WeatherController::class, 'forTrip'])
        ->name('tours.weather.show');

    // Putting a place on a trip's list, or on the traveller's own
    // wishlist. The wishlist is private — it is never on a trip page.
    Route::post('/tours/{tour}/places', [PlaceController::class, 'storeOnTrip'])
        ->middleware('throttle:place-search')
        ->name('tours.places.store');
    Route::post('/places/saved', [PlaceController::class, 'storeOnWishlist'])
        ->middleware('throttle:place-search')
        ->name('places.saved.store');
    Route::delete('/places/{place}/saved', [PlaceController::class, 'destroyFromWishlist'])
        ->name('places.saved.destroy');
    Route::get('/my-places', [PlaceController::class, 'wishlist'])
        ->name('places.saved.list');

    // ---- Accommodation ------------------------------------------------
    //
    // The group's shortlist of places to stay, and the comparison
    // table they decide from.
    //
    // A shortlist is **not** a booking. Nothing here reserves a room,
    // and the trip page says so.
    Route::post('/tours/{tour}/accommodations', [AccommodationController::class, 'storeOnTrip'])
        ->middleware('throttle:accommodations')
        ->name('tours.accommodations.store');
    Route::delete('/tours/{tour}/accommodations/{listing}', [AccommodationController::class, 'destroyFromTrip'])
        ->middleware('throttle:accommodations')
        ->name('tours.accommodations.destroy');
    Route::get('/tours/{tour}/accommodations/compare', [AccommodationController::class, 'compare'])
        ->name('tours.accommodations.compare');

    // Reporting a listing whose price or details are wrong.
    Route::post('/accommodations/{listing}/reports', [AccommodationReportController::class, 'store'])
        ->middleware('throttle:reports')
        ->name('accommodations.reports.store');

    // ---- The provider's own side ---------------------------------------
    //
    // A provider may edit their own listing and nothing else. They may
    // not approve it, and they may not mark their own price as
    // verified — that check is a moderator's job.
    Route::get('/my-accommodations', [AccommodationProviderController::class, 'index'])
        ->name('accommodations.provider.index');
    Route::get('/accommodation-providers/{provider}', [AccommodationController::class, 'providerDashboard'])
        ->name('accommodations.provider.show');
    Route::patch('/accommodation-providers/{provider}', [AccommodationProviderController::class, 'update'])
        ->name('accommodations.provider.update');
    Route::post('/accommodation-providers/{provider}/listings', [AccommodationProviderController::class, 'storeListing'])
        ->name('accommodations.provider.listings.store');
    Route::patch('/accommodation-listings/{listing}', [AccommodationProviderController::class, 'updateListing'])
        ->name('accommodations.provider.listings.update');

    // ---- The moderator's side ------------------------------------------
    //
    // Approving a listing and verifying a price are moderator-only.
    // A provider cannot do either, or the check would be worth nothing.
    Route::get('/moderation/accommodations', [AccommodationAdminController::class, 'index'])
        ->name('moderation.accommodations.index');
    Route::get('/moderation/accommodation-reports', [AccommodationAdminController::class, 'reports'])
        ->name('moderation.accommodation-reports.index');
    Route::post('/moderation/accommodations', [AccommodationAdminController::class, 'store'])
        ->name('moderation.accommodations.store');
    Route::post('/moderation/accommodations/{listing}/approve', [AccommodationAdminController::class, 'approve'])
        ->name('moderation.accommodations.approve');
    Route::post('/moderation/accommodations/{listing}/unapprove', [AccommodationAdminController::class, 'unapprove'])
        ->name('moderation.accommodations.unapprove');
    Route::post('/moderation/accommodations/{listing}/verify-price', [AccommodationAdminController::class, 'verifyPrice'])
        ->name('moderation.accommodations.verify-price');
    Route::post('/moderation/accommodations/{listing}/unverify-price', [AccommodationAdminController::class, 'unverifyPrice'])
        ->name('moderation.accommodations.unverify-price');
    Route::delete('/moderation/accommodations/{listing}', [AccommodationAdminController::class, 'destroy'])
        ->name('moderation.accommodations.destroy');
    Route::patch('/moderation/accommodation-reports/{report}', [AccommodationAdminController::class, 'resolveReport'])
        ->name('moderation.accommodation-reports.update');

    // ---- Local tour guides ----------------------------------------------
    //
    // Sending a guide a request. A request is **not** a booking: no
    // payment moves, nothing is reserved, and the status says exactly
    // what has happened.
    Route::post('/guides/{guide}/requests', [GuideController::class, 'storeRequest'])
        ->middleware('throttle:guide-requests')
        ->name('guides.requests.store');

    // Reporting a guide, or raising a dispute about a job.
    Route::post('/guides/{guide}/reports', [GuideReportController::class, 'store'])
        ->middleware('throttle:reports')
        ->name('guides.reports.store');

    // The traveller's own requests. Only they and the guide may see a
    // request.
    Route::get('/my-guide-requests', [GuideRequestController::class, 'index'])
        ->name('guides.requests.index');
    Route::get('/my-guide-requests/{bookingRequest}', [GuideRequestController::class, 'show'])
        ->name('guides.requests.show');
    Route::post('/my-guide-requests/{bookingRequest}/cancel', [GuideRequestController::class, 'cancel'])
        ->middleware('throttle:guide-requests')
        ->name('guides.requests.cancel');
    Route::post('/my-guide-requests/{bookingRequest}/complete', [GuideRequestController::class, 'complete'])
        ->name('guides.requests.complete');
    Route::post('/my-guide-requests/{bookingRequest}/review', [GuideRequestController::class, 'storeReview'])
        ->middleware('throttle:guide-requests')
        ->name('guides.requests.review.store');

    // ---- The guide's own side -------------------------------------------
    //
    // A guide may edit their own listing and nothing else. They may not
    // approve it, and they may not mark their own rate as checked —
    // that check is a moderator's job.
    Route::get('/my-guides', [GuideOwnerController::class, 'index'])
        ->name('guides.owner.index');
    // Applying to be a guide. The listing starts unapproved.
    Route::post('/my-guides', [GuideOwnerController::class, 'store'])
        ->middleware('throttle:guide-requests')
        ->name('guides.owner.store');
    Route::get('/my-guides/{guide}', [GuideOwnerController::class, 'show'])
        ->name('guides.owner.show');
    Route::patch('/my-guides/{guide}', [GuideOwnerController::class, 'update'])
        ->name('guides.owner.update');
    Route::post('/my-guides/{guide}/services', [GuideOwnerController::class, 'storeService'])
        ->name('guides.owner.services.store');
    Route::patch('/my-guides/{guide}/services/{service}', [GuideOwnerController::class, 'updateService'])
        ->name('guides.owner.services.update');
    Route::delete('/my-guides/{guide}/services/{service}', [GuideOwnerController::class, 'destroyService'])
        ->name('guides.owner.services.destroy');
    Route::post('/my-guides/{guide}/requests/{bookingRequest}/accept', [GuideOwnerController::class, 'acceptRequest'])
        ->name('guides.owner.requests.accept');
    Route::post('/my-guides/{guide}/requests/{bookingRequest}/decline', [GuideOwnerController::class, 'declineRequest'])
        ->name('guides.owner.requests.decline');

    // ---- The moderator's side -------------------------------------------
    //
    // Approving a listing and checking a rate are moderator-only. A
    // guide cannot do either, or the check would be worth nothing.
    Route::get('/moderation/guides', [GuideAdminController::class, 'index'])
        ->name('moderation.guides.index');
    Route::get('/moderation/guide-reports', [GuideAdminController::class, 'reports'])
        ->name('moderation.guide-reports.index');
    Route::get('/moderation/guide-reviews', [GuideAdminController::class, 'reviews'])
        ->name('moderation.guide-reviews.index');
    Route::post('/moderation/guides', [GuideAdminController::class, 'store'])
        ->name('moderation.guides.store');
    Route::post('/moderation/guides/{guide}/approve', [GuideAdminController::class, 'approve'])
        ->name('moderation.guides.approve');
    Route::post('/moderation/guides/{guide}/unapprove', [GuideAdminController::class, 'unapprove'])
        ->name('moderation.guides.unapprove');
    Route::post('/moderation/guides/{guide}/verify-rate', [GuideAdminController::class, 'verifyRate'])
        ->name('moderation.guides.verify-rate');
    Route::post('/moderation/guides/{guide}/unverify-rate', [GuideAdminController::class, 'unverifyRate'])
        ->name('moderation.guides.unverify-rate');
    Route::delete('/moderation/guides/{guide}', [GuideAdminController::class, 'destroy'])
        ->name('moderation.guides.destroy');
    Route::post('/moderation/guide-services/{service}/verify-price', [GuideAdminController::class, 'verifyServicePrice'])
        ->name('moderation.guide-services.verify-price');
    Route::patch('/moderation/guide-reports/{report}', [GuideAdminController::class, 'resolveReport'])
        ->name('moderation.guide-reports.update');
    Route::patch('/moderation/guide-reviews/{review}', [GuideAdminController::class, 'toggleReview'])
        ->name('moderation.guide-reviews.update');

    // The traveller's own emergency contacts. Private to them. The form
    // lives on the profile page, so this address leads there rather
    // than to a second copy of the same list.
    Route::get('/emergency-contacts', fn () => redirect()->route('profile.edit'))
        ->name('emergency-contacts.index');
    Route::post('/emergency-contacts', [EmergencyContactController::class, 'store'])
        ->middleware('throttle:emergency-contacts')
        ->name('emergency-contacts.store');
    Route::patch('/emergency-contacts/{contact}', [EmergencyContactController::class, 'update'])
        ->middleware('throttle:emergency-contacts')
        ->name('emergency-contacts.update');
    Route::delete('/emergency-contacts/{contact}', [EmergencyContactController::class, 'destroy'])
        ->name('emergency-contacts.destroy');

    // The AI that ranks and explains the services. It runs on a separate
    // POST so a page refresh does not spend a call.
    Route::post('/buses/suggest', [BusServiceController::class, 'suggest'])
        ->middleware('throttle:bus-search')
        ->name('buses.suggest');

    // The live web check. It runs a search and returns what it finds,
    // clearly marked as unverified.
    Route::post('/buses/live-check', [BusServiceController::class, 'liveCheck'])
        ->middleware('throttle:bus-search')
        ->name('buses.live-check');

    // The traveller's own panel of bus bookings. There is no e-ticket
    // here: the app records the intent and links to the operator.
    Route::post('/buses/{service}/bookings', [BusBookingController::class, 'store'])
        ->name('buses.bookings.store');
    Route::patch('/bus-bookings/{booking}', [BusBookingController::class, 'update'])
        ->name('bus-bookings.update');
    Route::delete('/bus-bookings/{booking}', [BusBookingController::class, 'destroy'])
        ->name('bus-bookings.destroy');

    // Applying to join a trip.
    Route::post('/tours/{tour}/interests', [InterestController::class, 'store'])
        ->middleware('throttle:interests')
        ->name('interests.store');

    // The planner's applicant list. Only the planner can reach it.
    Route::get('/tours/{tour}/interests', [InterestController::class, 'index'])->name('interests.index');
    Route::patch('/interests/{interest}', [InterestController::class, 'update'])->name('interests.update');
    Route::delete('/interests/{interest}', [InterestController::class, 'destroy'])->name('interests.destroy');

    // The travel feed — writing, reading and acting on posts.
    Route::get('/posts/create', [TravelPostController::class, 'create'])->name('posts.create');
    Route::post('/posts', [TravelPostController::class, 'store'])
        ->middleware('throttle:posts')
        ->name('posts.store');
    Route::get('/posts/{post}/edit', [TravelPostController::class, 'edit'])->name('posts.edit');
    Route::patch('/posts/{post}', [TravelPostController::class, 'update'])
        ->middleware('throttle:posts')
        ->name('posts.update');
    Route::delete('/posts/{post}', [TravelPostController::class, 'destroy'])->name('posts.destroy');

    // Liking a post. The two directions are separate routes so the
    // button can say which one it will do.
    Route::post('/posts/{post}/like', [TravelPostController::class, 'like'])
        ->middleware('throttle:likes')
        ->name('posts.like');
    Route::delete('/posts/{post}/like', [TravelPostController::class, 'unlike'])
        ->middleware('throttle:likes')
        ->name('posts.unlike');

    // The comments on a post, and the replies to them.
    Route::get('/posts/{post}/comments', [PostCommentController::class, 'index'])->name('posts.comments.index');
    Route::post('/posts/{post}/comments', [PostCommentController::class, 'store'])
        ->middleware('throttle:comments')
        ->name('posts.comments.store');
    Route::patch('/comments/{comment}', [PostCommentController::class, 'update'])
        ->middleware('throttle:comments')
        ->name('comments.update');
    Route::delete('/comments/{comment}', [PostCommentController::class, 'destroy'])->name('comments.destroy');

    // Following and blocking people.
    Route::post('/users/{user}/follow', [SocialController::class, 'store'])
        ->middleware('throttle:social')
        ->name('users.follow');
    Route::delete('/users/{user}/follow', [SocialController::class, 'destroy'])
        ->middleware('throttle:social')
        ->name('users.unfollow');
    Route::post('/users/{user}/block', [SocialController::class, 'block'])
        ->middleware('throttle:social')
        ->name('users.block');
    Route::delete('/users/{user}/block', [SocialController::class, 'unblock'])
        ->middleware('throttle:social')
        ->name('users.unblock');

    // Reporting something. A report may be about a post, a comment or
    // a person, so it is one route with three optional subjects.
    Route::post('/reports', [PostReportController::class, 'store'])
        ->middleware('throttle:reports')
        ->name('reports.store');

    // The reports queue, for a moderator.
    Route::get('/moderation/reports', [PostReportController::class, 'index'])->name('moderation.reports');
    Route::patch('/reports/{report}', [PostReportController::class, 'update'])
        ->name('moderation.reports.update');
});

Route::get('/tours/{tour}', [TourPlanController::class, 'show'])->name('tours.show');

// A single post. It is public, because a public post should be
// readable by a link — but the controller refuses to show a post the
// reader is not allowed to see.
Route::get('/posts/{post}', [TravelPostController::class, 'show'])->name('posts.show');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// The notification centre. Everything here is the person's own rows —
// the controller scopes every query by the signed-in id.
Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    // The bell's own feed. Plain JSON, on its own route — the page
    // above answers with the Inertia shell, and mixing the two shapes
    // on one route is how a bell ends up reading `page.props` from a
    // JSON body and showing nothing.
    Route::get('/notifications/list', [NotificationController::class, 'list'])->name('notifications.list');
    Route::get('/notifications/preferences', [NotificationController::class, 'preferences'])
        ->name('notifications.preferences');
    Route::patch('/notifications/preferences', [NotificationController::class, 'updatePreferences'])
        ->name('notifications.preferences.update');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])
        ->name('notifications.read');
    Route::patch('/notifications/read-all', [NotificationController::class, 'readAll'])
        ->name('notifications.read-all');
});

// The person's own subscription, and the receipts. Starting a plan
// starts a trial — nothing is charged, and no paid access is unlocked
// by the request. The paid access comes from the provider's verified
// callback.
// Not registered while subscriptions are switched off.
Route::middleware('auth')->group(function () {
    if (! config('plans.enabled')) {
        return;
    }

    Route::get('/billing/subscription', [BillingController::class, 'subscription'])
        ->name('billing.subscription');
    Route::post('/billing/subscribe', [BillingController::class, 'subscribe'])
        ->name('billing.subscribe');
    Route::post('/billing/cancel', [BillingController::class, 'cancel'])
        ->name('billing.cancel');
});

// Chat. Every route checks that the person is a member of the room.
Route::middleware('auth')->group(function () {
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/{conversation}', [ChatController::class, 'show'])->name('chat.show');
    Route::post('/chat/{conversation}/messages', [ChatController::class, 'store'])
        ->middleware('throttle:chat')
        ->name('chat.messages.store');
    Route::patch('/chat/{conversation}/polls/{message}', [ChatController::class, 'claimPollOption'])
        ->middleware('throttle:chat')
        ->name('chat.polls.claim');
    Route::post('/chat/{conversation}/read', [ChatController::class, 'read'])->name('chat.read');
    Route::post('/chat/{conversation}/mute', [ChatController::class, 'mute'])
        ->middleware('throttle:chat-manage')
        ->name('chat.mute');
    Route::patch('/chat/{conversation}/rename', [ChatController::class, 'rename'])
        ->middleware('throttle:chat-manage')
        ->name('chat.rename');
    Route::delete('/chat/{conversation}/members/{user}', [ChatController::class, 'removeMember'])
        ->middleware('throttle:chat-manage')
        ->name('chat.members.remove');
});

// Public profile. Declared after /profile so the literal route wins.
Route::get('/profile/{user:uuid}', [ProfileController::class, 'show'])->name('profile.show');

// ---- Destinations, blog, shop and the pages about Pothik --------------
//
// Reading is public. Adding a destination, or something to one, needs no
// account either, because the people who know a place best may not have
// one; a moderator reads everything before it goes up.
Route::get('/destinations', [DestinationController::class, 'index'])->name('destinations.index');
// Declared before /destinations/{destination} so the literal path wins.
Route::get('/destinations/create', [DestinationController::class, 'create'])->name('destinations.create');
Route::post('/destinations', [DestinationController::class, 'store'])
    ->middleware('throttle:community')
    ->name('destinations.store');
Route::get('/destinations/{destination:slug}', [DestinationController::class, 'show'])->name('destinations.show');
Route::post('/destinations/{destination:slug}/suggestions', [DestinationController::class, 'storeSuggestion'])
    ->middleware('throttle:community')
    ->name('destinations.suggestions.store');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');

Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/{product:slug}', [ShopController::class, 'show'])->name('shop.show');

Route::get('/about', [SitePageController::class, 'about'])->name('about');
Route::get('/privacy-policy', [SitePageController::class, 'privacy'])->name('privacy');
Route::get('/contact', [SitePageController::class, 'contact'])->name('contact');
Route::post('/contact', [SitePageController::class, 'storeMessage'])
    ->middleware('throttle:community')
    ->name('contact.store');

Route::middleware('auth')->group(function () {
    Route::get('/my-destinations', [DestinationController::class, 'mine'])->name('destinations.mine');
    Route::get('/destinations/{destination:slug}/edit', [DestinationController::class, 'edit'])->name('destinations.edit');
    Route::patch('/destinations/{destination:slug}', [DestinationController::class, 'update'])->name('destinations.update');
    Route::delete('/destinations/{destination:slug}', [DestinationController::class, 'destroy'])->name('destinations.destroy');
    Route::post('/destinations/{destination:slug}/interest', [DestinationController::class, 'toggleInterest'])
        ->middleware('throttle:likes')
        ->name('destinations.interest');
    Route::post('/destinations/{destination:slug}/reviews', [DestinationController::class, 'storeReview'])
        ->middleware('throttle:community')
        ->name('destinations.reviews.store');

    // Listing a property for the first time.
    Route::get('/my-accommodations/create', [AccommodationProviderController::class, 'create'])
        ->name('accommodations.provider.create');
    Route::post('/my-accommodations', [AccommodationProviderController::class, 'store'])
        ->middleware('throttle:community')
        ->name('accommodations.provider.store');

    Route::post('/shop/{product:slug}/orders', [ShopController::class, 'order'])
        ->middleware('throttle:community')
        ->name('shop.order');
    Route::get('/my-orders', [ShopController::class, 'orders'])->name('shop.orders');
    Route::post('/my-orders/{order}/cancel', [ShopController::class, 'cancel'])->name('shop.orders.cancel');

    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
    Route::get('/wallet/balance', [WalletController::class, 'balance'])->name('wallet.balance');
    Route::post('/wallet/top-ups', [WalletController::class, 'topUp'])
        ->middleware('throttle:community')
        ->name('wallet.topup');

    Route::get('/my-promotions', [AdController::class, 'index'])->name('promotions.index');
    Route::post('/my-promotions', [AdController::class, 'store'])
        ->middleware('throttle:community')
        ->name('promotions.store');
});

// The moderator's side of all of the above.
Route::middleware(['auth', 'can:moderate'])
    ->prefix('moderation')
    ->name('moderation.')
    ->controller(SiteModerationController::class)
    ->group(function () {
        Route::get('/destinations', 'destinations')->name('destinations.index');
        Route::patch('/destinations/{destination}', 'updateDestination')->name('destinations.update');
        Route::patch('/suggestions/{suggestion}', 'updateSuggestion')->name('suggestions.update');

        Route::get('/blog', 'blog')->name('blog.index');
        Route::post('/blog', 'storePost')->name('blog.store');
        Route::patch('/blog/{post}', 'updatePost')->name('blog.update');
        Route::delete('/blog/{post}', 'destroyPost')->name('blog.destroy');

        Route::get('/shop', 'shop')->name('shop.index');
        Route::post('/products', 'storeProduct')->name('products.store');
        Route::patch('/products/{product}', 'updateProduct')->name('products.update');
        Route::patch('/orders/{order}', 'updateOrder')->name('orders.update');

        Route::get('/wallet', 'wallet')->name('wallet.index');
        Route::patch('/top-ups/{transaction}', 'updateTopUp')->name('topups.update');
        Route::patch('/promotions/{ad}', 'updateAd')->name('promotions.update');

        Route::get('/messages', 'messages')->name('messages.index');
        Route::patch('/messages/{message}', 'updateMessage')->name('messages.update');
    });

require __DIR__.'/auth.php';
