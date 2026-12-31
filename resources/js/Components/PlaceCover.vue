<script setup>
import { computed } from 'vue';

/**
 * The picture at the top of a destination or an article.
 *
 * Without a photo it draws a landscape in the colours of the category,
 * so a page with no photos yet still looks like somewhere to go.
 */
const props = defineProps({
    url: { type: String, default: null },
    alt: { type: String, default: '' },
    category: { type: String, default: 'nature' },
    eager: { type: Boolean, default: false },
});

// The sky from top to bottom, then the hills from far to near.
const PALETTES = {
    nature: ['#0A7F5A', '#B9EBCF', '#5FC596', '#1F9A6A', '#0B5E42'],
    beach: ['#0A7FC4', '#FFE2A8', '#5CC6E8', '#1C93CF', '#E9C27A'],
    hill: ['#0B3FB5', '#BBD9FF', '#7FB2F7', '#3F82EA', '#0B3F9E'],
    water: ['#0E6F86', '#C6F0EE', '#67C6CC', '#2496A6', '#0B5566'],
    heritage: ['#A83F12', '#FFDCA0', '#EE9A4D', '#C9601F', '#7A2F0C'],
    religious: ['#4A2A9C', '#F3C9DC', '#A98AE6', '#7650C9', '#3B1F82'],
    park: ['#2F7D1E', '#E6F3A6', '#9CCB57', '#5DA236', '#2B6420'],
    food: ['#B62E4B', '#FFD3B0', '#F0897C', '#D2505D', '#842038'],
};

const colours = computed(() => PALETTES[props.category] ?? PALETTES.nature);

// The sun sits in a different spot from one card to the next, but
// always in the same spot for the same place.
const sunX = computed(() => 90 + ([...props.alt].reduce((sum, letter) => sum + letter.codePointAt(0), 0) % 220));
const skyId = computed(() => `sky-${props.category}`);
</script>

<template>
    <img
        v-if="url"
        :src="url"
        :alt="alt"
        class="h-full w-full object-cover"
        :loading="eager ? 'eager' : 'lazy'"
    >

    <svg
        v-else
        viewBox="0 0 400 260"
        preserveAspectRatio="xMidYMax slice"
        class="h-full w-full"
        aria-hidden="true"
    >
        <defs>
            <linearGradient :id="skyId" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" :stop-color="colours[0]" />
                <stop offset="0.75" :stop-color="colours[1]" />
            </linearGradient>
        </defs>

        <rect width="400" height="260" :fill="`url(#${skyId})`" />
        <circle :cx="sunX" cy="118" r="38" fill="#fff" opacity="0.22" />
        <circle :cx="sunX" cy="118" r="25" fill="#FFD36B" />
        <path d="M0 160C50 128 92 122 138 142S232 172 280 134s84-22 120-4v130H0Z" :fill="colours[2]" />
        <path d="M0 196c56-34 108-30 160-8s116 16 160-10 62-16 80-8v90H0Z" :fill="colours[3]" />
        <path d="M0 232c70-22 128-12 196-2s136 4 204-14v44H0Z" :fill="colours[4]" />
    </svg>
</template>
