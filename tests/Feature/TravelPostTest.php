<?php

namespace Tests\Feature;

use App\Models\Interest;
use App\Models\PostComment;
use App\Models\PostLike;
use App\Models\TourPlan;
use App\Models\TravelPost;
use App\Models\User;
use App\Models\UserFollow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The travel feed: writing posts, reading them, and who is allowed to
 * see what.
 */
class TravelPostTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A post of somebody's.
     */
    private function makePost(User $author, array $attributes = []): TravelPost
    {
        return TravelPost::factory()->create([
            'user_id' => $author->id,
            ...$attributes,
        ]);
    }

    public function test_the_feed_is_open_to_anybody(): void
    {
        $post = $this->makePost(User::factory()->create());

        $this->get('/feed')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('TravelPosts/Index')
                ->where('posts.data', fn ($posts): bool => $posts->pluck('id')->contains($post->id))
            );
    }

    public function test_a_private_post_is_not_in_the_feed(): void
    {
        $post = $this->makePost(User::factory()->create(), [
            'visibility' => TravelPost::VISIBILITY_PRIVATE,
        ]);

        $this->get('/feed')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('posts.data', fn ($posts): bool => ! $posts->pluck('id')->contains($post->id))
            );
    }

    public function test_a_followers_only_post_is_not_in_the_feed_of_a_stranger(): void
    {
        $post = $this->makePost(User::factory()->create(), [
            'visibility' => TravelPost::VISIBILITY_FOLLOWERS,
        ]);

        $this->actingAs(User::factory()->create())
            ->get('/feed')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('posts.data', fn ($posts): bool => ! $posts->pluck('id')->contains($post->id))
            );
    }

    public function test_a_followers_only_post_is_in_the_feed_of_a_follower(): void
    {
        $author = User::factory()->create();

        $post = $this->makePost($author, [
            'visibility' => TravelPost::VISIBILITY_FOLLOWERS,
        ]);

        $follower = User::factory()->create();

        UserFollow::query()->create([
            'follower_id' => $follower->id,
            'followed_id' => $author->id,
        ]);

        $this->actingAs($follower)
            ->get('/feed')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('posts.data', fn ($posts): bool => $posts->pluck('id')->contains($post->id))
            );
    }

    public function test_a_private_post_is_not_reachable_by_its_direct_url(): void
    {
        $author = User::factory()->create();

        $post = $this->makePost($author, [
            'visibility' => TravelPost::VISIBILITY_PRIVATE,
        ]);

        // A stranger gets a 404, not a 403 — a 403 would tell them the
        // post is there.
        $this->actingAs(User::factory()->create())
            ->get("/posts/{$post->id}")
            ->assertNotFound();

        $this->get("/posts/{$post->id}")
            ->assertNotFound();

        // The author sees their own post.
        $this->actingAs($author)
            ->get("/posts/{$post->id}")
            ->assertOk();
    }

    public function test_a_members_only_post_is_only_read_by_the_travellers(): void
    {
        $owner = User::factory()->create();

        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $traveller = User::factory()->create();

        $tour->interests()->create([
            'user_id' => $traveller->id,
            'status' => Interest::STATUS_ACCEPTED,
        ]);

        $post = $this->makePost($owner, [
            'tour_plan_id' => $tour->id,
            'visibility' => TravelPost::VISIBILITY_MEMBERS,
        ]);

        // The traveller on the trip can read it.
        $this->actingAs($traveller)
            ->get("/posts/{$post->id}")
            ->assertOk();

        // A stranger cannot.
        $this->actingAs(User::factory()->create())
            ->get("/posts/{$post->id}")
            ->assertNotFound();
    }

    public function test_a_members_only_post_without_a_trip_is_read_by_nobody_but_its_author(): void
    {
        $author = User::factory()->create();

        // There is no trip, so there is nobody to be a member of.
        $post = $this->makePost($author, [
            'tour_plan_id' => null,
            'visibility' => TravelPost::VISIBILITY_MEMBERS,
        ]);

        // The author still sees it.
        $this->actingAs($author)
            ->get("/posts/{$post->id}")
            ->assertOk();

        // Nobody else does — not even a signed-out reader.
        $this->actingAs(User::factory()->create())
            ->get("/posts/{$post->id}")
            ->assertNotFound();

        $this->get("/posts/{$post->id}")
            ->assertNotFound();
    }

    public function test_a_members_only_post_is_read_by_a_co_planner(): void
    {
        $owner = User::factory()->create();
        $planner = User::factory()->create();

        $tour = TourPlan::factory()->create(['user_id' => $owner->id]);

        $tour->planners()->attach($planner->id, ['role' => 'planner']);

        $post = $this->makePost($owner, [
            'tour_plan_id' => $tour->id,
            'visibility' => TravelPost::VISIBILITY_MEMBERS,
        ]);

        $this->actingAs($planner)
            ->get("/posts/{$post->id}")
            ->assertOk();
    }

    public function test_a_blocked_person_does_not_see_the_blockers_posts(): void
    {
        $blocker = User::factory()->create();

        $post = $this->makePost($blocker);

        $blocked = User::factory()->create();

        $blocker->blockedUsers()->attach($blocked->id);

        $this->actingAs($blocked)
            ->get('/feed')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->where('posts.data', fn ($posts): bool => ! $posts->pluck('id')->contains($post->id))
            );

        $this->actingAs($blocked)
            ->get("/posts/{$post->id}")
            ->assertNotFound();
    }

    public function test_a_person_does_not_see_the_posts_of_somebody_who_blocked_them(): void
    {
        $blocked = User::factory()->create();

        $blocker = User::factory()->create();

        $post = $this->makePost($blocker);

        $blocker->blockedUsers()->attach($blocked->id);

        $this->actingAs($blocked)
            ->get("/posts/{$post->id}")
            ->assertNotFound();
    }

    public function test_a_post_can_be_written(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/posts', [
                'body' => 'The trail up to the waterfall was worth every step.',
                'destination' => 'Sajek, Bandarban',
                'traveled_on' => now()->subWeek()->toDateString(),
                'visibility' => TravelPost::VISIBILITY_PUBLIC,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('travel_posts', [
            'user_id' => $user->id,
            'body' => 'The trail up to the waterfall was worth every step.',
            'destination' => 'Sajek, Bandarban',
            'visibility' => TravelPost::VISIBILITY_PUBLIC,
        ]);
    }

    public function test_a_post_with_neither_text_nor_a_photo_is_refused(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/posts', [
                'body' => '',
                'visibility' => TravelPost::VISIBILITY_PUBLIC,
            ])
            ->assertRedirect(route('posts.create'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('travel_posts', 0);
    }

    public function test_a_post_needs_a_visibility(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/posts', [
                'body' => 'Something',
                'visibility' => 'everybody',
            ])
            ->assertSessionHasErrors('visibility');

        $this->assertDatabaseCount('travel_posts', 0);
    }

    public function test_a_post_cannot_be_dated_in_the_future(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/posts', [
                'body' => 'Something',
                'visibility' => TravelPost::VISIBILITY_PUBLIC,
                'traveled_on' => now()->addWeek()->toDateString(),
            ])
            ->assertSessionHasErrors('traveled_on');
    }

    public function test_a_post_cannot_be_linked_to_a_trip_the_writer_is_not_on(): void
    {
        $user = User::factory()->create();

        $otherTour = TourPlan::factory()->create();

        $this->actingAs($user)
            ->post('/posts', [
                'body' => 'Something',
                'visibility' => TravelPost::VISIBILITY_PUBLIC,
                'tour_plan_id' => $otherTour->id,
            ]);

        // The trip is dropped rather than linked — a browser can send
        // any id it likes.
        $this->assertDatabaseHas('travel_posts', [
            'user_id' => $user->id,
            'tour_plan_id' => null,
        ]);
    }

    public function test_a_post_can_be_linked_to_a_trip_the_writer_is_on(): void
    {
        $user = User::factory()->create();

        $tour = TourPlan::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post('/posts', [
                'body' => 'Something',
                'visibility' => TravelPost::VISIBILITY_PUBLIC,
                'tour_plan_id' => $tour->id,
            ]);

        $this->assertDatabaseHas('travel_posts', [
            'user_id' => $user->id,
            'tour_plan_id' => $tour->id,
        ]);
    }

    public function test_only_the_author_may_change_a_post(): void
    {
        $author = User::factory()->create();

        $post = $this->makePost($author);

        $this->actingAs(User::factory()->create())
            ->patch("/posts/{$post->id}", [
                'body' => 'Changed by a stranger',
                'visibility' => TravelPost::VISIBILITY_PUBLIC,
            ])
            ->assertForbidden();

        $this->actingAs($author)
            ->patch("/posts/{$post->id}", [
                'body' => 'Changed by the author',
                'visibility' => TravelPost::VISIBILITY_PUBLIC,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('travel_posts', [
            'id' => $post->id,
            'body' => 'Changed by the author',
        ]);
    }

    public function test_an_edit_keeps_the_photos_that_were_not_taken_off(): void
    {
        $author = User::factory()->create();

        $post = $this->makePost($author);

        $kept = $post->photos()->create(['path' => 'post-photos/kept.jpg', 'position' => 0]);
        $removed = $post->photos()->create(['path' => 'post-photos/removed.jpg', 'position' => 1]);

        $this->actingAs($author)
            ->patch("/posts/{$post->id}", [
                'body' => 'Changed',
                'visibility' => TravelPost::VISIBILITY_PUBLIC,
                'remove_photos' => [$removed->id],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('travel_post_photos', ['id' => $kept->id]);
        $this->assertDatabaseMissing('travel_post_photos', ['id' => $removed->id]);
    }

    public function test_only_the_author_may_remove_a_post(): void
    {
        $author = User::factory()->create();

        $post = $this->makePost($author);

        $this->actingAs(User::factory()->create())
            ->delete("/posts/{$post->id}")
            ->assertForbidden();

        $this->actingAs($author)
            ->delete("/posts/{$post->id}")
            ->assertRedirect();

        $this->assertSoftDeleted('travel_posts', ['id' => $post->id]);
    }

    public function test_a_removed_post_takes_its_photos_and_comments_with_it(): void
    {
        $author = User::factory()->create();

        $post = $this->makePost($author);

        $post->photos()->create([
            'path' => 'post-photos/test.jpg',
            'position' => 0,
        ]);

        $post->comments()->create([
            'user_id' => $author->id,
            'body' => 'Nice',
        ]);

        $this->actingAs($author)->delete("/posts/{$post->id}");

        $this->assertDatabaseCount('travel_post_photos', 0);
        $this->assertDatabaseCount('post_comments', 0);
    }
}
