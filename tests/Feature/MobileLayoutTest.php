<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The phone layout.
 *
 * On a phone the page is one thin bar at the top, the content, and a
 * row of tabs at the bottom — the way a phone's own apps do it. The
 * wide navigation belongs to the wider screens.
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
     * The tabs at the bottom of the phone: four sections and the menu,
     * each with its name under it.
     */
    public function test_the_bottom_bar_has_four_sections_and_the_menu(): void
    {
        $source = $this->source('Components/BottomTabBar.vue');

        $this->assertSame(4, substr_count($source, 'key: '));

        foreach (['posts.index', 'tours.index', 'partners.index', 'notifications.index'] as $route) {
            $this->assertStringContainsString(
                "route('{$route}')",
                $source,
                "The bar at the bottom of the phone does not link to {$route}.",
            );
        }

        foreach (['Home', 'Trips', 'Travellers', 'Notifications'] as $label) {
            $this->assertStringContainsString("label: '{$label}'", $source);
        }

        $this->assertStringContainsString("'Open menu'", $source);
    }

    /**
     * The top of the page on a phone: the wordmark and three buttons.
     */
    public function test_the_phone_has_a_thin_bar_at_the_top(): void
    {
        $source = $this->source('Components/AppTopBar.vue');

        $this->assertStringContainsString('md:hidden', $source);

        foreach (['Create post', 'Search trips', 'Chat'] as $label) {
            $this->assertStringContainsString("aria-label=\"{$label}\"", $source);
        }

        $this->assertStringContainsString(
            '<AppTopBar',
            $this->source('Layouts/AuthenticatedLayout.vue'),
        );
    }

    /**
     * The bar at the bottom of the phone stays at the bottom.
     *
     * An ordinary page scrolls with the window, so the bar is sticky.
     * Only a full-height page, like the chat room, holds the screen.
     */
    public function test_the_page_scrolls_with_the_window_and_the_bar_stays_put(): void
    {
        $source = $this->source('Layouts/AuthenticatedLayout.vue');

        $this->assertStringContainsString(
            "fullHeight ? 'flex h-dvh flex-col overflow-hidden' : 'flex min-h-dvh flex-col'",
            $source,
            'An ordinary page does not scroll with the window.',
        );

        $this->assertDoesNotMatchRegularExpression(
            '/<main\s+class="[^"]*overflow-y-auto/',
            $source,
            'The content scrolls inside itself, so the heading never moves away.',
        );

        $this->assertMatchesRegularExpression(
            '/<BottomTabBar[^>]*class="[^"]*sticky bottom-0/',
            $source,
            'The bar at the bottom of the phone is pushed out of sight on a long page.',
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
