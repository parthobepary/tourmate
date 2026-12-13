<?php

namespace Tests\Feature;

use App\Actions\StartConversation;
use App\Events\MessageSent;
use App\Events\PollClaimed;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatAttachmentTest extends TestCase
{
    use RefreshDatabase;

    private function room(User $member): Conversation
    {
        $tour = TourPlan::factory()->create(['user_id' => $member->id]);
        $start = app(StartConversation::class);
        $group = $start->forTrip($tour);
        $start->addMember($group, $member);

        return $group;
    }

    public function test_a_message_can_carry_photos(): void
    {
        Storage::fake('public');

        $person = User::factory()->create();
        $room = $this->room($person);

        $this->actingAs($person)
            ->post("/chat/{$room->id}/messages", [
                'body' => 'Here is the route',
                'attachments' => [
                    UploadedFile::fake()->image('route.jpg'),
                    UploadedFile::fake()->image('map.png'),
                ],
            ])
            ->assertRedirect();

        $message = Message::query()->firstOrFail();

        $this->assertSame('Here is the route', $message->body);
        $this->assertCount(2, $message->attachments);
        $this->assertSame([0, 1], $message->attachments->pluck('position')->all());

        // The photos are on the disk.
        foreach ($message->attachments as $attachment) {
            Storage::disk('public')->assertExists($attachment->path);
        }
    }

    public function test_a_message_of_only_photos_is_allowed(): void
    {
        Storage::fake('public');

        $person = User::factory()->create();
        $room = $this->room($person);

        $this->actingAs($person)
            ->post("/chat/{$room->id}/messages", [
                'attachments' => [UploadedFile::fake()->image('route.jpg')],
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('messages', 1);
    }

    public function test_a_message_with_nothing_at_all_is_refused(): void
    {
        $person = User::factory()->create();
        $room = $this->room($person);

        $this->actingAs($person)
            ->post("/chat/{$room->id}/messages", ['body' => '   '])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_the_room_shows_the_photos(): void
    {
        Storage::fake('public');

        $person = User::factory()->create();
        $room = $this->room($person);

        $this->actingAs($person)->post("/chat/{$room->id}/messages", [
            'body' => 'Here is the route',
            'attachments' => [UploadedFile::fake()->image('route.jpg')],
        ]);

        $this->actingAs($person)
            ->get("/chat/{$room->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('messages', 1)
                ->has('messages.0.attachments', 1)
                ->where('messages.0.attachments.0.url', Message::query()->firstOrFail()->attachments->first()->url)
            );
    }

    public function test_the_broadcast_carries_the_photos(): void
    {
        Storage::fake('public');

        Event::fake([MessageSent::class]);

        $person = User::factory()->create();
        $room = $this->room($person);

        $this->actingAs($person)->post("/chat/{$room->id}/messages", [
            'body' => 'Here is the route',
            'attachments' => [UploadedFile::fake()->image('route.jpg')],
        ]);

        Event::assertDispatched(MessageSent::class, function (MessageSent $event): bool {
            // The relation must be loaded before the broadcast, or the
            // payload that goes over the websocket carries no photos.
            return count($event->message->toRoomArray()['attachments']) === 1;
        });
    }

    public function test_a_message_may_carry_a_poll(): void
    {
        $person = User::factory()->create();
        $room = $this->room($person);

        $this->actingAs($person)
            ->post("/chat/{$room->id}/messages", [
                'body' => 'Who is bringing the tent?',
                'poll_question' => 'Who is bringing the tent?',
                'poll_options' => ['I have one', 'Need to buy one'],
            ])
            ->assertRedirect();

        $message = Message::query()->whereNotNull('meta')->firstOrFail();

        $this->assertSame('Who is bringing the tent?', $message->meta['poll']['question']);
        $this->assertCount(2, $message->meta['poll']['options']);
        $this->assertNull($message->meta['poll']['options'][0]['claimed_by']);
    }

    public function test_a_poll_with_one_option_is_dropped(): void
    {
        $person = User::factory()->create();
        $room = $this->room($person);

        $this->actingAs($person)
            ->post("/chat/{$room->id}/messages", [
                'body' => 'Anyone?',
                'poll_question' => 'Anyone?',
                'poll_options' => ['Only one'],
            ])
            ->assertRedirect();

        // The message is still posted, but it carries no poll.
        $message = Message::query()->where('body', 'Anyone?')->firstOrFail();

        $this->assertNull($message->meta);
    }

    public function test_a_poll_option_can_be_claimed(): void
    {
        $person = User::factory()->create();
        $room = $this->room($person);

        $this->actingAs($person)->post("/chat/{$room->id}/messages", [
            'poll_question' => 'Who is bringing the tent?',
            'poll_options' => ['I have one', 'Need to buy one'],
        ]);

        $message = Message::query()->whereNotNull('meta')->firstOrFail();

        $this->actingAs($person)
            ->patchJson("/chat/{$room->id}/polls/{$message->id}", ['option_id' => 1])
            ->assertOk();

        $poll = $message->fresh()->meta['poll'];

        $this->assertSame($person->id, $poll['options'][0]['claimed_by']);
        $this->assertNull($poll['options'][1]['claimed_by']);
    }

    public function test_claiming_the_same_option_twice_gives_it_back(): void
    {
        $person = User::factory()->create();
        $room = $this->room($person);

        $this->actingAs($person)->post("/chat/{$room->id}/messages", [
            'poll_question' => 'Who is bringing the tent?',
            'poll_options' => ['I have one', 'Need to buy one'],
        ]);

        $message = Message::query()->whereNotNull('meta')->firstOrFail();

        $this->actingAs($person)->patchJson("/chat/{$room->id}/polls/{$message->id}", ['option_id' => 1]);
        $this->actingAs($person)->patchJson("/chat/{$room->id}/polls/{$message->id}", ['option_id' => 1]);

        $this->assertNull($message->fresh()->meta['poll']['options'][0]['claimed_by']);
    }

    public function test_somebody_else_cannot_claim_an_option_somebody_else_holds(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);
        $start = app(StartConversation::class);
        $room = $start->forTrip($tour);
        $start->addMember($room, $other);

        $this->actingAs($owner)->post("/chat/{$room->id}/messages", [
            'poll_question' => 'Who is driving?',
            'poll_options' => ['I will drive', 'Not me'],
        ]);

        $message = Message::query()->whereNotNull('meta')->firstOrFail();

        $this->actingAs($owner)
            ->patchJson("/chat/{$room->id}/polls/{$message->id}", ['option_id' => 1])
            ->assertOk();

        // The second person is refused rather than overwriting.
        $this->actingAs($other)
            ->patchJson("/chat/{$room->id}/polls/{$message->id}", ['option_id' => 1])
            ->assertForbidden();

        $this->assertSame($owner->id, $message->fresh()->meta['poll']['options'][0]['claimed_by']);
    }

    public function test_an_option_that_does_not_exist_is_refused(): void
    {
        $person = User::factory()->create();
        $room = $this->room($person);

        $this->actingAs($person)->post("/chat/{$room->id}/messages", [
            'poll_question' => 'Who is driving?',
            'poll_options' => ['I will drive', 'Not me'],
        ]);

        $message = Message::query()->whereNotNull('meta')->firstOrFail();

        $this->actingAs($person)
            ->patchJson("/chat/{$room->id}/polls/{$message->id}", ['option_id' => 99])
            ->assertNotFound();
    }

    public function test_a_poll_claim_is_broadcast(): void
    {
        Event::fake([PollClaimed::class]);

        $person = User::factory()->create();
        $room = $this->room($person);

        $this->actingAs($person)->post("/chat/{$room->id}/messages", [
            'poll_question' => 'Who is driving?',
            'poll_options' => ['I will drive', 'Not me'],
        ]);

        $message = Message::query()->whereNotNull('meta')->firstOrFail();

        $this->actingAs($person)->patchJson("/chat/{$room->id}/polls/{$message->id}", ['option_id' => 1]);

        Event::assertDispatched(PollClaimed::class);
    }

    public function test_a_stranger_cannot_claim_a_poll_option(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $room = $this->room($owner);

        $this->actingAs($owner)->post("/chat/{$room->id}/messages", [
            'poll_question' => 'Who is driving?',
            'poll_options' => ['I will drive', 'Not me'],
        ]);

        $message = Message::query()->whereNotNull('meta')->firstOrFail();

        $this->actingAs($stranger)
            ->patchJson("/chat/{$room->id}/polls/{$message->id}", ['option_id' => 1])
            ->assertForbidden();
    }

    public function test_the_inbox_preview_says_photo_for_a_photo_post(): void
    {
        Storage::fake('public');

        $person = User::factory()->create();
        $room = $this->room($person);

        $this->actingAs($person)->post("/chat/{$room->id}/messages", [
            'attachments' => [UploadedFile::fake()->image('route.jpg')],
        ]);

        $message = Message::query()->firstOrFail();
        $message->load('attachments');

        $this->assertSame('Sent a photo', $message->preview());
    }
}
