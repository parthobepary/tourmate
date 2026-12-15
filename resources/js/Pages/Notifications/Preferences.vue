<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({
    // The list of categories with the person's current switches.
    preferences: {
        type: Array,
        required: true,
    },
    categories: {
        type: Object,
        default: () => ({}),
    },
    email_categories: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    preferences: props.preferences.reduce((accumulator, category) => {
        accumulator[category.key] = {
            in_app: category.in_app,
            email: category.email,
        };

        return accumulator;
    }, {}),
});

function save() {
    form.patch('/notifications/preferences');
}
</script>

<template>
    <Head title="Notification settings" />

    <AuthenticatedLayout>
        <div class="page-gutter page-body">
            <div class="mx-auto max-w-2xl">
                <h1 class="page-title">Notification settings</h1>

                <p class="mt-2 text-sm text-ink-muted">
                    Everything is on unless you turn it off. A category you turn
                    off stops new notifications; the ones you already have are
                    still yours and stay in your list.
                </p>

                <form
                    class="mt-6 space-y-3"
                    @submit.prevent="save"
                >
                    <div
                        v-for="category in preferences"
                        :key="category.key"
                        class="card p-4"
                    >
                        <p class="section-title">{{ category.label }}</p>

                        <div class="mt-3 space-y-3">
                            <label class="flex items-start gap-3">
                                <input
                                    v-model="form.preferences[category.key].in_app"
                                    type="checkbox"
                                    class="mt-0.5 size-4 shrink-0 rounded border-line text-brand-600 focus:ring-brand-500"
                                >
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium text-ink">
                                        In the app
                                    </span>
                                    <span class="block text-xs text-ink-muted">
                                        A bell appears and the notification is kept
                                        in your list.
                                    </span>
                                </span>
                            </label>

                            <label class="flex items-start gap-3">
                                <input
                                    v-model="form.preferences[category.key].email"
                                    type="checkbox"
                                    class="mt-0.5 size-4 shrink-0 rounded border-line text-brand-600 focus:ring-brand-500"
                                >
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium text-ink">
                                        By email
                                    </span>
                                    <span class="block text-xs text-ink-muted">
                                        <template v-if="email_categories.includes(category.key)">
                                            An email is sent as well. An email
                                            reaches a phone that is not looking at
                                            the app.
                                        </template>
                                        <template v-else>
                                            Not offered for this kind of thing —
                                            there is nothing here worth an email.
                                        </template>
                                    </span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div
                        v-if="form.errors"
                        class="flash-message flash-error"
                    >
                        <p class="text-sm">
                            {{ Object.values(form.errors)[0] }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="btn-primary"
                            :disabled="form.processing"
                        >
                            {{ form.processing ? 'Saving…' : 'Save settings' }}
                        </button>

                        <Link
                            :href="route('notifications.index')"
                            class="btn-ghost"
                        >
                            Back to notifications
                        </Link>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
