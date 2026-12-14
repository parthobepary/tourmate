<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_polls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_plan_id')->constrained()->cascadeOnDelete();

            // Who asked the question. A planner — the owner or one of the
            // co-planners — because only they may put a decision to the
            // group.
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();

            $table->string('question');

            // What the question is about: 'destination', 'dates',
            // 'transport', 'accommodation' or 'activities'. The group
            // decides the same things again and again, so the answers
            // can be read back by kind.
            $table->string('category')->default('general');

            // 'single' or 'multiple'. A single-choice poll is one answer
            // per person; a multiple-choice poll lets a person pick
            // several, which is what "which dates work for you" needs.
            $table->string('type')->default('single');

            // Whether the voters are named on the results. An anonymous
            // poll shows the tally but not who chose what.
            $table->boolean('is_anonymous')->default(false);

            // The date the votes close. After it, no vote is accepted.
            $table->dateTime('closes_at')->nullable();

            // The day the poll was closed by hand. A poll can also be
            // closed by the creator, which is why this is separate from
            // `closes_at`.
            $table->dateTime('closed_at')->nullable();

            // The decision the group reached, when it reached one. The
            // creator picks the winning option when they close the poll.
            $table->foreignId('decided_option_id')->nullable();

            $table->timestamps();

            // The polls on a trip are always listed newest first.
            $table->index(['tour_plan_id', 'created_at']);
        });

        Schema::create('tour_poll_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_poll_id')->constrained()->cascadeOnDelete();

            $table->string('label');

            // A short note on the option — the price of the bus, the
            // dates of the house.
            $table->text('note')->nullable();

            // The order the options are shown in.
            $table->unsignedInteger('position')->default(0);

            $table->timestamps();

            $table->index(['tour_poll_id', 'position']);
        });

        Schema::create('tour_poll_votes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tour_poll_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tour_poll_option_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->timestamps();

            // A person cannot vote for the same option twice. The
            // database enforces it, so a double submit cannot create two
            // rows.
            $table->unique(['tour_poll_option_id', 'user_id']);

            // The tally of a poll is always counted across its options.
            $table->index(['tour_poll_id', 'tour_poll_option_id']);
            $table->index(['tour_poll_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_poll_votes');
        Schema::dropIfExists('tour_poll_options');
        Schema::dropIfExists('tour_polls');
    }
};
