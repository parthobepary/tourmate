<script setup>
import SiteLayout from '@/Layouts/SiteLayout.vue';
import BlogCard from '@/Components/BlogCard.vue';
import EmptyState from '@/Components/EmptyState.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import { useLocale } from '@/Composables/useLocale';

defineProps({
    posts: { type: Object, required: true },
});

const { t } = useLocale();
</script>

<template>
    <SiteLayout :title="t('Blog')" :description="t('Routes, costs and advice for travelling in Bangladesh.')">
        <div v-if="posts.data.length" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <BlogCard v-for="post in posts.data" :key="post.id" :post="post" />
        </div>

        <EmptyState v-else :title="t('Nothing here yet')" :description="t('The first post is on its way.')" />

        <PaginationLinks class="mt-6" :paginator="posts" noun="posts" />
    </SiteLayout>
</template>
