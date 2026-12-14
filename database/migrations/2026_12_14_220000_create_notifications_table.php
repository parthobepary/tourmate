<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The notification centre.
     *
     * The app had a bell before this table: it showed a toast when
     * something happened and forgot it on the next refresh. A traveller
     * who closed the tab lost the message about the trip they had
     * applied to, and had no way of finding out what they had missed.
     *
     * **A notification is a row, not a moment.** It is written when the
     * thing happens, it survives a refresh, it can be marked as read,
     * and it can be asked for again by page.
     *
     * The `dedupe_key` is what makes the retry safe. A queued job that
     * runs twice — because a worker died, because the provider was
     * slow — writes the same key, and the unique index turns the second
     * write into a no-op rather than a second notification.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table): void {
            $table->id();

            // The person being told.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // The kind of thing that happened. One of
            // `App\Models\AppNotification::CATEGORIES`.
            $table->string('category');

            // The kind of event inside the category — `interest.received`,
            // `message.sent`, `sos.alert.raised`. This is what the
            // preference switches are keyed on.
            $table->string('type');

            // A short heading, e.g. "New application".
            $table->string('title');

            // The sentence under it. It carries no private content the
            // reader is not already entitled to.
            $table->text('body');

            // Where tapping the notification goes.
            $table->string('url');

            // Who did it, when there is somebody.
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();

            // The thing the notification is about — a trip, an interest,
            // a post. Kept loose so one table can point at many things.
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();

            /**
             * What makes the write idempotent.
             *
             * Two rows with the same key are the same notification, so
             * the index refuses the second. The key is built from the
             * recipient, the type and the thing it is about — so the
             * same application cannot be announced twice, but the same
             * person applying to two different trips can.
             */
            $table->string('dedupe_key')->unique();

            $table->timestamp('read_at')->nullable();
            $table->timestamp('emailed_at')->nullable();
            $table->timestamps();

            // The unread list is read for one person, newest first.
            $table->index(['user_id', 'read_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['category', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
