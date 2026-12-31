<script setup>
import SiteLayout from '@/Layouts/SiteLayout.vue';
import RichText from '@/Components/RichText.vue';
import { useLocale } from '@/Composables/useLocale';
import policy from '@/lang/privacy';

defineProps({
    email: { type: String, default: null },
});

const { t, locale, date } = useLocale();
</script>

<template>
    <SiteLayout :title="t('Privacy policy')" :description="t('What we keep about you, who sees it, and how to remove it.')">
        <article class="card p-4 sm:p-10">
            <div class="mx-auto max-w-[44rem]">
                <p class="text-sm text-ink-muted">{{ t('Last changed') }} {{ date(policy.updated) }}</p>

                <RichText class="mt-4" :text="policy[locale]" />

                <p v-if="email" class="mt-6 text-ink">
                    {{ t('Email') }}: <a :href="`mailto:${email}`" class="link-brand">{{ email }}</a>
                </p>
            </div>
        </article>
    </SiteLayout>
</template>
