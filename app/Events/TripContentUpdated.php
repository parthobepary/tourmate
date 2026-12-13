<?php

namespace App\Events;

use App\Models\TourPlan;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Something on the trip's board changed — a checklist item was ticked, a
 * task was claimed.
 *
 * A trip gets its own channel rather than using the group chat's: the
 * board and the conversation are separate things, and a traveller with
 * the tab open should see a tick appear without the chat reloading.
 */
class TripContentUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public TourPlan $tourPlan,
        // 'checklist' or 'tasks'.
        public string $section,
        // The rows of that section, as the front end needs them.
        public array $payload,
    ) {}

    /**
     * The channel this event goes out on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('tour.'.$this->tourPlan->id),
        ];
    }

    /**
     * The name the browser listens for.
     */
    public function broadcastAs(): string
    {
        return 'trip.updated';
    }

    /**
     * What the browser receives.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'section' => $this->section,
            'payload' => $this->payload,
        ];
    }
}
