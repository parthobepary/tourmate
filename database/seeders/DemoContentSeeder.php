<?php

namespace Database\Seeders;

use App\Actions\StartConversation;
use App\Models\BusBooking;
use App\Models\BusService;
use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Message;
use App\Models\PostComment;
use App\Models\PostLike;
use App\Models\TourPlan;
use App\Models\TourPoll;
use App\Models\TravelPost;
use App\Models\TripExpense;
use App\Models\User;
use App\Models\UserFollow;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Fills the demo accounts with a life: applicants, a group chat with real
 * conversation, the boards of a couple of trips and a few bus bookings.
 *
 * The trips themselves come from `DatabaseSeeder`. This only adds the
 * people-and-conversation layer, so a fresh install has something to look
 * at rather than an empty inbox.
 *
 * Every write here is repeatable. The boards are cleared and rewritten,
 * and the conversations are rebuilt from scratch — a chat message has no
 * natural key, so the room is emptied and refilled rather than matched
 * row by row. That makes a second seed run produce the same database
 * instead of a second copy of the conversation.
 */
class DemoContentSeeder extends Seeder
{
    public function run(StartConversation $startConversation): void
    {
        $rafi = User::query()->where('email', 'rafi@tourmate.test')->first();
        $nabila = User::query()->where('email', 'nabila@tourmate.test')->first();

        if ($rafi === null || $nabila === null) {
            // The accounts are seeded by DatabaseSeeder, which calls this
            // one. Without them there is nothing to fill.
            return;
        }

        $this->seedTripContent($rafi, $nabila);
        $this->seedExpenses($rafi, $nabila);
        $this->seedPolls($rafi, $nabila);
        $this->seedInterests($rafi, $nabila);
        $this->seedConversations($rafi, $nabila, $startConversation);
        $this->seedBookings($rafi, $nabila);
        $this->seedFeed($rafi, $nabila);

        // One of the demo accounts moderates, so the report queue is
        // reachable on a fresh install. Without it the queue is a 403
        // for everybody and there is nothing to look at.
        if ($rafi->role !== User::ROLE_MODERATOR) {
            $rafi->update(['role' => User::ROLE_MODERATOR]);
        }
    }

    /**
     * The travel feed: a few posts, some likes, some comments and a
     * follow or two, so the feed is not an empty page on a fresh install.
     */
    private function seedFeed(User $rafi, User $nabila): void
    {
        $sajek = TourPlan::query()->where('slug', 'sajek-hill-trek')->first();
        $coxs = TourPlan::query()->where('slug', 'coxs-bazar-sea-beach-trip')->first();

        // The posts are cleared and rewritten, so a second seed run
        // produces the same feed rather than a second copy of it.
        PostComment::query()->forceDelete();
        PostLike::query()->forceDelete();
        TravelPost::query()->forceDelete();
        UserFollow::query()->forceDelete();

        $posts = [];

        $posts[] = TravelPost::query()->create([
            'user_id' => $rafi->id,
            'tour_plan_id' => $sajek?->id,
            'body' => "We left Bichanakandi at seven in the morning so the light would be on the valley before the haze. Worth every one of the four hours of stairs.\n\nThe tea stall at Rajdu is worth the stop — and the waterfall after it is the reason people come.",
            'destination' => 'Sajek, Bandarban',
            'traveled_on' => now()->subDays(20)->toDateString(),
            'visibility' => TravelPost::VISIBILITY_PUBLIC,
        ]);

        $posts[] = TravelPost::query()->create([
            'user_id' => $nabila->id,
            'tour_plan_id' => $coxs?->id,
            'body' => "Three days on the Cox's Bazar seafront and we still did not get bored of it.\n\nThe Koloni seafront in the evening is the part worth the trip. The rest of the strip is plastic chairs and very loud speakers, but walk five minutes inland and the town is a completely different place.",
            'destination' => "Cox's Bazar",
            'traveled_on' => now()->subDays(9)->toDateString(),
            'visibility' => TravelPost::VISIBILITY_PUBLIC,
        ]);

        $posts[] = TravelPost::query()->create([
            'user_id' => $rafi->id,
            'body' => "Some notes for anybody planning the Sajek trip, so you do not learn them the way we did.\n\nThe last jeep down leaves the Khagrachhari bus terminal in the afternoon, not the morning. We assumed there would be another one and sat in a café for two hours waiting for it.",
            'destination' => 'Sajek, Bandarban',
            'traveled_on' => now()->subDays(18)->toDateString(),
            // Followers only — so a fresh install shows a post that a
            // signed-out reader cannot see.
            'visibility' => TravelPost::VISIBILITY_FOLLOWERS,
        ]);

        $posts[] = TravelPost::query()->create([
            'user_id' => $nabila->id,
            'body' => "Greetings from the beach. The wind was doing something unpleasant to everything we brought with us, but the water was warm enough to stay in.",
            'destination' => "Cox's Bazar",
            'traveled_on' => now()->subDays(8)->toDateString(),
            'visibility' => TravelPost::VISIBILITY_PUBLIC,
        ]);

        // The likes.
        PostLike::query()->create([
            'travel_post_id' => $posts[0]->id,
            'user_id' => $nabila->id,
        ]);

        PostLike::query()->create([
            'travel_post_id' => $posts[1]->id,
            'user_id' => $rafi->id,
        ]);

        $posts[0]->update(['likes_count' => 1]);
        $posts[1]->update(['likes_count' => 1]);

        // The comments.
        $comment = PostComment::query()->create([
            'travel_post_id' => $posts[0]->id,
            'user_id' => $nabila->id,
            'body' => 'The tea stall at Rajdu is exactly as good as people say.',
        ]);

        PostComment::query()->create([
            'travel_post_id' => $posts[0]->id,
            'user_id' => $rafi->id,
            'parent_id' => $comment->id,
            'body' => 'It is. We went back twice.',
        ]);

        PostComment::query()->create([
            'travel_post_id' => $posts[1]->id,
            'user_id' => $rafi->id,
            'body' => 'Good shout about walking inland — I had assumed the whole strip was like that.',
        ]);

        $posts[0]->update(['comments_count' => 2]);
        $posts[1]->update(['comments_count' => 1]);

        // The follows, in both directions.
        UserFollow::query()->create([
            'follower_id' => $rafi->id,
            'followed_id' => $nabila->id,
        ]);

        UserFollow::query()->create([
            'follower_id' => $nabila->id,
            'followed_id' => $rafi->id,
        ]);
    }

    /**
     * The boards of a few trips: a checklist, a plan, the places to see
     * and the jobs.
     */
    private function seedTripContent(User $rafi, User $nabila): void
    {
        $sajek = TourPlan::query()->where('slug', 'sajek-hill-trek')->first();

        if ($sajek !== null) {
            $this->replaceChecklist($sajek, [
                ['title' => 'Pack walking shoes', 'note' => 'The trail to the summit is not a stroll.', 'done_by' => $rafi],
                ['title' => 'Carry a light jacket', 'note' => 'It drops to single digits at Rajdu at night.', 'done_by' => null],
                ['title' => 'Cash for the tea stalls', 'note' => 'No card machine past the last resort.', 'done_by' => null],
                ['title' => 'Download the offline map', 'note' => 'There is no signal above Rajdu.', 'done_by' => $nabila],
            ]);

            $this->replaceTasks($sajek, [
                ['title' => 'Book the AC bus to Bandarban', 'note' => 'Green Line leaves at 7am. Aim to be at the counter by 6.', 'assigned_to' => $rafi, 'due_days' => 3],
                ['title' => 'Reserve the beds at Rajdu', 'note' => 'Two rooms for six, so it has to be done early.', 'assigned_to' => $nabila, 'due_days' => 5],
                ['title' => 'Work out the jeep from Khagrachhari', 'note' => 'Shared between whoever comes.', 'assigned_to' => null, 'due_days' => 7],
                ['title' => 'Buy snacks for the bus ride', 'note' => 'Nothing sells on the hill except tea.', 'assigned_to' => null, 'due_days' => 2],
            ]);

            $this->replaceItinerary($sajek, [
                ['day' => 1, 'title' => 'Dhaka to Bandarban', 'description' => 'Bus from Dhaka at 7am, seven hours on the road with a stop at Feni for lunch. Straight on to the jeep up to Khagrachhari and a night in the guesthouse there.', 'place' => 'Bandarban', 'stops' => [
                ['title' => 'Bus from Dhaka', 'place' => 'Dhaka', 'starts_at' => '07:00', 'ends_at' => '10:00', 'duration_minutes' => 180, 'estimated_cost' => 120000, 'category' => 'transport'],
                ['title' => 'Lunch at Feni', 'place' => 'Feni', 'starts_at' => '10:15', 'duration_minutes' => 45, 'estimated_cost' => 35000, 'category' => 'food'],
                ['title' => 'Jeep to Khagrachhari', 'place' => 'Bandarban', 'starts_at' => '13:30', 'duration_minutes' => 180, 'estimated_cost' => 90000, 'category' => 'transport'],
                ['title' => 'Night at the guesthouse', 'place' => 'Khagrachhari', 'starts_at' => '17:00', 'duration_minutes' => 60, 'estimated_cost' => 70000, 'category' => 'accommodation'],
            ]],
                ['day' => 2, 'title' => 'Into the hills', 'description' => 'Jeep from Khagrachhari to Alikadam, then on to Rajdu. Tea gardens on the way and the Golden Buddha at Bogaibazar if the light holds.', 'place' => 'Alikadam', 'stops' => [
                ['title' => 'Breakfast in Khagrachhari', 'starts_at' => '07:30', 'duration_minutes' => 45, 'estimated_cost' => 25000, 'category' => 'food'],
                ['title' => 'Jeep to Alikadam', 'place' => 'Alikadam', 'starts_at' => '08:30', 'duration_minutes' => 120, 'estimated_cost' => 60000, 'category' => 'transport'],
                ['title' => 'Alikadam lake', 'place' => 'Alikadam', 'starts_at' => '11:00', 'duration_minutes' => 90, 'estimated_cost' => 20000, 'category' => 'tickets'],
                ['title' => 'On to Rajdu', 'place' => 'Rajdu', 'starts_at' => '13:00', 'duration_minutes' => 90, 'estimated_cost' => 45000, 'category' => 'transport'],
                ['title' => 'The Golden Buddha at Bogaibazar', 'place' => 'Bogaibazar', 'starts_at' => '15:30', 'duration_minutes' => 90, 'estimated_cost' => 15000, 'category' => 'tickets'],
            ]],
                ['day' => 3, 'title' => 'The summit and back', 'description' => 'Walk up to the Buddha at sunrise, back down for lunch and the jeep out to Bandarban. Overnight in the town before the bus home the next morning.', 'place' => 'Sajek', 'stops' => [
                ['title' => 'Walk up to the Buddha', 'place' => 'Sajek', 'starts_at' => '05:30', 'duration_minutes' => 180, 'estimated_cost' => 0, 'category' => 'other'],
                ['title' => 'Tea at the summit', 'starts_at' => '09:00', 'duration_minutes' => 45, 'estimated_cost' => 12000, 'category' => 'food'],
                ['title' => 'Lunch in Alikadam', 'place' => 'Alikadam', 'starts_at' => '12:00', 'duration_minutes' => 60, 'estimated_cost' => 40000, 'category' => 'food'],
                ['title' => 'Jeep down to Bandarban', 'place' => 'Bandarban', 'starts_at' => '14:00', 'duration_minutes' => 240, 'estimated_cost' => 90000, 'category' => 'transport'],
                ['title' => 'Night in Bandarban town', 'place' => 'Bandarban', 'starts_at' => '19:00', 'duration_minutes' => 60, 'estimated_cost' => 70000, 'category' => 'accommodation'],
            ]],
            ]);

            $this->replaceBudgetEstimates($sajek, [
                ['category' => 'transport', 'estimated_amount' => 495000, 'note' => 'The bus both ways and the jeeps up.'],
                ['category' => 'accommodation', 'estimated_amount' => 210000, 'note' => 'Two nights, split three ways.'],
                ['category' => 'food', 'estimated_amount' => 22000, 'is_per_person' => true, 'note' => 'Three days of eating.'],
                ['category' => 'tickets', 'estimated_amount' => 55000, 'note' => 'The lake, the Buddha and the jeep for the walk.'],
                ['category' => 'shopping', 'estimated_amount' => 8000, 'is_per_person' => true, 'note' => 'Tea and things for the road.'],
            ]);

            $this->replacePlaces($sajek, [
                ['name' => 'Golden Buddha', 'note' => 'Best at sunrise, and there is a tea stall at the top.'],
                ['name' => 'Alikadam lake', 'note' => 'The jeep road runs right past it.'],
                ['name' => 'Rajdu', 'note' => 'Where we stay. The only place with proper beds up there.'],
                ['name' => 'Bogaibazar', 'note' => 'On the way up — the second Buddha, and the waterfall.'],
            ]);
        }

        $coxs = TourPlan::query()->where('slug', 'coxs-bazar-beach-run')->first();

        if ($coxs !== null) {
            $this->replaceChecklist($coxs, [
                ['title' => 'Sunscreen', 'note' => 'The beach is white sand and there is no shade.', 'done_by' => $nabila],
                ['title' => 'Cash for the island', 'note' => 'The ATM in town is unreliable.', 'done_by' => null],
            ]);

            $this->replaceTasks($coxs, [
                ['title' => 'Book the boat to Saint Martin', 'note' => 'The morning boat is the better one for the light.', 'assigned_to' => $nabila, 'due_days' => 4],
            ]);

            $this->replaceItinerary($coxs, [
                ['day' => 1, 'title' => 'Down to the coast', 'description' => 'Bus from Dhaka, long day on the road and into the evening in Cox\'s Bazar.', 'place' => 'Cox\'s Bazar', 'stops' => [
                ['title' => 'Bus from Dhaka', 'place' => 'Dhaka', 'starts_at' => '06:30', 'duration_minutes' => 540, 'estimated_cost' => 160000, 'category' => 'transport'],
                ['title' => 'Lunch on the road', 'starts_at' => '12:30', 'duration_minutes' => 45, 'estimated_cost' => 30000, 'category' => 'food'],
                ['title' => 'Evening on Laboni beach', 'place' => 'Cox\'s Bazar', 'starts_at' => '17:00', 'duration_minutes' => 120, 'estimated_cost' => 0, 'category' => 'other'],
                ['title' => 'Night on the sea front', 'place' => 'Cox\'s Bazar', 'starts_at' => '20:00', 'duration_minutes' => 60, 'estimated_cost' => 65000, 'category' => 'accommodation'],
            ]],
                ['day' => 2, 'title' => 'The reef', 'description' => 'Boat out to Himchari in the morning, coral and green water. Back on the sand for the evening.', 'place' => 'Himchari', 'stops' => [
                ['title' => 'Breakfast by the water', 'place' => 'Cox\'s Bazar', 'starts_at' => '07:00', 'duration_minutes' => 45, 'estimated_cost' => 20000, 'category' => 'food'],
                ['title' => 'Boat to Himchari', 'place' => 'Himchari', 'starts_at' => '08:30', 'duration_minutes' => 120, 'estimated_cost' => 45000, 'category' => 'tickets'],
                ['title' => 'Snorkelling off the reef', 'place' => 'Himchari', 'starts_at' => '11:00', 'duration_minutes' => 120, 'estimated_cost' => 35000, 'category' => 'tickets'],
                ['title' => 'Lunch back on the mainland', 'place' => 'Cox\'s Bazar', 'starts_at' => '13:30', 'duration_minutes' => 60, 'estimated_cost' => 35000, 'category' => 'food'],
                ['title' => 'Souvenirs in town', 'place' => 'Cox\'s Bazar', 'starts_at' => '16:00', 'duration_minutes' => 60, 'estimated_cost' => 25000, 'category' => 'shopping'],
            ]],
            ]);

            $this->replaceBudgetEstimates($coxs, [
                ['category' => 'transport', 'estimated_amount' => 160000, 'note' => 'The bus down from Dhaka.'],
                ['category' => 'accommodation', 'estimated_amount' => 65000, 'note' => 'One night by the sea front.'],
                ['category' => 'food', 'estimated_amount' => 18000, 'is_per_person' => true, 'note' => 'Two days of eating.'],
                ['category' => 'tickets', 'estimated_amount' => 80000, 'note' => 'The boat and the reef.'],
                ['category' => 'shopping', 'estimated_amount' => 12000, 'is_per_person' => true, 'note' => 'Whatever the group brings back.'],
            ]);

            $this->replacePlaces($coxs, [
                ['name' => 'Laboni beach', 'note' => 'Right by the town, so an easy first dip.'],
                ['name' => 'Inani lighthouse', 'note' => 'About an hour south by local bus.'],
            ]);
        }
    }

    /**
     * Applications on the demo trips, in every state the board can show.
     */
    private function seedInterests(User $rafi, User $nabila): void
    {
        $sajek = TourPlan::query()->where('slug', 'sajek-hill-trek')->first();

        // The traveller has applied to the planner's trip and been
        // accepted, so the group chat below has two people in it.
        if ($sajek !== null) {
            $this->seedInterest($sajek, $nabila, 'Interested in the hill track — I have done Rajdu twice. Can I bring my own tent?', Interest::STATUS_ACCEPTED);
        }

        $sreemangal = TourPlan::query()->where('slug', 'sreemangal-weekend')->first();

        // Still pending, so the planner has something to answer.
        if ($sreemangal !== null) {
            $this->seedInterest($sreemangal, $nabila, 'Count me in for the weekend. I can drive, so I do not need a bus seat.', Interest::STATUS_PENDING);
        }
    }

    /**
     * One application, keyed on the trip and the applicant so a second
     * seed run does not duplicate it.
     */
    private function seedInterest(TourPlan $tour, User $user, string $message, string $status): void
    {
        Interest::query()->updateOrCreate(
            ['tour_plan_id' => $tour->id, 'user_id' => $user->id],
            [
                'message' => $message,
                'status' => $status,
                'responded_at' => $status === Interest::STATUS_PENDING ? null : now()->subDays(2),
            ],
        );
    }

    /**
     * The group chat for the trip they share, and the direct thread that
     * went with it.
     */
    private function seedConversations(User $rafi, User $nabila, StartConversation $startConversation): void
    {
        $sajek = TourPlan::query()->where('slug', 'sajek-hill-trek')->first();

        if ($sajek === null) {
            return;
        }

        $group = $startConversation->forTrip($sajek);

        // The planner is already in the room. The other traveller joins
        // because their application was accepted — the same thing the
        // planner's action does on the real site.
        $startConversation->addMember($group, $nabila);

        // A chat message has no natural key, so the room is emptied and
        // refilled rather than matched row by row. That way a second seed
        // run produces the same conversation instead of a second copy of
        // it.
        $this->emptyRoom($group);

        $this->say($group, $rafi, 'Bus is booked. Green Line, 7am from the VIP counter — I will meet everyone there.', 3);
        $this->say($group, $nabila, 'Beds at Rajdu are confirmed, two rooms for six. I asked for the ones at the back, away from the generator.', 2);
        $this->say($group, $rafi, 'Anybody who wants to bring their own tent, say so now so I can tell them not to carry a rented one.', 2);
        $this->say($group, $nabila, 'I can carry the tent. I have a two-man one that fits in the jeep.', 1);
        $this->say($group, $rafi, 'Perfect. Bring the tent and I will handle the food on the road.', 1);

        // A poll, the way a group actually settles this kind of question.
        $this->sayWithPoll(
            $group,
            $rafi,
            'Who is bringing the tent?',
            [
                ['label' => 'I have one', 'claimed_by' => $nabila],
                ['label' => 'Need to buy one', 'claimed_by' => null],
                ['label' => 'Sleeping in a bed, not needed', 'claimed_by' => $rafi],
            ],
            1,
        );

        $this->say($group, $nabila, 'Vote is on me. Also — does anyone have a spare power bank, mine is dead.', 0);

        $direct = $startConversation->between($rafi, $nabila);

        $this->emptyRoom($direct);

        $this->say($direct, $rafi, 'Are you still up for the second night in Rajdu, or should we do a day trip to Alikadam instead?', 2);
        $this->say($direct, $nabila, 'Second night. I have already paid for the beds, so let us not waste them.', 1);
        $this->say($direct, $rafi, 'Good. Then I will book the jeep for the morning.', 1);

        // The inbox sorts by when a room last spoke, and shows how long
        // ago that was. Both come from the room, so they are set once the
        // conversation is in place.
        $this->stampRooms($group, $direct);
    }

    /**
     * Clear a room's messages and its read markers.
     *
     * The read markers go too: a member who has already read the old
     * conversation would otherwise start the new one with everything
     * already read.
     */
    private function emptyRoom(Conversation $conversation): void
    {
        $conversation->messages()->delete();

        foreach ($conversation->members as $member) {
            $conversation->members()->updateExistingPivot($member->id, [
                'last_read_message_id' => null,
                'last_read_at' => null,
            ]);
        }

        $conversation->update(['last_message_at' => null]);
    }

    /**
     * Move each room's last message marker onto the newest message it
     * holds, and mark the conversation read for everyone in it.
     */
    private function stampRooms(Conversation ...$conversations): void
    {
        foreach ($conversations as $conversation) {
            $newest = $conversation->messages()->latest('id')->first();

            if ($newest === null) {
                continue;
            }

            $conversation->update(['last_message_at' => $newest->created_at]);

            foreach ($conversation->members as $member) {
                $conversation->members()->updateExistingPivot($member->id, [
                    'last_read_message_id' => $newest->id,
                    'last_read_at' => now(),
                ]);
            }
        }
    }

    /**
     * A line in a room, dated a few days back so the inbox ordering looks
     * like a conversation rather than a wall of same-minute messages.
     */
    private function say(Conversation $conversation, User $sender, string $body, int $daysAgo): void
    {
        $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => $body,
            'type' => Message::TYPE_TEXT,
            'created_at' => now()->subDays($daysAgo),
            'updated_at' => now()->subDays($daysAgo),
        ]);
    }

    /**
     * A poll, in the same shape the chat controller writes.
     */
    private function sayWithPoll(Conversation $conversation, User $sender, string $question, array $options, int $daysAgo): void
    {
        $formatted = [];
        $id = 0;

        foreach ($options as $option) {
            $id++;
            $formatted[] = [
                'id' => $id,
                'label' => $option['label'],
                'claimed_by' => $option['claimed_by']?->id,
            ];
        }

        $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => '',
            'type' => Message::TYPE_TEXT,
            'meta' => ['poll' => ['question' => $question, 'options' => $formatted]],
            'created_at' => now()->subDays($daysAgo),
            'updated_at' => now()->subDays($daysAgo),
        ]);
    }

    /**
     * A few bus bookings in the travellers' panels, in each state.
     */
    private function seedBookings(User $rafi, User $nabila): void
    {
        $greenLine = BusService::query()
            ->whereHas('provider', fn ($query) => $query->where('slug', 'green-line'))
            ->where('from_terminal', 'Dhaka')
            ->where('to_terminal', 'Bandarban')
            ->first();

        if ($greenLine !== null) {
            $this->seedBooking($rafi, $greenLine, BusBooking::STATUS_BOOKED, 5, 'GL-4821', 'Window seat if it is free.');
        }

        $shohoz = BusService::query()
            ->whereHas('provider', fn ($query) => $query->where('slug', 'shohoz'))
            ->where('from_terminal', 'Dhaka')
            ->where('to_terminal', 'Sreemangal')
            ->first();

        if ($shohoz !== null) {
            $this->seedBooking($rafi, $shohoz, BusBooking::STATUS_PLANNED, 12, null, 'Waiting to see if anyone else wants to split this.');
        }

        $chattogram = BusService::query()
            ->where('from_terminal', 'Dhaka')
            ->where('to_terminal', 'Chattogram')
            ->first();

        if ($chattogram !== null) {
            $this->seedBooking($nabila, $chattogram, BusBooking::STATUS_BOOKED, 2, 'SHO-9930', null);
        }
    }

    /**
     * One booking, keyed on the traveller and the service so a second seed
     * run updates it rather than adding another.
     */
    private function seedBooking(User $user, BusService $service, string $status, int $daysAway, ?string $reference, ?string $notes): void
    {
        BusBooking::query()->updateOrCreate(
            ['user_id' => $user->id, 'bus_service_id' => $service->id],
            [
                'provider_id' => $service->provider_id,
                'status' => $status,
                'travel_date' => now()->addDays($daysAway)->toDateString(),
                'seats' => 1,
                'reference' => $reference,
                'notes' => $notes,
            ],
        );
    }

    /**
     * The questions put to the group on a trip.
     *
     * The polls are cleared and rewritten, so re-seeding gives the same
     * board rather than a second copy of every question.
     */
    private function seedPolls(User $rafi, User $nabila): void
    {
        $sajek = TourPlan::query()->where('slug', 'sajek-hill-trek')->first();

        if ($sajek !== null) {
            $this->replacePolls($sajek, [
                [
                    'question' => 'Which day should we leave for Bandarban?',
                    'category' => 'dates',
                    'type' => TourPoll::TYPE_SINGLE,
                    'is_anonymous' => false,
                    'asked_by' => $rafi,
                    'options' => [
                        ['label' => 'Friday morning', 'note' => 'The 7am bus is the only one that gets us there in daylight.', 'voters' => [$rafi]],
                        ['label' => 'Saturday morning', 'note' => 'A day later, but the whole group can make it.', 'voters' => [$nabila]],
                        ['label' => 'Friday evening', 'note' => 'The night bus — cheaper, and we lose a day at the top.', 'voters' => []],
                    ],
                ],
                [
                    'question' => 'Which bus company should we book with?',
                    'category' => 'transport',
                    'type' => TourPoll::TYPE_SINGLE,
                    'is_anonymous' => false,
                    'asked_by' => $rafi,
                    'options' => [
                        ['label' => 'Green Line', 'note' => 'AC, and the counter at Kazi Nazrul Islam Road.', 'voters' => [$rafi, $nabila]],
                        ['label' => 'Shohoz', 'note' => 'The online booking is easier.', 'voters' => []],
                        ['label' => 'BRTC', 'note' => 'Cheapest by far.', 'voters' => []],
                    ],
                ],
                [
                    'question' => 'How much are you happy to put towards the jeep?',
                    'category' => 'transport',
                    'type' => TourPoll::TYPE_MULTIPLE,
                    'is_anonymous' => true,
                    'asked_by' => $rafi,
                    'options' => [
                        ['label' => 'Up to 900 taka', 'voters' => [$nabila]],
                        ['label' => 'Up to 1,200 taka', 'voters' => [$rafi]],
                        ['label' => 'Whatever it takes to get up there', 'voters' => []],
                    ],
                ],
            ]);
        }

        $coxs = TourPlan::query()->where('slug', 'coxs-bazar-beach-run')->first();

        if ($coxs !== null) {
            $this->replacePolls($coxs, [
                [
                    'question' => 'Saint Martin or Himchari?',
                    'category' => 'destination',
                    'type' => TourPoll::TYPE_SINGLE,
                    'is_anonymous' => false,
                    'asked_by' => $nabila,
                    'options' => [
                        ['label' => 'Saint Martin', 'note' => 'The boat stops right on the island.', 'voters' => [$nabila]],
                        ['label' => 'Himchari', 'note' => 'The coral and the snorkelling.', 'voters' => []],
                        ['label' => 'Both, if we have the time', 'voters' => [$rafi]],
                    ],
                ],
            ]);
        }
    }

    /**
     * The polls of a trip, replaced wholesale so the seed is repeatable.
     *
     * @param  list<array{question: string, category: string, type: string, is_anonymous: bool, asked_by: User, options: list<array{label: string, note?: string|null, voters: list<User>}>}>  $polls
     */
    private function replacePolls(TourPlan $tour, array $polls): void
    {
        foreach ($tour->polls as $poll) {
            $poll->votes()->delete();
        }

        $tour->polls()->delete();

        foreach ($polls as $poll) {
            $created = $tour->polls()->create([
                'created_by' => $poll['asked_by']->id,
                'question' => $poll['question'],
                'category' => $poll['category'],
                'type' => $poll['type'],
                'is_anonymous' => $poll['is_anonymous'],
                'closes_at' => null,
            ]);

            foreach ($poll['options'] as $index => $option) {
                $createdOption = $created->options()->create([
                    'label' => $option['label'],
                    'note' => $option['note'] ?? null,
                    'position' => $index,
                ]);

                foreach ($option['voters'] as $voter) {
                    $created->votes()->create([
                        'tour_poll_option_id' => $createdOption->id,
                        'user_id' => $voter->id,
                    ]);
                }
            }
        }
    }

    /**
     * The checklist of a trip, replaced wholesale so the seed is
     * repeatable.
     *
     * @param  list<array{title: string, note: string|null, done_by: User|null}>  $items
     */
    private function replaceChecklist(TourPlan $tour, array $items): void
    {
        $tour->checklistItems()->delete();

        foreach ($items as $index => $item) {
            $tour->checklistItems()->create([
                'title' => $item['title'],
                'note' => $item['note'],
                'is_done' => $item['done_by'] !== null,
                'done_by' => $item['done_by']?->id,
                'position' => $index,
            ]);
        }
    }

    /**
     * The jobs of a trip.
     *
     * @param  list<array{title: string, note: string|null, assigned_to: User|null, due_days: int|null}>  $items
     */
    private function replaceTasks(TourPlan $tour, array $items): void
    {
        $tour->tasks()->delete();

        foreach ($items as $index => $item) {
            $tour->tasks()->create([
                'title' => $item['title'],
                'note' => $item['note'],
                'assigned_to' => $item['assigned_to']?->id,
                'due_date' => $item['due_days'] === null ? null : now()->addDays($item['due_days'])->toDateString(),
                'is_done' => false,
                'position' => $index,
            ]);
        }
    }

    /**
     * The day-by-day plan of a trip.
     *
     * A day may carry its own stops. A stop holds the group's estimate
     * of what it will cost, which the budget page sets next to what the
     * trip has actually spent.
     *
     * @param  list<array{day: int, title: string, description: string|null, place: string|null, stops?: list<array<string, mixed>>}>  $days
     */
    private function replaceItinerary(TourPlan $tour, array $days): void
    {
        $tour->itineraryDays()->delete();

        foreach ($days as $day) {
            $model = $tour->itineraryDays()->create([
                'day_number' => $day['day'],
                'title' => $day['title'],
                'description' => $day['description'],
                'place' => $day['place'],
            ]);

            foreach ($day['stops'] ?? [] as $position => $stop) {
                $model->stops()->create([
                    ...$stop,
                    'position' => $position,
                ]);
            }
        }
    }

    /**
     * What the group expects to spend, heading by heading.
     *
     * These are the estimates. The money the trip actually spent lives
     * in the expenses, and the two are shown side by side rather than
     * merged.
     *
     * @param  list<array{category: string, estimated_amount: int, is_per_person?: bool, note?: string|null}>  $estimates
     */
    private function replaceBudgetEstimates(TourPlan $tour, array $estimates): void
    {
        $tour->budgetEstimates()->delete();

        foreach ($estimates as $estimate) {
            $tour->budgetEstimates()->create([
                'category' => $estimate['category'],
                'estimated_amount' => $estimate['estimated_amount'],
                'is_per_person' => $estimate['is_per_person'] ?? false,
                'note' => $estimate['note'] ?? null,
            ]);
        }
    }

    /**
     * The places a trip will see.
     *
     * @param  list<array{name: string, note: string|null}>  $places
     */
    private function replacePlaces(TourPlan $tour, array $places): void
    {
        $tour->places()->delete();

        foreach ($places as $index => $place) {
            $tour->places()->create([
                'name' => $place['name'],
                'note' => $place['note'],
                'position' => $index,
            ]);
        }
    }

    /**
     * What the demo trips have actually spent.
     *
     * The budget board says what the trip is expected to cost; the
     * expense board says what has been paid so far. Without both, the
     * trip page shows an empty ledger and the balances have nothing to
     * settle.
     */
    private function seedExpenses(User $rafi, User $nabila): void
    {
        $sajek = TourPlan::query()->where('slug', 'sajek-hill-trek')->first();

        if ($sajek !== null) {
            $this->replaceExpenses($sajek, [
                ['title' => 'Bus to Sajek', 'amount' => 250000, 'category' => 'transport', 'payer' => $rafi, 'days_ago' => 20],
                ['title' => 'Jeep to Khagrachhari', 'amount' => 90000, 'category' => 'transport', 'payer' => $nabila, 'days_ago' => 19],
                ['title' => 'Two nights at Rajdu', 'amount' => 140000, 'category' => 'accommodation', 'payer' => $rafi, 'days_ago' => 18],
                ['title' => 'Boat on Alikadam lake', 'amount' => 20000, 'category' => 'tickets', 'payer' => $nabila, 'days_ago' => 17],
            ]);
        }

        $coxs = TourPlan::query()->where('slug', 'coxs-bazar-beach-run')->first();

        if ($coxs !== null) {
            $this->replaceExpenses($coxs, [
                ['title' => 'Bus down to Cox\'s Bazar', 'amount' => 160000, 'category' => 'transport', 'payer' => $rafi, 'days_ago' => 12],
                ['title' => 'The boat to Saint Martin', 'amount' => 80000, 'category' => 'tickets', 'payer' => $nabila, 'days_ago' => 10],
            ]);
        }
    }

    /**
     * The expenses on a trip.
     *
     * The ledger is cleared and rewritten, so re-seeding gives the same
     * board rather than a second copy of every row.
     *
     * @param  list<array{title: string, amount: int, category: string, payer: User, days_ago: int}>  $expenses
     */
    private function replaceExpenses(TourPlan $tour, array $expenses): void
    {
        $tour->expenses()->delete();

        // Every expense is shared by the people who paid for something.
        // Without shares the board says everybody is owed money.
        $people = array_map(fn (array $expense): int => $expense['payer']->id, $expenses);

        foreach ($expenses as $expense) {
            $row = $tour->expenses()->create([
                'user_id' => $expense['payer']->id,
                'title' => $expense['title'],
                'amount' => $expense['amount'],
                'category' => $expense['category'],
                'spent_on' => now()->subDays($expense['days_ago'])->toDateString(),
            ]);

            $row->saveShares($people);
        }
    }
}
