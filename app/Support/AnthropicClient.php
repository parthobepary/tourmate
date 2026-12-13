<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * A thin client for the Anthropic Messages API.
 *
 * The app has no third-party PHP SDKs, so this uses the HTTP facade
 * directly.
 *
 * Every failure — no key, a network error, a bad response — returns null
 * rather than throwing. The caller falls back to the plain database
 * results, so the page always works.
 */
class AnthropicClient
{
    public function __construct(
        private readonly ?string $apiKey,
        private readonly string $model,
        private readonly string $version,
    ) {}

    /**
     * Whether the model can be asked at all.
     */
    public function isConfigured(): bool
    {
        return $this->apiKey !== null && $this->apiKey !== '';
    }

    /**
     * Ask the model for a structured answer.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>|null
     */
    public function structured(string $system, array $payload, array $schema): ?array
    {
        return $this->send($system, $payload, $schema);
    }

    /**
     * Ask the model for a structured answer, letting it search the web
     * first.
     *
     * The model does the search on the server, so nothing scrapes a site
     * from here. The answer still comes back against the same schema, so
     * a caller cannot tell the difference apart from the shape.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>|null
     */
    public function structuredWithWebSearch(string $system, array $payload, array $schema): ?array
    {
        return $this->send($system, $payload, $schema, webSearch: true);
    }

    /**
     * The request itself.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>|null
     */
    private function send(string $system, array $payload, array $schema, bool $webSearch = false): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $body = [
            'model' => $this->model,
            'max_tokens' => 1200,
            'system' => [[
                'type' => 'text',
                'text' => $system,
                // The system prompt is identical for every query, so it is
                // cached and only the user part is paid for at full price.
                'cache_control' => ['type' => 'ephemeral'],
            ]],
            'messages' => [[
                'role' => 'user',
                'content' => json_encode($payload),
            ]],
            'output_config' => [
                'format' => [
                    'type' => 'json_schema',
                    'schema' => $schema,
                ],
            ],
        ];

        if ($webSearch) {
            $body['tools'] = [[
                'type' => 'web_search_20250305',
                'name' => 'web_search',
                'max_uses' => 5,
            ]];
        }

        try {
            $response = Http::withToken($this->apiKey)
                ->withHeader('anthropic-version', $this->version)
                ->acceptJson()
                ->timeout(60)
                // Retry only a rate limit. A blind retry on a bad request
                // triples the cost and buys nothing.
                ->retry(2, 500, fn ($exception) => $exception->response?->status() === 429)
                ->post('https://api.anthropic.com/v1/messages', $body);
        } catch (ConnectionException|Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $text = $response->json('content.0.text');

        if (! is_string($text)) {
            return null;
        }

        $decoded = json_decode($text, true);

        return is_array($decoded) ? $decoded : null;
    }
}
