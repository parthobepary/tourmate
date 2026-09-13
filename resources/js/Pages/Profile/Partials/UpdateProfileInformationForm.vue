<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    genders: {
        type: Array,
        default: () => [],
    },
});

const user = usePage().props.auth.user;

const genderLabels = {
    male: 'Male',
    female: 'Female',
    other: 'Other',
};

const form = useForm({
    // Inertia cannot send files over PATCH, so the request is posted with a
    // spoofed method instead.
    _method: 'patch',
    name: user.name,
    email: user.email,
    bio: user.bio ?? '',
    phone: user.phone ?? '',
    gender: user.gender ?? '',
    city: user.city ?? '',
    avatar: null,
    remove_avatar: false,
});

const fileInput = ref(null);
const previewUrl = ref(null);

const shownAvatarUrl = computed(() => {
    if (previewUrl.value) {
        return previewUrl.value;
    }

    return form.remove_avatar ? null : user.avatar_url;
});

function pickAvatar(event) {
    const file = event.target.files?.[0];

    if (!file) {
        return;
    }

    form.avatar = file;
    form.remove_avatar = false;

    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }

    previewUrl.value = URL.createObjectURL(file);
}

function clearAvatar() {
    form.avatar = null;
    form.remove_avatar = true;

    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }

    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

function submit() {
    form.post(route('profile.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.avatar = null;
            form.remove_avatar = false;

            if (previewUrl.value) {
                URL.revokeObjectURL(previewUrl.value);
                previewUrl.value = null;
            }

            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
}
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900">
                Profile Information
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                This is what other travellers see when they look you up before a
                trip.
            </p>
        </header>

        <form @submit.prevent="submit" class="mt-6 space-y-6">
            <div>
                <InputLabel value="Photo" />

                <div class="mt-2 flex items-center gap-4">
                    <UserAvatar
                        :url="shownAvatarUrl"
                        :initials="user.initials"
                        :name="user.name"
                        size="lg"
                    />

                    <div class="flex flex-wrap items-center gap-2">
                        <SecondaryButton
                            type="button"
                            @click="fileInput?.click()"
                        >
                            Choose photo
                        </SecondaryButton>

                        <SecondaryButton
                            v-if="shownAvatarUrl"
                            type="button"
                            @click="clearAvatar"
                        >
                            Remove
                        </SecondaryButton>

                        <input
                            ref="fileInput"
                            type="file"
                            class="hidden"
                            accept="image/jpeg,image/png,image/webp"
                            @change="pickAvatar"
                        />
                    </div>
                </div>

                <p class="mt-2 text-xs text-gray-500">
                    JPG, PNG or WebP, up to 2MB. Cropped to a square.
                </p>

                <InputError class="mt-2" :message="form.errors.avatar" />
            </div>

            <div>
                <InputLabel for="name" value="Name" />

                <TextInput
                    id="name"
                    type="text"
                    class="mt-1 block w-full"
                    v-model="form.name"
                    required
                    autocomplete="name"
                />

                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Email" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <InputLabel for="city" value="City" />

                    <TextInput
                        id="city"
                        type="text"
                        class="mt-1 block w-full"
                        v-model="form.city"
                        placeholder="Dhaka"
                        autocomplete="address-level2"
                    />

                    <InputError class="mt-2" :message="form.errors.city" />
                </div>

                <div>
                    <InputLabel for="phone" value="Phone" />

                    <TextInput
                        id="phone"
                        type="text"
                        class="mt-1 block w-full"
                        v-model="form.phone"
                        placeholder="01XXXXXXXXX"
                        autocomplete="tel"
                    />

                    <p class="mt-1 text-xs text-gray-500">
                        Only shared with people on a trip with you.
                    </p>

                    <InputError class="mt-2" :message="form.errors.phone" />
                </div>
            </div>

            <div>
                <InputLabel for="gender" value="Gender" />

                <select
                    id="gender"
                    v-model="form.gender"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:max-w-xs"
                >
                    <option value="">Prefer not to say</option>
                    <option v-for="g in genders" :key="g" :value="g">
                        {{ genderLabels[g] ?? g }}
                    </option>
                </select>

                <InputError class="mt-2" :message="form.errors.gender" />
            </div>

            <div>
                <InputLabel for="bio" value="About you" />

                <textarea
                    id="bio"
                    v-model="form.bio"
                    rows="4"
                    maxlength="1000"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    placeholder="Where you've been, how you like to travel, anything a trip planner would want to know."
                ></textarea>

                <p class="mt-1 text-xs text-gray-500">
                    {{ form.bio.length }} / 1000
                </p>

                <InputError class="mt-2" :message="form.errors.bio" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-sm text-gray-800">
                    Your email address is unverified.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">Save</PrimaryButton>

                <Link
                    :href="route('profile.show', user.id)"
                    class="text-sm text-gray-600 underline hover:text-gray-900"
                >
                    View public profile
                </Link>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm text-gray-600"
                    >
                        Saved.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
