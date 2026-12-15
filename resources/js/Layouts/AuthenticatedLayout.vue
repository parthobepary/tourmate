<script setup>
import { provide, ref, watch } from 'vue';
import AppSideNav from '@/Components/AppSideNav.vue';
import AppTopBar from '@/Components/AppTopBar.vue';
import BottomTabBar from '@/Components/BottomTabBar.vue';
import FlashMessage from '@/Components/FlashMessage.vue';

// The width of the page heading.
//
// The heading has to sit on the same column as the content below it, or
// the title floats off to one side while the cards it belongs to are
// narrow and centred. The page says how wide its body is and the
// heading follows it.
const headerWidth = ref('max-w-7xl');

provide('header-width', headerWidth);

// Pages like the chat room manage their own scrolling and want the full
// height of the window. On a phone such a page has the whole screen to
// itself: its own heading is the top bar.
const props = defineProps({
    fullHeight: {
        type: Boolean,
        default: false,
    },
    // Whether the tab bar is drawn at the bottom of a phone.
    showTabBar: {
        type: Boolean,
        default: true,
    },
    // The width of the heading, for the pages that draw their own
    // heading instead of using the shared one.
    headerWidth: {
        type: String,
        default: null,
    },
});

// The prop wins over the width the heading reported, because the page
// said so directly.
watch(
    () => props.headerWidth,
    (width) => {
        if (width) {
            headerWidth.value = width;
        }
    },
    { immediate: true },
);
</script>

<template>
    <div
        class="bg-surface-page"
        :class="fullHeight ? 'flex h-dvh flex-col overflow-hidden' : 'flex min-h-dvh flex-col'"
    >
        <AppTopBar :hide-on-phone="fullHeight" />

        <FlashMessage floating />

        <div
            class="flex flex-1"
            :class="fullHeight ? 'min-h-0' : ''"
        >
            <AppSideNav v-if="! fullHeight" />

            <!-- With a rail, the page and the rail are one centred group:
                 the rail stands beside the page, not at the far edge of
                 the window. -->
            <div
                class="flex min-w-0 flex-1"
                :class="[fullHeight ? 'min-h-0' : '', $slots.rail ? 'justify-center' : '']"
            >
                <div
                    class="flex min-w-0 flex-1 flex-col"
                    :class="[fullHeight ? 'min-h-0' : '', $slots.rail ? 'xl:max-w-[42.5rem]' : '']"
                >
                    <header
                        v-if="$slots.header"
                        class="shrink-0"
                        :class="fullHeight ? 'bg-surface-card shadow-bar' : ''"
                    >
                        <div
                            class="mx-auto w-full px-3 sm:px-4 lg:px-6"
                            :class="[headerWidth, fullHeight ? 'py-2' : 'pt-4 sm:pt-6']"
                        >
                            <slot name="header" />
                        </div>
                    </header>

                    <!-- An ordinary page grows and the window scrolls. Only a
                         full-height page, like the chat room, scrolls inside
                         itself. -->
                    <main
                        class="flex-1"
                        :class="fullHeight ? 'flex min-h-0 flex-col overflow-hidden' : ''"
                    >
                        <slot />
                    </main>
                </div>

                <!-- What stands to the right of the page on a wide screen. -->
                <aside
                    v-if="$slots.rail"
                    class="sticky top-14 hidden max-h-[calc(100dvh-3.5rem)] w-80 shrink-0 self-start overflow-y-auto py-5 pl-1 pr-4 [scrollbar-width:thin] xl:block"
                >
                    <slot name="rail" />
                </aside>
            </div>
        </div>

        <!-- The bar takes its own room rather than floating over the
             page, and sticky keeps it on screen while the window
             scrolls. -->
        <BottomTabBar
            v-if="props.showTabBar && ! fullHeight"
            class="sticky bottom-0 z-sheet shrink-0"
        />
    </div>
</template>
