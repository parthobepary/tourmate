<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: String,
    },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <GuestLayout
        title="Verify your email"
        subtitle="Click the link we just emailed you so we can confirm your address."
    >
        <Head title="Email Verification" />

        <div
            class="mb-5 text-sm font-medium text-success-600"
            v-if="verificationLinkSent"
        >
            A new verification link has been sent to the email address you
            provided during registration.
        </div>

        <form @submit.prevent="submit">
            <PrimaryButton
                class="w-full"
                :class="{ 'opacity-25': form.processing }"
                :disabled="form.processing"
            >
                Resend verification email
            </PrimaryButton>
        </form>

        <p class="mt-6 text-center text-sm text-ink-muted">
            <Link
                :href="route('logout')"
                method="post"
                as="button"
                class="link-brand"
            >
                Log out
            </Link>
        </p>
    </GuestLayout>
</template>
