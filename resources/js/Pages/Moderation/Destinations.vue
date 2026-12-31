<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ModerationNav from '@/Components/ModerationNav.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import RichText from '@/Components/RichText.vue';
import { useLocale } from '@/Composables/useLocale';
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

defineProps({
    destinations: { type: Object, required: true },
    suggestions: { type: Array, default: () => [] },
    status: { type: String, default: 'pending' },
});

const { date } = useLocale();

const busy = ref(false);
// What to tell the author, by destination.
const notes = reactive({});

const piles = [['pending', 'Waiting'], ['approved', 'Approved'], ['rejected', 'Turned down']];

function send(url, data) {
    busy.value = true;

    router.patch(url, data, {
        preserveScroll: true,
        onFinish: () => { busy.value = false; },
    });
}

function decide(destination, status) {
    send(route('moderation.destinations.update', destination.id), { status, review_note: notes[destination.id] || null });
}

function feature(destination) {
    send(route('moderation.destinations.update', destination.id), { is_featured: ! destination.is_featured });
}

function decideSuggestion(suggestion, status) {
    send(route('moderation.suggestions.update', suggestion.id), { status });
}
</script>

<template>
    <Head title="Destinations" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader title="Destinations" description="Read each page before it goes up. Featured ones are shown on the home page." width="max-w-5xl" />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-5xl space-y-5 page-gutter">
                <ModerationNav />

                <section v-if="suggestions.length" class="space-y-3">
                    <h2 class="section-title">Additions waiting ({{ suggestions.length }})</h2>

                    <article v-for="suggestion in suggestions" :key="suggestion.id" class="card p-4">
                        <p class="text-sm text-ink-muted">
                            For
                            <Link v-if="suggestion.destination" :href="route('destinations.show', suggestion.destination.slug)" class="link-brand">
                                {{ suggestion.destination.name }}
                            </Link>
                            from {{ suggestion.contributor_name }} ({{ suggestion.contributor_email }}), {{ date(suggestion.created_at) }}
                        </p>

                        <p class="mt-2 whitespace-pre-line break-words text-[15px] text-ink">{{ suggestion.body }}</p>

                        <div v-if="suggestion.photo_urls.length" class="mt-3 flex flex-wrap gap-2">
                            <a v-for="url in suggestion.photo_urls" :key="url" :href="url" target="_blank" rel="noopener">
                                <img :src="url" alt="" class="h-20 w-28 rounded-lg object-cover" loading="lazy">
                            </a>
                        </div>

                        <div class="mt-4 flex gap-2">
                            <button type="button" class="btn-primary" :disabled="busy" @click="decideSuggestion(suggestion, 'approved')">Add to the page</button>
                            <button type="button" class="btn-secondary" :disabled="busy" @click="decideSuggestion(suggestion, 'rejected')">Turn down</button>
                        </div>
                    </article>
                </section>

                <div class="flex flex-wrap gap-2">
                    <Link
                        v-for="[key, label] in piles"
                        :key="key"
                        :href="route('moderation.destinations.index', { status: key })"
                        class="btn"
                        :class="status === key ? 'bg-brand-600 text-white' : 'bg-surface-card text-ink shadow-card'"
                    >
                        {{ label }}
                    </Link>
                </div>

                <article v-for="destination in destinations.data" :key="destination.id" class="card p-4 sm:p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <Link :href="route('destinations.show', destination.slug)" class="text-base font-semibold text-ink hover:text-brand-700">
                                {{ destination.name }}
                            </Link>
                            <p class="mt-0.5 text-sm text-ink-muted">
                                {{ destination.category_label }}, {{ destination.district }}. By {{ destination.contributor_name }}<template v-if="destination.contributor_email"> ({{ destination.contributor_email }})</template>, {{ date(destination.created_at) }}
                            </p>
                        </div>

                        <Link :href="route('destinations.edit', destination.slug)" class="btn-secondary">Edit</Link>
                    </div>

                    <div v-if="destination.photos.length" class="mt-3 flex flex-wrap gap-2">
                        <a v-for="photo in destination.photos" :key="photo.id" :href="photo.url" target="_blank" rel="noopener">
                            <img :src="photo.url" alt="" class="h-20 w-28 rounded-lg object-cover" loading="lazy">
                        </a>
                    </div>

                    <details class="mt-3">
                        <summary class="cursor-pointer py-1 text-sm font-medium text-brand-700">Read it</summary>
                        <RichText class="mt-3 !text-sm" :text="destination.body" />
                        <p v-if="destination.map_url" class="mt-3 break-all text-sm text-ink-muted">Map: {{ destination.map_url }}</p>
                        <p v-if="destination.video_url" class="break-all text-sm text-ink-muted">Video: {{ destination.video_url }}</p>
                    </details>

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <input
                            v-if="destination.status !== 'rejected'"
                            v-model="notes[destination.id]"
                            type="text"
                            maxlength="250"
                            class="input min-w-0 flex-1 basis-56"
                            placeholder="Why, if you turn it down"
                            aria-label="Why, if you turn it down"
                        >
                        <button v-if="destination.status !== 'approved'" type="button" class="btn-primary" :disabled="busy" @click="decide(destination, 'approved')">Approve</button>
                        <button v-if="destination.status === 'approved'" type="button" class="btn-secondary" :disabled="busy" @click="feature(destination)">
                            {{ destination.is_featured ? 'Stop featuring' : 'Feature on home' }}
                        </button>
                        <button v-if="destination.status !== 'rejected'" type="button" class="btn-secondary" :disabled="busy" @click="decide(destination, 'rejected')">
                            {{ destination.status === 'approved' ? 'Take down' : 'Turn down' }}
                        </button>
                    </div>
                </article>

                <p v-if="! destinations.data.length" class="card p-8 text-center text-sm text-ink-muted">Nothing here.</p>

                <PaginationLinks :paginator="destinations" noun="places" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
