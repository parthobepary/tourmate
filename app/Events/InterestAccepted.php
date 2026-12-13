<?php

namespace App\Events;

use App\Models\Interest;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * The planner accepted an application, so the traveller is on the trip.
 */
class InterestAccepted implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public Interest $interest,
    ) {}

    /**
     * The channel this event goes out on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('App.Models.User.'.$this->interest->user_id),
        ];
    }

    /**
     * The name the browser listens for.
     */
    public function broadcastAs(): string
    {
        return 'interest.accepted';
    }

    /**
     * What the browser receives.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $planner = $this->interest->tourPlan->user;

        return [
            'id' => $this->interest->id,
            'type' => 'interest.accepted',
            'title' => 'You are on the trip',
            'body' => $planner->name.' accepted you for '.$this->interest->tourPlan->title,
            'url' => route('tours.show', $this->interest->tourPlan->slug),
        ];
    }
}
