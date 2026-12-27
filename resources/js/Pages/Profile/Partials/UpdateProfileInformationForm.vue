<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { useImagePreview } from '@/Composables/useImagePreview';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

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

const {
    fileInput,
    shownUrl: previewUrl,
    pick: pickFile,
    clear: clearFile,
} = useImagePreview(form, 'avatar', user.avatar_url);

const shownAvatarUrl = computed(() =>
    form.remove_avatar ? null : previewUrl.value,
);

function pickAvatar(event) {
    pickFile(event);
    form.remove_avatar = false;
}

function clearAvatar() {
    clearFile();
    form.remove_avatar = true;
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
        <!-- The traveller's own identity, at the top of the form. Without
             it the page is a bare list of inputs, and there is nothing to
             say whose profile is being edited. -->
        <div class="mb-6 flex items-center gap-4 rounded-card bg-surface-sunken p-4">
            <UserAvatar
                :url="shownAvatarUrl"
                :initials="user.initials"
                :name="user.name"
                size="lg"
            />

            <div class="min-w-0 flex-1">
                <p class="truncate font-semibold text-ink">
                    {{ user.name }}
                </p>

                <p class="truncate text-sm text-ink-muted">
                    {{ user.email }}
                </p>

                <p
                    v-if="user.city"
                    class="mt-0.5 truncate text-xs text-ink-faint"
                >
                    {{ user.city }}
                </p>
            </div>

            <Link
                :href="route('profile.show', user.uuid)"
                class="inline-flex min-h-[2.5rem] shrink-0 items-center rounded-lg px-3 text-sm font-medium text-brand-700 hover:bg-brand-50 hover:text-brand-800"
            >
                View
            </Link>
        </div>

        <header>
            <h2 class="text-lg font-semibold text-ink">
                Profile Information
            </h2>

            <p class="mt-1 text-sm text-ink-muted">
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

                <p class="hint">
                    JPG, PNG or WebP, up to 2MB. Cropped to a square.
                </p>

                <InputError class="mt-2" :message="form.errors.avatar" />
            </div>

            <div>
                <InputLabel for="name" value="Name" />

                <TextInput
                    id="name"
                    type="text"
                    class="input mt-1.5"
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
                    class="input mt-1.5"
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
                        class="input mt-1.5"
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
                        class="input mt-1.5"
                        v-model="form.phone"
                        placeholder="01XXXXXXXXX"
                        autocomplete="tel"
                    />

                    <p class="hint">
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
                    class="input mt-1.5 sm:max-w-xs"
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
                    class="input mt-1.5"
                    placeholder="Where you've been, how you like to travel, anything a trip planner would want to know."
                ></textarea>

                <p class="hint">
                    {{ form.bio.length }} / 1000
                </p>

                <InputError class="mt-2" :message="form.errors.bio" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-sm text-ink">
                    Your email address is unverified.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="inline-flex min-h-[2rem] items-center text-sm font-medium text-brand-700 underline-offset-2 hover:text-brand-800 hover:underline"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-success-600"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">
                    {{ form.processing ? 'Saving…' : 'Save' }}
                </PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm text-ink-muted"
                    >
                        Saved.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
