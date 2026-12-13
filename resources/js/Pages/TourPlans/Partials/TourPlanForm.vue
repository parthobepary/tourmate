<script setup>
import ChecklistBuilder from '@/Components/ChecklistBuilder.vue';
import FormSection from '@/Components/FormSection.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import ItineraryBuilder from '@/Components/ItineraryBuilder.vue';
import PhotoUploader from '@/Components/PhotoUploader.vue';
import PlacesBuilder from '@/Components/PlacesBuilder.vue';
import SectionChips from '@/Components/SectionChips.vue';
import TasksBuilder from '@/Components/TasksBuilder.vue';
import TextInput from '@/Components/TextInput.vue';
import { useImagePreview } from '@/Composables/useImagePreview';
import { useRepeaterErrors } from '@/Composables/useRepeaterErrors';
import { statusLabels } from '@/Composables/tourStatus';
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    // The trip being edited, or null when creating a new one.
    tour: {
        type: Object,
        default: null,
    },
    statuses: {
        type: Array,
        default: () => [],
    },
    // The trip's existing sections, so an edit starts with them filled in.
    content: {
        type: Object,
        default: () => ({}),
    },
    // The people who may be given a job on the task list.
    planners: {
        type: Array,
        default: () => [],
    },
    // Where the form posts to.
    submitUrl: {
        type: String,
        required: true,
    },
    // The HTTP method the server should see. Inertia cannot send files over
    // PATCH, so an edit posts with a spoofed method instead.
    method: {
        type: String,
        default: 'post',
    },
});

const isEditing = computed(() => props.tour !== null);

// This component owns the form so the values the user types and the request
// that is sent can never drift apart.
const form = useForm({
    // Laravel reads the real verb from this field. useForm only sends the
    // keys it was created with, so it has to be declared here rather than
    // added at submit time. A create is a real POST, so the field is left out.
    ...(props.method === 'post' ? {} : { _method: props.method }),
    title: props.tour?.title ?? '',
    destination: props.tour?.destination ?? '',
    departure_from: props.tour?.departure_from ?? '',
    description: props.tour?.description ?? '',
    start_date: props.tour?.start_date ?? '',
    end_date: props.tour?.end_date ?? '',
    budget_min: props.tour?.budget_min ?? '',
    budget_max: props.tour?.budget_max ?? '',
    max_members: props.tour?.max_members ?? 8,
    status: props.tour?.status ?? 'open',
    cover_image: null,

    // The gallery. It starts as an empty array because useForm deep-clones
    // its defaults, and a lone File does not survive a clone — a File
    // inside an array does.
    photos: [],

    // Every repeater field is declared here, because useForm only sends the
    // keys it was created with.
    checklist: props.content?.checklist ?? [],
    itinerary: props.content?.itinerary ?? [],
    places: props.content?.places ?? [],
    tasks: props.content?.tasks ?? [],
});

const {
    fileInput,
    shownUrl: shownCoverUrl,
    pick: pickCover,
    clear: clearCover,
} = useImagePreview(form, 'cover_image', props.tour?.cover_url ?? null);

const { forSection } = useRepeaterErrors(form.errors);

const checklistErrors = computed(() => forSection('checklist'));
const itineraryErrors = computed(() => forSection('itinerary'));
const placesErrors = computed(() => forSection('places'));
const tasksErrors = computed(() => forSection('tasks'));

// The sections that have something in them. The composer only opens the
// ones that need attention.
const checklist = ref(form.checklist);
const itinerary = ref(form.itinerary);
const places = ref(form.places);
const tasks = ref(form.tasks);

// The chip row under the body jumps straight to a section. Each
// section is held by a ref so the chip can open it.
const checklistSection = ref(null);
const itinerarySection = ref(null);
const placesSection = ref(null);
const tasksSection = ref(null);

const sectionRefs = {
    checklist: checklistSection,
    itinerary: itinerarySection,
    places: placesSection,
    tasks: tasksSection,
};

// One list of the sections, so the chip row and the section triggers
// cannot drift apart.
const SECTIONS = [
    {
        key: 'checklist',
        label: 'Checklist',
        hint: 'What the group needs to sort out',
        icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        rows: checklist,
    },
    {
        key: 'itinerary',
        label: 'Itinerary',
        hint: 'Where you go, day by day',
        icon: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        rows: itinerary,
    },
    {
        key: 'places',
        label: 'Places to see',
        hint: 'What the group will get to see',
        icon: 'M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z',
        rows: places,
    },
    {
        key: 'tasks',
        label: 'Who does what',
        hint: 'Jobs for the group, and who is doing them',
        icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
        rows: tasks,
    },
];

// The chip row's copy of the sections, with the live counts.
const chipSections = computed(() => SECTIONS.map((section) => ({
    key: section.key,
    label: section.label,
    count: section.rows.value.length,
    icon: section.icon,
})));

// Which section the chip row currently has open.
const activeChip = ref(null);

function openSection(key) {
    activeChip.value = key;

    sectionRefs[key]?.value?.open();
}

// The section's own trigger was used, so the chip row follows it.
function onSectionToggled(key, isOpen) {
    activeChip.value = isOpen ? key : null;
}

/**
 * Drop the blank rows before the form is sent.
 *
 * The server prunes the same rows in the same way, so the error keys
 * line up with the rows on screen.
 */
function prune() {
    const dense = (rows) => rows
        .filter((row) => (row.title ?? row.name ?? '').trim() !== '')
        .map(({ _key, ...row }) => row);

    form.checklist = dense(checklist.value);
    form.itinerary = dense(itinerary.value);
    form.places = dense(places.value);
    form.tasks = dense(tasks.value);
}

function submit() {
    prune();

    // The request is always a POST so a file can ride along, but Laravel
    // reads the real verb from the _method field.
    form.post(props.submitUrl, {
        forceFormData: props.method !== 'post',
        preserveScroll: true,
        onSuccess: () => {
            form.cover_image = null;
        },
    });
}
</script>

<template>
    <form @submit.prevent="submit">
        <div class="space-y-6">
            <div>
                <InputLabel for="title" value="Trip title" />

                <TextInput
                    id="title"
                    type="text"
                    class="input mt-1.5"
                    v-model="form.title"
                    required
                    placeholder="Sajek Hill Trek"
                />

                <InputError class="mt-2" :message="form.errors?.title" />
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <InputLabel for="destination" value="Destination" />

                    <TextInput
                        id="destination"
                        type="text"
                        class="input mt-1.5"
                        v-model="form.destination"
                        required
                        placeholder="Sajek, Bandarban"
                    />

                    <InputError class="mt-2" :message="form.errors?.destination" />
                </div>

                <div>
                    <InputLabel for="departure_from" value="Departing from" />

                    <TextInput
                        id="departure_from"
                        type="text"
                        class="input mt-1.5"
                        v-model="form.departure_from"
                        placeholder="Dhaka"
                    />

                    <p class="hint">
                        Where the group meets before setting off.
                    </p>

                    <InputError class="mt-2" :message="form.errors?.departure_from" />
                </div>
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <InputLabel for="start_date" value="Start date" />

                    <TextInput
                        id="start_date"
                        type="date"
                        class="input mt-1.5"
                        v-model="form.start_date"
                        required
                    />

                    <InputError class="mt-2" :message="form.errors?.start_date" />
                </div>

                <div>
                    <InputLabel for="end_date" value="End date" />

                    <TextInput
                        id="end_date"
                        type="date"
                        class="input mt-1.5"
                        v-model="form.end_date"
                        required
                    />

                    <InputError class="mt-2" :message="form.errors?.end_date" />
                </div>
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <InputLabel for="budget_min" value="Budget from" />

                    <TextInput
                        id="budget_min"
                        type="number"
                        min="0"
                        class="input mt-1.5"
                        v-model="form.budget_min"
                        placeholder="4000"
                    />

                    <p class="hint">Per person, in your own currency.</p>

                    <InputError class="mt-2" :message="form.errors?.budget_min" />
                </div>

                <div>
                    <InputLabel for="budget_max" value="Budget up to" />

                    <TextInput
                        id="budget_max"
                        type="number"
                        min="0"
                        class="input mt-1.5"
                        v-model="form.budget_max"
                        placeholder="8000"
                    />

                    <InputError class="mt-2" :message="form.errors?.budget_max" />
                </div>
            </div>

            <div>
                <InputLabel for="max_members" value="Group size" />

                <TextInput
                    id="max_members"
                    type="number"
                    min="2"
                    max="30"
                    class="input mt-1.5 sm:max-w-xs"
                    v-model="form.max_members"
                    required
                />

                <p class="hint">
                    Including you, between 2 and 30 people.
                </p>

                <InputError class="mt-2" :message="form.errors?.max_members" />
            </div>

            <div>
                <InputLabel value="Cover photo" />

                <div
                    v-if="shownCoverUrl"
                    class="mt-2 overflow-hidden rounded-lg border border-line"
                >
                    <img
                        :src="shownCoverUrl"
                        alt="Trip cover preview"
                        class="h-48 w-full object-cover"
                    >
                </div>

                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        class="btn-secondary"
                        @click="fileInput?.click()"
                    >
                        {{ shownCoverUrl ? 'Replace photo' : 'Choose photo' }}
                    </button>

                    <button
                        v-if="shownCoverUrl"
                        type="button"
                        class="btn-secondary"
                        @click="clearCover"
                    >
                        Remove
                    </button>

                    <input
                        ref="fileInput"
                        type="file"
                        class="hidden"
                        accept="image/jpeg,image/png,image/webp"
                        @change="pickCover"
                    >
                </div>

                <p class="hint">
                    JPG, PNG or WebP, up to 4MB. Cropped to a 3:2 landscape.
                </p>

                <InputError class="mt-2" :message="form.errors?.cover_image" />
            </div>

            <div>
                <InputLabel value="Photos" />

                <div class="mt-2">
                    <PhotoUploader
                        :form="form"
                        field="photos"
                        :existing="content?.photos ?? []"
                    />
                </div>

                <InputError class="mt-2" :message="form.errors?.photos" />
                <InputError class="mt-2" :message="form.errors?.['photos.0']" />
            </div>

            <div>
                <InputLabel for="description" value="About this trip" />

                <textarea
                    id="description"
                    v-model="form.description"
                    rows="6"
                    maxlength="5000"
                    class="input mt-1.5"
                    placeholder="What the plan is, what's included, what to bring, how hard it is."
                ></textarea>

                <p class="hint">
                    {{ (form.description ?? '').length }} / 5000
                </p>

                <InputError class="mt-2" :message="form.errors?.description" />
            </div>

            <!-- The sections that make a trip a plan rather than an
                 advert. Each one folds away until it is wanted. -->
            <div class="space-y-3">
                <FormSection
                    v-for="section in SECTIONS"
                    :key="section.key"
                    :ref="(element) => { sectionRefs[section.key].value = element; }"
                    :label="section.label"
                    :hint="section.hint"
                    :count="section.rows.value.length"
                    :open="section.rows.value.length > 0"
                    @toggle="onSectionToggled(section.key, $event)"
                >
                    <template #icon>
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" :d="section.icon" />
                        </svg>
                    </template>

                    <ChecklistBuilder
                        v-if="section.key === 'checklist'"
                        v-model="checklist"
                        v-model:errors="checklistErrors"
                    />
                    <ItineraryBuilder
                        v-else-if="section.key === 'itinerary'"
                        v-model="itinerary"
                        v-model:errors="itineraryErrors"
                    />
                    <PlacesBuilder
                        v-else-if="section.key === 'places'"
                        v-model="places"
                        v-model:errors="placesErrors"
                    />
                    <TasksBuilder
                        v-else
                        v-model="tasks"
                        v-model:errors="tasksErrors"
                        :planners="planners"
                    />
                </FormSection>
            </div>

            <!-- The shortcuts to the sections, the way a social post
                 offers its extras. On a phone the row scrolls sideways
                 rather than wrapping. -->
            <SectionChips
                :sections="chipSections"
                :active="activeChip"
                @select="openSection"
            />

            <div v-if="isEditing">
                <InputLabel for="status" value="Status" />

                <select
                    id="status"
                    v-model="form.status"
                    class="input mt-1.5 sm:max-w-xs"
                >
                    <option
                        v-for="s in statuses"
                        :key="s"
                        :value="s"
                    >
                        {{ statusLabels[s] ?? s }}
                    </option>
                </select>

                <p class="hint">
                    Closing a trip stops new applicants.
                </p>

                <InputError class="mt-2" :message="form.errors?.status" />
            </div>

            <!-- The action bar sticks to the bottom of the screen on a
                 phone, so "Post trip" is always within reach however long
                 the form is. On a desktop it is an ordinary row at the
                 end of the card. -->
            <div
                class="sticky bottom-0 z-bar -mx-4 border-t border-line bg-surface-card/95 px-4 pt-4 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:px-0 sm:pt-6 sm:backdrop-blur-none"
                :class="isEditing ? '' : 'pb-[calc(1rem+env(safe-area-inset-bottom,0px))]'"
            >
                <div class="flex items-center gap-4">
                    <button
                        type="submit"
                        class="btn-primary"
                        :disabled="form.processing"
                    >
                        <span v-if="form.processing">
                            {{ isEditing ? 'Saving…' : 'Posting…' }}
                        </span>

                        <span v-else>
                            {{ isEditing ? 'Save changes' : 'Post trip' }}
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</template>
