<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import ReactionIcon from '@/Components/ReactionIcon.vue';
import { findReaction, reactions } from '@/Composables/reactions';
import { computed, nextTick, onBeforeUnmount, ref } from 'vue';

/**
 * The Like button, with the row of reactions above it.
 *
 * A tap likes the post, or takes the reaction back. Resting the mouse on
 * the button, or holding a finger on it, opens the row. On a keyboard the
 * up arrow opens it.
 */
const props = defineProps({
    reaction: { type: String, default: null },
    disabled: { type: Boolean, default: false },
});

// The reaction that was picked, or null to take it back.
const emit = defineEmits(['react']);

const root = ref(null);
const button = ref(null);
const open = ref(false);
const below = ref(false);

const current = computed(() => findReaction(props.reaction));

let timer = null;
let held = false;

function later(action, delay) {
    clearTimeout(timer);
    timer = setTimeout(action, delay);
}

function show() {
    if (props.disabled) {
        return;
    }

    // With no room under the top bar, the row opens downwards.
    below.value = root.value.getBoundingClientRect().top < 130;
    open.value = true;

    document.addEventListener('pointerdown', closeOutside);
}

function close() {
    clearTimeout(timer);
    open.value = false;

    document.removeEventListener('pointerdown', closeOutside);
}

function closeOutside(event) {
    if (! root.value?.contains(event.target)) {
        close();
    }
}

function enter(event) {
    if (event.pointerType === 'mouse') {
        later(show, open.value ? 0 : 450);
    }
}

function leave(event) {
    if (event.pointerType === 'mouse') {
        later(close, 350);
    }
}

function press(event) {
    held = false;

    if (event.pointerType !== 'mouse') {
        later(() => {
            held = true;
            show();
        }, 400);
    }
}

function release(event) {
    if (event.pointerType !== 'mouse' && ! held) {
        clearTimeout(timer);
    }
}

function tap() {
    // Letting go after holding is not a tap.
    if (held) {
        held = false;

        return;
    }

    close();
    emit('react', props.reaction ? null : 'like');
}

function pick(key) {
    close();
    emit('react', key === props.reaction ? null : key);
}

async function openWithKeyboard() {
    show();
    await nextTick();
    root.value?.querySelector('[data-reaction]')?.focus();
}

function move(event, step) {
    const items = [...root.value.querySelectorAll('[data-reaction]')];
    const index = items.indexOf(event.target);

    items[(index + step + items.length) % items.length]?.focus();
}

function escape() {
    if (open.value) {
        close();
        button.value?.focus();
    }
}

onBeforeUnmount(close);
</script>

<template>
    <div
        ref="root"
        class="relative flex flex-1"
        @pointerenter="enter"
        @pointerleave="leave"
        @keydown.esc="escape"
    >
        <button
            ref="button"
            type="button"
            class="post-action touch-manipulation select-none [-webkit-touch-callout:none]"
            :class="current?.text"
            :disabled="disabled"
            :aria-pressed="Boolean(current)"
            :aria-expanded="open"
            aria-keyshortcuts="ArrowUp"
            @pointerdown="press"
            @pointerup="release"
            @pointercancel="release"
            @contextmenu.prevent
            @click="tap"
            @keydown.up.prevent="openWithKeyboard"
        >
            <ReactionIcon v-if="current && current.key !== 'like'" :name="current.key" class="size-5" />
            <AppIcon v-else name="like" :solid="Boolean(current)" class="!size-5" />
            {{ current?.label ?? 'Like' }}
        </button>

        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="translate-y-2 scale-90 opacity-0"
            leave-active-class="transition duration-100 ease-in"
            leave-to-class="translate-y-2 scale-90 opacity-0"
        >
            <div
                v-if="open"
                class="absolute left-0 z-20 flex rounded-full bg-surface-card p-1 shadow-xl ring-1 ring-black/5"
                :class="below ? 'top-full mt-1 origin-top-left' : 'bottom-full mb-1 origin-bottom-left'"
                role="group"
                aria-label="Reactions"
            >
                <button
                    v-for="(option, index) in reactions"
                    :key="option.key"
                    type="button"
                    data-reaction
                    class="reaction-option group"
                    :style="{ animationDelay: `${index * 25}ms` }"
                    :aria-label="option.label"
                    :aria-pressed="option.key === reaction"
                    @click="pick(option.key)"
                    @keydown.left.prevent="move($event, -1)"
                    @keydown.right.prevent="move($event, 1)"
                >
                    <span
                        class="pointer-events-none absolute -top-7 left-1/2 -translate-x-1/2 rounded-full bg-black/75 px-2 py-0.5 text-xs font-semibold text-white opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100"
                        aria-hidden="true"
                    >{{ option.label }}</span>

                    <ReactionIcon
                        :name="option.key"
                        class="size-9 transition-transform duration-150 group-hover:-translate-y-1 group-hover:scale-125 group-focus-visible:-translate-y-1 group-focus-visible:scale-125 sm:size-10"
                    />
                </button>
            </div>
        </Transition>
    </div>
</template>
