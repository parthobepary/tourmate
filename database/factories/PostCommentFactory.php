<?php

namespace Database\Factories;

use App\Models\PostComment;
use App\Models\TravelPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostComment>
 */
class PostCommentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'travel_post_id' => TravelPost::factory(),
            'user_id' => User::factory(),
            'parent_id' => null,
            'body' => fake()->sentence(),
        ];
    }

    /**
     * A reply to another comment.
     */
    public function replyTo(PostComment $comment): static
    {
        return $this->state(fn (): array => [
            'travel_post_id' => $comment->travel_post_id,
            'parent_id' => $comment->id,
        ]);
    }
}
