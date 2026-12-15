<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The social features that live in the browser rather than on the
 * server.
 *
 * The server tests cover the rules. These cover the client code that
 * talks to the server, because a client that sends the wrong verb to
 * the right route fails in a way no server test can see: the route
 * answers 405 or 409 and the page quietly does nothing.
 */
class SocialClientTest extends TestCase
{
    /**
     * The source of a client file.
     */
    private function source(string $path): string
    {
        $full = resource_path('js/'.$path);

        $this->assertFileExists($full, "The client file {$path} is missing.");

        return (string) file_get_contents($full);
    }

    /**
     * The post card's like button must use the verb the route expects.
     *
     * Liking is a POST and un-liking is a DELETE. Sending a POST to
     * the DELETE route answers 409 and the button stays "Liked" — the
     * like looks permanent.
     *
     * The two verbs are called separately, because they do not take
     * their arguments in the same place: a POST takes its options as a
     * third argument and a DELETE takes them as a second, so a call
     * written as one name would drop the options on the delete and
     * leave `onFinish` — and with it the button — dead.
     */
    public function test_the_like_button_uses_the_verb_the_route_expects(): void
    {
        $source = $this->source('Pages/TravelPosts/Partials/PostCard.vue');

        $this->assertStringContainsString(
            "router.post(route('posts.like', props.post.id)",
            $source,
            'The like does not go to the like route with a POST.',
        );

        $this->assertStringContainsString(
            "router.delete(route('posts.unlike', props.post.id)",
            $source,
            'The unlike does not go to the unlike route with a DELETE, so the like cannot be taken back.',
        );

        $this->assertStringNotContainsString(
            "router[liked.value ? 'post' : 'delete']",
            $source,
            'The like button sends one verb for both directions, so the unlike loses its options.',
        );
    }

    /**
     * The profile's follow and block buttons have the same shape.
     */
    public function test_the_follow_and_block_buttons_use_the_verb_the_route_expects(): void
    {
        $source = $this->source('Pages/Profile/Show.vue');

        $this->assertStringContainsString(
            "router.post(route('users.follow', props.profile.id)",
            $source,
            'The follow does not go to the follow route with a POST.',
        );

        $this->assertStringContainsString(
            "router.delete(route('users.unfollow', props.profile.id)",
            $source,
            'The unfollow does not go to the unfollow route with a DELETE, so the follow cannot be undone.',
        );

        $this->assertStringContainsString(
            "router.post(route('users.block', props.profile.id)",
            $source,
            'The block does not go to the block route with a POST.',
        );

        $this->assertStringContainsString(
            "router.delete(route('users.unblock', props.profile.id)",
            $source,
            'The unblock does not go to the unblock route with a DELETE, so the block cannot be lifted.',
        );

        $this->assertStringNotContainsString(
            "router[props.profile.is_following ? 'delete' : 'post']",
            $source,
            'The follow button sends one verb for both directions, so the unfollow loses its options.',
        );

        $this->assertStringNotContainsString(
            "router[props.profile.is_blocked ? 'delete' : 'post']",
            $source,
            'The block button sends one verb for both directions, so the unblock loses its options.',
        );
    }

    /**
     * The card reads the post's id from its own props.
     *
     * The page's props hold the feed's list of posts; the card's own
     * props hold the one post it is about. Reading the id from the
     * page's props gives "undefined" on the feed, and the card throws
     * the moment the server answers.
     */
    public function test_the_post_card_reads_the_post_id_from_its_own_props(): void
    {
        $source = $this->source('Pages/TravelPosts/Partials/PostCard.vue');

        // The page's props are held under a name of their own, so the
        // component's props are still reachable inside the helper.
        $this->assertStringContainsString(
            'const shared = page.props;',
            $source,
            'The card shadows its own props with the page props, so it cannot find its own post.',
        );

        $this->assertStringContainsString(
            'list.find((entry) => entry.id === props.post.id)',
            $source,
            'The card looks its post up by an id that is not its own.',
        );
    }

    /**
     * The card keeps its own copy of the like.
     *
     * The request keeps the component's state, so the props the card
     * was built with never change. A button that reads the prop stays
     * "Liked" after the like is taken back.
     */
    public function test_the_post_card_keeps_its_own_copy_of_the_like(): void
    {
        $source = $this->source('Pages/TravelPosts/Partials/PostCard.vue');

        $this->assertStringContainsString(
            'const liked = ref(props.isLiked);',
            $source,
            'The card has no copy of the like, so it cannot change without fresh props.',
        );

        $this->assertStringContainsString(
            'const likesCount = ref(props.post.likes_count ?? 0);',
            $source,
            'The card has no copy of the count, so it cannot change without fresh props.',
        );
    }

    /**
     * The pagination component takes any paginator.
     *
     * It used to be called "trips", so the feed — which passes
     * "posts" — gave it nothing, and the page threw on the paginator
     * it never received.
     */
    public function test_the_pagination_component_takes_a_paginator(): void
    {
        $source = $this->source('Components/PaginationLinks.vue');

        $this->assertStringContainsString(
            'paginator: {',
            $source,
            'The pagination component does not take a paginator.',
        );

        $this->assertStringNotContainsString(
            'trips: {',
            $source,
            'The pagination component is still bound to one kind of list, so the feed cannot use it.',
        );
    }

    /**
     * The feed passes its own paginator to the pagination component.
     */
    public function test_the_feed_passes_its_paginator_to_the_pagination_component(): void
    {
        $source = $this->source('Pages/TravelPosts/Index.vue');

        $this->assertStringContainsString(
            '<PaginationLinks :paginator="posts"',
            $source,
            'The feed does not pass its paginator, so the pagination is broken.',
        );
    }
}
