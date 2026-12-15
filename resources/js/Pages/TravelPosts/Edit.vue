<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import PostForm from '@/Pages/TravelPosts/Partials/PostForm.vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    post: {
        type: Object,
        required: true,
    },
    trips: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <Head title="Edit post" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Edit post"
                description="Change what you wrote, the photographs, or who can read it."
                width="max-w-2xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-2xl page-gutter">
                <Card>
                    <PostForm
                        :post="post"
                        :trips="trips"
                        :submit-url="route('posts.update', post.id)"
                        method="patch"
                    />
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
