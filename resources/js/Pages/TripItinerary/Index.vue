<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import BudgetPanel from '@/Pages/TripItinerary/Partials/BudgetPanel.vue';
import ItineraryDayPanel from '@/Pages/TripItinerary/Partials/ItineraryDayPanel.vue';
import PlanComments from '@/Pages/TripItinerary/Partials/PlanComments.vue';
import StopForm from '@/Pages/TripItinerary/Partials/StopForm.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

/**
 * A trip's plan.
 *
 * The day-by-day itinerary with the stops inside each day, the budget
 * the group expects next to the money it has actually spent, and the
 * remarks on the whole thing.
 */
const props = defineProps({
    tour: { type: Object, required: true },
    itinerary: { type: Array, default: () => [] },
    budget: { type: Object, required: true },
    comments: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    // How many of the currency's small unit make one whole one. The
    // amounts are stored in the small unit, but the form shows whole
    // amounts.
    scale: { type: Number, default: 100 },
    can_edit: { type: Boolean, default: false },
});

const showStopForm = ref(false);
const editingStop = ref(null);
const editingDay = ref(null);

/**
 * The draft the assistant proposed.
 *
 * It is a proposal, not a plan. Nothing here has been saved, and the
 * user has to confirm it before it reaches the trip.
 */
const draft = ref(null);
const draftError = ref(null);
const asking = ref(false);
const applying = ref(false);
const preferences = ref('');

const categoryLabels = {
    transport: 'Transport',
    accommodation: 'Stay',
    food: 'Food',
    tickets: 'Tickets',
    shopping: 'Shopping',
    other: 'Other',
};

const hasPlan = computed(() => props.itinerary.length > 0);

/**
 * The stops of a day, in the order they are shown.
 */
function stopsOf(day) {
    return day.stops ?? [];
}

function openCreateStop(day) {
    editingStop.value = null;
    editingDay.value = day;
    showStopForm.value = true;
}

function openEditStop(day, stop) {
    editingStop.value = stop;
    editingDay.value = day;
    showStopForm.value = true;
}

function closeStopForm() {
    showStopForm.value = false;
    editingStop.value = null;
    editingDay.value = null;
}

/**
 * Move a stop up or down within its day.
 */
function moveStop(day, stop, direction) {
    router.patch(
        route('tours.itinerary.stops.move', [props.tour.slug, stop.id]),
        { direction },
        { preserveScroll: true, preserveState: true },
    );
}

function removeStop(stop) {
    router.delete(
        route('tours.itinerary.stops.destroy', [props.tour.slug, stop.id]),
        { preserveScroll: true, preserveState: true },
    );
}

/**
 * Ask the assistant for a draft.
 */
async function askForDraft() {
    if (asking.value) {
        return;
    }

    asking.value = true;
    draftError.value = null;

    try {
        const response = await fetch(
            route('tours.itinerary.suggest', props.tour.slug),
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    preferences: preferences.value,
                }),
            },
        );

        const body = await response.json();

        if (! response.ok) {
            draftError.value = body.error ?? 'The assistant could not be reached.';

            return;
        }

        if (body.error) {
            draftError.value = body.error;

            return;
        }

        draft.value = body;
    } catch (error) {
        draftError.value = 'The assistant could not be reached. Your plan is unchanged.';
    } finally {
        asking.value = false;
    }
}

function dismissDraft() {
    draft.value = null;
    draftError.value = null;
}

/**
 * Put the draft into the trip's composer, where it can be edited.
 *
 * The draft is never saved from here. It is handed to the server, which
 * holds it for one request and lays it into the edit form as the
 * starting point. The user reads it, changes what they want and presses
 * save themselves.
 */
async function useDraft() {
    if (! draft.value) {
        return;
    }

    applying.value = true;

    try {
        const response = await fetch(
            route('tours.itinerary.draft', props.tour.slug),
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    days: draft.value.days ?? [],
                    budget: draft.value.budget ?? [],
                }),
            },
        );

        if (! response.ok) {
            draftError.value = 'The draft could not be opened in the editor.';

            return;
        }

        router.visit(route('tours.edit', props.tour.slug));
    } catch (error) {
        draftError.value = 'The draft could not be opened in the editor.';
    } finally {
        applying.value = false;
    }
}
</script>

<template>
    <Head :title="`Itinerary — ${tour.title}`" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                :title="`${tour.title} itinerary`"
                description="The day-by-day plan, the stops in each day, and what the group expects to spend."
                width="max-w-6xl"
            >
                <Link
                    :href="route('tours.show', tour.slug)"
                    class="btn-secondary"
                >
                    Back to trip
                </Link>

                <Link
                    v-if="can_edit"
                    :href="route('tours.edit', tour.slug)"
                    class="btn-secondary"
                >
                    Edit plan
                </Link>
            </PageHeader>
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-6xl space-y-6 page-gutter">
                <!-- The assistant's draft. It is a proposal — nothing has
                     been saved until the user confirms it. -->
                <Card v-if="can_edit">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h2 class="section-title">Draft it with the assistant</h2>

                            <p class="mt-1 text-sm text-ink-muted">
                                Describe what the group wants, and the assistant will
                                propose a plan. You read it, change what you like and
                                save it yourself — it never saves anything on its own.
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                        <div class="min-w-0 flex-1">
                            <label for="draft-preferences" class="sr-only">
                                What the group wants
                            </label>

                            <input
                                id="draft-preferences"
                                v-model="preferences"
                                type="text"
                                maxlength="1000"
                                placeholder="Quiet places, nothing too strenuous, we want two good food stops"
                                class="input"
                            >
                        </div>

                        <button
                            type="button"
                            class="btn-primary shrink-0"
                            :disabled="asking"
                            @click="askForDraft"
                        >
                            {{ asking ? 'Thinking…' : 'Draft a plan' }}
                        </button>
                    </div>

                    <p
                        v-if="draftError"
                        class="mt-3 rounded-lg bg-danger-50 px-3 py-2 text-sm text-danger-700"
                        role="alert"
                    >
                        {{ draftError }}
                    </p>

                    <div
                        v-if="draft"
                        class="mt-4 rounded-lg border border-line bg-surface-sunken p-4"
                    >
                        <p class="pill bg-brand-50 text-brand-700 ring-brand-100">
                            Draft — nothing saved yet
                        </p>

                        <p
                            v-if="draft.notes"
                            class="mt-3 text-sm leading-relaxed text-ink-muted"
                        >
                            {{ draft.notes }}
                        </p>

                        <div
                            v-if="draft.days?.length"
                            class="mt-4 space-y-3"
                        >
                            <div
                                v-for="day in draft.days"
                                :key="day.day_number"
                                class="rounded-lg border border-line bg-surface-card p-3"
                            >
                                <p class="text-sm font-semibold text-ink">
                                    Day {{ day.day_number }} — {{ day.title }}
                                </p>

                                <p
                                    v-if="day.description"
                                    class="mt-1 text-xs text-ink-muted"
                                >
                                    {{ day.description }}
                                </p>

                                <ul
                                    v-if="day.stops?.length"
                                    class="mt-2 space-y-1"
                                >
                                    <li
                                        v-for="stop in day.stops"
                                        :key="`${day.day_number}-${stop.title}`"
                                        class="flex flex-wrap items-baseline gap-x-2 text-xs text-ink-muted"
                                    >
                                        <span class="font-medium text-ink">{{ stop.title }}</span>

                                        <span v-if="stop.starts_at">{{ stop.starts_at }}</span>

                                        <span v-if="stop.place">· {{ stop.place }}</span>

                                        <span v-if="stop.estimated_cost !== null">
                                            · {{ stop.estimated_cost_display ?? stop.estimated_cost }}
                                        </span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- The budget the draft suggests, heading by
                             heading. -->
                        <div
                            v-if="draft.budget?.length"
                            class="mt-4"
                        >
                            <p class="text-xs font-medium uppercase tracking-wide text-ink-faint">
                                Suggested budget
                            </p>

                            <ul class="mt-2 space-y-1">
                                <li
                                    v-for="line in draft.budget"
                                    :key="line.category"
                                    class="flex flex-wrap items-baseline justify-between gap-x-2 text-xs text-ink-muted"
                                >
                                    <span class="font-medium text-ink">
                                        {{ categoryLabels[line.category] ?? line.category }}
                                    </span>

                                    <span>{{ line.estimated_amount_display ?? line.estimated_amount }}</span>

                                    <span
                                        v-if="line.is_per_person"
                                        class="w-full text-ink-faint"
                                    >
                                        Each person.
                                    </span>
                                </li>
                            </ul>
                        </div>

                        <p class="mt-3 text-xs text-ink-faint">
                            Every place and price here is the assistant's own estimate.
                            Nothing has been checked against a real listing, so confirm
                            the details before you rely on them.
                        </p>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <button
                                type="button"
                                class="btn-primary"
                                @click="useDraft"
                            >
                                Open it in the editor
                            </button>

                            <button
                                type="button"
                                class="btn-secondary"
                                @click="dismissDraft"
                            >
                                Discard
                            </button>
                        </div>
                    </div>
                </Card>

                <!-- The plan and the budget. -->
                <div class="grid gap-6 lg:grid-cols-3">
                    <div class="space-y-6 lg:col-span-2">
                        <EmptyState
                            v-if="! hasPlan"
                            title="No plan yet"
                            message="The days of the trip go here — one card per day, with the stops inside it."
                        />

                        <ItineraryDayPanel
                            v-for="day in itinerary"
                            :key="day.id"
                            :day="day"
                            :can-edit="can_edit"
                            :categories="categories"
                            :category-labels="categoryLabels"
                            @add-stop="openCreateStop(day)"
                            @edit-stop="(stop) => openEditStop(day, stop)"
                            @move-stop="(stop, direction) => moveStop(day, stop, direction)"
                            @remove-stop="removeStop"
                        />
                    </div>

                    <div class="lg:col-span-1">
                        <BudgetPanel
                            :budget="budget"
                            :budget-slug="tour.slug"
                            :categories="categories"
                            :category-labels="categoryLabels"
                            :can-edit="can_edit"
                        />
                    </div>
                </div>

                <!-- The remarks on the plan. -->
                <PlanComments
                    :comments="comments"
                    :tour-slug="tour.slug"
                    :can-edit="can_edit"
                    :itinerary="itinerary"
                />
            </div>
        </div>

        <StopForm
            :show="showStopForm"
            :stop="editingStop"
            :day="editingDay"
            :tour-slug="tour.slug"
            :currency="tour.currency"
            :scale="scale"
            :categories="categories"
            :category-labels="categoryLabels"
            @close="closeStopForm"
        />
    </AuthenticatedLayout>
</template>
