<script setup>
/**
 * One reaction, drawn as a round coloured face.
 *
 * Drawn here rather than typed as an emoji, so it looks the same on
 * every phone and computer. The size comes from the class.
 */
defineProps({
    name: { type: String, required: true },
});

const backgrounds = {
    like: 'linear-gradient(#2aa4ff, #0866ff)',
    love: 'linear-gradient(#ff6680, #e61739)',
    angry: 'linear-gradient(#e04300, #ffa320)',
};

const face = 'linear-gradient(#fff287, #f7a11b)';
</script>

<template>
    <span
        class="inline-block shrink-0 overflow-hidden rounded-full align-middle"
        :style="{ background: backgrounds[name] ?? face }"
        aria-hidden="true"
    >
        <svg viewBox="0 0 32 32" class="block h-full w-full" fill="none" stroke-linecap="round" stroke-linejoin="round">
            <g v-if="name === 'like'" fill="#fff">
                <rect x="7" y="14.5" width="4.2" height="9.5" rx="1.2" />
                <path d="M12.6 15.2c2.2-1.5 3.2-3.5 3.4-6.2.1-1.4 1-2 2-1.8 1.7.3 2.5 2 2.2 4.1l-.5 2.7h4.1c1.5 0 2.4 1.1 2.1 2.5l-1.3 5.6c-.3 1.3-1.3 2-2.6 2h-6.2c-1.2 0-2.3-.3-3.2-.9z" />
            </g>

            <path
                v-else-if="name === 'love'"
                fill="#fff"
                d="M16 24.5c-.4 0-.8-.2-1.1-.4C10.5 20.8 7.5 18 7.5 14.2c0-2.7 2-4.7 4.5-4.7 1.6 0 3.1.8 4 2.2.9-1.4 2.4-2.2 4-2.2 2.5 0 4.5 2 4.5 4.7 0 3.8-3 6.6-7.4 9.9-.3.2-.7.4-1.1.4z"
            />

            <g v-else-if="name === 'care'">
                <path d="M7.5 11.5q2-2.5 4 0M16.5 11.5q2-2.5 4 0" stroke="#4b2a0b" stroke-width="1.8" />
                <path d="M10.5 15q3.5 3.5 7 0" stroke="#4b2a0b" stroke-width="1.8" />
                <path fill="#f02849" d="M20 29.5c-.3 0-.6-.1-.9-.3-3.6-2.7-6.1-5-6.1-8.1 0-2.2 1.6-3.9 3.7-3.9 1.3 0 2.5.7 3.3 1.8.8-1.1 2-1.8 3.3-1.8 2.1 0 3.7 1.7 3.7 3.9 0 3.1-2.5 5.4-6.1 8.1-.3.2-.6.3-.9.3z" />
                <path d="M9 25q2.5-3.5 6-1.5M30 22q-2-2-4.5.5" stroke="#f0962a" stroke-width="3.2" />
            </g>

            <g v-else-if="name === 'haha'">
                <path d="M7 9.5l5 2.5-5 2.5M25 9.5L20 12l5 2.5" stroke="#4b2a0b" stroke-width="1.9" />
                <path d="M7.5 17.5h17c0 5.3-3.6 9-8.5 9s-8.5-3.7-8.5-9z" fill="#4b2a0b" />
                <path d="M10.8 24.2c1.2-1.7 3-2.7 5.2-2.7s4 1 5.2 2.7c-1.4 1.5-3.2 2.3-5.2 2.3s-3.8-.8-5.2-2.3z" fill="#f4436c" />
            </g>

            <g v-else-if="name === 'wow'">
                <path d="M8 8q2-2.5 4.5-1.5M24 8q-2-2.5-4.5-1.5" stroke="#4b2a0b" stroke-width="1.6" />
                <ellipse cx="11" cy="13.5" rx="1.9" ry="2.5" fill="#4b2a0b" />
                <ellipse cx="21" cy="13.5" rx="1.9" ry="2.5" fill="#4b2a0b" />
                <ellipse cx="16" cy="22.5" rx="3.6" ry="4.6" fill="#4b2a0b" />
            </g>

            <g v-else-if="name === 'sad'">
                <path d="M7.5 11q2.5-.5 4-2.5M24.5 11q-2.5-.5-4-2.5" stroke="#4b2a0b" stroke-width="1.6" />
                <ellipse cx="11" cy="15.5" rx="1.8" ry="2.2" fill="#4b2a0b" />
                <ellipse cx="21" cy="15.5" rx="1.8" ry="2.2" fill="#4b2a0b" />
                <path d="M12 24q4-4 8 0" stroke="#4b2a0b" stroke-width="1.9" />
                <path d="M23.5 19c1.7 2.4 2.5 3.7 2.5 5a2.5 2.5 0 01-5 0c0-1.3.8-2.6 2.5-5z" fill="#3b9cf5" />
            </g>

            <g v-else>
                <path d="M7 12l6 3M25 12l-6 3" stroke="#3d1503" stroke-width="2" />
                <circle cx="11" cy="17.3" r="1.9" fill="#3d1503" />
                <circle cx="21" cy="17.3" r="1.9" fill="#3d1503" />
                <path d="M12 24.5q4-2.8 8 0" stroke="#3d1503" stroke-width="2" />
            </g>
        </svg>
    </span>
</template>
