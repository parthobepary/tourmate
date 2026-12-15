<?php

namespace App\Http\Controllers;

use App\Actions\FindWeather;
use App\Models\TourPlan;
use App\Models\WeatherReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The weather for a destination.
 *
 * **Nothing here is generated.** Every number on the page came from a
 * provider's own answer, and the page says who said it and when it was
 * checked. When the provider cannot answer, the page says that too
 * rather than showing a made-up forecast.
 */
class WeatherController extends Controller
{
    /**
     * The forecast for a destination and a run of days.
     */
    public function show(Request $request, FindWeather $find): Response
    {
        $destination = $request->query('destination');
        $destination = is_string($destination) ? mb_substr(trim($destination), 0, 120) : '';
        $date = $this->date($request->query('date'));

        return Inertia::render('Weather/Show', [
            'destination' => $destination,
            'date' => $date->toDateString(),
            'forecasts' => $this->forecasts($request, $find, $destination, $date),
            'limitations' => $this->limitations(),
        ]);
    }

    /**
     * The forecast for a trip's destination, over the trip's dates.
     */
    public function forTrip(Request $request, TourPlan $tour, FindWeather $find): Response
    {
        // A trip the reader may not find is a 404, not a 403. A 403
        // would tell them the trip exists, and the point of keeping it
        // out of the list is that they cannot reach it at all.
        abort_unless($tour->isVisibleTo($request->user()), 404);

        $destination = $this->destinationOf($tour);

        $start = $tour->start_date instanceof \DateTimeInterface
            ? CarbonImmutable::parse($tour->start_date->toDateString())
            : CarbonImmutable::today();

        return Inertia::render('Weather/Show', [
            'destination' => $destination,
            'date' => $start->toDateString(),
            'forecasts' => $this->forecasts($request, $find, $destination, $start),
            'limitations' => $this->limitations(),
        ]);
    }

    /**
     * The week's forecasts, sent after the page.
     *
     * Looking a forecast up can take half a minute, so the page opens
     * first and the forecasts follow.
     */
    private function forecasts(Request $request, FindWeather $find, string $destination, CarbonImmutable $start): mixed
    {
        if ($destination === '') {
            return [];
        }

        $asker = (string) ($request->user()?->id ?? $request->ip());

        return Inertia::defer(fn (): array => array_map(
            fn (WeatherReport $report): array => $report->toDisplayArray(),
            $find->handleRange($destination, $start, 7, $asker),
        ));
    }

    /**
     * Where the trip is going.
     *
     * The trip's own destination is used when it has one. Otherwise the
     * places on its list are used — the locality they share.
     */
    private function destinationOf(TourPlan $tour): string
    {
        $destination = trim((string) $tour->destination);

        if ($destination !== '') {
            return $destination;
        }

        $localities = $tour->places()
            ->whereNotNull('locality')
            ->pluck('locality')
            ->filter()
            ->unique()
            ->values();

        return (string) ($localities->first() ?? '');
    }

    /**
     * The date the forecast starts on.
     */
    private function date(mixed $value): CarbonImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            return CarbonImmutable::today();
        }

        try {
            return CarbonImmutable::parse(trim($value))->startOfDay();
        } catch (\Throwable) {
            // A date we cannot read is treated as today, rather than
            // being shown as a broken page.
            return CarbonImmutable::today();
        }
    }

    /**
     * What the forecast can and cannot tell you.
     *
     * The limits are stated on the page rather than left for the
     * traveller to discover.
     *
     * @return array<string, mixed>
     */
    private function limitations(): array
    {
        return [
            'max_days_ahead' => WeatherReport::MAX_DAYS_AHEAD,
            'fresh_hours' => WeatherReport::FRESH_HOURS,
            'notes' => [
                'A forecast is only as good as the source it came from, and it changes.',
                'We show the source and when it was checked, so you can judge it yourself.',
                'Beyond '.(WeatherReport::MAX_DAYS_AHEAD).' days ahead the forecast is too far away to be worth showing.',
            ],
        ];
    }
}
