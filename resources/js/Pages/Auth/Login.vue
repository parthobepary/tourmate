<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout
        title="Welcome back"
        subtitle="Log in to see the trips you are planning with."
    >
        <Head title="Log in" />

        <div v-if="status" class="mb-5 text-sm font-medium text-success-600">
            {{ status }}
        </div>

        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Email or mobile number" />

                <TextInput
                    id="email"
                    type="text"
                    inputmode="email"
                    autocapitalize="none"
                    class="mt-1.5 block w-full"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <div class="flex items-baseline justify-between gap-3">
                    <InputLabel for="password" value="Password" />

                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="inline-flex min-h-[2rem] items-center text-xs font-medium text-brand-700 underline-offset-2 hover:text-brand-800 hover:underline"
                    >
                        Forgot your password?
                    </Link>
                </div>

                <TextInput
                    id="password"
                    type="password"
                    class="mt-1.5 block w-full"
                    v-model="form.password"
                    required
                    autocomplete="current-password"
                />

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <label class="flex min-h-[2rem] cursor-pointer items-center gap-2">
                <Checkbox name="remember" v-model:checked="form.remember" />
                <span class="text-sm text-ink-muted">Remember me</span>
            </label>

            <PrimaryButton
                class="w-full"
                :class="{ 'opacity-25': form.processing }"
                :disabled="form.processing"
            >
                Log in
            </PrimaryButton>
        </form>

        <p class="mt-6 text-center text-sm text-ink-muted">
            New to TourMate?
            <Link
                :href="route('register')"
                class="link-brand inline-flex min-h-[2rem] items-center"
            >
                Create an account
            </Link>
        </p>
    </GuestLayout>
</template>
