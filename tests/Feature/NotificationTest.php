<?php

namespace Tests\Feature;

use App\Actions\RecordNotification;
use App\Events\NotificationCreated;
use App\Jobs\SendNotificationEmail;
use App\Mail\NotificationMail;
use App\Models\AppNotification;
use App\Models\Conversation;
use App\Models\Interest;
use App\Models\Message;
use App\Models\PostComment;
use App\Models\TourPlan;
use App\Models\TravelPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The notification centre.
 *
 * **The rules this file pins:**
 *
 * - A notification is **written down**, so it survives a refresh and a
 *   closed tab.
 * - **One event, one notification.** The dedupe key is a unique index,
 *   so a retried write cannot produce a second row.
 * - **Nobody is told about their own action.**
 * - **A category that is switched off produces nothing at all.**
 * - **A notification carries no private content.** A chat notification
 *   says a message arrived; it never carries the message.
 * - **A person sees only their own.** Somebody else's id is a 404, not
 *   a 403.
 */
class NotificationTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | The rules the writer keeps
    |--------------------------------------------------------------------------
    */

    public function test_a_notification_is_written_down(): void
    {
        $user = User::factory()->create();

        $notification = (new RecordNotification())->handle(
            user: $user,
            category: AppNotification::CATEGORY_TRIPS,
            type: 'trip.test',
            title: 'Something happened',
            body: 'Somebody did something.',
            url: '/tours',
        );

        $this->assertNotNull($notification);

        // The row is in the database, not only in memory.
        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'user_id' => $user->id,
            'type' => 'trip.test',
        ]);

        // And it is unread until the person says otherwise.
        $this->assertTrue($notification->isUnread());
        $this->assertFalse($notification->isRead());
    }

    public function test_the_same_event_is_not_written_twice(): void
    {
        $user = User::factory()->create();

        $recorder = new RecordNotification();

        $arguments = [
            'user' => $user,
            'category' => AppNotification::CATEGORY_TRIPS,
            'type' => 'trip.test',
            'title' => 'Something happened',
            'body' => 'Somebody did something.',
            'url' => '/tours',
            'subjectType' => TourPlan::class,
            'subjectId' => 42,
        ];

        $first = $recorder->handle(...$arguments);

        // The second write is the retry case. It is caught by the unique
        // index and dropped, not made into a duplicate.
        $second = $recorder->handle(...$arguments);

        $this->assertNotNull($first);
        $this->assertNull($second);

        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_two_different_subjects_make_two_notifications(): void
    {
        $user = User::factory()->create();

        $recorder = new RecordNotification();

        foreach ([1, 2] as $subjectId) {
            $recorder->handle(
                user: $user,
                category: AppNotification::CATEGORY_TRIPS,
                type: 'trip.test',
                title: 'Something happened',
                body: 'Somebody did something.',
                url: '/tours',
                subjectType: TourPlan::class,
                subjectId: $subjectId,
            );
        }

        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_nobody_is_told_about_their_own_action(): void
    {
        $user = User::factory()->create();

        $notification = (new RecordNotification())->handle(
            user: $user,
            category: AppNotification::CATEGORY_SOCIAL,
            type: 'post.liked',
            title: 'Somebody liked your post',
            body: 'Somebody liked your post',
            url: '/posts/1',
            actor: $user,
        );

        $this->assertNull($notification);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_a_switched_off_category_produces_nothing(): void
    {
        $user = User::factory()->create([
            'notification_preferences' => [
                'social' => ['in_app' => false, 'email' => false],
            ],
        ]);

        $notification = (new RecordNotification())->handle(
            user: $user,
            category: AppNotification::CATEGORY_SOCIAL,
            type: 'post.liked',
            title: 'Somebody liked your post',
            body: 'Somebody liked your post',
            url: '/posts/1',
        );

        $this->assertNull($notification);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_a_category_that_is_not_mentioned_is_still_on(): void
    {
        // The person turned off one category. Every other category —
        // including one that was added after they last looked — is on.
        $user = User::factory()->create([
            'notification_preferences' => [
                'social' => ['in_app' => false, 'email' => false],
            ],
        ]);

        $preferences = $user->notificationPreferences();

        $this->assertFalse($preferences['social']['in_app']);
        $this->assertTrue($preferences['trips']['in_app']);
        $this->assertTrue($preferences['safety']['in_app']);
    }

    /*
    |--------------------------------------------------------------------------
    | What a notification says
    |--------------------------------------------------------------------------
    */

    public function test_a_chat_notification_says_a_message_arrived_and_not_what_it_said(): void
    {
        $sender = User::factory()->create(['name' => 'Rafi Ahmed']);
        $recipient = User::factory()->create();

        $conversation = Conversation::query()->create([
            'type' => Conversation::TYPE_DIRECT,
        ]);

        $conversation->members()->attach($sender->id, ['role' => 'member']);
        $conversation->members()->attach($recipient->id, ['role' => 'member']);

        $message = $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => 'The secret password is hunter2.',
            'type' => Message::TYPE_TEXT,
        ]);

        $made = (new \App\Actions\Notify(new RecordNotification()))
            ->messageSent($message);

        $this->assertCount(1, $made);

        $body = $made[0]->body;

        // The fact that a message arrived is news. What it said is not.
        $this->assertStringContainsString('Rafi Ahmed', $body);
        $this->assertStringNotContainsString('hunter2', $body);
    }

    public function test_a_notification_never_carries_the_socially_private_text(): void
    {
        $author = User::factory()->create();
        $commenter = User::factory()->create(['name' => 'Nabila Rahman']);

        $post = TravelPost::factory()->create(['user_id' => $author->id]);

        $comment = PostComment::query()->create([
            'travel_post_id' => $post->id,
            'user_id' => $commenter->id,
            'body' => 'A private thought.',
        ]);

        $notification = (new \App\Actions\Notify(new RecordNotification()))
            ->postCommented($comment);

        $this->assertNotNull($notification);
        $this->assertStringNotContainsString('A private thought', $notification->body);
    }

    /*
    |--------------------------------------------------------------------------
    | The centre itself
    |--------------------------------------------------------------------------
    */

    public function test_the_centre_shows_only_your_own_notifications(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();

        AppNotification::factory()->create(['user_id' => $me->id, 'title' => 'Mine']);
        AppNotification::factory()->create(['user_id' => $other->id, 'title' => 'Theirs']);

        $this->actingAs($me)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Notifications/Index')
                ->where('notifications.data.0.title', 'Mine')
                // Somebody else's row is not in the page at all.
                ->where('notifications.total', 1)
            );
    }

    public function test_the_centre_needs_a_signed_in_person(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    public function test_the_bell_feed_answers_with_json(): void
    {
        $me = User::factory()->create();

        AppNotification::factory()->create([
            'user_id' => $me->id,
            'title' => 'Something happened',
        ]);

        $response = $this->actingAs($me)
            ->getJson(route('notifications.list'));

        $response->assertOk();

        // The bell reads the payload directly, so the keys must be
        // there — a page-shaped body would leave the bell blank.
        $response->assertJsonStructure([
            'notifications' => [['id', 'title', 'body', 'url', 'is_read']],
            'unread_count',
        ]);

        $this->assertSame(1, $response->json('unread_count'));
    }

    public function test_marking_one_as_read(): void
    {
        $me = User::factory()->create();

        $notification = AppNotification::factory()->create(['user_id' => $me->id]);

        $this->actingAs($me)
            ->patch(route('notifications.read', $notification))
            ->assertOk()
            ->assertJson(['ok' => true, 'unread_count' => 0]);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_somebody_elses_notification_is_not_found(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();

        $notification = AppNotification::factory()->create(['user_id' => $other->id]);

        // A 403 would tell the reader that it is there. A 404 does not.
        $this->actingAs($me)
            ->patch(route('notifications.read', $notification))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_marking_everything_as_read(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();

        AppNotification::factory()->count(3)->create(['user_id' => $me->id]);
        AppNotification::factory()->create(['user_id' => $other->id]);

        $this->actingAs($me)
            ->patch(route('notifications.read-all'))
            ->assertOk()
            ->assertJson(['ok' => true, 'unread_count' => 0]);

        $this->assertSame(0, $me->unreadNotificationCount());

        // Somebody else's notification is untouched.
        $this->assertSame(1, $other->unreadNotificationCount());
    }

    public function test_the_unread_count_counts_only_unread_rows(): void
    {
        $me = User::factory()->create();

        AppNotification::factory()->count(2)->create(['user_id' => $me->id]);
        AppNotification::factory()->read()->create(['user_id' => $me->id]);

        $this->assertSame(2, $me->unreadNotificationCount());
    }

    /*
    |--------------------------------------------------------------------------
    | The settings
    |--------------------------------------------------------------------------
    */

    public function test_the_settings_page_lists_every_category(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me)
            ->get(route('notifications.preferences'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Notifications/Preferences')
                ->has('preferences', count(AppNotification::CATEGORIES))
            );
    }

    public function test_saving_the_settings(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me)
            ->patch(route('notifications.preferences.update'), [
                'preferences' => [
                    'social' => ['in_app' => false, 'email' => false],
                    'chat' => ['in_app' => true, 'email' => true],
                ],
            ])
            ->assertRedirect();

        $preferences = $me->fresh()->notificationPreferences();

        $this->assertFalse($preferences['social']['in_app']);
        $this->assertTrue($preferences['chat']['email']);

        // A category the form left out keeps its default — a form that
        // forgot a row must not silence a category.
        $this->assertTrue($preferences['trips']['in_app']);
    }

    public function test_a_category_the_app_does_not_know_about_is_not_stored(): void
    {
        $me = User::factory()->create();

        $this->actingAs($me)
            ->patch(route('notifications.preferences.update'), [
                'preferences' => [
                    'not_a_category' => ['in_app' => true, 'email' => true],
                ],
            ])
            ->assertRedirect();

        $stored = $me->fresh()->notification_preferences;

        $this->assertArrayNotHasKey('not_a_category', $stored);
    }

    /*
    |--------------------------------------------------------------------------
    | The email
    |--------------------------------------------------------------------------
    */

    public function test_a_notification_queues_its_email(): void
    {
        Bus::fake();

        $me = User::factory()->create();

        $notification = (new RecordNotification())->handle(
            user: $me,
            category: AppNotification::CATEGORY_TRIPS,
            type: 'trip.test',
            title: 'Something happened',
            body: 'Somebody applied to join your trip.',
            url: '/tours',
        );

        Bus::assertDispatched(
            SendNotificationEmail::class,
            fn (SendNotificationEmail $job): bool => $job->notification->is($notification),
        );
    }

    public function test_a_category_with_email_off_queues_nothing(): void
    {
        Bus::fake();

        $me = User::factory()->create([
            'notification_preferences' => [
                'social' => ['in_app' => true, 'email' => false],
            ],
        ]);

        (new RecordNotification())->handle(
            user: $me,
            category: AppNotification::CATEGORY_SOCIAL,
            type: 'post.liked',
            title: 'Somebody liked your post',
            body: 'Somebody liked your post',
            url: '/posts/1',
        );

        Bus::assertNotDispatched(SendNotificationEmail::class);
    }

    public function test_the_email_is_sent_once(): void
    {
        Mail::fake();

        $me = User::factory()->create();

        $notification = AppNotification::factory()->create([
            'user_id' => $me->id,
            'category' => AppNotification::CATEGORY_TRIPS,
        ]);

        $job = new SendNotificationEmail($notification);

        $job->handle();

        Mail::assertSent(NotificationMail::class, 1);

        // The stamp is written, so a retried job sends nothing.
        $this->assertNotNull($notification->fresh()->emailed_at);

        (new SendNotificationEmail($notification->fresh()))->handle();

        Mail::assertSent(NotificationMail::class, 1);
    }

    public function test_the_email_is_not_sent_when_the_category_was_turned_off_meanwhile(): void
    {
        Mail::fake();

        $me = User::factory()->create();

        $notification = AppNotification::factory()->create([
            'user_id' => $me->id,
            'category' => AppNotification::CATEGORY_TRIPS,
        ]);

        // The person turned it off between the write and the job.
        $me->update([
            'notification_preferences' => [
                'trips' => ['in_app' => true, 'email' => false],
            ],
        ]);

        (new SendNotificationEmail($notification))->handle();

        Mail::assertNothingSent();
    }

    public function test_the_email_carries_the_same_sentence_and_no_more(): void
    {
        Mail::fake();

        $me = User::factory()->create();

        $notification = AppNotification::factory()->create([
            'user_id' => $me->id,
            'category' => AppNotification::CATEGORY_TRIPS,
            'title' => 'New message',
            'body' => 'Rafi Ahmed sent a message in the group chat',
        ]);

        (new SendNotificationEmail($notification))->handle();

        Mail::assertSent(NotificationMail::class, function (NotificationMail $mail): bool {
            $rendered = $mail->render();

            return str_contains($rendered, 'New message')
                && str_contains($rendered, 'Rafi Ahmed sent a message in the group chat');
        });
    }

    /*
    |--------------------------------------------------------------------------
    | The live update
    |--------------------------------------------------------------------------
    */

    public function test_the_event_goes_to_the_recipients_own_channel(): void
    {
        $me = User::factory()->create();

        $notification = AppNotification::factory()->create(['user_id' => $me->id]);

        $event = new NotificationCreated($notification);

        $this->assertSame(
            'private-App.Models.User.'.$me->id,
            $event->broadcastOn()[0]->name
        );

        $this->assertSame('notification.created', $event->broadcastAs());
    }

    public function test_the_event_carries_the_notification_and_the_count(): void
    {
        $me = User::factory()->create();

        $notification = AppNotification::factory()->create(['user_id' => $me->id]);

        $payload = (new NotificationCreated($notification))->broadcastWith();

        $this->assertSame($notification->id, $payload['notification']['id']);
        $this->assertSame(1, $payload['unread_count']);
    }

    /*
    |--------------------------------------------------------------------------
    | The things the app really does
    |--------------------------------------------------------------------------
    */

    public function test_an_application_writes_a_notification_for_the_planner(): void
    {
        $planner = User::factory()->create();
        $applicant = User::factory()->create(['name' => 'Rafi Ahmed']);

        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $interest = Interest::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $applicant->id,
            'status' => Interest::STATUS_PENDING,
        ]);

        $notification = (new \App\Actions\Notify(new RecordNotification()))
            ->interestReceived($interest);

        $this->assertNotNull($notification);
        $this->assertSame($planner->id, $notification->user_id);
        $this->assertStringContainsString('Rafi Ahmed', $notification->body);

        // The applicant is not told — they know they applied.
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $applicant->id,
        ]);
    }

    public function test_accepting_an_application_writes_a_notification_for_the_traveller(): void
    {
        $planner = User::factory()->create();
        $applicant = User::factory()->create();

        $tour = TourPlan::factory()->create(['user_id' => $planner->id]);

        $interest = Interest::query()->create([
            'tour_plan_id' => $tour->id,
            'user_id' => $applicant->id,
            'status' => Interest::STATUS_ACCEPTED,
        ]);

        $notification = (new \App\Actions\Notify(new RecordNotification()))
            ->interestAccepted($interest);

        $this->assertNotNull($notification);
        $this->assertSame($applicant->id, $notification->user_id);
    }
}
