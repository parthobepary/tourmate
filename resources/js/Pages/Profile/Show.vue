<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    profile: {
        type: Object,
        required: true,
    },
    trips: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));

const joined = computed(() => {
    if (!props.profile.joined_at) {
        return null;
    }

    return new Date(props.profile.joined_at).toLocaleDateString(undefined, {
        month: 'long',
        year: 'numeric',
    });
});
</script>

<template>
    <Head :title="profile.name" />

    <div class="min-h-screen bg-gray-100">
        <nav class="border-b border-gray-100 bg-white">
            <div class="mx-auto flex h-16 max-w-4xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <Link :href="isLoggedIn ? route('dashboard') : '/'">
                    <ApplicationLogo class="block h-9 w-auto fill-current text-gray-800" />
                </Link>

                <div class="flex items-center gap-4 text-sm">
                    <Link
                        v-if="isLoggedIn"
                        :href="route('dashboard')"
                        class="text-gray-600 hover:text-gray-900"
                    >
                        Dashboard
                    </Link>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="text-gray-600 hover:text-gray-900"
                        >
                            Log in
                        </Link>
                        <Link
                            :href="route('register')"
                            class="rounded-md bg-gray-800 px-3 py-2 text-white hover:bg-gray-700"
                        >
                            Register
                        </Link>
                    </template>
                </div>
            </div>
        </nav>

        <main class="py-12">
            <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div class="bg-white p-6 shadow sm:rounded-lg sm:p-8">
                    <div class="flex flex-col gap-6 sm:flex-row sm:items-start">
                        <UserAvatar
                            :url="profile.avatar_url"
                            :initials="profile.initials"
                            :name="profile.name"
                            size="xl"
                        />

                        <div class="min-w-0 flex-1">
                            <h1 class="text-2xl font-semibold text-gray-900">
                                {{ profile.name }}
                            </h1>

                            <dl class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-sm text-gray-600">
                                <div v-if="profile.city" class="flex gap-1">
                                    <dt class="sr-only">City</dt>
                                    <dd>{{ profile.city }}</dd>
                                </div>
                                <div v-if="joined" class="flex gap-1">
                                    <dt>Joined</dt>
                                    <dd>{{ joined }}</dd>
                                </div>
                            </dl>

                            <p
                                v-if="profile.bio"
                                class="mt-4 whitespace-pre-line text-gray-700"
                            >
                                {{ profile.bio }}
                            </p>
                            <p v-else class="mt-4 text-sm italic text-gray-500">
                                {{ profile.name }} hasn't written anything yet.
                            </p>

                            <Link
                                v-if="profile.is_own_profile"
                                :href="route('profile.edit')"
                                class="mt-4 inline-block text-sm text-gray-600 underline hover:text-gray-900"
                            >
                                Edit your profile
                            </Link>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-6 shadow sm:rounded-lg sm:p-8">
                    <h2 class="text-lg font-medium text-gray-900">Trips</h2>

                    <p v-if="trips.length === 0" class="mt-2 text-sm text-gray-600">
                        No trips yet.
                    </p>
                </div>
            </div>
        </main>
    </div>
</template>
