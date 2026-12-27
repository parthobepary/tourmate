<?php

namespace App\Http\Controllers;

use App\Actions\BroadcastToRoom;
use App\Actions\Notify;
use App\Actions\RecordNotification;
use App\Actions\StartConversation;
use App\Actions\StoreChatPhoto;
use App\Events\MessageSent;
use App\Events\PollClaimed;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    /**
     * The inbox: every room this person is in, newest activity first.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $conversations = Conversation::query()
            ->forMember($user)
            ->forInbox($user)
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->get();

        // One query for every room's unread count, rather than one per
        // room.
        $unreadCounts = Conversation::unreadCountsFor($conversations, $user);

        return Inertia::render('Chat/Index', [
            'conversations' => $conversations
                ->map(fn (Conversation $conversation) => $conversation->toInboxArray(
                    $user,
                    $unreadCounts[$conversation->id] ?? 0,
                ))
                ->all(),
        ]);
    }

    /**
     * A room: its messages and its members.
     *
     * `since` asks for only the messages newer than a given id, which is
     * how a reconnecting browser catches up on what it missed.
     */
    public function show(Request $request, Conversation $conversation): Response
    {
        $this->authorize('view', $conversation);

        $user = $request->user();

        // Opening a room marks it read.
        $this->markRead($conversation, $user);

        $conversation->load([
            // The columns the inbox payload reads. The trip's title,
            // destination and dates are all shown in the room header.
            'tourPlan:id,title,slug,destination,start_date,end_date',
            'lastMessage',
            'members',
        ]);

        $query = $conversation->messages()
            ->with('sender:id,uuid,name,avatar')
            ->with('attachments')
            ->orderBy('id');

        if ($request->filled('since')) {
            $query->where('id', '>', (int) $request->integer('since'));
        }

        $messages = $query->limit(200)->get();

        return Inertia::render('Chat/Show', [
            'conversation' => $conversation->toInboxArray($user),
            'messages' => $messages->map(fn (Message $message) => $message->toRoomArray())->all(),
            'members' => $conversation->members
                ->map(fn (User $member) => [
                    ...$member->toSummaryArray(),
                    'role' => $member->pivot->role,
                ])
                ->all(),
            'can_manage' => $user->can('manage', $conversation),
        ]);
    }

    /**
     * Post a message.
     *
     * A message may carry photos and a poll. Both are optional, but a
     * message with neither is not a message.
     */
    public function store(Request $request, Conversation $conversation, StoreChatPhoto $storePhoto): RedirectResponse
    {
        $this->authorize('post', $conversation);

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:2000'],
            'attachments' => ['nullable', 'array', 'max:6'],
            'attachments.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
                // A file-size cap alone does not bound memory: a 2MB JPEG
                // can still be 6000x4000 and decode to ~100MB.
                'dimensions:max_width=6000,max_height=6000',
            ],
            'poll_question' => ['nullable', 'string', 'max:200'],
            // A poll with fewer than two options is dropped rather than
            // shown broken, so the minimum here is one — the rule that
            // needs two lives in pollFrom().
            'poll_options' => ['nullable', 'array', 'min:1', 'max:8'],
            'poll_options.*' => ['nullable', 'string', 'max:120'],
        ]);

        $body = trim((string) ($validated['body'] ?? ''));
        $photos = $request->file('attachments', []);
        $poll = $this->pollFrom($validated);

        // A message of nothing but spaces, with no photo and no poll, is
        // not a message.
        if ($body === '' && $photos === [] && $poll === null) {
            return Redirect::route('chat.show', $conversation)
                ->with('error', 'A message cannot be empty.');
        }

        $message = $conversation->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $body,
            'type' => Message::TYPE_TEXT,
            'meta' => $poll === null ? null : ['poll' => $poll],
        ]);

        foreach ($photos as $index => $photo) {
            $message->attachments()->create([
                'path' => $storePhoto($photo),
                'position' => $index,
            ]);
        }

        $conversation->update(['last_message_at' => $message->created_at]);

        // The sender has, by definition, read their own message.
        $this->markRead($conversation, $request->user());

        // The relation is loaded before the broadcast, or the payload that
        // goes over the websocket carries no attachments.
        $message->load('attachments');

        // The websocket is an upgrade, never the thing that stores the
        // message: this is broadcast after the message is already saved.
        (new BroadcastToRoom())->handle(new MessageSent($message));

        // And it is written down, so a member who closed the tab has
        // not lost the fact that a message arrived. The notification
        // says that a message arrived — never what it said.
        (new Notify(app(RecordNotification::class)))->messageSent($message);

        return Redirect::route('chat.show', $conversation);
    }

    /**
     * The poll out of the request, or null when there is not one.
     *
     * A poll needs a question and at least two options, so a half-filled
     * poll is dropped rather than shown broken.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>|null
     */
    private function pollFrom(array $validated): ?array
    {
        $question = trim((string) ($validated['poll_question'] ?? ''));

        if ($question === '') {
            return null;
        }

        $options = [];

        foreach ($validated['poll_options'] ?? [] as $label) {
            $label = trim((string) $label);

            if ($label !== '') {
                $options[] = [
                    'id' => count($options) + 1,
                    'label' => $label,
                    'claimed_by' => null,
                ];
            }
        }

        if (count($options) < 2) {
            return null;
        }

        return [
            'question' => $question,
            'options' => $options,
        ];
    }

    /**
     * Claim an option on a poll.
     *
     * Two people can tap the same option at the same moment, so the claim
     * runs in a transaction and the first write wins.
     */
    public function claimPollOption(Request $request, Conversation $conversation, Message $message): JsonResponse
    {
        $this->authorize('post', $conversation);

        abort_unless($message->conversation_id === $conversation->id, 404);

        $validated = $request->validate([
            'option_id' => ['required', 'integer', 'min:1'],
        ]);

        $user = $request->user();

        // Somebody else has it already — the first write wins. The
        // refusal is a plain answer for the reader, not an error screen:
        // the poll is one part of one message, and the rest of the
        // conversation is still worth showing.
        $taken = DB::transaction(function () use ($message, $validated, $user): bool {
            $locked = Message::query()->lockForUpdate()->findOrFail($message->id);

            $poll = $locked->meta['poll'] ?? null;

            if (! is_array($poll)) {
                abort(404);
            }

            $claimed = null;

            foreach ($poll['options'] ?? [] as $option) {
                if ((int) ($option['id'] ?? 0) === $validated['option_id']) {
                    $claimed = $option;
                    break;
                }
            }

            if ($claimed === null) {
                abort(404);
            }

            if ($claimed['claimed_by'] !== null && (int) $claimed['claimed_by'] !== $user->id) {
                return true;
            }

            $options = [];

            foreach ($poll['options'] as $option) {
                if ((int) $option['id'] === $validated['option_id']) {
                    // Tapping the option you already hold gives it back.
                    $option['claimed_by'] = (int) $claimed['claimed_by'] === $user->id ? null : $user->id;
                }

                $options[] = $option;
            }

            $poll['options'] = $options;

            $locked->update(['meta' => ['poll' => $poll]]);

            return false;
        });

        if ($taken) {
            return response()->json([
                'message' => 'Somebody else has already claimed this.',
            ], 403);
        }

        $message->refresh()->load('attachments');

        (new BroadcastToRoom())->handle(new PollClaimed($message));

        return response()->json([
            'poll' => $message->fresh()->meta['poll'],
        ]);
    }

    /**
     * Mark a room as read.
     */
    public function read(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $this->markRead($conversation, $request->user());

        return response()->json(['ok' => true]);
    }

    /**
     * Mute or unmute a room. Muting hides the notifications, never the
     * messages.
     */
    public function mute(Request $request, Conversation $conversation): RedirectResponse
    {
        $this->authorize('view', $conversation);

        $muted = $conversation->members()->where('users.id', $request->user()->id)->first()?->pivot;

        $conversation->members()->updateExistingPivot($request->user()->id, [
            'muted_at' => $muted?->muted_at ? null : now(),
        ]);

        return Redirect::route('chat.show', $conversation);
    }

    /**
     * Rename a group. Only the owner can do this.
     */
    public function rename(Request $request, Conversation $conversation): RedirectResponse
    {
        $this->authorize('manage', $conversation);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $conversation->update(['name' => $validated['name']]);

        return Redirect::route('chat.show', $conversation);
    }

    /**
     * Remove a member from a group, or leave it yourself. Both post a
     * system message.
     */
    public function removeMember(Request $request, Conversation $conversation, User $user, StartConversation $startConversation): RedirectResponse
    {
        $isSelf = $user->id === $request->user()->id;

        if (! $isSelf) {
            $this->authorize('manage', $conversation);
        } else {
            $this->authorize('view', $conversation);
        }

        // The owner cannot be removed from their own trip.
        if ($conversation->members()->where('users.id', $user->id)->wherePivot('role', Conversation::ROLE_OWNER)->exists()) {
            return Redirect::route('chat.show', $conversation)
                ->with('error', 'The owner cannot be removed from the group.');
        }

        $startConversation->removeMember($conversation, $user);

        $startConversation->system(
            $conversation,
            $isSelf
                ? "{$request->user()->name} left the group"
                : "{$user->name} was removed from the group"
        );

        return $isSelf
            ? Redirect::route('chat.index')
            : Redirect::route('chat.show', $conversation);
    }

    /**
     * Mark everything in a room as read for this person.
     */
    private function markRead(Conversation $conversation, User $user): void
    {
        // The read marker is the id of the newest message, so a message
        // posted in the same second is still counted for somebody else.
        $lastMessageId = $conversation->messages()->max('id');

        // There is nothing to write when the reader has already read up to
        // the newest message, so a refresh does not touch the pivot.
        $alreadyRead = $conversation->members()
            ->where('users.id', $user->id)
            ->where('last_read_message_id', $lastMessageId)
            ->exists();

        if ($alreadyRead) {
            return;
        }

        $conversation->members()->updateExistingPivot($user->id, [
            'last_read_message_id' => $lastMessageId,
            'last_read_at' => now(),
        ]);
    }
}
