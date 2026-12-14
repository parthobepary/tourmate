<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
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
     * Ask the model for a structured answer, and say why it failed.
     *
     * The plain `structured()` answers with null for every kind of
     * failure. This one distinguishes an unreachable model from one that
     * answered with something unusable, because the two need different
     * words in front of the user.
     *
     * @param  array<string, mixed>  $schema
     */
    public function ask(string $system, array $payload, array $schema): AnthropicAnswer
    {
        if (! $this->isConfigured()) {
            return AnthropicAnswer::unreachable();
        }

        try {
            $response = $this->post($system, $payload, $schema);
        } catch (ConnectionException|Throwable) {
            return AnthropicAnswer::unreachable();
        }

        if (! $response->successful()) {
            return AnthropicAnswer::unreachable();
        }

        $text = $this->textOf($response);

        if ($text === null) {
            return AnthropicAnswer::unusable();
        }

        $decoded = json_decode($text, true);

        // The model answered, but not with anything we can read.
        if (! is_array($decoded)) {
            return AnthropicAnswer::unusable();
        }

        return AnthropicAnswer::ok($decoded);
    }

    /**
     * The answer's text, out of the response's content blocks.
     *
     * A message is a list of blocks, and the first one is not always the
     * answer. A model that thinks first puts a `thinking` block at the
     * front and the answer after it, so reading the first block alone
     * finds no text at all. The text block is searched for instead.
     */
    private function textOf(Response $response): ?string
    {
        // The answer was cut off before it was finished. There is
        // nothing to read, and the caller is told so rather than being
        // handed half a plan.
        if ($response->json('stop_reason') === 'max_tokens') {
            return null;
        }

        $blocks = $response->json('content');

        if (! is_array($blocks)) {
            return null;
        }

        foreach ($blocks as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'text' && is_string($block['text'] ?? null)) {
                return $block['text'];
            }
        }

        return null;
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

        try {
            $response = $this->post($system, $payload, $schema, $webSearch);
        } catch (ConnectionException|Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $text = $this->textOf($response);

        if ($text === null) {
            return null;
        }

        $decoded = json_decode($text, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * The POST itself.
     *
     * @param  array<string, mixed>  $schema
     * @return \Illuminate\Http\Client\Response
     */
    private function post(string $system, array $payload, array $schema, bool $webSearch = false): Response
    {
        $body = [
            'model' => $this->model,
            // The model may think before it answers, and the thinking
            // counts against this limit. Too low a limit and the answer
            // never arrives — the response comes back with
            // `max_tokens` and no text at all.
            'max_tokens' => 8000,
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

        return Http::withToken($this->apiKey)
            ->withHeader('anthropic-version', $this->version)
            ->acceptJson()
            // The wait has to fit inside the request budget of whatever
            // is serving the app, but the model needs room to think
            // before it answers — a full draft takes around half a
            // minute. This sits below the execution limit the app sets
            // for itself, so the client always gives up first and can
            // say so plainly.
            ->timeout(45)
            // Retry only a rate limit. A blind retry on a bad request
            // triples the cost and buys nothing.
            //
            // The exception may be a connection failure, which carries
            // no response at all, so the response is looked for rather
            // than assumed.
            ->retry(2, 500, function ($exception): bool {
                $response = $exception instanceof RequestException
                    ? $exception->response
                    : null;

                return $response?->status() === 429;
            })
            ->post('https://api.anthropic.com/v1/messages', $body);
    }
}
