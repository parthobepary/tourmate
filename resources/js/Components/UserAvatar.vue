<script setup>
import { computed } from 'vue';

const props = defineProps({
    url: { type: String, default: null },
    initials: { type: String, default: '?' },
    name: { type: String, default: '' },
    size: { type: String, default: 'md' }, // sm | md | lg | xl | inbox
    // The colour of the fallback avatar. Without one the avatar uses the
    // muted brand tint; with one it uses the vivid palette, the way
    // Facebook colours a conversation that has no photo.
    tone: {
        type: Object,
        default: null,
    },
});

const sizeClasses = {
    sm: 'h-8 w-8 text-xs',
    md: 'h-10 w-10 text-sm',
    lg: 'h-16 w-16 text-lg',
    xl: 'h-28 w-28 text-3xl',
    // A row in the inbox. It sits between the medium and the large, so
    // the name beside it still has the room to breathe.
    inbox: 'h-12 w-12 text-sm',
};

const classes = computed(() => sizeClasses[props.size] ?? sizeClasses.md);

// A coloured avatar puts white initials on a strong background, so the
// text colour comes with it rather than being chosen at the call site.
const toneClasses = computed(() => {
    if (! props.tone) {
        return 'bg-brand-50 text-brand-700 ring-brand-100';
    }

    return [props.tone.bg, props.tone.text, props.tone.ring].join(' ');
});
</script>

<template>
    <span
        :class="[
            classes,
            'inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full font-semibold uppercase tracking-wide ring-1 ring-inset',
            toneClasses,
        ]"
    >
        <img
            v-if="url"
            :src="url"
            :alt="name ? `${name}'s avatar` : 'Avatar'"
            class="h-full w-full object-cover"
        />
        <span v-else aria-hidden="true">{{ initials?.slice(0, size === 'sm' ? 2 : 3) }}</span>
        <span v-if="!url && name" class="sr-only">{{ name }}</span>
    </span>
</template>
