<script setup>
import Modal from '@/Components/Modal.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

/**
 * Closing a trip off.
 *
 * The planner says the trip happened and ticks who actually travelled.
 * Those ticks are what each traveller's standing is counted from, so the
 * list starts with everybody ticked — the common case is that the group
 * all went — and the planner unticks anybody who did not.
 *
 * Membership and attendance are not the same thing. Somebody accepted in
 * October may not have got on the bus in December, and a figure that
 * could not tell those apart would be worth nothing to the next planner
 * reading it.
 */
const props = defineProps({
    tourSlug: { type: String, required: true },
    completion: { type: Object, required: true },
});

const showForm = ref(false);
const busy = ref(false);

/**
 * Who the planner says travelled. Everybody to begin with.
 */
const travelled = ref([]);

watch(
    () => props.completion.travellers,
    (people) => {
        travelled.value = (people ?? []).map((person) => person.id);
    },
    { immediate: true },
);

const allSelected = computed(
    () => travelled.value.length === (props.completion.travellers?.length ?? 0),
);

function toggle(id) {
    travelled.value = travelled.value.includes(id)
        ? travelled.value.filter((person) => person !== id)
        : [...travelled.value, id];
}

function selectAll() {
    travelled.value = allSelected.value
        ? []
        : props.completion.travellers.map((person) => person.id);
}

function complete() {
    if (busy.value) {
        return;
    }

    busy.value = true;

    router.post(
        route('tours.complete.store', props.tourSlug),
        { travellers: travelled.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                showForm.value = false;
            },
            onFinish: () => {
                busy.value = false;
            },
        },
    );
}

/**
 * The card has nothing to say to somebody who cannot close the trip off
 * while it is still running. An empty bordered box is worse than no box.
 */
const hasSomethingToSay = computed(
    () => props.completion.is_complete
        || props.completion.can_complete
        || props.completion.travellers.length > 0,
);

const reopening = ref(false);

function reopen() {
    if (busy.value) {
        return;
    }

    busy.value = true;

    router.delete(route('tours.complete.destroy', props.tourSlug), {
        preserveScroll: true,
        onSuccess: () => {
            reopening.value = false;
        },
        onFinish: () => {
            busy.value = false;
        },
    });
}
</script>

<template>
    <div
        v-if="hasSomethingToSay"
        class="rounded-card border border-line bg-surface-card p-5 shadow-card"
    >
        <!-- Already closed off. -->
        <template v-if="completion.is_complete">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-success-50">
                    <svg class="size-5 text-success-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </span>

                <div class="min-w-0 flex-1">
                    <h2 class="section-title">This trip is finished</h2>

                    <p class="hint mt-1">
                        Closed off on {{ completion.completed_at }} ·
                        {{ completion.travelled_count }}
                        {{ completion.travelled_count === 1 ? 'traveller' : 'travellers' }}
                        confirmed. It now counts towards their trip record.
                    </p>
                </div>
            </div>

            <button
                v-if="completion.travellers.length"
                type="button"
                class="btn-ghost mt-3 px-3"
                @click="reopening = true"
            >
                Reopen it
            </button>
        </template>

        <!-- Ready to be closed off. -->
        <template v-else-if="completion.can_complete">
            <h2 class="section-title">Is the trip done?</h2>

            <p class="hint mt-1">
                Close it off and confirm who actually travelled. It goes on
                their trip record, which is what other travellers read
                before agreeing to go anywhere with them.
            </p>

            <button
                type="button"
                class="btn-primary mt-4"
                @click="showForm = true"
            >
                Complete this trip
            </button>
        </template>

        <!-- Not away yet. -->
        <template v-else-if="! completion.has_started && completion.travellers.length">
            <h2 class="section-title">Not finished yet</h2>

            <p class="hint mt-1">
                A trip can only be closed off once it has set off. Come
                back to this when you are home.
            </p>
        </template>
    </div>

    <!-- Who actually went. -->
    <Modal
        :show="showForm"
        max-width="lg"
        @close="showForm = false"
    >
        <div class="p-6">
            <h2 class="text-lg font-semibold text-ink">
                Who travelled?
            </h2>

            <p class="mt-1 text-sm text-ink-muted">
                Everybody is ticked to start with. Untick anybody who did
                not make it — their record should only count the trips
                they actually went on.
            </p>

            <div class="mt-4 flex items-center justify-between">
                <p class="text-sm font-medium text-ink">
                    {{ travelled.length }} of {{ completion.travellers.length }}
                </p>

                <button
                    type="button"
                    class="text-sm font-medium text-brand-700 hover:underline"
                    @click="selectAll"
                >
                    {{ allSelected ? 'Untick everyone' : 'Tick everyone' }}
                </button>
            </div>

            <ul class="mt-2 max-h-72 divide-y divide-line overflow-y-auto">
                <li
                    v-for="person in completion.travellers"
                    :key="person.id"
                >
                    <label class="flex cursor-pointer items-center gap-3 py-3">
                        <input
                            type="checkbox"
                            class="size-4 shrink-0 rounded border-line text-brand-600"
                            :checked="travelled.includes(person.id)"
                            @change="toggle(person.id)"
                        >

                        <UserAvatar
                            :url="person.avatar_url"
                            :initials="person.initials"
                            :name="person.name"
                            size="sm"
                        />

                        <span class="min-w-0 flex-1 truncate text-sm font-medium text-ink">
                            {{ person.name }}
                        </span>

                        <span
                            v-if="person.is_planner"
                            class="pill bg-surface-sunken text-ink-muted ring-line"
                        >
                            Planner
                        </span>
                    </label>
                </li>
            </ul>

            <div class="mt-6 flex justify-end gap-3">
                <button
                    type="button"
                    class="btn-secondary"
                    @click="showForm = false"
                >
                    Cancel
                </button>

                <button
                    type="button"
                    class="btn-primary"
                    :disabled="busy"
                    @click="complete"
                >
                    {{ busy ? 'Closing it off…' : 'Complete the trip' }}
                </button>
            </div>
        </div>
    </Modal>

    <!-- Undoing it. -->
    <Modal
        :show="reopening"
        max-width="md"
        @close="reopening = false"
    >
        <div class="p-6">
            <h2 class="text-lg font-semibold text-ink">
                Reopen this trip?
            </h2>

            <p class="mt-2 text-sm text-ink-muted">
                The confirmations go with it, so this trip stops counting
                towards anybody's record until it is closed off again.
            </p>

            <div class="mt-6 flex justify-end gap-3">
                <button
                    type="button"
                    class="btn-secondary"
                    @click="reopening = false"
                >
                    Cancel
                </button>

                <button
                    type="button"
                    class="btn-danger"
                    :disabled="busy"
                    @click="reopen"
                >
                    {{ busy ? 'Reopening…' : 'Reopen it' }}
                </button>
            </div>
        </div>
    </Modal>
</template>
