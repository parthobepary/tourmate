<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <GuestLayout
        title="Forgot your password?"
        subtitle="Tell us your email address and we will send you a link to choose a new one."
    >
        <Head title="Forgot Password" />

        <div
            v-if="status"
            class="mb-5 text-sm font-medium text-success-600"
        >
            {{ status }}
        </div>

        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Email" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1.5 block w-full"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <PrimaryButton
                class="w-full"
                :class="{ 'opacity-25': form.processing }"
                :disabled="form.processing"
            >
                Email password reset link
            </PrimaryButton>
        </form>

        <p class="mt-6 text-center text-sm text-ink-muted">
            Remembered it?
            <Link
                :href="route('login')"
                class="link-brand inline-flex min-h-[2rem] items-center"
            >
                Back to log in
            </Link>
        </p>
    </GuestLayout>
</template>
