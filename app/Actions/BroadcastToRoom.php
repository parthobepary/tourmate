<?php

namespace App\Actions;

use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tell the room about something that has just happened.
 *
 * A broadcast is a courtesy to the other people in the room — it is not
 * part of the change itself. The message is already saved and the poll
 * option is already claimed by the time this runs, so a websocket server
 * that is down must not turn a successful action into an error.
 *
 * Without this, sending a message with Reverb stopped answered 500 even
 * though the message had been written.
 */
class BroadcastToRoom
{
    /**
     * Broadcast an event to everybody but the sender.
     *
     * @param  ShouldBroadcast  $event
     */
    public function handle(ShouldBroadcast $event): void
    {
        try {
            broadcast($event)->toOthers();
        } catch (Throwable $exception) {
            // The change itself has already happened. The others in the
            // room will pick it up on their next reload, so this is worth
            // writing down but not worth failing over.
            Log::warning('A broadcast could not be sent.', [
                'event' => $event::class,
                'reason' => $exception->getMessage(),
            ]);
        }
    }
}
