<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ModerationNav from '@/Components/ModerationNav.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import { useLocale } from '@/Composables/useLocale';
import { Head, router } from '@inertiajs/vue3';

defineProps({
    messages: { type: Object, required: true },
});

const { date } = useLocale();

function toggle(message) {
    router.patch(route('moderation.messages.update', message.id), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Messages" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader title="Messages" description="What people sent from the contact page." width="max-w-5xl" />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-5xl space-y-5 page-gutter">
                <ModerationNav />

                <article v-for="message in messages.data" :key="message.id" class="card p-4 sm:p-5" :class="message.handled_at ? 'opacity-60' : ''">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">{{ message.subject || 'No subject' }}</p>
                            <p class="text-sm text-ink-muted">
                                {{ message.name }}, <a :href="`mailto:${message.email}`" class="link-brand">{{ message.email }}</a>, {{ date(message.created_at) }}
                            </p>
                        </div>

                        <button type="button" class="btn-secondary" @click="toggle(message)">
                            {{ message.handled_at ? 'Not done yet' : 'Done' }}
                        </button>
                    </div>

                    <p class="mt-3 whitespace-pre-line break-words text-[15px] text-ink">{{ message.body }}</p>
                </article>

                <p v-if="! messages.data.length" class="card p-8 text-center text-sm text-ink-muted">No messages.</p>

                <PaginationLinks :paginator="messages" noun="messages" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
