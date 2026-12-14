<?php

namespace Tests\Feature;

use App\Models\BusBooking;
use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Message;
use App\Models\TourChecklistItem;
use App\Models\TourItineraryDay;
use App\Models\TourPlace;
use App\Models\TourPlan;
use App\Models\TourPoll;
use App\Models\TourTask;
use App\Models\TripExpense;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The demo content has to survive a second seed run unchanged, or
 * `migrate --seed` quietly fills the database with copies of itself.
 */
class DemoContentSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_seeder_fills_the_demo_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $rafi = User::query()->where('email', 'rafi@tourmate.test')->firstOrFail();
        $nabila = User::query()->where('email', 'nabila@tourmate.test')->firstOrFail();

        // The boards of a trip.
        $this->assertGreaterThan(0, TourChecklistItem::query()->count());
        $this->assertGreaterThan(0, TourTask::query()->count());
        $this->assertGreaterThan(0, TourItineraryDay::query()->count());
        $this->assertGreaterThan(0, TourPlace::query()->count());

        // The ledger of a trip. Without it the trip page shows an
        // empty balance sheet.
        $this->assertGreaterThan(0, TripExpense::query()->count());

        // The questions put to the group, with answers and votes.
        $this->assertGreaterThan(0, TourPoll::query()->count());

        $poll = TourPoll::query()->with('options', 'votes')->firstOrFail();

        $this->assertGreaterThanOrEqual(2, $poll->options->count());
        $this->assertGreaterThan(0, $poll->votes->count());

        // One poll is anonymous, so the demo shows both kinds.
        $this->assertGreaterThan(0, TourPoll::query()->where('is_anonymous', true)->count());
        $this->assertGreaterThan(0, TourPoll::query()->where('is_anonymous', false)->count());

        // An application in each state the board can show.
        $this->assertSame(1, Interest::query()
            ->where('status', Interest::STATUS_PENDING)
            ->count());

        $this->assertSame(1, Interest::query()
            ->where('status', Interest::STATUS_ACCEPTED)
            ->count());

        // A conversation with messages in it, and a poll.
        $this->assertGreaterThan(0, Message::query()->where('type', Message::TYPE_TEXT)->count());

        $poll = Message::query()
            ->whereNotNull('meta')
            ->get()
            ->first(fn (Message $message): bool => isset($message->meta['poll']['question']));

        $this->assertNotNull($poll, 'The seeded conversation has no poll.');
        $this->assertNotEmpty($poll->meta['poll']['options']);

        // The travellers' panels.
        $this->assertGreaterThan(0, BusBooking::query()->where('user_id', $rafi->id)->count());
        $this->assertGreaterThan(0, BusBooking::query()->where('user_id', $nabila->id)->count());

        // Both of them end up in the same group chat.
        $group = Conversation::query()
            ->where('type', Conversation::TYPE_GROUP)
            ->whereHas('members', fn ($query) => $query->where('users.id', $rafi->id))
            ->whereHas('members', fn ($query) => $query->where('users.id', $nabila->id))
            ->first();

        $this->assertNotNull($group, 'The two travellers are not in a room together.');
    }

    public function test_seeding_twice_does_not_duplicate_anything(): void
    {
        $this->seed(DatabaseSeeder::class);

        $before = [
            'messages' => Message::query()->count(),
            'conversations' => Conversation::query()->count(),
            'interests' => Interest::query()->count(),
            'bookings' => BusBooking::query()->count(),
            'checklist' => TourChecklistItem::query()->count(),
            'tasks' => TourTask::query()->count(),
            'itinerary' => TourItineraryDay::query()->count(),
            'places' => TourPlace::query()->count(),
            'expenses' => TripExpense::query()->count(),
            'polls' => TourPoll::query()->count(),
            'poll_votes' => DB::table('tour_poll_votes')->count(),
            'trips' => TourPlan::query()->count(),
        ];

        $this->seed(DatabaseSeeder::class);

        $after = [
            'messages' => Message::query()->count(),
            'conversations' => Conversation::query()->count(),
            'interests' => Interest::query()->count(),
            'bookings' => BusBooking::query()->count(),
            'checklist' => TourChecklistItem::query()->count(),
            'tasks' => TourTask::query()->count(),
            'itinerary' => TourItineraryDay::query()->count(),
            'places' => TourPlace::query()->count(),
            'expenses' => TripExpense::query()->count(),
            'polls' => TourPoll::query()->count(),
            'poll_votes' => DB::table('tour_poll_votes')->count(),
            'trips' => TourPlan::query()->count(),
        ];

        $this->assertSame($before, $after, 'A second seed run changed the counts.');
    }

    public function test_seeding_twice_leaves_the_conversation_the_same(): void
    {
        $this->seed(DatabaseSeeder::class);

        $first = Message::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Message $message): array => [
                $message->conversation_id,
                $message->sender_id,
                $message->body,
                $message->meta,
            ])
            ->all();

        $this->seed(DatabaseSeeder::class);

        $second = Message::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Message $message): array => [
                $message->conversation_id,
                $message->sender_id,
                $message->body,
                $message->meta,
            ])
            ->all();

        $this->assertSame($first, $second, 'A second seed run changed the conversation.');
    }
}
