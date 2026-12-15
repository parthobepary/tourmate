<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PostForm from '@/Pages/TravelPosts/Partials/PostForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    trips: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <Head title="Write a post" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Write a post"
                description="Share a story or a set of photographs from a trip you took."
                width="max-w-2xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-2xl page-gutter">
                <Card>
                    <PostForm
                        :trips="trips"
                        :submit-url="route('posts.store')"
                    />
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
