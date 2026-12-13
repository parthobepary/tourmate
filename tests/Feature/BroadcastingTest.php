<?php

namespace Tests\Feature;

use App\Actions\StartConversation;
use App\Events\InterestAccepted;
use App\Events\InterestReceived;
use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Message;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BroadcastingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_message_is_broadcast_to_its_room(): void
    {
        Event::fake([MessageSent::class]);

        $planner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $group = app(StartConversation::class)->forTrip($tour);

        $this->actingAs($planner)
            ->post("/chat/{$group->id}/messages", ['body' => 'Hello everyone'])
            ->assertRedirect(route('chat.show', $group->id));

        Event::assertDispatched(MessageSent::class, function (MessageSent $event) use ($group): bool {
            return $event->message->conversation_id === $group->id
                && $event->message->body === 'Hello everyone';
        });
    }

    public function test_the_broadcast_goes_to_the_rooms_private_channel(): void
    {
        $planner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $group = app(StartConversation::class)->forTrip($tour);

        $message = $group->messages()->create([
            'sender_id' => $planner->id,
            'body' => 'Hello',
            'type' => Message::TYPE_TEXT,
        ]);

        $event = new MessageSent($message);

        $this->assertSame(
            'private-conversation.'.$group->id,
            $event->broadcastOn()[0]->name
        );

        // The browser listens for this name, with a leading dot.
        $this->assertSame('message.sent', $event->broadcastAs());
    }

    public function test_the_payload_carries_the_message_and_its_sender(): void
    {
        $planner = User::factory()->create(['name' => 'Rafi Ahmed']);
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $group = app(StartConversation::class)->forTrip($tour);

        $message = $group->messages()->create([
            'sender_id' => $planner->id,
            'body' => 'Hello',
            'type' => Message::TYPE_TEXT,
        ]);

        $payload = (new MessageSent($message))->broadcastWith();

        $this->assertSame('Hello', $payload['message']['body']);
        $this->assertSame('Rafi Ahmed', $payload['message']['sender']['name']);
        $this->assertSame($planner->id, $payload['message']['sender']['id']);
    }

    public function test_the_payload_carries_the_photos(): void
    {
        Storage::fake('public');

        Event::fake([MessageSent::class]);

        $planner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $group = app(StartConversation::class)->forTrip($tour);

        $this->actingAs($planner)
            ->post("/chat/{$group->id}/messages", [
                'body' => 'Here is the route',
                'attachments' => [UploadedFile::fake()->image('route.jpg')],
            ])
            ->assertRedirect();

        Event::assertDispatched(MessageSent::class, function (MessageSent $event): bool {
            $payload = $event->broadcastWith();

            // The relation must be loaded before the broadcast, or the
            // payload that goes over the websocket carries no photos.
            return count($payload['message']['attachments']) === 1;
        });
    }

    public function test_a_system_message_is_broadcast_too(): void
    {
        Event::fake([MessageSent::class]);

        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $start = app(StartConversation::class);
        $group = $start->forTrip($tour);
        $start->addMember($group, $traveller);

        Event::assertDispatched(MessageSent::class, fn (MessageSent $event): bool => $event->message->type === Message::TYPE_SYSTEM);
    }

    public function test_a_new_application_is_broadcast_to_the_planner(): void
    {
        Event::fake([InterestReceived::class]);

        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $this->actingAs($traveller)
            ->post("/tours/{$tour->slug}/interests", ['message' => 'Count me in'])
            ->assertRedirect(route('tours.show', $tour->slug));

        Event::assertDispatched(InterestReceived::class, fn (InterestReceived $event): bool => $event->interest->user_id === $traveller->id);
    }

    public function test_the_new_application_event_uses_the_name_the_browser_listens_for(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $interest = $tour->interests()->create([
            'user_id' => $traveller->id,
            'status' => Interest::STATUS_PENDING,
        ]);

        $event = new InterestReceived($interest);

        // The planner's own private channel.
        $this->assertSame(
            'private-App.Models.User.'.$planner->id,
            $event->broadcastOn()[0]->name
        );

        // The browser listens for this name, with a leading dot.
        $this->assertSame('interest.received', $event->broadcastAs());
    }

    public function test_the_accepted_event_uses_the_name_the_browser_listens_for(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $interest = $tour->interests()->create([
            'user_id' => $traveller->id,
            'status' => Interest::STATUS_PENDING,
        ]);

        $event = new InterestAccepted($interest);

        // The traveller's own private channel.
        $this->assertSame(
            'private-App.Models.User.'.$traveller->id,
            $event->broadcastOn()[0]->name
        );

        $this->assertSame('interest.accepted', $event->broadcastAs());
    }

    public function test_an_accepted_application_is_broadcast_to_the_traveller(): void
    {
        Event::fake([InterestAccepted::class]);

        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $interest = $tour->interests()->create([
            'user_id' => $traveller->id,
            'status' => Interest::STATUS_PENDING,
        ]);

        $this->actingAs($planner)
            ->patch("/interests/{$interest->id}", ['status' => Interest::STATUS_ACCEPTED])
            ->assertRedirect(route('interests.index', $tour->slug));

        Event::assertDispatched(InterestAccepted::class, fn (InterestAccepted $event): bool => $event->interest->user_id === $traveller->id);
    }

    public function test_a_member_may_authorise_a_room_channel(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $stranger = User::factory()->create();

        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $start = app(StartConversation::class);
        $group = $start->forTrip($tour);
        $start->addMember($group, $traveller);

        $channels = app(\Illuminate\Contracts\Broadcasting\Factory::class)->getChannels();

        $callback = $channels['conversation.{conversationId}'];

        $this->assertTrue($callback($planner, $group->id));
        $this->assertTrue($callback($traveller, $group->id));
        $this->assertFalse($callback($stranger, $group->id));
        $this->assertFalse($callback($stranger, $group->id + 1000));
    }
}
