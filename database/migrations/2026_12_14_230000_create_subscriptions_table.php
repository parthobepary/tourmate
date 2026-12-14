<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who has paid, and until when.
     *
     * **A person has at most one subscription row.** The plan it points
     * at lives in `config/plans.php`; this table only records the
     * things that change — which plan, from when, until when, and
     * whether it has been cancelled.
     *
     * The status is the whole truth of the subscription:
     *
     * - `trialing` — on the trial, nothing has been charged.
     * - `active` — paying, or was paying and the period has not run
     *   out.
     * - `grace` — a payment failed. The features are still on for a
     *   fortnight, but the money has not arrived.
     * - `past_due` — the grace period ran out and the payment still
     *   has not come. The features are off, but the row is kept so
     *   the history is not lost.
     * - `cancelled` — the person said to stop. The features stay on
     *   until `ends_at`, because they paid for that period.
     * - `expired` — the paid period ran out.
     *
     * **A cancelled subscription is not a deleted one.** Deleting the
     * row would throw away the record of what was bought and paid for,
     * and the person would have no receipt to look at.
     */
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();

            // The person. One subscription per person, so the current
            // plan is a question with one answer.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Which plan from `config/plans.php`.
            $table->string('plan');

            // One of `App\Models\Subscription::STATUSES`.
            $table->string('status')->default('trialing');

            // When the current period began and ends.
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();

            // When the person asked to stop. The period they paid for
            // runs to `ends_at` regardless.
            $table->timestamp('cancelled_at')->nullable();

            // The provider's own id for this subscription, so a webhook
            // can be matched to the row without guessing.
            $table->string('provider')->nullable();
            $table->string('provider_reference')->nullable();

            // The last moment the payment failed, if it did. Used to
            // work out when the grace period runs out.
            $table->timestamp('payment_failed_at')->nullable();

            // The price that was charged, in minor units. Kept on the
            // row so the receipt says what the person actually paid,
            // even if the plan's price changes later.
            $table->unsignedBigInteger('price')->nullable();
            $table->string('currency', 3)->nullable();

            $table->timestamps();

            // One subscription per person.
            $table->unique('user_id');

            // A webhook is matched on the provider's reference.
            $table->index(['provider', 'provider_reference']);
            $table->index(['plan', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
