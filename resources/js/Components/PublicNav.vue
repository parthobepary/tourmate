<script setup>
import AppLogo from '@/Components/AppLogo.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    // The trip pages are wider than the default.
    wide: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const isLoggedIn = computed(() => Boolean(page.props.auth?.user));
</script>

<template>
    <div>
        <nav class="border-b border-line bg-surface-card">
            <div
                :class="wide ? 'max-w-6xl' : 'max-w-4xl'"
                class="mx-auto flex h-16 items-center justify-between px-4 sm:px-6 lg:px-8"
            >
                <Link :href="isLoggedIn ? route('dashboard') : '/'">
                    <AppLogo />
                </Link>

                <!-- The row never wraps. A link that breaks onto a second
                     line doubles the height of the bar on a phone. -->
                <div class="flex items-center gap-2 text-sm whitespace-nowrap sm:gap-4">
                    <slot name="links" />

                    <!-- The bus catalogue is public, so it is offered to
                         guests as well as signed-in travellers. It is hidden
                         on a phone, where the row would otherwise wrap — a
                         signed-in traveller has it in the tab bar, and a
                         guest reaches it from the home page. -->
                    <Link
                        :href="route('buses.index')"
                        class="hidden min-h-[2.5rem] items-center px-2 text-ink-muted transition-colors hover:text-ink sm:inline-flex"
                    >
                        Buses
                    </Link>

                    <!-- The place search is public too, for the same
                         reason. -->
                    <Link
                        :href="route('places.index')"
                        class="hidden min-h-[2.5rem] items-center px-2 text-ink-muted transition-colors hover:text-ink sm:inline-flex"
                    >
                        Places
                    </Link>

                    <!-- The accommodation search is public too. -->
                    <Link
                        :href="route('accommodations.index')"
                        class="hidden min-h-[2.5rem] items-center px-2 text-ink-muted transition-colors hover:text-ink sm:inline-flex"
                    >
                        Stay
                    </Link>

                    <!-- The feed is public too — a signed-out reader sees
                         the public posts and nothing else. -->
                    <Link
                        :href="route('posts.index')"
                        class="hidden min-h-[2.5rem] items-center px-2 text-ink-muted transition-colors hover:text-ink sm:inline-flex"
                    >
                        Feed
                    </Link>

                    <!-- The traveller directory. It is public too — every
                         profile in it is filtered by that person's own
                         discovery setting, so a traveller who has turned it
                         off is simply not in the list. -->
                    <Link
                        :href="route('partners.index')"
                        class="hidden min-h-[2.5rem] items-center px-2 text-ink-muted transition-colors hover:text-ink sm:inline-flex"
                    >
                        Travellers
                    </Link>

                    <!-- The guide search is public too. -->
                    <Link
                        :href="route('guides.index')"
                        class="hidden min-h-[2.5rem] items-center px-2 text-ink-muted transition-colors hover:text-ink sm:inline-flex"
                    >
                        Guides
                    </Link>

                    <template v-if="isLoggedIn">
                        <Link
                            :href="route('dashboard')"
                            class="inline-flex min-h-[2.5rem] items-center px-2 text-ink-muted transition-colors hover:text-ink"
                        >
                            Dashboard
                        </Link>
                    </template>

                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="inline-flex min-h-[2.5rem] items-center px-2 text-ink-muted transition-colors hover:text-ink"
                        >
                            Log in
                        </Link>

                        <Link :href="route('register')" class="btn-primary">
                            Register
                        </Link>
                    </template>
                </div>
            </div>
        </nav>

        <!-- The message the server sends back after something happens.
             It belongs under the bar, above the page. -->
        <div class="border-b border-line bg-surface-card">
            <div
                :class="wide ? 'max-w-6xl' : 'max-w-4xl'"
                class="mx-auto px-4 py-3 sm:px-6 lg:px-8"
            >
                <FlashMessage />
            </div>
        </div>
    </div>
</template>
