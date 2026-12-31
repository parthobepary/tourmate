<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PublicNav from '@/Components/PublicNav.vue';
import SiteFooter from '@/Components/SiteFooter.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * A page anybody may open: inside the app for somebody who is signed
 * in, and under the public bar for everybody else.
 */
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
    // A page that draws its own heading still needs the title for the tab.
    hideHeading: { type: Boolean, default: false },
});

const isLoggedIn = computed(() => Boolean(usePage().props.auth?.user));
</script>

<template>
    <Head :title="title" />

    <AuthenticatedLayout v-if="isLoggedIn">
        <template v-if="! hideHeading" #header>
            <PageHeader :title="title" :description="description" width="max-w-6xl">
                <slot name="actions" />
            </PageHeader>
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-6xl page-gutter">
                <slot />
            </div>
        </div>

        <SiteFooter />
    </AuthenticatedLayout>

    <div v-else class="flex min-h-screen flex-col bg-surface-page">
        <PublicNav />

        <div class="page-body flex-1">
            <div class="mx-auto max-w-6xl page-gutter">
                <PageHeader v-if="! hideHeading" class="mb-5" :title="title" :description="description">
                    <slot name="actions" />
                </PageHeader>

                <slot />
            </div>
        </div>

        <SiteFooter />
    </div>
</template>
