<?php

namespace App\Http\Controllers;

use App\Actions\FindBusServices;
use App\Actions\FindLiveBusServices;
use App\Support\AnthropicClient;
use App\Support\BusSearchQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The bus services.
 *
 * Our own catalogue is the source of truth. The AI ranks and explains
 * these rows — it never invents a service, an operator or a fare.
 */
class BusServiceController extends Controller
{
    public function index(Request $request): Response
    {
        $query = BusSearchQuery::fromRequest($request);

        $services = $query->services();

        return Inertia::render('BusServices/Index', [
            'services' => $services
                ->map(fn ($service): array => $service->toListArray($query->date))
                ->all(),
            'filters' => $query->toArray(),
            'terminals' => BusSearchQuery::terminals(),
            // Without a key the panel is hidden rather than broken.
            'aiEnabled' => app(AnthropicClient::class)->isConfigured(),
        ]);
    }

    /**
     * Ask the model to rank the matching services.
     *
     * This runs on a separate POST, never on the page load, so a refresh
     * does not spend a call.
     */
    public function suggest(Request $request, FindBusServices $finder): JsonResponse
    {
        $query = BusSearchQuery::fromRequest($request);

        $candidates = $query->services();

        $result = $finder->handle($query, $candidates);

        return response()->json([
            'ranked_ids' => $result['ids'],
            'explanation' => $result['explanation'],
        ]);
    }

    /**
     * Check the live web for services on this route.
     *
     * Everything it finds is unverified — the catalogue above is the
     * source of truth, and this is only a hint.
     */
    public function liveCheck(Request $request, FindLiveBusServices $finder): JsonResponse
    {
        $query = BusSearchQuery::fromRequest($request);

        $result = $finder->handle($query);

        return response()->json([
            'services' => $result['services'],
            'explanation' => $result['explanation'],
            'unverified' => true,
        ]);
    }
}
