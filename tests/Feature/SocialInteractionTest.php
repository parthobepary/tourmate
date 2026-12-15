<?php

namespace Tests\Feature;

use App\Models\Interest;
use App\Models\PostComment;
use App\Models\AppNotification;
use App\Models\PostLike;
use App\Models\PostReport;
use App\Models\TourPlan;
use App\Models\TravelPost;
use App\Models\User;
use App\Models\UserFollow;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Liking, commenting, following, blocking and reporting.
 */
class SocialInteractionTest extends TestCase
{
    use RefreshDatabase;

    private function makePost(User $author, array $attributes = []): TravelPost
    {
        return TravelPost::factory()->create([
            'user_id' => $author->id,
            ...$attributes,
        ]);
    }

    // ----------------------------------------------------------------
    // Likes
    // ----------------------------------------------------------------

    public function test_a_post_can_be_liked(): void
    {
        $user = User::factory()->create();

        $post = $this->makePost(User::factory()->create());

        $this->actingAs($user)
            ->post("/posts/{$post->id}/like")
            ->assertRedirect();

        $this->assertDatabaseHas('post_likes', [
            'travel_post_id' => $post->id,
            'user_id' => $user->id,
        ]);

        $this->assertDatabaseHas('travel_posts', [
            'id' => $post->id,
            'likes_count' => 1,
        ]);
    }

    public function test_a_post_cannot_be_liked_twice_by_the_same_person(): void
    {
        $user = User::factory()->create();

        $post = $this->makePost(User::factory()->create());

        $this->actingAs($user)->post("/posts/{$post->id}/like");

        $this->actingAs($user)->post("/posts/{$post->id}/like");

        $this->assertDatabaseCount('post_likes', 1);

        // The count is not moved twice.
        $this->assertDatabaseHas('travel_posts', [
            'id' => $post->id,
            'likes_count' => 1,
        ]);
    }

    public function test_a_reaction_can_be_changed_without_counting_twice(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $post = $this->makePost(User::factory()->create());

        $this->actingAs($other)->post("/posts/{$post->id}/like");
        $this->actingAs($user)->post("/posts/{$post->id}/like", ['reaction' => 'haha']);

        $told = AppNotification::query()->count();

        $this->actingAs($user)->post("/posts/{$post->id}/like", ['reaction' => 'love']);

        $this->assertSame(2, $post->refresh()->likes_count);

        // Changing the reaction does not tell the author a second time.
        $this->assertDatabaseCount('notifications', $told);

        foreach (['/feed', "/posts/{$post->id}", "/profile/{$post->user_id}"] as $page) {
            $this->get($page)->assertInertia(fn ($inertia) => $inertia
                ->where("my_reactions.{$post->id}", 'love')
                ->where("post_reactions.{$post->id}.like", 1)
                ->where("post_reactions.{$post->id}.love", 1)
                ->missing("post_reactions.{$post->id}.haha"));
        }
    }

    public function test_an_unknown_reaction_is_refused(): void
    {
        $post = $this->makePost(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->post("/posts/{$post->id}/like", ['reaction' => 'meh'])
            ->assertSessionHasErrors('reaction');

        $this->assertDatabaseCount('post_likes', 0);
    }

    public function test_the_database_refuses_a_duplicate_like(): void
    {
        $user = User::factory()->create();

        $post = $this->makePost(User::factory()->create());

        PostLike::query()->create([
            'travel_post_id' => $post->id,
            'user_id' => $user->id,
        ]);

        // The constraint is in the database, so two clicks landing at
        // the same moment cannot both succeed.
        $this->expectException(QueryException::class);

        PostLike::query()->create([
            'travel_post_id' => $post->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_a_like_can_be_taken_back(): void
    {
        $user = User::factory()->create();

        $post = $this->makePost(User::factory()->create());

        $this->actingAs($user)->post("/posts/{$post->id}/like");

        $this->actingAs($user)->delete("/posts/{$post->id}/like");

        $this->assertDatabaseCount('post_likes', 0);

        $this->assertDatabaseHas('travel_posts', [
            'id' => $post->id,
            'likes_count' => 0,
        ]);
    }

    public function test_a_private_post_cannot_be_liked(): void
    {
        $post = $this->makePost(User::factory()->create(), [
            'visibility' => TravelPost::VISIBILITY_PRIVATE,
        ]);

        $this->actingAs(User::factory()->create())
            ->post("/posts/{$post->id}/like")
            ->assertForbidden();
    }

    // ----------------------------------------------------------------
    // Comments
    // ----------------------------------------------------------------

    public function test_a_comment_can_be_written(): void
    {
        $user = User::factory()->create();

        $post = $this->makePost(User::factory()->create());

        $this->actingAs($user)
            ->post("/posts/{$post->id}/comments", [
                'body' => 'That looks wonderful',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('post_comments', [
            'travel_post_id' => $post->id,
            'user_id' => $user->id,
            'body' => 'That looks wonderful',
        ]);

        $this->assertDatabaseHas('travel_posts', [
            'id' => $post->id,
            'comments_count' => 1,
        ]);
    }

    public function test_a_comment_needs_a_body(): void
    {
        $post = $this->makePost(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->post("/posts/{$post->id}/comments", ['body' => ''])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('post_comments', 0);
    }

    public function test_a_reply_must_be_on_the_same_post(): void
    {
        $post = $this->makePost(User::factory()->create());

        $otherPost = $this->makePost(User::factory()->create());

        $comment = $post->comments()->create([
            'user_id' => User::factory()->create()->id,
            'body' => 'Nice',
        ]);

        $this->actingAs(User::factory()->create())
            ->post("/posts/{$otherPost->id}/comments", [
                'body' => 'A reply',
                'parent_id' => $comment->id,
            ])
            ->assertNotFound();
    }

    public function test_only_the_author_may_change_a_comment(): void
    {
        $author = User::factory()->create();

        $post = $this->makePost(User::factory()->create());

        $comment = $post->comments()->create([
            'user_id' => $author->id,
            'body' => 'First version',
        ]);

        $this->actingAs(User::factory()->create())
            ->patch("/comments/{$comment->id}", ['body' => 'Changed'])
            ->assertForbidden();

        $this->actingAs($author)
            ->patch("/comments/{$comment->id}", ['body' => 'Second version'])
            ->assertRedirect();

        $this->assertDatabaseHas('post_comments', [
            'id' => $comment->id,
            'body' => 'Second version',
        ]);
    }

    public function test_a_comment_on_a_private_post_cannot_be_read(): void
    {
        $post = $this->makePost(User::factory()->create(), [
            'visibility' => TravelPost::VISIBILITY_PRIVATE,
        ]);

        $this->actingAs(User::factory()->create())
            ->get("/posts/{$post->id}/comments")
            ->assertNotFound();
    }

    public function test_a_person_who_was_blocked_cannot_comment(): void
    {
        $author = User::factory()->create();

        $post = $this->makePost($author);

        $blocked = User::factory()->create();

        $author->blockedUsers()->attach($blocked->id);

        $this->actingAs($blocked)
            ->post("/posts/{$post->id}/comments", ['body' => 'Hello'])
            ->assertForbidden();
    }

    // ----------------------------------------------------------------
    // Following
    // ----------------------------------------------------------------

    public function test_a_person_can_be_followed(): void
    {
        $user = User::factory()->create();

        $subject = User::factory()->create();

        $this->actingAs($user)
            ->post("/users/{$subject->id}/follow")
            ->assertRedirect();

        $this->assertDatabaseHas('user_follows', [
            'follower_id' => $user->id,
            'followed_id' => $subject->id,
        ]);
    }

    public function test_a_person_cannot_be_followed_twice(): void
    {
        $user = User::factory()->create();

        $subject = User::factory()->create();

        $this->actingAs($user)->post("/users/{$subject->id}/follow");

        $this->actingAs($user)->post("/users/{$subject->id}/follow");

        $this->assertDatabaseCount('user_follows', 1);
    }

    public function test_the_database_refuses_a_duplicate_follow(): void
    {
        $user = User::factory()->create();

        $subject = User::factory()->create();

        UserFollow::query()->create([
            'follower_id' => $user->id,
            'followed_id' => $subject->id,
        ]);

        $this->expectException(QueryException::class);

        UserFollow::query()->create([
            'follower_id' => $user->id,
            'followed_id' => $subject->id,
        ]);
    }

    public function test_a_person_cannot_follow_themselves(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post("/users/{$user->id}/follow")
            ->assertForbidden();
    }

    public function test_a_follow_can_be_undone(): void
    {
        $user = User::factory()->create();

        $subject = User::factory()->create();

        $this->actingAs($user)->post("/users/{$subject->id}/follow");

        $this->actingAs($user)->delete("/users/{$subject->id}/follow");

        $this->assertDatabaseCount('user_follows', 0);
    }

    // ----------------------------------------------------------------
    // Blocking
    // ----------------------------------------------------------------

    public function test_a_person_can_be_blocked(): void
    {
        $user = User::factory()->create();

        $subject = User::factory()->create();

        $this->actingAs($user)
            ->post("/users/{$subject->id}/block")
            ->assertRedirect();

        $this->assertDatabaseHas('user_blocks', [
            'blocker_id' => $user->id,
            'blocked_id' => $subject->id,
        ]);
    }

    public function test_a_block_takes_the_follow_with_it(): void
    {
        $user = User::factory()->create();

        $subject = User::factory()->create();

        $this->actingAs($user)->post("/users/{$subject->id}/follow");

        $this->actingAs($user)->post("/users/{$subject->id}/block");

        // Otherwise the blocked person would keep seeing the blocker in
        // their feed.
        $this->assertDatabaseCount('user_follows', 0);
    }

    public function test_a_person_cannot_block_themselves(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post("/users/{$user->id}/block")
            ->assertForbidden();
    }

    public function test_a_block_can_be_lifted(): void
    {
        $user = User::factory()->create();

        $subject = User::factory()->create();

        $this->actingAs($user)->post("/users/{$subject->id}/block");

        $this->actingAs($user)->delete("/users/{$subject->id}/block");

        $this->assertDatabaseCount('user_blocks', 0);
    }

    public function test_a_blocked_person_cannot_follow_the_blocker(): void
    {
        $blocker = User::factory()->create();

        $blocked = User::factory()->create();

        $blocker->blockedUsers()->attach($blocked->id);

        $this->actingAs($blocked)
            ->post("/users/{$blocker->id}/follow")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('user_follows', 0);
    }

    // ----------------------------------------------------------------
    // Reporting
    // ----------------------------------------------------------------

    public function test_a_post_can_be_reported(): void
    {
        $author = User::factory()->create();

        $post = $this->makePost($author);

        $this->actingAs(User::factory()->create())
            ->post('/reports', [
                'travel_post_id' => $post->id,
                'reason' => PostReport::REASON_SPAM,
                'note' => 'This is a duplicate of another post.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('post_reports', [
            'travel_post_id' => $post->id,
            'reason' => PostReport::REASON_SPAM,
            'status' => PostReport::STATUS_PENDING,
        ]);
    }

    public function test_a_comment_can_be_reported(): void
    {
        $post = $this->makePost(User::factory()->create());

        $comment = $post->comments()->create([
            'user_id' => User::factory()->create()->id,
            'body' => 'Rude',
        ]);

        $this->actingAs(User::factory()->create())
            ->post('/reports', [
                'post_comment_id' => $comment->id,
                'reason' => PostReport::REASON_HARASSMENT,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('post_reports', [
            'post_comment_id' => $comment->id,
            'reason' => PostReport::REASON_HARASSMENT,
        ]);
    }

    public function test_a_person_can_be_reported(): void
    {
        $subject = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post('/reports', [
                'reported_user_id' => $subject->id,
                'reason' => PostReport::REASON_SPAM,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('post_reports', [
            'reported_user_id' => $subject->id,
        ]);
    }

    public function test_a_report_needs_a_reason(): void
    {
        $post = $this->makePost(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->post('/reports', [
                'travel_post_id' => $post->id,
                'reason' => 'because',
            ])
            ->assertSessionHasErrors('reason');
    }

    public function test_a_report_needs_something_to_report(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/reports', [
                'reason' => PostReport::REASON_SPAM,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('post_reports', 0);
    }

    public function test_a_person_cannot_report_their_own_post(): void
    {
        $author = User::factory()->create();

        $post = $this->makePost($author);

        $this->actingAs($author)
            ->post('/reports', [
                'travel_post_id' => $post->id,
                'reason' => PostReport::REASON_SPAM,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('post_reports', 0);
    }

    // ----------------------------------------------------------------
    // Moderation
    // ----------------------------------------------------------------

    public function test_a_moderator_can_see_the_reports_queue(): void
    {
        $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);

        $this->actingAs($moderator)
            ->get('/moderation/reports')
            ->assertOk();
    }

    public function test_an_ordinary_person_cannot_see_the_reports_queue(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/moderation/reports')
            ->assertForbidden();
    }

    public function test_a_stranger_is_sent_to_the_login_page_for_the_reports_queue(): void
    {
        $this->get('/moderation/reports')
            ->assertRedirect(route('login'));
    }

    public function test_a_moderator_can_resolve_a_report(): void
    {
        $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);

        $report = PostReport::query()->create([
            'user_id' => User::factory()->create()->id,
            'reported_user_id' => User::factory()->create()->id,
            'reason' => PostReport::REASON_SPAM,
        ]);

        $this->actingAs($moderator)
            ->patch("/reports/{$report->id}", [
                'status' => PostReport::STATUS_ACTED,
                'resolution' => 'The account has been warned.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('post_reports', [
            'id' => $report->id,
            'status' => PostReport::STATUS_ACTED,
            'resolved_by' => $moderator->id,
        ]);
    }

    public function test_an_ordinary_person_cannot_resolve_a_report(): void
    {
        $report = PostReport::query()->create([
            'user_id' => User::factory()->create()->id,
            'reported_user_id' => User::factory()->create()->id,
            'reason' => PostReport::REASON_SPAM,
        ]);

        $this->actingAs(User::factory()->create())
            ->patch("/reports/{$report->id}", [
                'status' => PostReport::STATUS_ACTED,
            ])
            ->assertForbidden();
    }

    public function test_a_moderator_may_remove_anybodys_comment(): void
    {
        $moderator = User::factory()->create(['role' => User::ROLE_MODERATOR]);

        $post = $this->makePost(User::factory()->create());

        $comment = $post->comments()->create([
            'user_id' => User::factory()->create()->id,
            'body' => 'Rude',
        ]);

        $this->actingAs($moderator)
            ->delete("/comments/{$comment->id}")
            ->assertRedirect();

        $this->assertSoftDeleted('post_comments', ['id' => $comment->id]);
    }

    // ----------------------------------------------------------------
    // Mentions
    // ----------------------------------------------------------------

    /**
     * A comment on a post that belongs to a trip has to name the
     * travellers on that trip, so the mention lookup reads the trip.
     *
     * This is the path that broke: the inner query closure read the
     * post without capturing it, so a comment on a post with a trip
     * raised a 500 while a comment on a post without one was fine.
     */
    public function test_a_comment_mentioning_somebody_on_the_trip_works(): void
    {
        $owner = User::factory()->create(['name' => 'Rafi Ahmed']);

        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $traveller = User::factory()->create(['name' => 'Nabila Rahman']);

        $tour->interests()->create([
            'user_id' => $traveller->id,
            'status' => Interest::STATUS_ACCEPTED,
        ]);

        $post = $this->makePost($owner, ['tour_plan_id' => $tour->id]);

        $this->actingAs($traveller)
            ->post("/posts/{$post->id}/comments", [
                'body' => 'Thanks @Rafi for organising this.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('post_comments', [
            'travel_post_id' => $post->id,
            'user_id' => $traveller->id,
        ]);
    }

    public function test_a_comment_mentioning_somebody_works_on_a_post_without_a_trip(): void
    {
        $author = User::factory()->create(['name' => 'Rafi Ahmed']);

        $post = $this->makePost($author, ['tour_plan_id' => null]);

        $this->actingAs(User::factory()->create())
            ->post("/posts/{$post->id}/comments", [
                'body' => 'Nice one @Rafi',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('post_comments', [
            'travel_post_id' => $post->id,
        ]);
    }
}
