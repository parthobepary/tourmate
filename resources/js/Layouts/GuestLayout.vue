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
    <div class="flex min-h-screen bg-surface-page">
        <!-- The brand panel. Hidden on small screens, where the compact
             wordmark above the form does the job instead. -->
        <div
            class="relative hidden w-1/2 flex-col justify-between overflow-hidden bg-brand-600 p-12 lg:flex xl:w-[55%]"
        >
            <div
                class="pointer-events-none absolute -left-24 -top-24 h-96 w-96 rounded-full bg-brand-500/40 blur-3xl"
            />
            <div
                class="pointer-events-none absolute -bottom-32 -right-16 h-96 w-96 rounded-full bg-brand-700/50 blur-3xl"
            />

            <Link href="/" class="relative inline-flex items-center gap-3 text-white">
                <span
                    class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15 ring-1 ring-inset ring-white/25"
                >
                    <ApplicationLogo class="h-7 w-7" />
                </span>

                <span class="text-xl font-extrabold tracking-tight">
                    Tour<span class="text-brand-100">Mate</span>
                </span>
            </Link>

            <div class="relative max-w-md">
                <h2 class="text-3xl font-bold leading-tight tracking-tight text-white xl:text-4xl">
                    Find the people already planning the trip.
                </h2>

                <p class="mt-4 text-brand-50/90">
                    Post the trip you have in mind, meet travellers who want the
                    same route, and plan the details together in one group chat.
                </p>

                <ul class="mt-8 space-y-3 text-sm text-white">
                    <li class="flex items-start gap-3">
                        <svg
                            class="mt-0.5 h-5 w-5 shrink-0"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2.5"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M5 13l4 4L19 7"
                            />
                        </svg>
                        <span>Post a trip in under a minute</span>
                    </li>

                    <li class="flex items-start gap-3">
                        <svg
                            class="mt-0.5 h-5 w-5 shrink-0"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2.5"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M5 13l4 4L19 7"
                            />
                        </svg>
                        <span>Choose who you travel with</span>
                    </li>

                    <li class="flex items-start gap-3">
                        <svg
                            class="mt-0.5 h-5 w-5 shrink-0"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2.5"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M5 13l4 4L19 7"
                            />
                        </svg>
                        <span>Sort dates, budget and seats in one chat</span>
                    </li>
                </ul>
            </div>

            <p class="relative text-xs text-brand-100/80">
                Built for travellers, not for tour operators.
            </p>
        </div>

        <!-- The form column. -->
        <div class="flex w-full flex-col justify-center px-6 py-12 sm:px-12 lg:w-1/2 xl:w-[45%]">
            <div class="mx-auto w-full max-w-sm">
                <Link href="/" class="mb-8 inline-flex items-center gap-2.5 lg:hidden">
                    <span
                        class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-700"
                    >
                        <ApplicationLogo class="h-6 w-6" />
                    </span>

                    <span class="text-lg font-extrabold tracking-tight text-ink">
                        Tour<span class="text-brand-700">Mate</span>
                    </span>
                </Link>

                <div v-if="title" class="mb-7">
                    <h1 class="text-2xl font-bold tracking-tight text-ink">
                        {{ title }}
                    </h1>

                    <p v-if="subtitle" class="mt-2 text-sm text-ink-muted">
                        {{ subtitle }}
                    </p>
                </div>

                <!-- The message the server sends back after something
                     happens — a password reset link, a confirmation. -->
                <div class="mb-6">
                    <FlashMessage />
                </div>

                <slot />
            </div>
        </div>
    </div>
</template>
