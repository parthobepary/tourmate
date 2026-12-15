<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The phone layout.
 *
 * On a phone the page is one thin bar at the top, the content, and a
 * row of icons at the bottom — the way a phone's own apps do it. The
 * big navigation and the big page title belong to the wider screens.
 *
 * These tests hold that shape in place.
 */
class MobileLayoutTest extends TestCase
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
     * The bar at the bottom of the phone.
     */
    public function test_the_bottom_bar_has_five_slots_and_no_words_under_them(): void
    {
        $source = $this->source('Components/BottomTabBar.vue');

        // Five slots: home, trips, the button in the middle, the
        // notifications and the person.
        $this->assertSame(
            5,
            substr_count($source, 'key: '),
            'The bar at the bottom of the phone does not have five slots.',
        );

        foreach (['dashboard', 'tours.index', 'posts.create', 'notifications.index', 'profile.edit'] as $route) {
            $this->assertStringContainsString(
                "route('{$route}')",
                $source,
                "The bar at the bottom of the phone does not link to {$route}.",
            );
        }

        // A word under every icon takes the room the icon needs. Each
        // slot keeps its name in `aria-label`, where it is read out
        // rather than drawn.
        $this->assertStringNotContainsString(
            '<span',
            $source,
            'The bar at the bottom of the phone draws a word under its icons.',
        );

        foreach (['Home', 'Trips', 'Notifications', 'Profile'] as $label) {
            $this->assertStringContainsString(
                "label: '{$label}'",
                $source,
                "The {$label} slot does not say what it is.",
            );
        }
    }

    /**
     * The button in the middle of the bar stands up off the row.
     *
     * It is the one thing on the bar that makes something, so it is
     * drawn as a raised circle rather than as another flat icon.
     */
    public function test_the_middle_of_the_bar_is_a_raised_button(): void
    {
        $source = $this->source('Components/BottomTabBar.vue');

        $this->assertStringContainsString(
            'isButton: true',
            $source,
            'The middle of the bar is an ordinary tab, so nothing stands up off the row.',
        );

        $this->assertStringContainsString(
            'rounded-full',
            $source,
            'The button in the middle of the bar is not a circle.',
        );

        $this->assertStringContainsString(
            '-translate-y-4',
            $source,
            'The button in the middle of the bar does not stand up off the row.',
        );
    }

    /**
     * The top of the page on a phone is one thin bar.
     *
     * The logo on one side, the bell and the menu on the other. The
     * wide navigation and the page's title stay for the wider screens.
     */
    public function test_the_phone_has_a_thin_bar_at_the_top(): void
    {
        $source = $this->source('Layouts/AuthenticatedLayout.vue');

        $this->assertStringContainsString(
            'sm:hidden',
            $source,
            'The thin bar at the top of the phone is not hidden on the wider screens.',
        );

        $this->assertStringContainsString(
            'aria-label="Open menu"',
            $source,
            'The thin bar at the top of the phone has no menu button.',
        );

        // The big navigation is for the wider screens.
        $this->assertStringContainsString(
            'sm:block',
            $source,
            'The wide navigation is not hidden on the phone.',
        );

        // The page title is for the wider screens too.
        $this->assertMatchesRegularExpression(
            '/<header\s+class="[^"]*hidden[^"]*sm:block/',
            $source,
            'The page title is still drawn on the phone.',
        );
    }

    /**
     * The bar at the bottom of the phone stays at the bottom.
     *
     * The bar is a sibling of the content, not a fixed overlay, so the
     * content has to scroll inside itself. Otherwise the page grows
     * past the screen and the bar is pushed out of sight.
     */
    public function test_the_content_scrolls_inside_itself_so_the_bar_stays_put(): void
    {
        $source = $this->source('Layouts/AuthenticatedLayout.vue');

        $this->assertStringContainsString(
            'flex h-dvh flex-col overflow-hidden',
            $source,
            'The layout does not hold the whole screen, so the bar can be pushed out of sight.',
        );

        $this->assertMatchesRegularExpression(
            '/<main\s+class="[^"]*overflow-y-auto/',
            $source,
            'The content does not scroll inside itself, so the bar is pushed out of sight.',
        );
    }

    /**
     * The bar at the bottom of the phone has no rule above it.
     */
    public function test_the_bottom_bar_has_no_rule_above_it(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        $this->assertDoesNotMatchRegularExpression(
            '/\.bottom-bar\s*\{[^}]*border-t/',
            $css,
            'The bar at the bottom of the phone has a rule above it.',
        );
    }

    /**
     * The feed on a phone runs from edge to edge.
     *
     * A rounded card with a gap on either side is a page of cards; a
     * phone's feed is one column with no gaps in it.
     */
    public function test_the_feed_cards_run_edge_to_edge_on_a_phone(): void
    {
        $source = $this->source('Pages/TravelPosts/Partials/PostCard.vue');

        $this->assertStringContainsString(
            'rounded-none',
            $source,
            'The feed cards are still rounded on a phone.',
        );

        $this->assertStringContainsString(
            'sm:rounded-card',
            $source,
            'The feed cards are no longer rounded on the wider screens.',
        );
    }

    /**
     * The feed opens with a place to write, the way a phone's feed does.
     */
    public function test_the_feed_opens_with_a_composer(): void
    {
        $source = $this->source('Pages/TravelPosts/Index.vue');

        $this->assertStringContainsString(
            "What's on your mind?",
            $source,
            'The feed does not open with a place to write.',
        );

        $this->assertStringContainsString(
            "route('posts.create')",
            $source,
            'The composer does not lead to the page that writes a post.',
        );
    }
}
