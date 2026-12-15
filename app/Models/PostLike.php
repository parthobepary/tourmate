<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'travel_post_id',
    'user_id',
    'reaction',
])]
class PostLike extends Model
{
    public const REACTION_LIKE = 'like';

    /**
     * The reactions, in the order the picker shows them. The browser's
     * list is in `Composables/reactions.js`.
     *
     * @var list<string>
     */
    public const REACTIONS = [self::REACTION_LIKE, 'love', 'care', 'haha', 'wow', 'sad', 'angry'];

    /**
     * What a page of posts needs to draw its reactions: how many of each
     * kind every post has, and which one is the reader's own.
     *
     * @param  list<int>  $postIds
     * @return array{post_reactions: array<int, array<string, int>>, my_reactions: array<int, string>}
     */
    public static function summaryFor(array $postIds, ?User $reader): array
    {
        if ($postIds === []) {
            return ['post_reactions' => [], 'my_reactions' => []];
        }

        $counts = [];

        $rows = self::query()
            ->toBase()
            ->whereIn('travel_post_id', $postIds)
            ->groupBy('travel_post_id', 'reaction')
            ->selectRaw('travel_post_id, reaction, count(*) as total')
            ->get();

        foreach ($rows as $row) {
            $counts[(int) $row->travel_post_id][$row->reaction] = (int) $row->total;
        }

        return [
            'post_reactions' => $counts,
            'my_reactions' => $reader === null ? [] : self::query()
                ->where('user_id', $reader->id)
                ->whereIn('travel_post_id', $postIds)
                ->pluck('reaction', 'travel_post_id')
                ->all(),
        ];
    }

    /**
     * The reaction as a verb, for "Nabila liked your post".
     */
    public static function verb(?string $reaction): string
    {
        return in_array($reaction, [null, self::REACTION_LIKE], true) ? 'liked' : 'reacted to';
    }

    /**
     * @return BelongsTo<TravelPost, $this>
     */
    public function travelPost(): BelongsTo
    {
        return $this->belongsTo(TravelPost::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
