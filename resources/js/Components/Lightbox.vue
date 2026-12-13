<script setup>
import { onBeforeUnmount, watch } from 'vue';

/**
 * A full-screen photo viewer.
 *
 * It is teleported to the body so it sits above everything, whatever the
 * page's own stacking context is.
 */
const props = defineProps({
    show: { type: Boolean, default: false },
    photos: { type: Array, default: () => [] },
    startIndex: { type: Number, default: 0 },
});

const emit = defineEmits(['close']);

let index = props.startIndex;

watch(
    () => props.show,
    (show) => {
        if (show) {
            index = props.startIndex;
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
        }
    },
);

function close() {
    document.body.style.overflow = '';
    emit('close');
}

function step(delta) {
    if (props.photos.length === 0) {
        return;
    }

    index = (index + delta + props.photos.length) % props.photos.length;
}

function onKey(event) {
    if (! props.show) {
        return;
    }

    if (event.key === 'Escape') {
        close();
    }

    if (event.key === 'ArrowRight') {
        step(1);
    }

    if (event.key === 'ArrowLeft') {
        step(-1);
    }
}

window.addEventListener('keydown', onKey);

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKey);
    document.body.style.overflow = '';
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show"
            class="fixed inset-0 z-lightbox flex flex-col bg-stone-900/95"
        >
            <div class="flex shrink-0 items-center justify-between px-4 py-3">
                <span class="text-sm text-white/70">
                    {{ index + 1 }} of {{ photos.length }}
                </span>

                <button
                    type="button"
                    class="flex size-10 items-center justify-center rounded-full bg-white/10 text-white"
                    aria-label="Close"
                    @click="close"
                >
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex min-h-0 flex-1 items-center justify-center gap-3 px-3 pb-6">
                <button
                    v-if="photos.length > 1"
                    type="button"
                    class="flex size-11 shrink-0 items-center justify-center rounded-full bg-white/10 text-white"
                    aria-label="Previous photo"
                    @click="step(-1)"
                >
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>

                <img
                    v-if="photos[index]"
                    :src="photos[index].url"
                    :alt="photos[index].alt ?? ''"
                    class="max-h-full max-w-full rounded-lg object-contain"
                >

                <button
                    v-if="photos.length > 1"
                    type="button"
                    class="flex size-11 shrink-0 items-center justify-center rounded-full bg-white/10 text-white"
                    aria-label="Next photo"
                    @click="step(1)"
                >
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
            </div>
        </div>
    </Teleport>
</template>
