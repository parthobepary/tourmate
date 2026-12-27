<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    guides: {
        type: Array,
        default: () => [],
    },
    languages: {
        type: Object,
        default: () => ({}),
    },
    applicant: {
        type: Object,
        default: () => ({}),
    },
});

// Somebody with no listing sees the application straight away; a
// guide who already has one opens it from the header button.
const applying = ref(props.guides.length === 0);

const form = useForm({
    name: props.applicant.name ?? '',
    bio: '',
    destinations: [],
    languages: [],
    years_experience: 0,
    phone: props.applicant.phone ?? '',
});

const destinationsText = computed({
    get: () => form.destinations.join(', '),
    set: (value) => {
        form.destinations = value
            .split(',')
            .map((entry) => entry.trim())
            .filter((entry) => entry !== '');
    },
});

function toggleLanguage(key) {
    const index = form.languages.indexOf(key);

    if (index === -1) {
        form.languages.push(key);
    } else {
        form.languages.splice(index, 1);
    }
}

function submit() {
    form.post(route('guides.owner.store'), { preserveScroll: true });
}
</script>

<template>
    <Head title="My guides" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="My guides"
                description="The listings you manage, and the requests travellers have sent you."
                width="max-w-4xl"
            >
                <button
                    v-if="guides.length > 0 && !applying"
                    type="button"
                    class="btn-primary"
                    @click="applying = true"
                >
                    Add another listing
                </button>
            </PageHeader>
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-4xl space-y-6 page-gutter">
                <form
                    v-if="applying"
                    class="rounded-card border border-line bg-surface-card p-5 shadow-card"
                    @submit.prevent="submit"
                >
                    <h2 class="section-title">Become a guide</h2>

                    <p class="mt-1 text-sm text-ink-muted">
                        Tell travellers who you are and where you can show them around.
                        A moderator checks every application before it appears on the Guides page.
                    </p>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="apply-name" class="label">Name on your listing</label>

                            <input
                                id="apply-name"
                                v-model="form.name"
                                type="text"
                                maxlength="200"
                                required
                                class="input mt-1.5"
                            >

                            <p v-if="form.errors.name" class="hint text-danger-600">
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="apply-bio" class="label">About you</label>

                            <textarea
                                id="apply-bio"
                                v-model="form.bio"
                                rows="4"
                                minlength="30"
                                maxlength="3000"
                                required
                                placeholder="What you show people, how long you have been doing it, what you like about this area."
                                class="input mt-1.5"
                            />

                            <p v-if="form.errors.bio" class="hint text-danger-600">
                                {{ form.errors.bio }}
                            </p>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="apply-destinations" class="label">Where you guide</label>

                            <input
                                id="apply-destinations"
                                v-model="destinationsText"
                                type="text"
                                required
                                placeholder="Sylhet, Srimangal, Sajek"
                                class="input mt-1.5"
                            >

                            <p class="hint">Separate places with commas.</p>

                            <p v-if="form.errors.destinations" class="hint text-danger-600">
                                {{ form.errors.destinations }}
                            </p>
                        </div>

                        <div>
                            <label for="apply-phone" class="label">Phone</label>

                            <input
                                id="apply-phone"
                                v-model="form.phone"
                                type="tel"
                                maxlength="50"
                                required
                                class="input mt-1.5"
                            >

                            <p class="hint">Only shared with a traveller after you accept their request.</p>

                            <p v-if="form.errors.phone" class="hint text-danger-600">
                                {{ form.errors.phone }}
                            </p>
                        </div>

                        <div>
                            <label for="apply-years" class="label">Years of experience</label>

                            <input
                                id="apply-years"
                                v-model.number="form.years_experience"
                                type="number"
                                min="0"
                                max="80"
                                class="input mt-1.5"
                            >
                        </div>

                        <fieldset v-if="Object.keys(languages).length" class="sm:col-span-2">
                            <legend class="label">Languages you speak</legend>

                            <div class="mt-2 flex flex-wrap gap-2">
                                <button
                                    v-for="(label, key) in languages"
                                    :key="key"
                                    type="button"
                                    class="inline-flex min-h-[2.25rem] items-center rounded-full border px-3 text-sm font-medium transition-colors"
                                    :class="form.languages.includes(key)
                                        ? 'border-brand-600 bg-brand-50 text-brand-700'
                                        : 'border-line text-ink-muted hover:text-ink'"
                                    :aria-pressed="form.languages.includes(key)"
                                    @click="toggleLanguage(key)"
                                >
                                    {{ label }}
                                </button>
                            </div>
                        </fieldset>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-2">
                        <button type="submit" class="btn-primary" :disabled="form.processing">
                            {{ form.processing ? 'Sending…' : 'Send application' }}
                        </button>

                        <button
                            v-if="guides.length > 0"
                            type="button"
                            class="btn-ghost"
                            @click="applying = false"
                        >
                            Cancel
                        </button>
                    </div>
                </form>

                <div v-if="guides.length === 0 && !applying">
                    <EmptyState
                        title="You are not listed yet"
                        description="Apply to become a guide and a moderator will check your listing."
                    />
                </div>

                <ul v-if="guides.length > 0" class="space-y-4">
                    <li
                        v-for="guide in guides"
                        :key="guide.id"
                        class="rounded-card border border-line bg-surface-card p-5 shadow-card"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <Link
                                    :href="route('guides.owner.show', guide.slug)"
                                    class="text-base font-semibold text-ink hover:text-brand-700"
                                >
                                    {{ guide.name }}
                                </Link>

                                <p class="mt-1 text-sm text-ink-muted">
                                    <template v-if="guide.is_approved">
                                        Listed · approved
                                        <template v-if="guide.approved_at">
                                            on {{ guide.approved_at }}
                                        </template>
                                    </template>

                                    <template v-else>
                                        Waiting for a moderator to approve the listing
                                    </template>
                                </p>

                                <p class="mt-1 text-xs text-ink-faint">
                                    <template v-if="guide.rate_verified">
                                        Rate checked
                                        <template v-if="guide.rate_verified_at">
                                            on {{ guide.rate_verified_at }}
                                        </template>
                                    </template>

                                    <template v-else>
                                        Rate not checked — it is not shown to travellers
                                    </template>
                                </p>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <Link
                                    :href="route('guides.owner.show', guide.slug)"
                                    class="btn-secondary"
                                >
                                    Manage
                                </Link>

                                <Link
                                    v-if="guide.is_approved"
                                    :href="route('guides.show', guide.slug)"
                                    class="btn-ghost"
                                >
                                    View
                                </Link>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
