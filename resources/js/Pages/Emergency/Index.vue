<script setup>
import EmergencyNumbersPanel from '@/Components/EmergencyNumbersPanel.vue';
import PublicNav from '@/Components/PublicNav.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    // The numbers for the chosen place.
    resources: {
        type: Object,
        required: true,
    },
    // The place the reader typed, if any.
    destination: {
        type: String,
        default: null,
    },
});

// The list of places the numbers are configured for, so the reader can
// pick one rather than guessing what to type.
const places = computed(() => props.resources.places ?? []);

const query = ref(props.destination ?? '');

watch(
    () => props.destination,
    (next) => {
        query.value = next ?? '';
    },
);

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));

function search() {
    router.get(
        route('emergency.index'),
        { destination: query.value || null },
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Emergency numbers" />

    <div class="min-h-screen bg-surface-page">
        <PublicNav>
            <template #links>
                <Link
                    :href="route('tours.index')"
                    class="inline-flex min-h-[2.5rem] items-center px-2 text-ink-muted hover:text-ink"
                >
                    <span class="sm:hidden">Trips</span>
                    <span class="hidden sm:inline">Browse trips</span>
                </Link>
            </template>
        </PublicNav>

        <main class="py-8">
            <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">
                        Emergency numbers
                    </h1>

                    <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                        The numbers to call in an emergency, checked by hand
                        and dated. There is no account needed — the last
                        thing a traveller should have to do in a strange
                        place is sign in.
                    </p>
                </div>

                <!-- The place. -->
                <div class="rounded-card border border-line bg-surface-card p-4 shadow-card sm:p-6">
                    <form @submit.prevent="search" class="flex flex-wrap items-end gap-3">
                        <div class="min-w-[12rem] flex-1">
                            <label
                                for="destination"
                                class="block text-sm font-medium text-ink"
                            >
                                Where are you going?
                            </label>

                            <input
                                id="destination"
                                v-model="query"
                                type="text"
                                list="emergency-places"
                                placeholder="Dhaka, Cox's Bazar, Pokhara…"
                                class="input mt-1.5"
                            >

                            <datalist id="emergency-places">
                                <option
                                    v-for="place in places"
                                    :key="place"
                                    :value="place"
                                />
                            </datalist>
                        </div>

                        <button
                            type="submit"
                            class="btn-primary"
                        >
                            Show the numbers
                        </button>
                    </form>
                </div>

                <!-- The numbers. -->
                <div class="rounded-card border border-line bg-surface-card p-4 shadow-card sm:p-6">
                    <EmergencyNumbersPanel :resources="resources" />
                </div>

                <!-- What this app does and does not do. The rule from the
                     specification is that SOS must never imply it
                     dispatches anybody — so it is stated plainly here,
                     where somebody in trouble will read it. -->
                <div class="rounded-card border border-line bg-surface-card p-4 shadow-card sm:p-6">
                    <h2 class="section-title">
                        What the help button does
                    </h2>

                    <div class="mt-4 space-y-3 text-sm leading-relaxed text-ink-muted">
                        <p>
                            Inside a trip, the help button tells the people
                            you name on that trip that you have asked for
                            help, and it sends them your emergency contacts
                            so they can call somebody rather than only read
                            a notification.
                        </p>

                        <p class="rounded-lg border border-danger-100 bg-danger-50 px-4 py-3 text-danger-700">
                            <span class="font-semibold">It does not call
                            anybody.</span>
                            No emergency service is contacted, no message
                            is sent to a phone number, and no rescue is
                            dispatched. If you are in danger, dial the number
                            above yourself.
                        </p>

                        <p>
                            Location sharing is separate and opt-in. You
                            choose who sees it and for how long, you can
                            stop it at any moment, and it expires on its own
                            — nothing is tracked in the background.
                        </p>
                    </div>

                    <div class="mt-5 flex flex-wrap gap-3">
                        <Link
                            :href="route('tours.index')"
                            class="btn-secondary"
                        >
                            Browse trips
                        </Link>

                        <Link
                            v-if="! isLoggedIn"
                            :href="route('login')"
                            class="btn-primary"
                        >
                            Sign in
                        </Link>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
