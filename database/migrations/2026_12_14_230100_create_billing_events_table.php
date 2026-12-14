<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The billing ledger — every event the provider told us about.
     *
     * **This table is the audit trail.** It answers "what did the
     * provider say happened, when, and what did we do about it" —
     * which is the only way to answer a refund question, a duplicate
     * charge question, or a "my premium disappeared" question.
     *
     * The provider's own event id is **unique**. That single index is
     * what makes the webhook idempotent: the same event delivered
     * twice — because the provider retried, because our reply timed
     * out — writes the same key, and the second write is refused
     * rather than applied a second time.
     *
     * The payload is kept as it arrived. That is what lets somebody
     * look at what was actually said after the fact, rather than at
     * what we understood it to mean at the time.
     */
    public function up(): void
    {
        Schema::create('billing_events', function (Blueprint $table): void {
            $table->id();

            // The provider's own id for the event. Unique — this is the
            // idempotency key.
            $table->string('provider_event_id')->unique();

            // Which provider said it — `stripe`, `manual`, and whatever
            // comes next.
            $table->string('provider');

            // What kind of thing it was — `checkout.completed`,
            // `invoice.payment_failed`, `subscription.cancelled`.
            $table->string('type');

            // The subscription it was about, when it was about one.
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();

            // The person's id, when the event named one. Kept even if
            // the subscription row is gone, because the person is the
            // one who paid.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // What we did about it — `applied`, `ignored`, `duplicate`,
            // `failed`. A failed event is kept, not thrown away: it is
            // the evidence that something went wrong.
            $table->string('status')->default('applied');

            // The amount, in minor units, when the event carried one.
            $table->unsignedBigInteger('amount')->nullable();
            $table->string('currency', 3)->nullable();

            // The event exactly as it arrived.
            $table->json('payload')->nullable();

            // The note explaining a `failed` or `ignored` event.
            $table->text('note')->nullable();

            $table->timestamps();

            // The ledger is read for one person, newest first.
            $table->index(['user_id', 'created_at']);
            $table->index(['provider', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_events');
    }
};
