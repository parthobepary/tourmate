<script setup>
import SiteLayout from '@/Layouts/SiteLayout.vue';
import AppIcon from '@/Components/AppIcon.vue';
import { useLocale } from '@/Composables/useLocale';
import { Link } from '@inertiajs/vue3';

const { t } = useLocale();

const parts = [
    { icon: 'people', title: 'Company for the road', text: 'Post the trip you are planning, or ask to join one. The person who planned it decides who comes.' },
    { icon: 'trips', title: 'A plan everybody can see', text: 'The days, the jobs, the packing list, the group chat and the shared costs stay in one place.' },
    { icon: 'place', title: 'Places written up by people who went', text: 'Anybody can add a place or something to one. A moderator reads it before it goes up.' },
    { icon: 'guide', title: 'Guides and places to stay', text: 'Local guides and hotel owners list themselves. We check the listing, not the person, so still use your own judgement.' },
    { icon: 'shield', title: 'Help close by', text: 'Emergency numbers, check-ins and a help button that tells the people you chose.' },
];
</script>

<template>
    <SiteLayout :title="t('About Pothik')" hide-heading>
        <section class="rounded-2xl bg-brand-800 px-5 py-12 text-white sm:px-12 sm:py-16">
            <h1 class="max-w-2xl text-balance text-3xl font-bold leading-tight sm:text-5xl">
                {{ t('A pothik is somebody on the way.') }}
            </h1>
            <p class="mt-4 max-w-xl text-lg text-brand-100">
                {{ t('We built Pothik for the trip that never happens because nobody else was free, and for the place that is hard to find anything about.') }}
            </p>
        </section>

        <section class="card mt-5 p-5 sm:p-10">
            <h2 class="text-2xl font-bold text-ink">{{ t('What you can do here') }}</h2>

            <dl class="mt-6 grid gap-x-10 gap-y-7 md:grid-cols-2">
                <div v-for="part in parts" :key="part.title" class="flex gap-4">
                    <AppIcon :name="part.icon" class="mt-0.5 shrink-0 text-brand-600" />
                    <div>
                        <dt class="font-semibold text-ink">{{ t(part.title) }}</dt>
                        <dd class="mt-1 text-[15px] leading-relaxed text-ink-muted">{{ t(part.text) }}</dd>
                    </div>
                </div>
            </dl>

            <div class="mt-10 flex flex-wrap gap-3 border-t border-line pt-6">
                <Link :href="route('destinations.create')" class="btn-primary">{{ t('Add a place') }}</Link>
                <Link :href="route('contact')" class="btn-secondary">{{ t('Contact') }}</Link>
            </div>
        </section>
    </SiteLayout>
</template>
