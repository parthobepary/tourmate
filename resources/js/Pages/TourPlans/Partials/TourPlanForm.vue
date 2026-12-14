<script setup>
import BudgetBuilder from '@/Components/BudgetBuilder.vue';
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
    // The currencies a trip may be priced in.
    currencies: {
        type: Array,
        default: () => ['BDT'],
    },
    // The budget headings a trip may be estimated under.
    categories: {
        type: Array,
        default: () => ['transport', 'accommodation', 'food', 'tickets', 'shopping', 'other'],
    },
    // How many of each currency's small unit make one whole one. The
    // server sends it, so a currency with a different scale would not
    // break the form.
    scales: {
        type: Object,
        default: () => ({ BDT: 100 }),
    },
    // Who may find the trip, and what kind of trip it is.
    visibilities: {
        type: Array,
        default: () => [],
    },
    tripTypes: {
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

// The budget headings, for the stops and the estimates.
const budgetCategories = computed(() => props.categories);

// Every currency this app knows has a hundred of the small unit to one
// whole one, so a whole amount is the stored amount divided by a
// hundred. The database holds the small unit, because a float cannot
// represent 0.10 exactly — but a person types whole amounts, so the
// fields show whole amounts and the request carries the small unit.

/**
 * The scale of the trip's currency.
 */
const scale = computed(() => props.scales[props.tour?.currency ?? 'BDT'] ?? 100);

/**
 * A stored amount as the whole amount a person would type.
 */
function toMajor(amount) {
    if (amount === '' || amount === null || amount === undefined) {
        return '';
    }

    const number = Number(amount);

    if (! Number.isFinite(number)) {
        return '';
    }

    return Number((number / scale.value).toFixed(2));
}

/**
 * A whole amount as the stored amount.
 */
function toMinor(amount) {
    if (amount === '' || amount === null || amount === undefined) {
        return null;
    }

    const number = Number(amount);

    if (! Number.isFinite(number)) {
        return null;
    }

    return Math.round(number * scale.value);
}

/**
 * The trip's rows with their amounts shown as whole amounts.
 *
 * The rows arrive from the server in the currency's small unit. The
 * fields show whole amounts, so they are converted on the way in.
 */
function inMajorUnits(rows, keys) {
    return (rows ?? []).map((row) => {
        const copy = { ...row };

        keys.forEach((key) => {
            if (key in copy) {
                copy[key] = toMajor(copy[key]);
            }
        });

        return copy;
    });
}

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
    // One trip has one currency. Every expense recorded on it is in
    // this currency, so the balances can be added up without a rate.
    currency: props.tour?.currency ?? 'BDT',
    max_members: props.tour?.max_members ?? 8,
    status: props.tour?.status ?? 'open',
    // Who may find the trip. A trip kept out of the list has a link but
    // is not advertised to everybody.
    visibility: props.tour?.visibility ?? 'public',
    // What kind of trip it is, so somebody looking for a beach does not
    // have to read every hill trek to find one.
    trip_type: props.tour?.trip_type ?? '',
    cover_image: null,

    // The gallery. It starts as an empty array because useForm deep-clones
    // its defaults, and a lone File does not survive a clone — a File
    // inside an array does.
    photos: [],

    // Every repeater field is declared here, because useForm only sends the
    // keys it was created with.
    checklist: props.content?.checklist ?? [],
    itinerary: (props.content?.itinerary ?? []).map((day) => ({
        ...day,
        // A stop's estimate is stored in the currency's small unit, but
        // the field shows a whole amount.
        stops: (day.stops ?? []).map((stop) => ({
            ...stop,
            estimated_cost: toMajor(stop.estimated_cost),
        })),
    })),
    places: props.content?.places ?? [],
    tasks: props.content?.tasks ?? [],
    // The budget estimates are stored in the currency's small unit, but
    // the field shows a whole amount.
    budget_estimates: inMajorUnits(props.content?.budget_estimates, ['estimated_amount']),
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
const budgetErrors = computed(() => forSection('budget_estimates'));

// The sections that have something in them. The composer only opens the
// ones that need attention.
const checklist = ref(form.checklist);
const itinerary = ref(form.itinerary);
const places = ref(form.places);
const tasks = ref(form.tasks);
const budgetEstimates = ref(form.budget_estimates);

// The chip row under the body jumps straight to a section. Each
// section is held by a ref so the chip can open it.
const checklistSection = ref(null);
const itinerarySection = ref(null);
const placesSection = ref(null);
const tasksSection = ref(null);
const budgetSection = ref(null);

const sectionRefs = {
    checklist: checklistSection,
    itinerary: itinerarySection,
    places: placesSection,
    tasks: tasksSection,
    budget: budgetSection,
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
    {
        key: 'budget',
        label: 'Budget',
        hint: 'What the group expects to spend',
        icon: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        rows: budgetEstimates,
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
    form.places = dense(places.value);
    form.tasks = dense(tasks.value);

    // The days carry their own stops, and the stops are pruned the same
    // way — a blank stop is dropped on both sides.
    form.itinerary = itinerary.value
        .filter((row) => (row.title ?? '').trim() !== '')
        .map(({ _key, ...row }) => ({
            ...row,
            stops: (row.stops ?? [])
                .filter((stop) => (stop.title ?? '').trim() !== '')
                .map(({ _key: stopKey, ...stop }) => ({
                    ...stop,
                    // The whole amount the user typed becomes the small
                    // unit the database holds.
                    estimated_cost: toMinor(stop.estimated_cost),
                })),
        }));

    // A budget line with no amount and no heading is not a line. A
    // heading with an amount of zero is — "transport is free" is a real
    // thing somebody meant.
    form.budget_estimates = budgetEstimates.value
        .filter((row) => (row.category ?? '').trim() !== '')
        .map(({ _key, ...row }) => ({
            ...row,
            estimated_amount: toMinor(row.estimated_amount),
        }));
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

            <div class="grid gap-6 sm:grid-cols-3">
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

                    <p class="hint">Per person.</p>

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

                <div>
                    <InputLabel for="currency" value="Currency" />

                    <select
                        id="currency"
                        v-model="form.currency"
                        class="input mt-1.5"
                    >
                        <option
                            v-for="code in currencies"
                            :key="code"
                            :value="code"
                        >
                            {{ code }}
                        </option>
                    </select>

                    <p class="hint">
                        Every expense on this trip is in this currency.
                    </p>

                    <InputError class="mt-2" :message="form.errors?.currency" />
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

            <!-- What kind of trip it is, and who may find it. -->
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <InputLabel for="trip_type" value="Kind of trip" />

                    <select
                        id="trip_type"
                        v-model="form.trip_type"
                        class="input mt-1.5"
                    >
                        <option value="">Not sure yet</option>

                        <option
                            v-for="(label, value) in tripTypes"
                            :key="value"
                            :value="value"
                        >
                            {{ label }}
                        </option>
                    </select>

                    <p class="hint">
                        This is how people filter the trip list.
                    </p>

                    <InputError class="mt-2" :message="form.errors?.trip_type" />
                </div>

                <div>
                    <InputLabel for="visibility" value="Who can find it" />

                    <select
                        id="visibility"
                        v-model="form.visibility"
                        class="input mt-1.5"
                    >
                        <option value="public">
                            Everybody — list it publicly
                        </option>

                        <option value="listed">
                            Only people with the link
                        </option>
                    </select>

                    <p class="hint">
                        A trip kept out of the list still has its own link.
                        The people you approve can always open it.
                    </p>

                    <InputError class="mt-2" :message="form.errors?.visibility" />
                </div>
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
                        :categories="budgetCategories"
                    />
                    <PlacesBuilder
                        v-else-if="section.key === 'places'"
                        v-model="places"
                        v-model:errors="placesErrors"
                    />
                    <TasksBuilder
                        v-else-if="section.key === 'tasks'"
                        v-model="tasks"
                        v-model:errors="tasksErrors"
                        :planners="planners"
                    />
                    <BudgetBuilder
                        v-else
                        v-model="budgetEstimates"
                        v-model:errors="budgetErrors"
                        :categories="budgetCategories"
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
