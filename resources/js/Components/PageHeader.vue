<script setup>
import { inject, onMounted, watch } from 'vue';

/**
 * The heading of a page: the title, what the page is, and the action
 * that belongs with it.
 */
const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: null,
    },
    // How wide the page's body is.
    //
    // The heading sits on the same column as the content below it, so
    // the title lines up with the first card rather than floating off
    // to one side of a bar twice as wide as the page. The width is
    // given to the layout, which is what draws the bar.
    width: {
        type: String,
        default: null,
    },
});

// The layout that holds the bar the heading sits in.
const headerWidth = inject('header-width', null);

function reportWidth() {
    if (headerWidth && props.width) {
        headerWidth.value = props.width;
    }
}

onMounted(reportWidth);

// The page can change its width while it is open, so the bar follows.
watch(() => props.width, reportWidth);
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
        <div class="min-w-0">
            <h1 class="page-title">{{ title }}</h1>

            <!-- The description can be plain text or a slot, for the
                 pages whose description is a link. -->
            <p
                v-if="description || $slots.description"
                class="mt-0.5 hidden text-[15px] text-ink-muted sm:block"
            >
                <slot name="description">{{ description }}</slot>
            </p>
        </div>

        <div v-if="$slots.default" class="flex flex-wrap items-center gap-2">
            <slot />
        </div>
    </div>
</template>
