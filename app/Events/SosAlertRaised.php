<?php

namespace App\Events;

use App\Models\SosAlert;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Somebody on the trip has asked for help.
 *
 * The event goes to the person's own channel, so it reaches the bell
 * in the nav rather than the trip's board.
 *
 * **The emergency contacts go with it.** A person told that a friend
 * needs help needs a number to try, not just a notification that
 * needs a phone of its own — and the whole purpose of the contact
 * list is that it is used at exactly this moment.
 *
 * The message says plainly that nobody outside the app has been
 * contacted. It would be dishonest to send a notification that
 * implied a rescue was on its way.
 */
class SosAlertRaised implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public TourPlan $tourPlan,
        public SosAlert $alert,
        // The person being told.
        public User $recipient,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('App.Models.User.'.$this->recipient->id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'sos.alert.raised';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $person = $this->alert->user;

        // The contacts of the person who needs help. Only the name
        // and the number — nothing else about them.
        $contacts = $person?->emergencyContacts()
            ->get()
            ->map(fn ($contact): array => [
                'name' => $contact->name,
                'phone' => $contact->phone,
                'relationship' => $contact->relationship,
            ])
            ->all() ?? [];

        return [
            'id' => $this->alert->id,
            'type' => 'sos.alert.raised',
            'title' => ($person?->name ?? 'Someone').' needs help',
            'body' => $this->alert->note
                ?: 'They have asked for help on '.$this->tourPlan->title.'.',
            'url' => route('tours.show', $this->tourPlan->slug),
            // The truth about what has happened: nobody outside the
            // app has been told.
            'dispatched' => false,
            'contacts' => $contacts,
            'location' => $this->alert->latitude !== null
                && $this->alert->longitude !== null
                    ? [
                        'latitude' => (float) $this->alert->latitude,
                        'longitude' => (float) $this->alert->longitude,
                    ]
                    : null,
        ];
    }
}
