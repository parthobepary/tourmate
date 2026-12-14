<?php

namespace App\Support;

/**
 * The result of asking the model for a structured answer.
 *
 * The client used to answer with `null` for every kind of failure, which
 * made it impossible to tell the user whether the model was
 * unreachable or merely unhelpful. The two deserve different messages:
 *
 * - **Unreachable** — no key, a network error, a timeout, an error
 *   status. Nothing came back at all.
 * - **Unusable** — the model answered, but the answer was not the
 *   shape we asked for: not JSON, not an object, no usable content.
 *
 * The difference matters because "the assistant could not be reached"
 * tells the user to try again, while "the assistant did not return a
 * usable draft" tells them their plan is untouched and they can carry
 * on without it.
 */
class AnthropicAnswer
{
    /**
     * @param  array<string, mixed>|null  $data  The parsed answer, when there is one.
     */
    private function __construct(
        public readonly ?array $data,
        public readonly string $reason,
    ) {}

    /**
     * The model answered, and the answer parsed.
     *
     * @param  array<string, mixed>  $data
     */
    public static function ok(array $data): self
    {
        return new self($data, 'ok');
    }

    /**
     * The request never got an answer.
     */
    public static function unreachable(): self
    {
        return new self(null, 'unreachable');
    }

    /**
     * The model answered with something we could not use.
     */
    public static function unusable(): self
    {
        return new self(null, 'unusable');
    }

    /**
     * Whether there is an answer to show.
     */
    public function isOk(): bool
    {
        return $this->data !== null;
    }
}
