<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ModerationNav from '@/Components/ModerationNav.vue';
import PageHeader from '@/Components/PageHeader.vue';
import FormField from '@/Components/FormField.vue';
import PaginationLinks from '@/Components/PaginationLinks.vue';
import { useLocale } from '@/Composables/useLocale';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    posts: { type: Object, required: true },
});

const { date } = useLocale();

// The post in the form: null when it is closed, {} for a new one.
const editing = ref(null);
// The post whose Remove was pressed once.
const confirming = ref(null);

const form = useForm({ title: '', excerpt: '', body: '', published: true, photo: null });

function open(post = {}) {
    editing.value = post;
    form.clearErrors();
    form.title = post.title ?? '';
    form.excerpt = post.excerpt ?? '';
    form.body = post.body ?? '';
    form.published = post.id ? Boolean(post.published_at) : true;
    form.photo = null;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function submit() {
    const id = editing.value.id;

    form.transform((data) => ({ ...data, published: data.published ? 1 : 0, ...(id ? { _method: 'patch' } : {}) }))
        .post(id ? route('moderation.blog.update', id) : route('moderation.blog.store'), {
            preserveScroll: true,
            onSuccess: () => { editing.value = null; },
        });
}

function remove(post) {
    if (confirming.value !== post.id) {
        confirming.value = post.id;

        return;
    }

    router.delete(route('moderation.blog.destroy', post.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="Blog" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader title="Blog" description="Write a post, or change one." width="max-w-5xl" />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-5xl space-y-5 page-gutter">
                <ModerationNav />

                <button v-if="! editing" type="button" class="btn-primary" @click="open()">Write a post</button>

                <form v-else :key="editing.id ?? 'new'" class="card space-y-4 p-4 sm:p-6" @submit.prevent="submit">
                    <FormField v-slot="{ id }" label="Title" :error="form.errors.title">
                        <input :id="id" v-model="form.title" type="text" class="input" maxlength="200" required>
                    </FormField>

                    <FormField v-slot="{ id }" label="Short description" :error="form.errors.excerpt" hint="Shown on the card.">
                        <textarea :id="id" v-model="form.excerpt" rows="2" class="input" maxlength="300" required />
                    </FormField>

                    <FormField v-slot="{ id }" label="Text" :error="form.errors.body" hint="Start a line with ## for a heading, or with - for a list.">
                        <textarea :id="id" v-model="form.body" rows="16" class="input leading-relaxed" minlength="50" required />
                    </FormField>

                    <FormField v-slot="{ id }" label="Cover photo" optional :error="form.errors.photo">
                        <input :id="id" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm" @change="form.photo = $event.target.files[0] ?? null">
                    </FormField>

                    <label class="flex min-h-[2.5rem] items-center gap-2.5 text-sm text-ink">
                        <input v-model="form.published" type="checkbox" class="size-4 rounded border-line-strong text-brand-600">
                        Show it on the site
                    </label>

                    <div class="flex gap-2">
                        <button type="submit" class="btn-primary" :disabled="form.processing">Save</button>
                        <button type="button" class="btn-secondary" @click="editing = null">Cancel</button>
                    </div>
                </form>

                <ul class="space-y-3">
                    <li v-for="post in posts.data" :key="post.id" class="card flex flex-wrap items-center gap-3 p-4">
                        <div class="min-w-0 flex-1 basis-56">
                            <Link :href="route('blog.show', post.slug)" class="font-semibold text-ink hover:text-brand-700">{{ post.title }}</Link>
                            <p class="text-sm text-ink-muted">{{ post.published_at ? date(post.published_at) : 'Draft' }}</p>
                        </div>

                        <button type="button" class="btn-secondary" @click="open(post)">Edit</button>
                        <button type="button" class="btn-ghost !text-danger-700" @click="remove(post)">
                            {{ confirming === post.id ? 'Press again to remove' : 'Remove' }}
                        </button>
                    </li>
                </ul>

                <PaginationLinks :paginator="posts" noun="posts" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
