<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\BlogPost;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BlogController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Blog/Index', [
            'posts' => BlogPost::query()
                ->published()
                ->latest('published_at')
                ->paginate(9)
                ->through(fn (BlogPost $post): array => $post->toCardArray()),
        ]);
    }

    public function show(Request $request, BlogPost $post): Response
    {
        // A moderator may read a draft before it goes out.
        abort_unless($post->isPublished() || $request->user()?->isModerator(), 404);

        return Inertia::render('Blog/Show', [
            'post' => [
                ...$post->toCardArray(),
                'body' => $post->body,
                'author' => $post->author?->name,
            ],
            'more' => BlogPost::query()
                ->published()
                ->whereKeyNot($post->id)
                ->latest('published_at')
                ->limit(3)
                ->get()
                ->map(fn (BlogPost $other): array => $other->toCardArray())
                ->all(),
            'ad' => Ad::pick(),
        ]);
    }
}
