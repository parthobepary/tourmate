<?php

use App\Http\Controllers\BusBookingController;
use App\Http\Controllers\BusServiceController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InterestController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TourPlanController;
use App\Http\Controllers\TripContentController;
use App\Http\Controllers\TripPlannerController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Browsing trips is public.
Route::get('/tours', [TourPlanController::class, 'index'])->name('tours.index');

// The bus catalogue. Public, because a traveller looking for a bus does
// not need an account to read the timetable.
Route::get('/buses', [BusServiceController::class, 'index'])->name('buses.index');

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

    // Who is helping to plan the trip.
    Route::post('/tours/{tour}/planners', [TripPlannerController::class, 'store'])
        ->name('tours.planners.store');
    Route::delete('/tours/{tour}/planners/{user}', [TripPlannerController::class, 'destroy'])
        ->name('tours.planners.destroy');
    Route::get('/tours/{tour}/planners/search', [TripPlannerController::class, 'search'])
        ->name('tours.planners.search');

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
});

Route::get('/tours/{tour}', [TourPlanController::class, 'show'])->name('tours.show');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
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
Route::get('/profile/{user}', [ProfileController::class, 'show'])->name('profile.show');

require __DIR__.'/auth.php';
