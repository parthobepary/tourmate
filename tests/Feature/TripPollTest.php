<?php

namespace Tests\Feature;

use App\Events\TripContentUpdated;
use App\Events\TripPollCreated;
use App\Events\TripPollClosed;
use App\Models\Interest;
use App\Models\TourPlan;
use App\Models\TourPoll;
use App\Models\TourPollOption;
use App\Models\TourPollVote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The questions put to the group on a trip.
 */
class TripPollTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A trip with the owner as its planner.
     */
    private function tour(User $owner): TourPlan
    {
        return TourPlan::factory()->create(['user_id' => $owner->id]);
    }

    /**
     * Somebody who has been accepted onto the trip.
     */
    private function traveller(TourPlan $tour): User
    {
        $user = User::factory()->create();

        $tour->interests()->create([
            'user_id' => $user->id,
            'status' => Interest::STATUS_ACCEPTED,
        ]);

        return $user;
    }

    /**
     * A poll with two options.
     */
    private function poll(TourPlan $tour, User $creator, array $attributes = []): TourPoll
    {
        $poll = $tour->polls()->create([
            'created_by' => $creator->id,
            'question' => 'Which bus do we take?',
            'category' => 'transport',
            'type' => TourPoll::TYPE_SINGLE,
            'is_anonymous' => false,
            ...$attributes,
        ]);

        $poll->options()->create(['label' => 'Green Line', 'position' => 0]);
        $poll->options()->create(['label' => 'Shohoz', 'position' => 1]);

        return $poll;
    }

    // ------------------------------------------------------------------
    // Creating a poll
    // ------------------------------------------------------------------

    public function test_a_planner_can_put_a_question_to_the_group(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/polls", [
                'question' => 'Which bus do we take?',
                'category' => 'transport',
                'type' => TourPoll::TYPE_SINGLE,
                'options' => [
                    ['label' => 'Green Line'],
                    ['label' => 'Shohoz'],
                ],
            ])
            ->assertRedirect();

        $poll = TourPoll::query()->firstOrFail();

        $this->assertSame('Which bus do we take?', $poll->question);
        $this->assertSame('transport', $poll->category);
        $this->assertSame($owner->id, $poll->created_by);
        $this->assertCount(2, $poll->options);
        $this->assertSame(
            ['Green Line', 'Shohoz'],
            $poll->options->pluck('label')->all(),
        );
    }

    public function test_a_traveller_cannot_put_a_question_to_the_group(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        $this->actingAs($member)
            ->post("/tours/{$tour->slug}/polls", [
                'question' => 'Which bus do we take?',
                'options' => [['label' => 'Green Line'], ['label' => 'Shohoz']],
            ])
            ->assertForbidden();

        $this->assertSame(0, TourPoll::query()->count());
    }

    public function test_a_co_planner_can_put_a_question_to_the_group(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $planner = User::factory()->create();

        $tour->planners()->attach($planner->id, ['role' => 'planner']);

        $this->actingAs($planner)
            ->post("/tours/{$tour->slug}/polls", [
                'question' => 'Which bus do we take?',
                'options' => [['label' => 'Green Line'], ['label' => 'Shohoz']],
            ])
            ->assertRedirect();

        $this->assertSame(1, TourPoll::query()->count());
    }

    public function test_a_poll_needs_two_different_answers(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/polls", [
                'question' => 'Which bus do we take?',
                'options' => [['label' => 'Green Line']],
            ])
            ->assertSessionHasErrors('options');

        $this->assertSame(0, TourPoll::query()->count());
    }

    public function test_the_same_answer_twice_is_one_answer(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/polls", [
                'question' => 'Which bus do we take?',
                'options' => [['label' => 'Green Line'], ['label' => 'Green Line']],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, TourPoll::query()->count());
    }

    public function test_a_poll_can_be_anonymous_and_can_have_a_deadline(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/polls", [
                'question' => 'Which dates work for you?',
                'category' => 'dates',
                'type' => TourPoll::TYPE_MULTIPLE,
                'is_anonymous' => true,
                'closes_at' => now()->addWeek()->toDateTimeString(),
                'options' => [['label' => 'Friday'], ['label' => 'Saturday']],
            ])
            ->assertRedirect();

        $poll = TourPoll::query()->firstOrFail();

        $this->assertTrue($poll->is_anonymous);
        $this->assertSame(TourPoll::TYPE_MULTIPLE, $poll->type);
        $this->assertNotNull($poll->closes_at);
    }

    public function test_a_deadline_in_the_past_is_refused(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/polls", [
                'question' => 'Which bus do we take?',
                'closes_at' => now()->subDay()->toDateTimeString(),
                'options' => [['label' => 'Green Line'], ['label' => 'Shohoz']],
            ])
            ->assertSessionHasErrors('closes_at');
    }

    // ------------------------------------------------------------------
    // Voting
    // ------------------------------------------------------------------

    public function test_a_member_can_vote(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $poll = $this->poll($tour, $owner);

        $option = $poll->options()->first();

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", [
                'option_id' => $option->id,
            ])
            ->assertOk()
            ->assertJsonPath('poll.options.0.vote_count', 1);

        $this->assertSame(1, TourPollVote::query()->count());
        $this->assertSame($member->id, TourPollVote::query()->firstOrFail()->user_id);
    }

    public function test_voting_again_for_the_same_answer_takes_it_back(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $poll = $this->poll($tour, $owner);

        $option = $poll->options()->first();

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $option->id])
            ->assertOk();

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $option->id])
            ->assertOk();

        $this->assertSame(0, TourPollVote::query()->count());
    }

    public function test_a_single_choice_poll_takes_one_answer_per_person(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $poll = $this->poll($tour, $owner);

        $options = $poll->options()->get();
        $first = $options[0];
        $second = $options[1];

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $first->id])
            ->assertOk();

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $second->id])
            ->assertOk();

        // The second answer took the first one back — there is still
        // exactly one vote from this person.
        $this->assertSame(1, TourPollVote::query()->count());
        $this->assertSame(
            $second->id,
            TourPollVote::query()->firstOrFail()->tour_poll_option_id,
        );
    }

    public function test_a_multiple_choice_poll_takes_several_answers(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $poll = $this->poll($tour, $owner, ['type' => TourPoll::TYPE_MULTIPLE]);

        $options = $poll->options()->get();
        $first = $options[0];
        $second = $options[1];

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $first->id])
            ->assertOk();

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $second->id])
            ->assertOk();

        $this->assertSame(2, TourPollVote::query()->count());
    }

    public function test_a_stranger_cannot_vote(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $stranger = User::factory()->create();
        $poll = $this->poll($tour, $owner);

        $option = $poll->options()->first();

        $this->actingAs($stranger)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $option->id])
            ->assertForbidden();

        $this->assertSame(0, TourPollVote::query()->count());
    }

    public function test_an_option_from_another_poll_cannot_be_voted_for(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $poll = $this->poll($tour, $owner);
        $other = $this->poll($tour, $owner, ['question' => 'Which hotel?']);

        $foreign = $other->options()->first();

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $foreign->id])
            ->assertNotFound();

        $this->assertSame(0, TourPollVote::query()->count());
    }

    public function test_a_poll_from_another_trip_cannot_be_voted_for(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $other = $this->tour($owner);
        $member = $this->traveller($tour);
        $poll = $this->poll($other, $owner);

        $option = $poll->options()->first();

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $option->id])
            ->assertNotFound();
    }

    public function test_voting_after_the_deadline_is_refused(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $poll = $this->poll($tour, $owner, ['closes_at' => now()->subMinute()]);

        $option = $poll->options()->first();

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $option->id])
            ->assertStatus(409);

        $this->assertSame(0, TourPollVote::query()->count());
    }

    public function test_voting_on_a_closed_poll_is_refused(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $poll = $this->poll($tour, $owner, ['closed_at' => now()]);

        $option = $poll->options()->first();

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $option->id])
            ->assertStatus(409);

        $this->assertSame(0, TourPollVote::query()->count());
    }

    // ------------------------------------------------------------------
    // Closing a poll
    // ------------------------------------------------------------------

    public function test_a_planner_can_close_a_poll_and_record_the_decision(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $poll = $this->poll($tour, $owner);

        $winner = $poll->options()->first();

        $this->actingAs($owner)
            ->patch("/tours/{$tour->slug}/polls/{$poll->id}/close", [
                'decided_option_id' => $winner->id,
            ])
            ->assertRedirect();

        $poll->refresh();

        $this->assertNotNull($poll->closed_at);
        $this->assertSame($winner->id, $poll->decided_option_id);
        $this->assertFalse($poll->isOpen());
    }

    public function test_a_traveller_cannot_close_a_poll(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $poll = $this->poll($tour, $owner);

        $this->actingAs($member)
            ->patch("/tours/{$tour->slug}/polls/{$poll->id}/close")
            ->assertForbidden();

        $this->assertNull($poll->refresh()->closed_at);
    }

    public function test_an_option_from_another_poll_cannot_be_the_decision(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $poll = $this->poll($tour, $owner);
        $other = $this->poll($tour, $owner, ['question' => 'Which hotel?']);

        $this->actingAs($owner)
            ->patch("/tours/{$tour->slug}/polls/{$poll->id}/close", [
                'decided_option_id' => $other->options()->first()->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNull($poll->refresh()->decided_option_id);
    }

    public function test_a_closed_poll_can_be_opened_again(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $poll = $this->poll($tour, $owner, ['closed_at' => now()]);

        $this->actingAs($owner)
            ->patch("/tours/{$tour->slug}/polls/{$poll->id}/close")
            ->assertRedirect();

        $poll->refresh();

        $this->assertNull($poll->closed_at);
        $this->assertTrue($poll->isOpen());
    }

    public function test_a_poll_whose_deadline_has_passed_stays_closed(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $poll = $this->poll($tour, $owner, [
            'closed_at' => now(),
            'closes_at' => now()->subMinute(),
        ]);

        // The deadline was the group's own promise, so reopening it
        // would break that promise.
        $this->actingAs($owner)
            ->patch("/tours/{$tour->slug}/polls/{$poll->id}/close")
            ->assertRedirect();

        $this->assertFalse($poll->refresh()->isOpen());
    }

    public function test_a_planner_can_remove_a_poll(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $poll = $this->poll($tour, $owner);
        $member = $this->traveller($tour);

        $option = $poll->options()->first();

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $option->id])
            ->assertOk();

        $this->actingAs($owner)
            ->delete("/tours/{$tour->slug}/polls/{$poll->id}")
            ->assertRedirect();

        $this->assertSame(0, TourPoll::query()->count());
        $this->assertSame(0, TourPollOption::query()->count());
        $this->assertSame(0, TourPollVote::query()->count());
    }

    // ------------------------------------------------------------------
    // Anonymity
    // ------------------------------------------------------------------

    public function test_an_anonymous_poll_does_not_name_its_voters(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $poll = $this->poll($tour, $owner, ['is_anonymous' => true]);

        $option = $poll->options()->first();

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $option->id])
            ->assertOk()
            // The tally is there, but nobody's name is.
            ->assertJsonPath('poll.options.0.vote_count', 1)
            ->assertJsonPath('poll.options.0.voters', []);

        $poll->refresh()->load(['options', 'votes']);

        $this->assertSame([], $poll->toListArray()['options'][0]['voters']);
        // The voter still sees their own vote.
        $this->assertSame(
            [$option->id],
            $poll->toReaderArray($member)['my_option_ids'],
        );
    }

    public function test_a_named_poll_shows_who_voted(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $poll = $this->poll($tour, $owner, ['is_anonymous' => false]);

        $option = $poll->options()->first();

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $option->id])
            ->assertOk();

        $poll->refresh()->load(['options', 'votes']);

        $voters = $poll->toListArray()['options'][0]['voters'];

        $this->assertCount(1, $voters);
        $this->assertSame($member->id, $voters[0]['id']);
    }

    // ------------------------------------------------------------------
    // The page
    // ------------------------------------------------------------------

    public function test_the_trip_page_shows_the_polls(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $poll = $this->poll($tour, $owner);

        $this->actingAs($owner)
            ->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('TourPlans/Show')
                ->has('polls', 1)
                ->where('polls.0.question', 'Which bus do we take?')
                ->has('polls.0.options', 2)
                ->where('polls.0.options.0.vote_count', 0)
                ->where('polls.0.participant_count', 0)
                ->where('polls.0.is_open', true)
                ->has('polls.0.my_option_ids', 0)
            );
    }

    public function test_the_trip_page_shows_the_reader_own_vote(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $poll = $this->poll($tour, $owner);

        $option = $poll->options()->first();

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $option->id])
            ->assertOk();

        $this->actingAs($member)
            ->get("/tours/{$tour->slug}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->has('polls.0.my_option_ids', 1)
                ->where('polls.0.my_option_ids.0', $option->id)
            );
    }

    public function test_the_participation_count_counts_people_not_votes(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $first = $this->traveller($tour);
        $second = $this->traveller($tour);
        $poll = $this->poll($tour, $owner, ['type' => TourPoll::TYPE_MULTIPLE]);

        $options = $poll->options;

        $this->actingAs($first)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $options[0]->id])
            ->assertOk();

        $this->actingAs($first)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $options[1]->id])
            ->assertOk();

        $this->actingAs($second)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $options[0]->id])
            ->assertOk();

        $poll->refresh()->load(['options', 'votes']);

        $this->assertSame(2, $poll->toListArray()['participant_count']);
    }

    // ------------------------------------------------------------------
    // Live updates
    // ------------------------------------------------------------------

    public function test_a_vote_is_broadcast_on_the_trip_channel(): void
    {
        Event::fake([TripContentUpdated::class]);

        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $poll = $this->poll($tour, $owner);

        $option = $poll->options()->first();

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $option->id])
            ->assertOk();

        Event::assertDispatched(
            TripContentUpdated::class,
            fn (TripContentUpdated $event): bool => $event->section === 'polls'
                && count($event->payload) === 1
                && $event->payload[0]['options'][0]['vote_count'] === 1,
        );
    }

    public function test_a_new_poll_is_broadcast_on_the_trip_channel(): void
    {
        Event::fake([TripContentUpdated::class]);

        $owner = User::factory()->create();
        $tour = $this->tour($owner);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/polls", [
                'question' => 'Which bus do we take?',
                'options' => [['label' => 'Green Line'], ['label' => 'Shohoz']],
            ])
            ->assertRedirect();

        Event::assertDispatched(
            TripContentUpdated::class,
            fn (TripContentUpdated $event): bool => $event->section === 'polls'
                && count($event->payload) === 1,
        );
    }

    public function test_the_members_are_told_a_question_is_waiting(): void
    {
        Event::fake([TripPollCreated::class]);

        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/polls", [
                'question' => 'Which bus do we take?',
                'options' => [['label' => 'Green Line'], ['label' => 'Shohoz']],
            ])
            ->assertRedirect();

        Event::assertDispatched(
            TripPollCreated::class,
            fn (TripPollCreated $event): bool => $event->recipient->id === $member->id
                && $event->closed === false,
        );
    }

    public function test_the_members_are_told_a_poll_is_closed(): void
    {
        Event::fake([TripPollCreated::class, TripPollClosed::class]);

        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $poll = $this->poll($tour, $owner);

        $this->actingAs($owner)
            ->patch("/tours/{$tour->slug}/polls/{$poll->id}/close")
            ->assertRedirect();

        Event::assertDispatched(
            TripPollClosed::class,
            fn (TripPollClosed $event): bool => $event->poll->id === $poll->id,
        );

        Event::assertDispatched(
            TripPollCreated::class,
            fn (TripPollCreated $event): bool => $event->recipient->id === $member->id
                && $event->closed === true,
        );
    }

    public function test_the_asker_is_not_told_about_their_own_poll(): void
    {
        Event::fake([TripPollCreated::class]);

        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $this->traveller($tour);

        $this->actingAs($owner)
            ->post("/tours/{$tour->slug}/polls", [
                'question' => 'Which bus do we take?',
                'options' => [['label' => 'Green Line'], ['label' => 'Shohoz']],
            ])
            ->assertRedirect();

        Event::assertNotDispatched(
            TripPollCreated::class,
            fn (TripPollCreated $event): bool => $event->recipient->id === $owner->id,
        );
    }

    // ------------------------------------------------------------------
    // Cleaning up
    // ------------------------------------------------------------------

    public function test_deleting_a_trip_takes_its_polls_with_it(): void
    {
        $owner = User::factory()->create();
        $tour = $this->tour($owner);
        $member = $this->traveller($tour);
        $poll = $this->poll($tour, $owner);

        $this->actingAs($member)
            ->patchJson("/tours/{$tour->slug}/polls/{$poll->id}/vote", ['option_id' => $poll->options()->first()->id])
            ->assertOk();

        $tour->delete();

        $this->assertSame(0, TourPoll::query()->count());
        $this->assertSame(0, TourPollOption::query()->count());
        $this->assertSame(0, TourPollVote::query()->count());
    }
}
