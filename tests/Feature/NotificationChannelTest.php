<?php

namespace Tests\Feature;

use Tests\TestCase;

class NotificationChannelTest extends TestCase
{
    /**
     * The channel a person's own notifications arrive on has to be the same
     * on both sides of the wire: the server broadcasts on it, and the
     * browser subscribes to it.
     *
     * laravel-echo v2 has no `Echo.user()`, so the browser subscribes with
     * `Echo.private()` and the name has to be built by hand. When the two
     * drift apart the notifications simply never arrive, and nothing else
     * shows it — so this test pins them together.
     */
    public function test_the_browser_subscribes_to_the_channel_the_server_broadcasts_on(): void
    {
        $composable = file_get_contents(
            resource_path('../resources/js/Composables/useNotifications.js')
        );

        $this->assertStringContainsString(
            'App.Models.User.${userId}',
            $composable,
            'The browser must subscribe to the same channel name the server broadcasts on.'
        );

        // Echo.user() does not exist in laravel-echo v2, so a subscription
        // built on it would quietly never fire.
        $this->assertStringNotContainsString(
            'Echo.user(',
            $composable,
            'laravel-echo v2 has no Echo.user(); use Echo.private() instead.'
        );
    }

    public function test_the_browser_listens_for_the_event_names_the_server_sends(): void
    {
        $composable = file_get_contents(
            resource_path('../resources/js/Composables/useNotifications.js')
        );

        $this->assertStringContainsString('interest.received', $composable);
        $this->assertStringContainsString('interest.accepted', $composable);
    }
}
