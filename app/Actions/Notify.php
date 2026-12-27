<?php

namespace App\Actions;

use App\Events\NotificationCreated;
use App\Models\AppNotification;
use App\Models\GuideProfile;
use App\Models\Interest;
use App\Models\Message;
use App\Models\PostComment;
use App\Models\SosAlert;
use App\Models\TourPoll;
use App\Models\PostLike;
use App\Models\TravelPost;
use App\Models\User;
use App\Models\UserFollow;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Turn the app's events into notifications.
 *
 * **This is the one place that knows what a person is told about.**
 * Every event in the app that somebody would want to know about calls
 * one of these methods, and each method says who is told, in which
 * category, and what the notification says.
 *
 * **The rules the whole notification centre rests on:**
 *
 * - **One event, one notification.** The dedupe key is a unique index,
 *   so a retried job cannot write the same one twice.
 * - **The person's own settings decide.** A category switched off
 *   produces nothing at all.
 * - **A notification carries no private content.** "Rafi applied to join
 *   Sajek Hill Trek" — not the note they wrote. A chat notification
 *   says a message arrived; it never carries the message.
 * - **The person is not told about their own action.**
 */
class Notify
{
    public function __construct(
        private readonly RecordNotification $record,
    ) {}

    /**
     * Somebody applied to join a trip.
     *
     * The planner is told. The applicant is not — they know they
     * applied.
     */
    public function interestReceived(Interest $interest): ?AppNotification
    {
        $tour = $interest->tourPlan;
        $applicant = $interest->user;

        if ($tour === null || $applicant === null) {
            return null;
        }

        $notification = $this->record->handle(
            user: $tour->user,
            category: AppNotification::CATEGORY_TRIPS,
            type: 'interest.received',
            title: 'New application',
            body: $applicant->name.' applied to join '.$tour->title,
            url: route('interests.index', $tour->slug),
            actor: $applicant,
            subjectType: Interest::class,
            subjectId: $interest->id,
        );

        $this->announce($notification);

        return $notification;
    }

    /**
     * Somebody's application was accepted.
     *
     * The applicant is told. The planner is not — they accepted it.
     */
    public function interestAccepted(Interest $interest): ?AppNotification
    {
        $tour = $interest->tourPlan;
        $applicant = $interest->user;

        if ($tour === null || $applicant === null) {
            return null;
        }

        $notification = $this->record->handle(
            user: $applicant,
            category: AppNotification::CATEGORY_TRIPS,
            type: 'interest.accepted',
            title: 'Your application was accepted',
            body: 'You are going to '.$tour->title,
            url: route('tours.show', $tour->slug),
            actor: $tour->user,
            subjectType: Interest::class,
            subjectId: $interest->id,
        );

        $this->announce($notification);

        return $notification;
    }

    /**
     * A message was posted to a room.
     *
     * **Only the words "a message arrived", never the message.** The
     * body of a chat message is the group's, and a notification is a
     * thing that sits on a lock screen — often on somebody else's
     * lock screen.
     *
     * The sender is not told about their own message.
     */
    public function messageSent(Message $message): array
    {
        $conversation = $message->conversation;
        $sender = $message->sender;

        if ($conversation === null || $sender === null) {
            return [];
        }

        $room = $conversation->type === \App\Models\Conversation::TYPE_DIRECT
            ? $sender->name
            : $conversation->name ?? 'the group chat';

        $made = $this->record->handleMany(
            users: $conversation->members,
            category: AppNotification::CATEGORY_CHAT,
            type: 'message.sent',
            title: 'New message',
            // The message itself is not in here.
            body: $sender->name.' sent a message in '.$room,
            url: route('chat.show', $conversation->id),
            actor: $sender,
            subjectType: Message::class,
            subjectId: $message->id,
        );

        foreach ($made as $notification) {
            $this->announce($notification);
        }

        return $made;
    }

    /**
     * A post was liked.
     */
    public function postLiked(TravelPost $post, User $liker, ?string $reaction = null): ?AppNotification
    {
        $verb = PostLike::verb($reaction);

        $notification = $this->record->handle(
            user: $post->author,
            category: AppNotification::CATEGORY_SOCIAL,
            type: 'post.liked',
            title: "Somebody {$verb} your post",
            body: $liker->name." {$verb} your post",
            url: route('posts.show', $post->id),
            actor: $liker,
            subjectType: TravelPost::class,
            subjectId: $post->id,
        );

        $this->announce($notification);

        return $notification;
    }

    /**
     * A post was commented on.
     */
    public function postCommented(PostComment $comment): ?AppNotification
    {
        $post = $comment->travelPost;
        $author = $comment->author;

        if ($post === null || $author === null) {
            return null;
        }

        $notification = $this->record->handle(
            user: $post->author,
            category: AppNotification::CATEGORY_SOCIAL,
            type: 'post.commented',
            title: 'Somebody commented on your post',
            body: $author->name.' commented on your post',
            url: route('posts.show', $post->id),
            actor: $author,
            subjectType: PostComment::class,
            subjectId: $comment->id,
        );

        $this->announce($notification);

        return $notification;
    }

    /**
     * Somebody started following a person.
     */
    public function userFollowed(UserFollow $follow): ?AppNotification
    {
        $follower = $follow->follower;

        if ($follower === null) {
            return null;
        }

        $notification = $this->record->handle(
            user: $follow->followed,
            category: AppNotification::CATEGORY_SOCIAL,
            type: 'user.followed',
            title: 'Somebody followed you',
            body: $follower->name.' is now following you',
            url: route('profile.show', $follower),
            actor: $follower,
            subjectType: UserFollow::class,
            subjectId: $follow->id,
        );

        $this->announce($notification);

        return $notification;
    }

    /**
     * Somebody was named in a post.
     */
    public function userMentioned(User $mentioned, User $author, string $url): ?AppNotification
    {
        $notification = $this->record->handle(
            user: $mentioned,
            category: AppNotification::CATEGORY_SOCIAL,
            type: 'user.mentioned',
            title: 'Somebody mentioned you',
            body: $author->name.' mentioned you in a post',
            url: $url,
            actor: $author,
        );

        $this->announce($notification);

        return $notification;
    }

    /**
     * A question was put to the group, or it was settled.
     */
    public function pollCreated(TourPoll $poll, User $recipient, bool $closed = false): ?AppNotification
    {
        $tour = $poll->tourPlan;
        $creator = $poll->creator;

        if ($tour === null) {
            return null;
        }

        $notification = $this->record->handle(
            user: $recipient,
            category: AppNotification::CATEGORY_DECISIONS,
            type: $closed ? 'trip.poll.closed' : 'trip.poll.created',
            title: $closed ? 'The poll is closed' : 'A new question on the trip',
            body: $closed
                ? ($creator?->name ?? 'The planner').' closed the poll: '.$poll->question
                : ($creator?->name ?? 'The planner').' asked: '.$poll->question,
            url: route('tours.show', $tour->slug),
            actor: $creator,
            subjectType: TourPoll::class,
            subjectId: $poll->id,
        );

        $this->announce($notification);

        return $notification;
    }

    /**
     * Somebody on the trip has asked for help.
     *
     * The in-app notification is an ordinary one — the person's own
     * settings decide whether they are told *by email*. The app's own
     * channel is how somebody who turned their email off finds out
     * that a friend needs help.
     */
    public function sosRaised(SosAlert $alert, User $recipient, string $body, string $url): ?AppNotification
    {
        $notification = $this->record->handle(
            user: $recipient,
            category: AppNotification::CATEGORY_SAFETY,
            type: 'sos.alert.raised',
            title: 'Somebody needs help',
            body: $body,
            url: $url,
            actor: $alert->user,
            subjectType: SosAlert::class,
            subjectId: $alert->id,
        );

        $this->announce($notification);

        return $notification;
    }

    /**
     * Somebody applied to be a guide.
     *
     * Every moderator is told, so the application does not sit in the
     * Pending tab unnoticed. The applicant is not told — they know.
     *
     * @return list<AppNotification>
     */
    public function guideApplied(GuideProfile $guide): array
    {
        $applicant = $guide->owner;

        $moderators = User::query()
            ->whereIn('role', [User::ROLE_MODERATOR, User::ROLE_ADMIN])
            ->get();

        $made = $this->record->handleMany(
            users: $moderators,
            category: AppNotification::CATEGORY_GUIDES,
            type: 'guide.applied',
            title: 'A new guide application',
            body: ($applicant?->name ?? $guide->name).' applied to be a guide',
            url: route('moderation.guides.index', ['status' => 'pending']),
            actor: $applicant,
            subjectType: GuideProfile::class,
            subjectId: $guide->id,
        );

        foreach ($made as $notification) {
            $this->announce($notification);
        }

        return $made;
    }

    /**
     * A moderator approved somebody's guide listing.
     *
     * The owner is told, with a link to their guide dashboard. The key
     * carries the approval time, so a listing that is taken down and
     * approved again tells them again.
     */
    public function guideApproved(GuideProfile $guide, User $moderator): ?AppNotification
    {
        $owner = $guide->owner;

        if ($owner === null) {
            return null;
        }

        $notification = $this->record->handle(
            user: $owner,
            category: AppNotification::CATEGORY_GUIDES,
            type: 'guide.approved',
            title: 'Your guide listing is approved',
            body: $guide->name.' is now listed on the Guides page',
            url: route('guides.owner.show', $guide->slug),
            actor: $moderator,
            subjectType: GuideProfile::class,
            subjectId: $guide->id,
            dedupeKey: 'guide.approved:'.$guide->id.':'.($guide->approved_at?->timestamp ?? time()),
        );

        $this->announce($notification);

        return $notification;
    }

    /**
     * Tell the browser that a new notification exists.
     *
     * The broadcast is a courtesy — the row is the truth. A websocket
     * server that is down must not turn a successful action into an
     * error, so a failure here is written down and not thrown.
     */
    private function announce(?AppNotification $notification): void
    {
        if ($notification === null) {
            return;
        }

        try {
            broadcast(new NotificationCreated($notification))->toOthers();
        } catch (Throwable $exception) {
            Log::warning('A notification could not be broadcast.', [
                'notification_id' => $notification->id,
                'reason' => $exception->getMessage(),
            ]);
        }
    }
}
