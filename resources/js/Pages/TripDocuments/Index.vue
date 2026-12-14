<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import DocumentForm from '@/Pages/TripDocuments/Partials/DocumentForm.vue';
import OfflineIndicator from '@/Pages/TripDocuments/Partials/OfflineIndicator.vue';
import ShareDocumentForm from '@/Pages/TripDocuments/Partials/ShareDocumentForm.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useOfflineTrip } from '@/Composables/useOfflineTrip';

/**
 * A trip's private document vault.
 *
 * Tickets, booking confirmations, vouchers and images — the things a
 * traveller needs to have to hand when they arrive somewhere.
 *
 * **The file is never a public URL.** Every open goes through a route
 * that checks who is asking, and the check happens again on every
 * download, so a link that is forwarded does not open.
 */
const props = defineProps({
    tour: { type: Object, required: true },
    documents: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    categoryLabels: { type: Object, default: () => ({}) },
    members: { type: Array, default: () => [] },
    userId: { type: Number, default: null },
});

const showForm = ref(false);
const editing = ref(null);
const removing = ref(null);
const sharing = ref(null);
const deleting = ref(false);

const offline = useOfflineTrip(props.tour, { userId: props.userId });

function openCreate() {
    editing.value = null;
    showForm.value = true;
}

function openEdit(document) {
    editing.value = document;
    showForm.value = true;
}

function closeForm() {
    showForm.value = false;
    editing.value = null;
}

/**
 * Whether this person may change the document.
 *
 * Only the person who put it there may remove it or share it — taking
 * it away from the people it was shared with is the uploader's call.
 */
function canManage(document) {
    return document.uploader?.id === props.userId;
}

function confirmRemove(document) {
    removing.value = document;
}

function remove() {
    if (! removing.value || deleting.value) {
        return;
    }

    deleting.value = true;

    router.delete(
        route('tours.documents.destroy', [props.tour.slug, removing.value.id]),
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                deleting.value = false;
                removing.value = null;
            },
        },
    );
}

/**
 * The download link. It is a route, not a file path — the server
 * decides whether this person may have the file.
 */
function downloadUrl(document) {
    return route('tours.documents.download', [props.tour.slug, document.id]);
}

/**
 * The sensitive documents, counted so the page can say how many were
 * left out of the offline copy.
 */
const sensitiveCount = computed(
    () => props.documents.filter((document) => document.is_sensitive).length,
);
</script>

<template>
    <Head :title="`Documents — ${tour.title}`" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                :title="`${tour.title} documents`"
                description="The trip's tickets, bookings and confirmations, kept for the people on it."
            >
                <Link
                    :href="route('tours.show', tour.slug)"
                    class="btn-secondary"
                >
                    Back to the trip
                </Link>
            </PageHeader>
        </template>

        <div class="space-y-6">
            <!-- The offline copy's state. -->
            <OfflineIndicator
                :is-offline="offline.isOffline.value"
                :is-stale="offline.isStale.value"
                :is-behind="offline.isBehind.value"
                :has-bundle="offline.hasBundle.value"
                :synced-at="offline.syncedAt.value"
                :is-syncing="offline.isSyncing.value"
                :fresh-hours="offline.freshHours.value"
                @sync="offline.sync"
                @clear="offline.clear"
            />

            <Card>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="section-title">The vault</h2>

                        <p class="hint mt-1">
                            The files here are on the server's private
                            disk. They have no public address, and
                            opening one checks who is asking — every
                            time.
                        </p>
                    </div>

                    <button type="button" class="btn-primary" @click="openCreate">
                        Add a document
                    </button>
                </div>

                <div v-if="documents.length === 0" class="mt-6">
                    <EmptyState
                        title="Nothing in the vault yet"
                        description="Put the ticket, the booking confirmation or the voucher here so the group has it to hand."
                    />
                </div>

                <ul v-else class="mt-6 space-y-3">
                    <li
                        v-for="document in documents"
                        :key="document.id"
                        class="rounded-lg border border-line p-4"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ink">
                                    {{ document.title }}
                                </p>

                                <p class="mt-0.5 text-xs text-ink-muted">
                                    {{ document.category_label }}

                                    <template v-if="document.label">
                                        · {{ document.label }}
                                    </template>

                                    · {{ document.size_display }}
                                </p>

                                <p class="mt-1 text-xs text-ink-faint">
                                    Added
                                    {{ document.uploader?.name ?? 'somebody' }}
                                </p>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <a
                                    :href="downloadUrl(document)"
                                    class="btn-secondary"
                                >
                                    Open
                                </a>

                                <button
                                    v-if="canManage(document)"
                                    type="button"
                                    class="btn-ghost"
                                    @click="sharing = document"
                                >
                                    Share
                                </button>

                                <button
                                    v-if="canManage(document)"
                                    type="button"
                                    class="btn-ghost"
                                    @click="openEdit(document)"
                                >
                                    Edit
                                </button>

                                <button
                                    v-if="canManage(document)"
                                    type="button"
                                    class="btn-ghost text-danger-600"
                                    @click="confirmRemove(document)"
                                >
                                    Remove
                                </button>
                            </div>
                        </div>

                        <!--
                            A sensitive document says so. The traveller
                            should not have to guess that a passport
                            scan is treated differently from a bus
                            ticket.
                        -->
                        <p
                            v-if="document.is_sensitive"
                            class="mt-3 rounded-lg bg-surface-sunken p-3 text-xs text-ink-muted"
                        >
                            This is an identity document. It is never
                            saved to a device for offline use, and only
                            the people you share it with can open it.
                        </p>

                        <p
                            v-else-if="document.is_offline_enabled"
                            class="mt-3 rounded-lg bg-surface-sunken p-3 text-xs text-ink-muted"
                        >
                            This one is included in the offline copy.
                        </p>
                    </li>
                </ul>
            </Card>

            <!-- What is in the vault, in numbers. -->
            <Card>
                <h2 class="section-title">What is kept here</h2>

                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-ink-muted">Documents</dt>
                        <dd class="text-sm font-medium text-ink">
                            {{ documents.length }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs text-ink-muted">
                            Identity documents
                        </dt>
                        <dd class="text-sm font-medium text-ink">
                            {{ sensitiveCount }}
                            <span
                                v-if="sensitiveCount > 0"
                                class="ml-1 font-normal text-ink-muted"
                            >
                                — never cached offline
                            </span>
                        </dd>
                    </div>
                </dl>
            </Card>
        </div>
    </AuthenticatedLayout>

    <!-- Add or change a document. -->
    <Modal
        :show="showForm"
        :title="editing ? 'Change the document' : 'Add a document'"
        @close="closeForm"
    >
        <DocumentForm
            :tour="tour"
            :categories="categories"
            :category-labels="categoryLabels"
            :document="editing"
            @saved="closeForm"
            @cancelled="closeForm"
        />
    </Modal>

    <!-- Who may open it. -->
    <Modal
        :show="sharing !== null"
        title="Share the document"
        @close="sharing = null"
    >
        <ShareDocumentForm
            v-if="sharing"
            :tour="tour"
            :document="sharing"
            :members="members"
            @shared="sharing = null"
            @cancelled="sharing = null"
        />
    </Modal>

    <!-- Remove it. -->
    <Modal
        :show="removing !== null"
        title="Remove the document"
        @close="removing = null"
    >
        <p class="text-sm text-ink">
            Remove
            <span class="font-medium">{{ removing?.title }}</span>?
            The file is deleted from the server, and the people it was
            shared with can no longer open it.
        </p>

        <div class="mt-5 flex items-center gap-3">
            <button
                type="button"
                class="btn-danger"
                :disabled="deleting"
                @click="remove"
            >
                Remove
            </button>

            <button type="button" class="btn-ghost" @click="removing = null">
                Keep it
            </button>
        </div>
    </Modal>
</template>
