<script setup>
import Card from '@/Components/Card.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

/**
 * Who is helping to plan this trip.
 *
 * A trip can be planned by one person or by a group of friends. The
 * people added here can edit the trip and share the applicant list, but
 * they do not own it and they cannot delete it.
 */
const props = defineProps({
    tour: { type: Object, required: true },
    // The planners, the owner first.
    planners: { type: Array, default: () => [] },
});

const term = ref('');
const results = ref([]);
const searching = ref(false);
const inviting = ref(null);
const removing = ref(null);

let searchTimer = null;

/**
 * Look for people who could be invited.
 *
 * The search runs a moment after the last keystroke, so a slow network
 * does not mean a request per letter.
 */
watch(term, (value) => {
    clearTimeout(searchTimer);

    const cleaned = value.trim();

    if (cleaned.length < 2) {
        results.value = [];
        return;
    }

    searching.value = true;

    searchTimer = setTimeout(async () => {
        try {
            const response = await fetch(
                `${route('tours.planners.search', props.tour.slug)}?q=${encodeURIComponent(cleaned)}`,
                { headers: { 'Accept': 'application/json' } },
            );

            results.value = response.ok ? await response.json() : [];
        } catch {
            results.value = [];
        } finally {
            searching.value = false;
        }
    }, 300);
});

// The people already planning, with the owner marked.
const team = computed(() => props.planners.map((person, index) => ({
    ...person,
    is_owner: index === 0,
})));

function invite(person) {
    if (inviting.value !== null) {
        return;
    }

    inviting.value = person.id;

    router.post(
        route('tours.planners.store', props.tour.slug),
        { email: person.email },
        {
            preserveScroll: true,
            onSuccess: () => {
                term.value = '';
                results.value = [];
            },
            onFinish: () => {
                inviting.value = null;
            },
        },
    );
}

function remove(person) {
    if (removing.value !== null) {
        return;
    }

    removing.value = person.id;

    // `router.delete` takes the options as its second argument, so
    // they are passed here rather than after a second `{}`.
    router.delete(
        route('tours.planners.destroy', [props.tour.slug, person.id]),
        {
            preserveScroll: true,
            onFinish: () => {
                removing.value = null;
            },
        },
    );
}
</script>

<template>
    <Card>
        <h2 class="section-title">Planning this trip</h2>

        <p class="mt-1 text-sm text-ink-muted">
            Anyone you add here can edit the trip and share the applicant
            list with you.
        </p>

        <ul class="mt-4 space-y-2">
            <li
                v-for="person in team"
                :key="person.id"
                class="flex items-center gap-3 rounded-lg border border-line bg-surface-sunken/50 p-3"
            >
                <UserAvatar
                    :url="person.avatar_url"
                    :initials="person.initials"
                    :name="person.name"
                    size="sm"
                />

                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-ink">
                        {{ person.name }}
                    </p>

                    <p class="text-xs text-ink-muted">
                        {{ person.is_owner ? 'Owner' : 'Co-planner' }}
                    </p>
                </div>

                <button
                    v-if="! person.is_owner"
                    type="button"
                    :disabled="removing !== null"
                    class="inline-flex min-h-[2rem] items-center rounded-lg border border-line bg-surface-card px-2.5 text-xs font-semibold text-ink transition-colors hover:bg-surface-sunken disabled:cursor-not-allowed disabled:opacity-50"
                    @click="remove(person)"
                >
                    {{ removing === person.id ? 'Removing…' : 'Remove' }}
                </button>
            </li>
        </ul>

        <!-- Invite somebody new. -->
        <div class="mt-4">
            <label
                for="planner-search"
                class="label"
            >
                Add a co-planner
            </label>

            <input
                id="planner-search"
                v-model="term"
                type="text"
                autocomplete="off"
                class="input mt-1.5"
                placeholder="Search by name or email"
            >

            <p
                v-if="searching"
                class="mt-2 text-xs text-ink-faint"
            >
                Looking…
            </p>

            <ul
                v-if="results.length"
                class="mt-2 divide-y divide-line rounded-lg border border-line"
            >
                <li
                    v-for="person in results"
                    :key="person.id"
                    class="flex items-center gap-3 p-3"
                >
                    <UserAvatar
                        :url="person.avatar_url"
                        :initials="person.initials"
                        :name="person.name"
                        size="sm"
                    />

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-ink">
                            {{ person.name }}
                        </p>

                        <p class="truncate text-xs text-ink-muted">
                            {{ person.email }}
                        </p>
                    </div>

                    <button
                        type="button"
                        :disabled="inviting !== null"
                        class="btn-secondary px-3 py-1.5"
                        @click="invite(person)"
                    >
                        {{ inviting === person.id ? 'Adding…' : 'Add' }}
                    </button>
                </li>
            </ul>

            <p
                v-else-if="term.trim().length >= 2 && ! searching"
                class="mt-2 text-xs text-ink-faint"
            >
                Nobody found for "{{ term.trim() }}".
            </p>

            <p class="hint">
                The other person has to have an account already.
            </p>
        </div>
    </Card>
</template>
