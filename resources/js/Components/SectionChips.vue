<script setup>
/**
 * The row of shortcuts to the sections of the composer.
 *
 * A Facebook post offers its extras as a row of chips under the body.
 * Here each chip opens the matching section, so the traveller can jump
 * straight to the checklist without scrolling past the whole form.
 *
 * On a phone the row scrolls sideways rather than wrapping, so it never
 * makes the form taller.
 */
const props = defineProps({
    // The sections, each with a key, a label and an icon path.
    sections: { type: Array, required: true },
    // The key of the section that is currently open, if any.
    active: { type: String, default: null },
});

const emit = defineEmits(['select']);

function select(key) {
    emit('select', key);
}
</script>

<template>
    <div class="chip-row">
        <button
            v-for="section in props.sections"
            :key="section.key"
            type="button"
            class="chip"
            :class="props.active === section.key ? 'chip-active' : ''"
            :aria-pressed="props.active === section.key"
            @click="select(section.key)"
        >
            <svg
                class="size-4 shrink-0"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
                aria-hidden="true"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    :d="section.icon"
                />
            </svg>

            <span>{{ section.label }}</span>

            <span
                v-if="section.count"
                class="rounded-full bg-surface-sunken px-1.5 py-0.5 text-[11px] font-semibold text-ink-muted"
            >
                {{ section.count }}
            </span>
        </button>
    </div>
</template>
