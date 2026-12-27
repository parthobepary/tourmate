<?php

namespace App\Http\Controllers;

use App\Actions\BroadcastToRoom;
use App\Actions\Notify;
use App\Actions\RecordNotification;
use App\Events\PostCommented;
use App\Events\UserMentioned;
use App\Http\Requests\PostCommentRequest;
use App\Models\PostComment;
use App\Models\TravelPost;
use App\Models\User;
use App\Support\Mentions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class PostCommentController extends Controller
{
    /**
     * The comments on a post.
     */
    public function index(Request $request, TravelPost $post): Response
    {
        if (! $post->isVisibleTo($request->user())) {
            abort(404);
        }

        $comments = $post->comments()
            ->whereNull('parent_id')
            ->with(['author:id,uuid,name,avatar', 'replies.author:id,uuid,name,avatar'])
            ->get();

        return Inertia::render('TravelPosts/Comments', [
            'post' => $post->toCardArray(),
            'comments' => $comments->map(fn (PostComment $comment): array => $comment->toListArray())->all(),
        ]);
    }

    /**
     * Write a comment, or a reply to one.
     */
    public function store(
        PostCommentRequest $request,
        TravelPost $post,
    ): RedirectResponse {
        $this->authorize('comment', $post);

        $data = $request->commentData();

        // A reply has to be on the same post as the comment it answers,
        // or the thread would jump between posts.
        $parent = null;

        if (filled($data['parent_id'] ?? null)) {
            $parent = PostComment::query()
                ->where('travel_post_id', $post->id)
                ->findOrFail($data['parent_id']);
        }

        $comment = $post->comments()->create([
            ...$data,
            'parent_id' => $parent?->id,
            'user_id' => $request->user()->id,
        ]);

        $post->increment('comments_count');

        (new BroadcastToRoom())->handle(new PostCommented($comment));

        // And it is written down, so it survives a refresh.
        (new Notify(app(RecordNotification::class)))->postCommented($comment);

        $this->mentionPeople($request, $post, $comment);

        return back();
    }

    /**
     * Change a comment.
     */
    public function update(
        PostCommentRequest $request,
        PostComment $comment,
    ): RedirectResponse {
        $this->authorize('update', $comment);

        $comment->update([
            'body' => $request->commentData()['body'],
            'edited_at' => now(),
        ]);

        return back();
    }

    /**
     * Remove a comment.
     */
    public function destroy(PostComment $comment): RedirectResponse
    {
        $this->authorize('delete', $comment);

        $post = $comment->travelPost;

        // A reply's own replies go with it.
        $comment->replies()->delete();

        $comment->delete();

        if ($post !== null && $post->comments_count > 0) {
            $post->decrement('comments_count');
        }

        return back();
    }

    /**
     * Tell the people a comment mentions that they were mentioned.
     */
    private function mentionPeople(
        PostCommentRequest $request,
        TravelPost $post,
        PostComment $comment,
    ): void {
        $body = (string) $comment->body;

        if ($body === '') {
            return;
        }

        // The people who could be mentioned are the people who could
        // read the post, so a mention never reaches a stranger.
        $candidates = User::query()
            ->where('id', '!=', $request->user()->id)
            ->where(function ($query) use ($post): void {
                $query->where('id', $post->user_id);

                if ($post->tour_plan_id !== null) {
                    $query->orWhereIn('id', function ($trips) use ($post): void {
                        $trips->select('user_id')
                            ->from('interests')
                            ->where('status', 'accepted')
                            ->where('tour_plan_id', $post->tour_plan_id);
                    });
                }
            })
            ->get();

        foreach (Mentions::usersIn($body, $candidates) as $mentioned) {
            (new BroadcastToRoom())->handle(new UserMentioned(
                mentioned: $mentioned,
                actor: $request->user(),
                context: 'in a comment',
                url: route('posts.show', $post->id),
            ));

            // And it is written down, so it survives a refresh.
            (new Notify(app(RecordNotification::class)))->userMentioned(
                $mentioned,
                $request->user(),
                route('posts.show', $post->id),
            );
        }
    }
}
