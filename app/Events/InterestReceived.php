<?php

namespace App\Events;

use App\Models\Interest;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Somebody applied to join a trip the planner is running.
 */
class InterestReceived implements ShouldBroadcastNow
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
            new PrivateChannel('App.Models.User.'.$this->interest->tourPlan->user_id),
        ];
    }

    /**
     * The name the browser listens for.
     */
    public function broadcastAs(): string
    {
        return 'interest.received';
    }

    /**
     * What the browser receives.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $applicant = $this->interest->user;

        return [
            'id' => $this->interest->id,
            'type' => 'interest.received',
            'title' => 'New application',
            'body' => $applicant->name.' applied to join '.$this->interest->tourPlan->title,
            'url' => route('interests.index', $this->interest->tourPlan->slug),
            'applicant' => [
                'id' => $applicant->id,
                'name' => $applicant->name,
                'initials' => $applicant->initials,
                'avatar_url' => $applicant->avatar_url,
            ],
        ];
    }
}
