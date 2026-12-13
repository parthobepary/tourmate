<script setup>
import Card from '@/Components/Card.vue';
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

/**
 * The trip's checklist.
 *
 * Anyone on the trip can tick an item off — the planner wrote the list,
 * but the group is the one doing the packing.
 */
const props = defineProps({
    items: { type: Array, default: () => [] },
    // The trip's slug, for the route.
    tourSlug: { type: String, required: true },
    // Whether the reader may tick things off.
    canParticipate: { type: Boolean, default: false },
});

const emit = defineEmits(['updated']);

const busy = ref(null);

const doneCount = computed(() => props.items.filter((item) => item.is_done).length);

const progress = computed(() => {
    if (props.items.length === 0) {
        return 0;
    }

    return Math.round((doneCount.value / props.items.length) * 100);
});

function toggle(item) {
    if (! props.canParticipate || busy.value !== null) {
        return;
    }

    busy.value = item.id;

    router.patch(
        route('tours.checklist.toggle', [props.tourSlug, item.id]),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                busy.value = null;
            },
        },
    );
}
</script>

<template>
    <Card v-if="items.length">
        <div class="flex items-center justify-between gap-3">
            <h2 class="section-title">Checklist</h2>

            <span class="text-xs font-medium text-ink-muted">
                {{ doneCount }} of {{ items.length }} done
            </span>
        </div>

        <!-- How far along the group is. -->
        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-surface-sunken">
            <div
                class="h-full rounded-full bg-success-600 transition-all"
                :style="{ width: `${progress}%` }"
            ></div>
        </div>

        <ul class="mt-4 divide-y divide-line">
            <li
                v-for="item in items"
                :key="item.id"
                class="flex items-start gap-3 py-2.5"
            >
                <button
                    type="button"
                    class="tick mt-0.5"
                    :class="item.is_done ? 'tick-done' : ''"
                    :disabled="! canParticipate || busy !== null"
                    :aria-label="item.is_done ? `Untick ${item.title}` : `Tick ${item.title}`"
                    :aria-pressed="item.is_done"
                    @click="toggle(item)"
                >
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </button>

                <div class="min-w-0 flex-1">
                    <p
                        class="text-sm"
                        :class="item.is_done ? 'text-ink-faint line-through' : 'text-ink'"
                    >
                        {{ item.title }}
                    </p>

                    <p
                        v-if="item.note"
                        class="mt-0.5 text-xs text-ink-muted"
                    >
                        {{ item.note }}
                    </p>

                    <p
                        v-if="item.is_done && item.done_by"
                        class="mt-0.5 text-xs text-ink-faint"
                    >
                        Done by {{ item.done_by.name }}
                    </p>
                </div>
            </li>
        </ul>

        <p
            v-if="! canParticipate"
            class="mt-3 text-xs text-ink-faint"
        >
            Join the trip to tick items off.
        </p>
    </Card>
</template>
