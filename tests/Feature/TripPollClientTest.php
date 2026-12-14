<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The parts of the polls that live in the browser rather than on the
 * server.
 *
 * The server tests cover the rules. These cover the client code, because
 * a client that reads the wrong prop or drops a branch fails in a way
 * no server test can see.
 */
class TripPollClientTest extends TestCase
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
     * The trip page keeps its own copy of the polls.
     *
     * The broadcast goes to the others in the trip, not back to the
     * person who voted, so the board has to be updated from the props
     * as well as from the broadcast.
     */
    public function test_the_trip_page_keeps_its_own_copy_of_the_polls(): void
    {
        $source = $this->source('Pages/TourPlans/Show.vue');

        $this->assertStringContainsString(
            'const livePolls = ref([...props.polls]);',
            $source,
            'The trip page has no local copy of the polls.',
        );

        $this->assertStringContainsString(
            '() => props.polls,',
            $source,
            'The trip page does not watch the polls coming back from the server.',
        );
    }

    /**
     * The live board branch for the polls must exist.
     */
    public function test_the_trip_page_handles_the_polls_on_the_live_channel(): void
    {
        $source = $this->source('Pages/TourPlans/Show.vue');

        $this->assertStringContainsString(
            "payload.section === 'polls'",
            $source,
            'The live channel has no branch for the polls, so a vote never appears for the others.',
        );

        $this->assertStringContainsString(
            'livePolls.value = payload.payload;',
            $source,
            'The polls are not read off the live channel.',
        );
    }

    /**
     * The poll list must not show the voters on an anonymous poll.
     *
     * The server never sends the names, so the client has to leave the
     * row out rather than try to render an empty one.
     */
    public function test_the_poll_list_hides_the_voters_on_an_anonymous_poll(): void
    {
        $source = $this->source('Pages/TourPlans/Partials/TripPolls.vue');

        $this->assertStringContainsString(
            'v-if="! poll.is_anonymous && option.voters.length"',
            $source,
            'The voters are shown even on an anonymous poll.',
        );
    }

    /**
     * The vote must go to the vote route with the option.
     */
    public function test_the_poll_list_votes_on_the_right_route(): void
    {
        $source = $this->source('Pages/TourPlans/Partials/TripPolls.vue');

        $this->assertStringContainsString(
            "route('tours.polls.vote', [props.tourSlug, poll.id])",
            $source,
            'The vote does not go to the vote route.',
        );

        $this->assertStringContainsString(
            '{ option_id: option.id }',
            $source,
            'The vote does not carry the option it is for.',
        );
    }

    /**
     * The composer's blank rows are dropped before the form is sent.
     *
     * The server drops them in the same order, so an error lands on the
     * row on screen rather than on a row that is no longer there.
     */
    public function test_the_composer_drops_its_blank_rows_before_sending(): void
    {
        $source = $this->source('Pages/TourPlans/Partials/PollComposer.vue');

        $this->assertStringContainsString(
            ".filter((row) => (row.label ?? '').trim() !== '')",
            $source,
            'The blank rows are sent to the server, so the error keys do not line up.',
        );

        // The client-only key is stripped — it is UI plumbing, never data.
        $this->assertStringContainsString(
            '.map(({ _key, ...row }) => row)',
            $source,
            'The client-only row key is sent to the server.',
        );
    }

    /**
     * The bell listens for **one** event — the notification event.
     *
     * The poll notification is written down as a row like every other
     * one, so the bell does not need a name of its own for it. If it
     * still listened for the poll event, the same row would arrive
     * twice and be shown twice.
     */
    public function test_the_bell_listens_for_the_notification_event(): void
    {
        $source = $this->source('Composables/useNotifications.js');

        $this->assertStringContainsString(
            "'.notification.created'",
            $source,
            'The bell does not listen for the notification event.',
        );

        $this->assertStringNotContainsString(
            "'trip.poll.created'",
            $source,
            'The bell must not listen for the poll event any more.',
        );
    }
}
