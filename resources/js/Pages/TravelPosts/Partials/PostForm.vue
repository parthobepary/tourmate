<script setup>
import PhotoUploader from '@/Components/PhotoUploader.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * The form for writing or changing a travel post.
 *
 * It is one card, like a social post — the text, the photos, the
 * trip it is about, and who may read it.
 */
const props = defineProps({
    // The post being changed, or null when it is a new one.
    post: {
        type: Object,
        default: null,
    },
    // Where the form posts to.
    submitUrl: {
        type: String,
        required: true,
    },
    // The method the form uses.
    method: {
        type: String,
        default: 'post',
    },
    // The trips the post may be linked to.
    trips: {
        type: Array,
        default: () => [],
    },
});

const visibilityLabels = {
    public: {
        label: 'Public',
        hint: ' anybody can read it',
    },
    followers: {
        label: 'Followers only',
        hint: ' only the people who follow you can read it',
    },
    members: {
        label: 'Trip members only',
        hint: ' only the people on the linked trip can read it',
    },
    private: {
        label: 'Only me',
        hint: ' nobody else can read it',
    },
};

const form = useForm({
    body: props.post?.body ?? '',
    destination: props.post?.destination ?? '',
    traveled_on: props.post?.traveled_on ?? '',
    visibility: props.post?.visibility ?? 'public',
    tour_plan_id: props.post?.trip?.id ?? '',
    photos: [],
    // The saved photos that were taken off.
    remove_photos: [],
});

const isEditing = computed(() => props.post !== null);

const selectedTrip = computed(() => {
    if (! form.tour_plan_id) {
        return null;
    }

    return props.trips.find((trip) => trip.id === Number(form.tour_plan_id)) ?? null;
});

const visibilityHint = computed(
    () => visibilityLabels[form.visibility]?.hint ?? '',
);

function submit() {
    // The photos are files, so the request has to be a multipart one.
    // PHP only reads files from a POST, so an edit posts and names the
    // real verb in `_method`.
    form.transform((data) => ({
        ...data,
        tour_plan_id: data.tour_plan_id === '' ? null : data.tour_plan_id,
        traveled_on: data.traveled_on === '' ? null : data.traveled_on,
        ...(isEditing.value ? { _method: 'patch' } : {}),
    }));

    form.post(props.submitUrl, {
        preserveScroll: true,
        forceFormData: true,
    });
}
</script>

<template>
    <form
        class="space-y-5"
        @submit.prevent="submit"
    >
        <!-- The text. -->
        <div>
            <label
                for="body"
                class="block text-sm font-medium text-ink"
            >
                What happened?
            </label>

            <textarea
                id="body"
                v-model="form.body"
                rows="6"
                maxlength="5000"
                class="mt-1.5 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink shadow-sm placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                placeholder="Tell the story of your trip…"
            />

            <p
                v-if="form.errors.body"
                class="mt-1 text-sm text-danger-600"
            >
                {{ form.errors.body }}
            </p>
        </div>

        <!-- The photos. -->
        <div>
            <span class="block text-sm font-medium text-ink">Photos</span>

            <div class="mt-1.5">
                <PhotoUploader
                    :form="form"
                    field="photos"
                    :limit="9"
                    :existing="post?.photos ?? []"
                />
            </div>

            <p
                v-if="form.errors.photos"
                class="mt-1 text-sm text-danger-600"
            >
                {{ form.errors.photos }}
            </p>

            <p
                v-if="form.errors['photos.0']"
                class="mt-1 text-sm text-danger-600"
            >
                {{ form.errors['photos.0'] }}
            </p>
        </div>

        <!-- The trip, the place and the date. -->
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label
                    for="tour_plan_id"
                    class="block text-sm font-medium text-ink"
                >
                    Linked trip
                </label>

                <select
                    id="tour_plan_id"
                    v-model="form.tour_plan_id"
                    class="mt-1.5 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink shadow-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                >
                    <option value="">
                        No linked trip
                    </option>

                    <option
                        v-for="trip in trips"
                        :key="trip.id"
                        :value="trip.id"
                    >
                        {{ trip.title }}
                    </option>
                </select>

                <p
                    v-if="form.errors.tour_plan_id"
                    class="mt-1 text-sm text-danger-600"
                >
                    {{ form.errors.tour_plan_id }}
                </p>

                <p
                    v-if="selectedTrip"
                    class="mt-1 text-xs text-ink-muted"
                >
                    {{ selectedTrip.destination }}
                </p>
            </div>

            <div>
                <label
                    for="destination"
                    class="block text-sm font-medium text-ink"
                >
                    Destination
                </label>

                <input
                    id="destination"
                    v-model="form.destination"
                    type="text"
                    maxlength="200"
                    class="mt-1.5 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink shadow-sm placeholder:text-ink-faint focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                    placeholder="Sajek, Bandarban"
                >

                <p
                    v-if="form.errors.destination"
                    class="mt-1 text-sm text-danger-600"
                >
                    {{ form.errors.destination }}
                </p>
            </div>

            <div>
                <label
                    for="traveled_on"
                    class="block text-sm font-medium text-ink"
                >
                    Date of travel
                </label>

                <input
                    id="traveled_on"
                    v-model="form.traveled_on"
                    type="date"
                    class="mt-1.5 block w-full rounded-lg border border-line bg-surface-card px-3 py-2 text-sm text-ink shadow-sm focus:border-brand-500 focus:outline-none focus:ring-1 focus:ring-brand-500"
                >

                <p
                    v-if="form.errors.traveled_on"
                    class="mt-1 text-sm text-danger-600"
                >
                    {{ form.errors.traveled_on }}
                </p>
            </div>
        </div>

        <!-- Who may read it. -->
        <fieldset>
            <legend class="block text-sm font-medium text-ink">
                Who can see this?
            </legend>

            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                <label
                    v-for="(details, value) in visibilityLabels"
                    :key="value"
                    class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-line px-3 py-2.5 transition-colors"
                    :class="form.visibility === value ? 'border-brand-500 bg-brand-50' : 'hover:bg-surface-sunken'"
                >
                    <input
                        v-model="form.visibility"
                        type="radio"
                        name="visibility"
                        :value="value"
                        class="mt-0.5 size-4 border-line-strong text-brand-600 focus:ring-brand-500"
                    >

                    <span class="min-w-0">
                        <span class="block text-sm font-medium text-ink">
                            {{ details.label }}
                        </span>

                        <span class="block text-xs text-ink-muted">
                            {{ details.hint }}
                        </span>
                    </span>
                </label>
            </div>

            <p
                v-if="form.errors.visibility"
                class="mt-1 text-sm text-danger-600"
            >
                {{ form.errors.visibility }}
            </p>
        </fieldset>

        <!-- The action bar. -->
        <div class="flex items-center justify-end gap-3 border-t border-line pt-4">
            <Link
                :href="isEditing ? route('posts.show', post.id) : route('posts.index')"
                class="btn-secondary"
            >
                Cancel
            </Link>

            <button
                type="submit"
                class="btn-primary"
                :disabled="form.processing"
            >
                <span v-if="form.processing">Working…</span>

                <span v-else>{{ isEditing ? 'Save changes' : 'Post' }}</span>
            </button>
        </div>
    </form>
</template>
