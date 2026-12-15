<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
});

// The framework's default rule is a minimum of eight characters. The hint
// says exactly that, so the copy never promises more than the server
// enforces.
const passwordHint = computed(() => {
    const length = form.password.length;

    if (length === 0) {
        return 'At least 8 characters.';
    }

    if (length < 8) {
        return `${8 - length} more character${8 - length === 1 ? '' : 's'} needed.`;
    }

    return 'Long enough.';
});

const passwordsMatch = computed(
    () =>
        form.password_confirmation.length > 0 &&
        form.password === form.password_confirmation,
);

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout
        title="Create your account"
        subtitle="Join trips, meet your travel crew, and plan it all together."
    >
        <Head title="Register" />

        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <InputLabel for="name" value="Name" />

                <TextInput
                    id="name"
                    type="text"
                    class="mt-1.5 block w-full"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />

                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Email" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1.5 block w-full"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="phone" value="Mobile number" />

                <TextInput
                    id="phone"
                    type="tel"
                    inputmode="tel"
                    class="mt-1.5 block w-full"
                    v-model="form.phone"
                    placeholder="01XXXXXXXXX"
                    maxlength="32"
                    required
                    autocomplete="tel"
                />

                <p class="hint">Never shown on your profile.</p>

                <InputError class="mt-2" :message="form.errors.phone" />
            </div>

            <div>
                <InputLabel for="password" value="Password" />

                <TextInput
                    id="password"
                    type="password"
                    class="mt-1.5 block w-full"
                    v-model="form.password"
                    required
                    autocomplete="new-password"
                />

                <p class="hint">{{ passwordHint }}</p>

                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div>
                <InputLabel
                    for="password_confirmation"
                    value="Confirm Password"
                />

                <TextInput
                    id="password_confirmation"
                    type="password"
                    class="mt-1.5 block w-full"
                    v-model="form.password_confirmation"
                    required
                    autocomplete="new-password"
                />

                <p
                    v-if="passwordsMatch"
                    class="hint flex items-center gap-1 text-success-600"
                >
                    <svg
                        class="h-4 w-4"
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
                    Passwords match.
                </p>

                <InputError
                    class="mt-2"
                    :message="form.errors.password_confirmation"
                />
            </div>

            <PrimaryButton
                class="w-full"
                :class="{ 'opacity-25': form.processing }"
                :disabled="form.processing"
            >
                Create account
            </PrimaryButton>
        </form>

        <p class="mt-6 text-center text-sm text-ink-muted">
            Already have an account?
            <Link
                :href="route('login')"
                class="link-brand inline-flex min-h-[2rem] items-center"
            >
                Log in
            </Link>
        </p>
    </GuestLayout>
</template>
