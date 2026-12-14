<?php

namespace Tests\Feature;

use App\Events\PostCommented;
use App\Events\PostLiked;
use App\Events\UserFollowed;
use App\Events\UserMentioned;
use App\Models\PostComment;
use App\Models\PostLike;
use App\Models\TravelPost;
use App\Models\User;
use App\Models\UserFollow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * The social notifications — a like, a comment, a follow and a mention.
 *
 * Every one of these goes to a private channel belonging to the person
 * it is about, so the payload has to carry the right actor and the
 * right link back. A notification that names the wrong person, or
 * points at the wrong place, is worse than no notification at all.
 */
class SocialNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_like_tells_the_author(): void
    {
        Event::fake([PostLiked::class]);

        $author = User::factory()->create();
        $liker = User::factory()->create(['name' => 'Nabila Rahman']);

        $post = TravelPost::factory()->create(['user_id' => $author->id]);

        $this->actingAs($liker)
            ->post(route('posts.like', $post))
            ->assertRedirect();

        Event::assertDispatched(PostLiked::class);
    }

    public function test_a_like_broadcasts_to_the_author_channel(): void
    {
        $author = User::factory()->create();
        $liker = User::factory()->create(['name' => 'Nabila Rahman']);

        $post = TravelPost::factory()->create(['user_id' => $author->id]);

        $like = PostLike::query()->create([
            'travel_post_id' => $post->id,
            'user_id' => $liker->id,
        ]);

        $event = new PostLiked($like);

        $this->assertSame(
            'private-App.Models.User.'.$author->id,
            $event->broadcastOn()[0]->name
        );

        $payload = $event->broadcastWith();

        $this->assertSame('post.liked', $payload['type']);
        $this->assertSame('Somebody liked your post', $payload['title']);
        $this->assertStringContainsString('Nabila Rahman', $payload['body']);
        $this->assertSame($liker->id, $payload['actor']['id']);
        $this->assertSame(route('posts.show', $post->id), $payload['url']);
    }

    public function test_a_comment_broadcasts_to_the_author_channel(): void
    {
        $author = User::factory()->create();
        $commenter = User::factory()->create(['name' => 'Rafi Ahmed']);

        $post = TravelPost::factory()->create(['user_id' => $author->id]);

        $comment = PostComment::query()->create([
            'travel_post_id' => $post->id,
            'user_id' => $commenter->id,
            'body' => 'The tea stall at Rajdu is worth the stop.',
        ]);

        $event = new PostCommented($comment);

        $this->assertSame(
            'private-App.Models.User.'.$author->id,
            $event->broadcastOn()[0]->name
        );

        $payload = $event->broadcastWith();

        $this->assertSame('post.commented', $payload['type']);
        $this->assertStringContainsString('Rafi Ahmed', $payload['body']);
        $this->assertSame(route('posts.show', $post->id), $payload['url']);
    }

    public function test_a_reply_also_goes_to_the_person_it_answers(): void
    {
        $author = User::factory()->create();
        $parentAuthor = User::factory()->create();
        $replier = User::factory()->create();

        $post = TravelPost::factory()->create(['user_id' => $author->id]);

        $parent = PostComment::query()->create([
            'travel_post_id' => $post->id,
            'user_id' => $parentAuthor->id,
            'body' => 'Was the tea stall open?',
        ]);

        $reply = PostComment::query()->create([
            'travel_post_id' => $post->id,
            'user_id' => $replier->id,
            'parent_id' => $parent->id,
            'body' => 'It was — it opens at seven.',
        ]);

        $event = new PostCommented($reply);

        $names = array_map(
            fn ($channel): string => $channel->name,
            $event->broadcastOn()
        );

        $this->assertContains('private-App.Models.User.'.$author->id, $names);
        $this->assertContains('private-App.Models.User.'.$parentAuthor->id, $names);

        $this->assertSame(
            'Somebody replied to you',
            $event->broadcastWith()['title']
        );
    }

    public function test_a_follow_broadcasts_to_the_person_followed(): void
    {
        $followed = User::factory()->create();
        $follower = User::factory()->create(['name' => 'Nabila Rahman']);

        $follow = UserFollow::query()->create([
            'follower_id' => $follower->id,
            'followed_id' => $followed->id,
        ]);

        $event = new UserFollowed($follow);

        $this->assertSame(
            'private-App.Models.User.'.$followed->id,
            $event->broadcastOn()[0]->name
        );

        $payload = $event->broadcastWith();

        $this->assertSame('user.followed', $payload['type']);
        $this->assertSame('Somebody followed you', $payload['title']);
        $this->assertStringContainsString('Nabila Rahman', $payload['body']);
        $this->assertSame(route('profile.show', $follower->id), $payload['url']);
    }

    public function test_a_mention_broadcasts_to_the_person_mentioned(): void
    {
        $mentioned = User::factory()->create(['name' => 'Rafi Ahmed']);
        $author = User::factory()->create();

        $post = TravelPost::factory()->create(['user_id' => $author->id]);

        $event = new UserMentioned(
            mentioned: $mentioned,
            actor: $author,
            context: 'in a post',
            url: route('posts.show', $post->id),
        );

        $this->assertSame(
            'private-App.Models.User.'.$mentioned->id,
            $event->broadcastOn()[0]->name
        );

        $payload = $event->broadcastWith();

        $this->assertSame('user.mentioned', $payload['type']);
        // The actor is the person who wrote the mention; the mention
        // itself travels to the mentioned person.
        $this->assertSame($author->id, $payload['actor']['id']);
        $this->assertStringContainsString('in a post', $payload['body']);
    }

    /**
     * The browser has to listen for the event the server sends.
     *
     * It used to listen for one event per kind of thing — `post.liked`,
     * `user.followed` and so on. Now the notification is **written down**
     * in one place and one event says "a row appeared", so the browser
     * listens for that single event and reads the row.
     */
    public function test_the_browser_listens_for_the_notification_event(): void
    {
        $composable = file_get_contents(
            resource_path('../resources/js/Composables/useNotifications.js')
        );

        $this->assertStringContainsString(
            "'.notification.created'",
            $composable,
            'The browser must listen for the notification event.'
        );

        // And it must not still be listening for the old per-kind
        // events, or it would add the same row twice.
        foreach ([
            'post.liked',
            'post.commented',
            'user.followed',
            'user.mentioned',
        ] as $name) {
            $this->assertStringNotContainsString(
                "'.".$name."'",
                $composable,
                'The browser must not listen for '.$name.' any more.'
            );
        }
    }
}
