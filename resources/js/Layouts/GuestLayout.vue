<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import { Link } from '@inertiajs/vue3';

defineProps({
    title: {
        type: String,
        default: null,
    },
    subtitle: {
        type: String,
        default: null,
    },
});
</script>

<template>
    <div class="flex min-h-dvh items-center justify-center bg-surface-page px-4 py-10">
        <div class="grid w-full max-w-5xl items-center gap-8 lg:grid-cols-2 lg:gap-16">
            <div class="text-center lg:pb-24 lg:text-left">
                <Link
                    href="/"
                    class="inline-flex items-center gap-2 text-4xl font-extrabold tracking-tight text-brand-600 lg:text-6xl"
                >
                    <ApplicationLogo class="size-10 lg:size-14" />
                    TourMate
                </Link>

                <p class="mx-auto mt-3 hidden max-w-md text-2xl leading-8 text-ink sm:block lg:mx-0">
                    Find the people already planning the trip, and plan the
                    rest together.
                </p>
            </div>

            <div class="mx-auto w-full max-w-[25rem]">
                <FlashMessage class="mb-4" />

                <div class="rounded-lg bg-surface-card p-5 shadow-raised">
                    <div v-if="title" class="mb-5 text-center">
                        <h1 class="text-2xl font-bold text-ink">{{ title }}</h1>

                        <p v-if="subtitle" class="mt-1 text-[15px] text-ink-muted">
                            {{ subtitle }}
                        </p>
                    </div>

                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
