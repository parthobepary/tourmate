<?php

namespace Database\Seeders;

use App\Actions\StartConversation;
use App\Models\BusBooking;
use App\Models\BusService;
use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Message;
use App\Models\TourPlan;
use App\Models\User;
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
        $this->seedInterests($rafi, $nabila);
        $this->seedConversations($rafi, $nabila, $startConversation);
        $this->seedBookings($rafi, $nabila);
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
                ['day' => 1, 'title' => 'Dhaka to Bandarban', 'description' => 'Bus from Dhaka at 7am, seven hours on the road with a stop at Feni for lunch. Straight on to the jeep up to Khagrachhari and a night in the guesthouse there.', 'place' => 'Bandarban'],
                ['day' => 2, 'title' => 'Into the hills', 'description' => 'Jeep from Khagrachhari to Alikadam, then on to Rajdu. Tea gardens on the way and the Golden Buddha at Bogaibazar if the light holds.', 'place' => 'Alikadam'],
                ['day' => 3, 'title' => 'The summit and back', 'description' => 'Walk up to the Buddha at sunrise, back down for lunch and the jeep out to Bandarban. Overnight in the town before the bus home the next morning.', 'place' => 'Sajek'],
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
                ['day' => 1, 'title' => 'Down to the coast', 'description' => 'Bus from Dhaka, long day on the road and into the evening in Cox\'s Bazar.', 'place' => 'Cox\'s Bazar'],
                ['day' => 2, 'title' => 'The reef', 'description' => 'Boat out to Himchari in the morning, coral and green water. Back on the sand for the evening.', 'place' => 'Himchari'],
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
     * @param  list<array{day: int, title: string, description: string|null, place: string|null}>  $days
     */
    private function replaceItinerary(TourPlan $tour, array $days): void
    {
        $tour->itineraryDays()->delete();

        foreach ($days as $day) {
            $tour->itineraryDays()->create([
                'day_number' => $day['day'],
                'title' => $day['title'],
                'description' => $day['description'],
                'place' => $day['place'],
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
}
