<script setup>
import { computed } from 'vue';
import UserAvatar from '@/Components/UserAvatar.vue';

/**
 * A row of overlapping avatars with a "+N" when there are more than fit.
 */
const props = defineProps({
    people: { type: Array, default: () => [] },
    // How many avatars to show before the "+N".
    max: { type: Number, default: 5 },
});

const shown = computed(() => props.people.slice(0, props.max));
const extra = computed(() => Math.max(0, props.people.length - props.max));
</script>

<template>
    <div class="flex items-center">
        <span
            v-for="person in shown"
            :key="person.id"
            class="-ml-2 first:ml-0 rounded-full ring-2 ring-surface-card"
        >
            <UserAvatar
                :url="person.avatar_url"
                :initials="person.initials"
                :name="person.name"
                size="sm"
            />
        </span>

        <span
            v-if="extra > 0"
            class="-ml-2 flex h-8 w-8 items-center justify-center rounded-full bg-surface-sunken text-xs font-semibold text-ink-muted ring-2 ring-surface-card"
        >
            +{{ extra }}
        </span>
    </div>
</template>
