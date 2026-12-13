<?php

namespace App\Actions;

use App\Support\AnthropicClient;
use App\Support\BusSearchQuery;

/**
 * Look for bus services on the live web.
 *
 * The catalogue is the source of truth. This is a second opinion: it runs
 * a web search and returns what it finds, clearly marked as unverified.
 * Nothing here is written to the database.
 */
class FindLiveBusServices
{
    public function __construct(
        private readonly AnthropicClient $client,
    ) {}

    /**
     * The services the web search turned up.
     *
     * @return array{services: list<array<string, mixed>>, explanation: string|null}
     */
    public function handle(BusSearchQuery $query): array
    {
        if (! $this->client->isConfigured()) {
            return ['services' => [], 'explanation' => null];
        }

        $answer = $this->client->structuredWithWebSearch(
            system: $this->systemPrompt(),
            payload: [
                'query' => $query->toArray(),
            ],
            schema: $this->schema(),
        );

        if ($answer === null) {
            return ['services' => [], 'explanation' => null];
        }

        $services = [];

        foreach ($answer['services'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $provider = trim((string) ($row['provider'] ?? ''));
            $from = trim((string) ($row['from'] ?? ''));
            $to = trim((string) ($row['to'] ?? ''));
            $departure = trim((string) ($row['departure_time'] ?? ''));

            // A row without the essentials is not worth showing.
            if ($provider === '' || $from === '' || $to === '') {
                continue;
            }

            $services[] = [
                'provider' => $provider,
                'from' => $from,
                'to' => $to,
                'departure_time' => $departure !== '' ? $departure : null,
                'duration_minutes' => is_numeric($row['duration_minutes'] ?? null)
                    ? (int) $row['duration_minutes']
                    : null,
                'class' => is_string($row['class'] ?? null) ? $row['class'] : null,
                'fare_min' => is_numeric($row['fare_min'] ?? null) ? (int) $row['fare_min'] : null,
                'fare_max' => is_numeric($row['fare_max'] ?? null) ? (int) $row['fare_max'] : null,
                'source_url' => is_string($row['source_url'] ?? null) ? $row['source_url'] : null,
                'unverified' => true,
            ];
        }

        return [
            'services' => $services,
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
                'services' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'provider' => ['type' => 'string'],
                            'from' => ['type' => 'string'],
                            'to' => ['type' => 'string'],
                            'departure_time' => ['type' => 'string'],
                            'duration_minutes' => ['type' => 'integer'],
                            'class' => ['type' => 'string'],
                            'fare_min' => ['type' => 'integer'],
                            'fare_max' => ['type' => 'integer'],
                            'source_url' => ['type' => 'string'],
                        ],
                        'required' => ['provider', 'from', 'to'],
                        'additionalProperties' => false,
                    ],
                ],
                'explanation' => [
                    'type' => 'string',
                ],
            ],
            'required' => ['services', 'explanation'],
            'additionalProperties' => false,
        ];
    }

    /**
     * The rules the model is given.
     */
    private function systemPrompt(): string
    {
        return <<<'PROMPT'
        You help travellers find intercity bus services in South Asia.

        Search the web for the operators that run services on this route.
        Report what you find, with the link to the page you found it on.

        Rules:
        - Only report what a source actually says. If you could not find a
          departure time or a fare, leave it out rather than guessing.
        - Never invent an operator, a time or a fare.
        - Keep every fare in the currency of the country.
        - The sources you read may be out of date, so the traveller is
          told to check with the operator before travelling.
        - Write the explanation in plain, friendly English. Two or three
          sentences.
        PROMPT;
    }
}
