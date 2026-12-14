<?php

namespace Tests\Feature;

use App\Actions\StartConversation;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\TourPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_cannot_reach_the_inbox(): void
    {
        $this->get('/chat')->assertRedirect(route('login'));
    }

    public function test_the_inbox_only_shows_rooms_the_person_is_in(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $stranger = User::factory()->create();

        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $start = app(StartConversation::class);
        $group = $start->forTrip($tour);
        $start->addMember($group, $traveller);

        $this->actingAs($traveller)
            ->get('/chat')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Chat/Index')
                ->has('conversations', 1)
                ->where('conversations.0.id', $group->id)
            );

        $this->actingAs($stranger)
            ->get('/chat')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Chat/Index')
                ->has('conversations', 0)
            );
    }

    public function test_the_room_says_which_trip_it_belongs_to(): void
    {
        $planner = User::factory()->create();

        $tour = TourPlan::factory()->create([
            'user_id' => $planner->id,
            'title' => 'Sajek Hill Trek',
            'destination' => 'Sajek, Bandarban',
            'start_date' => '2026-12-23',
            'end_date' => '2026-12-26',
        ]);

        $group = app(StartConversation::class)->forTrip($tour);

        // Both the inbox and the room itself show the trip behind the
        // group. Each one loads the trip with its own column list, so
        // both are checked here — a missing column in either projection
        // makes the field come back null.
        $this->actingAs($planner)
            ->get('/chat')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Chat/Index')
                ->where('conversations.0.tour_slug', $tour->slug)
                ->where('conversations.0.tour_title', 'Sajek Hill Trek')
                ->where('conversations.0.tour_destination', 'Sajek, Bandarban')
                ->where('conversations.0.tour_dates', '2026-12-23 – 2026-12-26')
            );

        $this->actingAs($planner)
            ->get("/chat/{$group->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Chat/Show')
                ->where('conversation.tour_slug', $tour->slug)
                ->where('conversation.tour_title', 'Sajek Hill Trek')
                ->where('conversation.tour_destination', 'Sajek, Bandarban')
                ->where('conversation.tour_dates', '2026-12-23 – 2026-12-26')
            );
    }

    public function test_a_room_without_a_trip_says_nothing_about_one(): void
    {
        // A direct chat has no trip behind it, so the trip fields are
        // empty rather than half-filled.
        $one = User::factory()->create();
        $two = User::factory()->create();

        $direct = app(StartConversation::class)->between($one, $two);

        $this->actingAs($one)
            ->get("/chat/{$direct->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Chat/Show')
                ->where('conversation.tour_slug', null)
                ->where('conversation.tour_title', null)
                ->where('conversation.tour_destination', null)
                ->where('conversation.tour_dates', null)
            );
    }

    public function test_a_person_who_is_not_a_member_cannot_open_a_room(): void
    {
        $planner = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $group = app(StartConversation::class)->forTrip($tour);

        $this->actingAs($stranger)
            ->get("/chat/{$group->id}")
            ->assertForbidden();
    }

    public function test_three_people_in_a_group_can_all_post(): void
    {
        $planner = User::factory()->create();
        $one = User::factory()->create();
        $two = User::factory()->create();

        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $start = app(StartConversation::class);
        $group = $start->forTrip($tour);
        $start->addMember($group, $one);
        $start->addMember($group, $two);

        foreach ([$planner, $one, $two] as $person) {
            $this->actingAs($person)
                ->post("/chat/{$group->id}/messages", ['body' => 'Hello from '.$person->name])
                ->assertRedirect(route('chat.show', $group->id));
        }

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $group->id,
            'sender_id' => $planner->id,
            'body' => 'Hello from '.$planner->name,
        ]);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $group->id,
            'sender_id' => $one->id,
        ]);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $group->id,
            'sender_id' => $two->id,
        ]);

        // Everybody sees everybody's message in the room. The two system
        // notes about joining come first, then the three real messages.
        $this->actingAs($two)
            ->get("/chat/{$group->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Chat/Show')
                ->has('messages', 5)
                ->where('messages.2.body', 'Hello from '.$planner->name)
                ->where('messages.3.body', 'Hello from '.$one->name)
                ->where('messages.4.body', 'Hello from '.$two->name)
            );
    }

    public function test_a_message_body_is_required(): void
    {
        $planner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $group = app(StartConversation::class)->forTrip($tour);

        // A message needs something: text, a photo or a poll. This one
        // has none of them, so it is refused.
        $this->actingAs($planner)
            ->post("/chat/{$group->id}/messages", ['body' => ''])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_a_message_body_is_capped(): void
    {
        $planner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $group = app(StartConversation::class)->forTrip($tour);

        $this->actingAs($planner)
            ->post("/chat/{$group->id}/messages", ['body' => str_repeat('a', 2001)])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_a_non_member_cannot_post(): void
    {
        $planner = User::factory()->create();
        $stranger = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $group = app(StartConversation::class)->forTrip($tour);

        $this->actingAs($stranger)
            ->post("/chat/{$group->id}/messages", ['body' => 'Let me in'])
            ->assertForbidden();

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_each_person_sees_their_own_unread_count(): void
    {
        $planner = User::factory()->create();
        $one = User::factory()->create();
        $two = User::factory()->create();

        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $start = app(StartConversation::class);
        $group = $start->forTrip($tour);
        $start->addMember($group, $one);
        $start->addMember($group, $two);

        // Two messages land while nobody is looking.
        Message::factory()->count(2)->create([
            'conversation_id' => $group->id,
            'sender_id' => $planner->id,
        ]);

        // The planner has read everything.
        $this->actingAs($planner)
            ->get('/chat')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('conversations.0.unread_count', 0)
            );

        // The other two have not.
        $this->actingAs($one)
            ->get('/chat')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('conversations.0.unread_count', 2)
            );

        $this->actingAs($two)
            ->get('/chat')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('conversations.0.unread_count', 2)
            );

        // Opening the room marks it read.
        $this->actingAs($one)
            ->get("/chat/{$group->id}")
            ->assertOk();

        $this->actingAs($one)
            ->get('/chat')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('conversations.0.unread_count', 0)
            );

        // The other person's count is untouched.
        $this->actingAs($two)
            ->get('/chat')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('conversations.0.unread_count', 2)
            );
    }

    public function test_a_system_message_is_not_counted_as_unread(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();

        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $group = app(StartConversation::class)->forTrip($tour);
        app(StartConversation::class)->addMember($group, $traveller);

        // addMember posts "X joined the trip".
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $group->id,
            'type' => Message::TYPE_SYSTEM,
        ]);

        $this->actingAs($planner)
            ->get('/chat')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('conversations.0.unread_count', 0)
            );
    }

    public function test_the_direct_chat_between_planner_and_traveller_is_separate_and_private(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $other = User::factory()->create();

        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $start = app(StartConversation::class);
        $group = $start->forTrip($tour);
        $start->addMember($group, $traveller);
        $direct = $start->between($planner, $traveller);

        // Two different rooms.
        $this->assertNotSame($group->id, $direct->id);
        $this->assertSame(Conversation::TYPE_DIRECT, $direct->type);

        // Only the two of them are in the direct chat.
        $this->assertSame(2, $direct->members()->count());

        // A third person cannot see it.
        $this->actingAs($other)
            ->get("/chat/{$direct->id}")
            ->assertForbidden();

        $this->actingAs($other)
            ->get('/chat')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('conversations', 0)
            );

        // A message in the direct chat does not show up in the group.
        $this->actingAs($planner)
            ->post("/chat/{$direct->id}/messages", ['body' => 'Just between us'])
            ->assertRedirect(route('chat.show', $direct->id));

        $this->actingAs($traveller)
            ->get("/chat/{$group->id}")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Chat/Show')
                ->has('messages', 1)
                ->where('messages.0.body', "{$traveller->name} joined the trip")
                ->where('messages.0.type', Message::TYPE_SYSTEM)
            );

        $this->assertDatabaseMissing('messages', [
            'conversation_id' => $group->id,
            'body' => 'Just between us',
        ]);
    }

    public function test_a_direct_chat_is_reused_rather_than_duplicated(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();

        $start = app(StartConversation::class);
        $first = $start->between($planner, $traveller);
        $second = $start->between($traveller, $planner);

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('conversations', 1);
    }

    public function test_a_traveller_joins_the_group_when_their_application_is_accepted(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $interest = $tour->interests()->create([
            'user_id' => $traveller->id,
            'status' => \App\Models\Interest::STATUS_PENDING,
        ]);

        $this->actingAs($planner)
            ->patch("/interests/{$interest->id}", ['status' => 'accepted'])
            ->assertRedirect(route('interests.index', $tour->slug));

        $group = Conversation::query()->where('tour_plan_id', $tour->id)->firstOrFail();

        $this->assertTrue($group->members()->where('users.id', $traveller->id)->exists());
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $group->id,
            'type' => Message::TYPE_SYSTEM,
            'body' => "{$traveller->name} joined the trip",
        ]);
    }

    public function test_only_the_owner_can_rename_a_group(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $start = app(StartConversation::class);
        $group = $start->forTrip($tour);
        $start->addMember($group, $traveller);

        $this->actingAs($traveller)
            ->patch("/chat/{$group->id}/rename", ['name' => 'Hijacked'])
            ->assertForbidden();

        $this->actingAs($planner)
            ->patch("/chat/{$group->id}/rename", ['name' => 'Sajek Crew'])
            ->assertRedirect(route('chat.show', $group->id));

        $this->assertDatabaseHas('conversations', [
            'id' => $group->id,
            'name' => 'Sajek Crew',
        ]);
    }

    public function test_a_member_can_leave_a_group(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $start = app(StartConversation::class);
        $group = $start->forTrip($tour);
        $start->addMember($group, $traveller);

        $this->actingAs($traveller)
            ->delete("/chat/{$group->id}/members/{$traveller->id}")
            ->assertRedirect(route('chat.index'));

        $this->assertFalse(
            $group->fresh()->members()->where('users.id', $traveller->id)->exists()
        );

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $group->id,
            'type' => Message::TYPE_SYSTEM,
            'body' => "{$traveller->name} left the group",
        ]);
    }

    public function test_the_owner_cannot_be_removed_from_their_own_group(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $start = app(StartConversation::class);
        $group = $start->forTrip($tour);
        $start->addMember($group, $traveller);

        $this->actingAs($planner)
            ->delete("/chat/{$group->id}/members/{$planner->id}")
            ->assertRedirect(route('chat.show', $group->id))
            ->assertSessionHas('error');

        $this->assertTrue(
            $group->fresh()->members()->where('users.id', $planner->id)->exists()
        );
    }

    public function test_the_owner_can_remove_a_member(): void
    {
        $planner = User::factory()->create();
        $traveller = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $start = app(StartConversation::class);
        $group = $start->forTrip($tour);
        $start->addMember($group, $traveller);

        $this->actingAs($planner)
            ->delete("/chat/{$group->id}/members/{$traveller->id}")
            ->assertRedirect(route('chat.show', $group->id));

        $this->assertFalse(
            $group->fresh()->members()->where('users.id', $traveller->id)->exists()
        );
    }

    public function test_a_room_can_ask_for_only_the_newer_messages(): void
    {
        $planner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $group = app(StartConversation::class)->forTrip($tour);

        $old = Message::factory()->create([
            'conversation_id' => $group->id,
            'sender_id' => $planner->id,
            'body' => 'Old news',
        ]);

        $new = Message::factory()->create([
            'conversation_id' => $group->id,
            'sender_id' => $planner->id,
            'body' => 'New news',
        ]);

        $this->actingAs($planner)
            ->get("/chat/{$group->id}?since={$old->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Chat/Show')
                ->has('messages', 1)
                ->where('messages.0.id', $new->id)
                ->where('messages.0.body', 'New news')
            );
    }

    public function test_a_room_can_be_muted_and_unmuted(): void
    {
        $planner = User::factory()->create();
        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);
        $group = app(StartConversation::class)->forTrip($tour);

        $this->actingAs($planner)
            ->post("/chat/{$group->id}/mute")
            ->assertRedirect(route('chat.show', $group->id));

        $this->assertTrue($group->fresh()->isMutedFor($planner));

        $this->actingAs($planner)
            ->post("/chat/{$group->id}/mute")
            ->assertRedirect(route('chat.show', $group->id));

        $this->assertFalse($group->fresh()->isMutedFor($planner));
    }

    public function test_creating_a_trip_opens_its_group_chat(): void
    {
        $planner = User::factory()->create();

        $this->actingAs($planner)
            ->post('/tours', [
                'title' => 'Bandarban Jeep Safari',
                'destination' => 'Bandarban',
                'departure_from' => 'Chattogram',
                'description' => 'Three days through the hills.',
                'budget_min' => 5000,
                'budget_max' => 8000,
                'max_members' => 6,
                'start_date' => now()->addDays(20)->toDateString(),
                'end_date' => now()->addDays(23)->toDateString(),
            ])
            ->assertRedirect();

        $tour = TourPlan::query()->where('title', 'Bandarban Jeep Safari')->firstOrFail();
        $group = Conversation::query()->where('tour_plan_id', $tour->id)->firstOrFail();

        $this->assertSame(Conversation::TYPE_GROUP, $group->type);
        $this->assertSame('Bandarban Jeep Safari', $group->name);
        $this->assertTrue($group->members()->where('users.id', $planner->id)->exists());
        $this->assertSame('owner', $group->members()->where('users.id', $planner->id)->first()->pivot->role);
    }
}
