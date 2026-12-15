<script setup>
import { avatarColor } from '@/Composables/avatarColors';
import { computed } from 'vue';

const props = defineProps({
    coverUrl: {
        type: String,
        default: null,
    },
    alt: {
        type: String,
        default: '',
    },
    // Shown in place of the photo when a trip has no cover yet.
    placeholder: {
        type: String,
        default: '',
    },
    // The card's placeholder is smaller than the detail page's.
    compact: {
        type: Boolean,
        default: false,
    },
});

/**
 * The placeholder's text, broken into two lines.
 *
 * The destination is written as "Sajek, Bandarban" on one line, and at
 * card size that overflows a long name. Splitting on the comma gives two
 * short lines that both fit.
 */
const lines = computed(() => {
    const text = (props.placeholder ?? '').trim();

    if (text === '') {
        return [];
    }

    const parts = text.split(',').map((part) => part.trim()).filter(Boolean);

    if (parts.length < 2) {
        return [text];
    }

    return [parts[0], parts.slice(1).join(', ')];
});

// A trip with no photo gets a colour of its own, taken from its
// destination, so a page of them does not read as one blank block.
const tone = computed(() => avatarColor(
    [...(props.placeholder ?? '')].reduce((sum, letter) => sum + letter.charCodeAt(0), 0),
));
</script>

<template>
    <div
        v-if="coverUrl"
        class="aspect-[2/1] w-full overflow-hidden bg-surface-sunken"
    >
        <img
            :src="coverUrl"
            :alt="alt"
            class="h-full w-full object-cover"
        />
    </div>

    <!-- A trip with no photo yet. It gets a soft tinted panel with a
         compass mark and the destination, rather than a huge slab of
         amber text — the cards on a page of trips were reading as one
         long orange stripe. -->
    <div
        v-else
        class="relative flex w-full items-end overflow-hidden"
        :class="[tone.bg, compact ? 'aspect-[2/1]' : 'h-40 sm:h-56']"
    >
        <!-- A faint compass rose, the app's own mark, tucked into the
             corner. It is deliberately small and low-contrast: it is a
             texture on the card, not a picture of one. -->
        <svg
            class="absolute -right-3 -top-4 size-20 text-white/20 sm:-right-4 sm:-top-6 sm:size-24"
            fill="currentColor"
            viewBox="0 0 24 24"
            aria-hidden="true"
        >
            <path d="M12 2l2.4 7.2L22 12l-7.6 2.8L12 22l-2.4-7.2L2 12l7.6-2.8L12 2z" />
        </svg>

        <!-- A smaller mark lower down, so the corner does not look
             lopsided on a wide card. -->
        <svg
            class="absolute right-6 top-16 size-6 text-white/20"
            fill="currentColor"
            viewBox="0 0 24 24"
            aria-hidden="true"
        >
            <path d="M12 2l2.4 7.2L22 12l-7.6 2.8L12 22l-2.4-7.2L2 12l7.6-2.8L12 2z" />
        </svg>

        <div
            class="relative w-full bg-gradient-to-t from-black/50 to-transparent p-4"
        >
            <p
                v-for="(line, index) in lines"
                :key="index"
                class="font-bold leading-tight text-white"
                :class="[
                    compact ? 'text-base' : 'text-2xl',
                    index === 0 ? '' : 'mt-0.5 font-medium opacity-90',
                ]"
            >
                {{ line }}
            </p>
        </div>
    </div>
</template>
