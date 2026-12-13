<?php

namespace App\Actions;

use App\Models\BusService;
use App\Support\AnthropicClient;
use App\Support\BusSearchQuery;
use Illuminate\Support\Collection;

/**
 * Rank the candidate bus services and explain the choice.
 *
 * The model may only re-order services it was given. Any id it returns
 * that is not in the candidate list is dropped before rendering, so a
 * hallucinated service can never reach the page.
 */
class FindBusServices
{
    public function __construct(
        private readonly AnthropicClient $client,
    ) {}

    /**
     * Rank the candidates and explain the choice.
     *
     * @param  Collection<int, BusService>  $candidates
     * @return array{ids: list<int>, explanation: string|null}
     */
    public function handle(BusSearchQuery $query, Collection $candidates): array
    {
        if ($candidates->isEmpty()) {
            return ['ids' => [], 'explanation' => null];
        }

        $answer = $this->client->structured(
            system: $this->systemPrompt(),
            payload: [
                'query' => $query->toArray(),
                'services' => $candidates->map(fn (BusService $service): array => $service->toSearchArray())->all(),
            ],
            schema: $this->schema(),
        );

        if ($answer === null) {
            // No key, a network error or a bad response — the plain
            // database order is the answer.
            return ['ids' => $candidates->pluck('id')->all(), 'explanation' => null];
        }

        $allowed = $candidates->pluck('id')->all();

        // Only ids that were actually offered are kept.
        $ids = collect($answer['ranked_ids'] ?? [])
            ->map(fn (mixed $id): int => (int) $id)
            ->filter(fn (int $id): bool => in_array($id, $allowed, true))
            ->unique()
            ->values()
            ->all();

        // Anything the model left out keeps its original order, behind the
        // ranked ones.
        $ids = [...$ids, ...array_values(array_diff($allowed, $ids))];

        return [
            'ids' => $ids,
            'explanation' => is_string($answer['explanation'] ?? null) ? $answer['explanation'] : null,
        ];
    }

    /**
     * The schema the model must answer with.
     *
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'ranked_ids' => [
                    'type' => 'array',
                    'items' => ['type' => 'integer'],
                ],
                'explanation' => [
                    'type' => 'string',
                ],
            ],
            'required' => ['ranked_ids', 'explanation'],
            'additionalProperties' => false,
        ];
    }

    /**
     * The rules the model is given.
     */
    private function systemPrompt(): string
    {
        return <<<'PROMPT'
        You help travellers choose an intercity bus service in South Asia.

        You will be given a list of real bus services. Rank them for the
        traveller's journey and explain your choice in two or three
        sentences.

        Rules:
        - Only return ids that appear in the list you were given. Never
          invent a service, an operator, a time or a fare.
        - Do not state a fare or a departure time that is not in the data.
        - Write in plain, friendly English. Two or three sentences.
        PROMPT;
    }
}
