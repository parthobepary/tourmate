<?php

namespace App\Events;

use App\Models\TourPoll;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A question was put to the group, or the question was settled.
 *
 * The event goes to the person's own channel, so it reaches the bell in
 * the nav rather than the trip's board. The board itself is updated by
 * `TripContentUpdated`.
 */
class TripPollCreated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public TourPoll $poll,
        // The person being told.
        public User $recipient,
        // Whether the poll has just been closed rather than opened.
        public bool $closed = false,
    ) {}

    /**
     * The channel this event goes out on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('App.Models.User.'.$this->recipient->id),
        ];
    }

    /**
     * The name the browser listens for.
     */
    public function broadcastAs(): string
    {
        return 'trip.poll.created';
    }

    /**
     * What the browser receives.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $tour = $this->poll->tourPlan;
        $creator = $this->poll->creator;

        return [
            'id' => $this->poll->id,
            'type' => 'trip.poll.created',
            'title' => $this->closed ? 'The poll is closed' : 'A new question on the trip',
            'body' => $this->closed
                ? ($creator?->name ?? 'The planner').' closed the poll: '.$this->poll->question
                : ($creator?->name ?? 'The planner').' asked: '.$this->poll->question,
            'url' => route('tours.show', $tour->slug),
        ];
    }
}
