<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    // The paginator from Laravel: current_page, last_page, links, etc.
    // It is any paginator — the prop is named for what it is rather
    // than for the first thing that passed one.
    paginator: {
        type: Object,
        required: true,
    },
    // What is being counted — "trips", "posts" and so on.
    noun: {
        type: String,
        default: 'trips',
    },
});

// Laravel's paginator hands back a list of page descriptors. They are
// strings for a plain page number, "..." for a gap, and objects for a
// labelled link such as "Next".
const pages = (paginator) => paginator.links ?? [];

function isGap(page) {
    return typeof page === 'string';
}

function isCurrent(page) {
    return page && page.active === true;
}

// The labels arrive HTML-encoded — "Next &raquo;" — because the paginator
// builds them as markup. Rendering them as text would show the entity
// itself, so the entities are decoded and the arrows are replaced with
// the characters they stand for.
const ENTITIES = {
    '&laquo;': '‹',
    '&raquo;': '›',
    '&lsaquo;': '‹',
    '&rsaquo;': '›',
    '&mdash;': '—',
    '&ndash;': '–',
    '&hellip;': '…',
};

function label(text) {
    let out = String(text ?? '');

    for (const [entity, character] of Object.entries(ENTITIES)) {
        out = out.split(entity).join(character);
    }

    return out;
}
</script>

<template>
    <nav
        v-if="paginator.last_page > 1"
        class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4"
        aria-label="Pagination"
    >
        <p class="text-sm text-ink-muted">
            Showing {{ paginator.data.length }} of {{ paginator.total }} {{ noun }}.
            Page {{ paginator.current_page }} of {{ paginator.last_page }}
        </p>

        <div class="flex flex-wrap items-center gap-1">
            <template v-for="(page, index) in pages(paginator)" :key="index">
                <span
                    v-if="isGap(page)"
                    class="px-2 text-sm text-ink-faint"
                >
                    {{ page }}
                </span>

                <span
                    v-else-if="! page.url"
                    class="inline-flex min-h-[2.5rem] min-w-[2.5rem] cursor-default items-center justify-center rounded-lg px-3 text-sm font-medium text-ink-faint"
                >
                    {{ label(page.label) }}
                </span>

                <Link
                    v-else
                    :href="page.url"
                    preserve-scroll
                    class="inline-flex min-h-[2.5rem] min-w-[2.5rem] items-center justify-center rounded-lg px-3 text-sm font-medium transition-colors"
                    :class="isCurrent(page)
                        ? 'bg-brand-600 text-white'
                        : 'text-ink-muted hover:bg-surface-sunken hover:text-ink'"
                    :aria-current="isCurrent(page) ? 'page' : undefined"
                >
                    {{ label(page.label) }}
                </Link>
            </template>
        </div>
    </nav>

    <p
        v-else-if="paginator.total > 0"
        class="border-t border-line pt-4 text-sm text-ink-muted"
    >
        Showing {{ paginator.data.length }} of {{ paginator.total }} {{ noun }}.
    </p>
</template>
