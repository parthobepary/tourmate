<script setup>
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

/**
 * Who may open a document.
 *
 * The grant is explicit: the traveller picks the people by name, and
 * the server checks that each one is really on the trip. A stranger's
 * id cannot be smuggled in.
 */
const props = defineProps({
    tour: { type: Object, required: true },
    document: { type: Object, required: true },
    members: { type: Array, default: () => [] },
});

const emit = defineEmits(['shared', 'cancelled']);

const selected = ref([]);

const alreadyShared = computed(() => props.document.authorised_user_ids ?? []);

/**
 * The people who are not already on the grant.
 */
const candidates = computed(() =>
    props.members.filter(
        (member) => ! alreadyShared.value.includes(member.id) && member.id !== props.document.uploader?.id,
    ),
);

function toggle(id) {
    selected.value = selected.value.includes(id)
        ? selected.value.filter((value) => value !== id)
        : [...selected.value, id];
}

function share() {
    if (selected.value.length === 0) {
        return;
    }

    router.post(
        route('tours.documents.share', [props.tour.slug, props.document.id]),
        { user_ids: selected.value },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                selected.value = [];
                emit('shared');
            },
        },
    );
}

function revoke(userId) {
    router.delete(
        route('tours.documents.unshare', [props.tour.slug, props.document.id, userId]),
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
}
</script>

<template>
    <div class="space-y-4">
        <p class="hint">
            The people you name here can open this document. Nobody else
            can, and the grant can be taken back at any time.
        </p>

        <div v-if="candidates.length > 0" class="space-y-2">
            <label
                v-for="member in candidates"
                :key="member.id"
                class="flex items-center gap-3 rounded-lg border border-line p-3"
            >
                <input
                    type="checkbox"
                    class="mt-0.5"
                    :checked="selected.includes(member.id)"
                    @change="toggle(member.id)"
                >

                <span>
                    <span class="text-sm font-medium text-ink">
                        {{ member.name }}
                    </span>

                    <span v-if="member.city" class="ml-2 text-xs text-ink-muted">
                        {{ member.city }}
                    </span>
                </span>
            </label>
        </div>

        <p v-else class="text-sm text-ink-muted">
            Everybody on the trip can already open this document.
        </p>

        <div class="flex items-center gap-3">
            <button
                type="button"
                class="btn-primary"
                :disabled="selected.length === 0"
                @click="share"
            >
                Share
            </button>

            <button type="button" class="btn-ghost" @click="emit('cancelled')">
                Cancel
            </button>
        </div>
    </div>
</template>
