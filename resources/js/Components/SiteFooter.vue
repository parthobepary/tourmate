<script setup>
import AppLogo from '@/Components/AppLogo.vue';
import LanguageSwitch from '@/Components/LanguageSwitch.vue';
import { useLocale } from '@/Composables/useLocale';
import { Link } from '@inertiajs/vue3';

const { t } = useLocale();

const columns = [
    {
        title: 'Explore',
        links: [
            { label: 'Destinations', route: 'destinations.index' },
            { label: 'Trips', route: 'tours.index' },
            { label: 'Guides', route: 'guides.index' },
            { label: 'Stay', route: 'accommodations.index' },
        ],
    },
    {
        title: 'Take part',
        links: [
            { label: 'Add a place', route: 'destinations.create' },
            { label: 'Become a guide', route: 'guides.owner.index' },
            { label: 'List your hotel', route: 'accommodations.provider.create' },
            { label: 'Submit an ad', route: 'promotions.index' },
        ],
    },
    {
        title: 'Pothik',
        links: [
            { label: 'About', route: 'about' },
            { label: 'Blog', route: 'blog.index' },
            { label: 'Shop', route: 'shop.index' },
            { label: 'Contact', route: 'contact' },
            { label: 'Privacy policy', route: 'privacy' },
        ],
    },
];
</script>

<template>
    <footer class="mt-8 border-t border-line bg-surface-card">
        <div class="mx-auto grid max-w-6xl grid-cols-2 gap-x-6 gap-y-8 px-4 py-10 sm:grid-cols-[1.4fr_1fr_1fr_1fr] lg:px-6">
            <div class="col-span-2 sm:col-span-1">
                <AppLogo />

                <p class="mt-3 max-w-[16rem] text-sm text-ink-muted">
                    {{ t('Find people to travel with, and the places worth going to.') }}
                </p>

                <LanguageSwitch class="mt-4" />
            </div>

            <nav v-for="column in columns" :key="column.title" :aria-label="t(column.title)">
                <h2 class="text-sm font-semibold text-ink">{{ t(column.title) }}</h2>

                <ul class="mt-2">
                    <li v-for="link in column.links" :key="link.route">
                        <Link :href="route(link.route)" class="inline-block py-1.5 text-sm text-ink-muted hover:text-brand-700">
                            {{ t(link.label) }}
                        </Link>
                    </li>
                </ul>
            </nav>
        </div>
    </footer>
</template>
