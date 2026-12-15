<?php

namespace Tests\Feature;

use App\Models\TravelPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use RuntimeException;
use Tests\TestCase;

/**
 * A websocket server that is down must not break the action.
 *
 * The broadcast is a courtesy — the like is already written and the
 * comment is already saved by the time it runs. Without a guard, a
 * stopped Reverb turned a successful like or comment into a 500.
 */
class DeadWebsocketTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Make every broadcast fail, the way a stopped Reverb does.
     */
    private function breakTheWebsocket(): void
    {
        config([
            'broadcasting.default' => 'dead',
            'broadcasting.connections.dead' => ['driver' => 'dead'],
        ]);

        Broadcast::extend('dead', fn () => new class
        {
            public function auth($request)
            {
                return [];
            }

            public function validAuthentication($request, $result)
            {
                return $result;
            }

            public function broadcast(array $channels, $event, array $payload = [])
            {
                throw new RuntimeException('Failed to connect to localhost:8080');
            }
        });
    }

    public function test_a_like_still_works_when_the_websocket_is_down(): void
    {
        $this->breakTheWebsocket();

        $user = User::factory()->create();
        $post = TravelPost::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->actingAs($user)
            ->post("/posts/{$post->id}/like")
            ->assertRedirect();

        $this->assertDatabaseHas('post_likes', [
            'travel_post_id' => $post->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_a_comment_still_works_when_the_websocket_is_down(): void
    {
        $this->breakTheWebsocket();

        $user = User::factory()->create();
        $post = TravelPost::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->actingAs($user)
            ->post("/posts/{$post->id}/comments", ['body' => 'Lovely place!'])
            ->assertRedirect();

        $this->assertDatabaseHas('post_comments', [
            'travel_post_id' => $post->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_a_comment_mentioning_somebody_still_works_when_the_websocket_is_down(): void
    {
        $this->breakTheWebsocket();

        $author = User::factory()->create(['name' => 'Rafi Ahmed']);
        $post = TravelPost::factory()->create([
            'user_id' => $author->id,
            'tour_plan_id' => null,
        ]);

        $this->actingAs(User::factory()->create())
            ->post("/posts/{$post->id}/comments", ['body' => 'Nice one @Rafi'])
            ->assertRedirect();

        $this->assertDatabaseHas('post_comments', [
            'travel_post_id' => $post->id,
        ]);
    }

    public function test_a_follow_still_works_when_the_websocket_is_down(): void
    {
        $this->breakTheWebsocket();

        $follower = User::factory()->create();
        $followed = User::factory()->create();

        $this->actingAs($follower)
            ->post("/users/{$followed->id}/follow")
            ->assertRedirect();

        $this->assertDatabaseHas('user_follows', [
            'follower_id' => $follower->id,
            'followed_id' => $followed->id,
        ]);
    }
}
