<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Modal from '@/Components/Modal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import BalancePanel from '@/Pages/TripExpenses/Partials/BalancePanel.vue';
import SpendSummary from '@/Pages/TripExpenses/Partials/SpendSummary.vue';
import FundPanel from '@/Pages/TripExpenses/Partials/FundPanel.vue';
import ContributionForm from '@/Pages/TripExpenses/Partials/ContributionForm.vue';
import ExpenseForm from '@/Pages/TripExpenses/Partials/ExpenseForm.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

/**
 * A trip's shared money.
 *
 * The list, the balances and the settlements. The balances are computed
 * over every expense on the trip — the filters are a view of the money,
 * not a different set of it.
 */
const props = defineProps({
    tour: { type: Object, required: true },
    // The paginator.
    expenses: { type: Object, required: true },
    balances: { type: Array, default: () => [] },
    settlements: { type: Array, default: () => [] },
    totals: { type: Object, required: true },
    // What the trip spent under each heading, biggest first.
    spending: { type: Array, default: () => [] },
    // The common fund: what came in, what went out of it, what is left.
    fund: { type: Object, required: true },
    contributions: { type: Array, default: () => [] },
    // The ways money can be handed in, as the server names them.
    methods: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    members: { type: Array, default: () => [] },
    filters: { type: Object, required: true },
    currencies: { type: Array, default: () => [] },
});

/**
 * The category labels. The server sends the keys; the words live here.
 */
const categoryLabels = {
    transport: 'Transport',
    accommodation: 'Stay',
    food: 'Food',
    tickets: 'Tickets',
    shopping: 'Shopping',
    other: 'Other',
};

const showForm = ref(false);
const editing = ref(null);
const removing = ref(null);
const deleting = ref(false);

/**
 * The form's own copy of the filters, so the fields can be edited before
 * the list is loaded again.
 */
const query = ref({
    category: props.filters.category ?? '',
    payer: props.filters.payer ?? '',
    member: props.filters.member ?? '',
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
});

const hasFilters = computed(() => Object.values(query.value).some((value) => value !== '' && value !== null));

function apply() {
    router.get(
        route('tours.expenses.index', props.tour.slug),
        {
            category: query.value.category || null,
            payer: query.value.payer || null,
            member: query.value.member || null,
            from: query.value.from || null,
            to: query.value.to || null,
        },
        { preserveScroll: true, preserveState: true },
    );
}

function reset() {
    query.value = { category: '', payer: '', member: '', from: '', to: '' };

    apply();
}

function openCreate() {
    editing.value = null;
    showForm.value = true;
}

function openEdit(expense) {
    editing.value = expense;
    showForm.value = true;
}

function closeForm() {
    showForm.value = false;
    editing.value = null;
}

function confirmRemove(expense) {
    removing.value = expense;
}

function remove() {
    if (! removing.value || deleting.value) {
        return;
    }

    deleting.value = true;

    router.delete(
        route('tours.expenses.destroy', [props.tour.slug, removing.value.id]),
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
 * The receipt's file name. It is a label on the file, never a path.
 */
function receiptLabel(expense) {
    return expense.receipt_name ?? 'Receipt';
}

// ---------------------------------------------------------------------
// The fund
//
// It is a second little ledger on the same page, so it keeps its own
// modal state rather than sharing the expense form's.
// ---------------------------------------------------------------------

const showFundForm = ref(false);
const editingContribution = ref(null);
const removingContribution = ref(null);
const deletingContribution = ref(false);

function openFundCreate() {
    editingContribution.value = null;
    showFundForm.value = true;
}

function openFundEdit(contribution) {
    editingContribution.value = contribution;
    showFundForm.value = true;
}

function closeFundForm() {
    showFundForm.value = false;
    editingContribution.value = null;
}

function removeContribution() {
    if (! removingContribution.value || deletingContribution.value) {
        return;
    }

    deletingContribution.value = true;

    router.delete(
        route('tours.contributions.destroy', [props.tour.slug, removingContribution.value.id]),
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                deletingContribution.value = false;
                removingContribution.value = null;
            },
        },
    );
}

const exportUrl = computed(() =>
    route('tours.expenses.export', props.tour.slug) +
    '?' +
    new URLSearchParams(
        Object.entries(props.filters).filter(([, value]) => value !== null && value !== ''),
    ).toString(),
);
</script>

<template>
    <Head :title="`Expenses — ${tour.title}`" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                :title="`${tour.title} expenses`"
                description="What the trip has spent, who paid, and what is left to settle."
                width="max-w-6xl"
            >
                <Link
                    :href="route('tours.show', tour.slug)"
                    class="btn-secondary"
                >
                    Back to trip
                </Link>

                <a
                    :href="exportUrl"
                    class="btn-secondary"
                    download
                >
                    Export CSV
                </a>

                <button
                    type="button"
                    class="btn-primary"
                    @click="openCreate"
                >
                    Add expense
                </button>
            </PageHeader>
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-6xl space-y-6 page-gutter">
                <div class="grid gap-6 lg:grid-cols-3">
                    <!-- The money. -->
                    <div class="space-y-6 lg:col-span-1">
                        <SpendSummary
                            :total="totals.total_display"
                            :currency="tour.currency"
                            :spending="spending"
                            :category-labels="categoryLabels"
                        />

                        <FundPanel
                            :fund="fund"
                            :contributions="contributions"
                            @add="openFundCreate"
                            @edit="openFundEdit"
                            @remove="(row) => (removingContribution = row)"
                        />

                        <BalancePanel
                            :balances="balances"
                            :settlements="settlements"
                        />
                    </div>

                    <!-- The list. -->
                    <div class="space-y-4 lg:col-span-2">
                        <!-- The filters. -->
                        <Card>
                            <form
                                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
                                @submit.prevent="apply"
                            >
                                <div>
                                    <label for="expense-filter-category" class="label">
                                        Category
                                    </label>

                                    <select
                                        id="expense-filter-category"
                                        v-model="query.category"
                                        class="input mt-1.5"
                                        @change="apply"
                                    >
                                        <option value="">Any</option>

                                        <option
                                            v-for="category in categories"
                                            :key="category"
                                            :value="category"
                                        >
                                            {{ categoryLabels[category] ?? category }}
                                        </option>
                                    </select>
                                </div>

                                <div>
                                    <label for="expense-filter-payer" class="label">
                                        Paid by
                                    </label>

                                    <select
                                        id="expense-filter-payer"
                                        v-model="query.payer"
                                        class="input mt-1.5"
                                        @change="apply"
                                    >
                                        <option value="">Anyone</option>

                                        <option
                                            v-for="member in members"
                                            :key="member.id"
                                            :value="member.id"
                                        >
                                            {{ member.name }}
                                        </option>
                                    </select>
                                </div>

                                <div>
                                    <label for="expense-filter-member" class="label">
                                        Split with
                                    </label>

                                    <select
                                        id="expense-filter-member"
                                        v-model="query.member"
                                        class="input mt-1.5"
                                        @change="apply"
                                    >
                                        <option value="">Anyone</option>

                                        <option
                                            v-for="member in members"
                                            :key="member.id"
                                            :value="member.id"
                                        >
                                            {{ member.name }}
                                        </option>
                                    </select>
                                </div>

                                <div>
                                    <label for="expense-filter-from" class="label">
                                        From
                                    </label>

                                    <input
                                        id="expense-filter-from"
                                        v-model="query.from"
                                        type="date"
                                        class="input mt-1.5"
                                        @change="apply"
                                    >
                                </div>

                                <div>
                                    <label for="expense-filter-to" class="label">
                                        To
                                    </label>

                                    <input
                                        id="expense-filter-to"
                                        v-model="query.to"
                                        type="date"
                                        class="input mt-1.5"
                                        @change="apply"
                                    >
                                </div>

                                <div class="flex items-end">
                                    <button
                                        v-if="hasFilters"
                                        type="button"
                                        class="inline-flex min-h-[2.5rem] items-center text-sm font-medium text-brand-700 hover:text-brand-800"
                                        @click="reset"
                                    >
                                        Clear filters
                                    </button>
                                </div>
                            </form>
                        </Card>

                        <!-- The expenses. -->
                        <Card>
                            <div class="flex items-center justify-between gap-3">
                                <h2 class="section-title">Expenses</h2>

                                <span class="text-xs font-medium text-ink-muted">
                                    {{ expenses.total }} in total
                                </span>
                            </div>

                            <ul
                                v-if="expenses.data.length"
                                class="mt-4 divide-y divide-line"
                            >
                                <li
                                    v-for="expense in expenses.data"
                                    :key="expense.id"
                                    class="py-4 first:pt-0 last:pb-0"
                                >
                                    <div class="flex items-start gap-3">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
                                                <p class="text-sm font-medium text-ink">
                                                    {{ expense.title }}
                                                </p>

                                                <span class="pill bg-surface-sunken text-ink-muted ring-line">
                                                    {{ categoryLabels[expense.category] ?? expense.category }}
                                                </span>

                                                <span
                                                    v-if="expense.paid_from_fund"
                                                    class="pill bg-brand-50 text-brand-700 ring-brand-100"
                                                >
                                                    From the fund
                                                </span>
                                            </div>

                                            <p class="mt-1 text-xs text-ink-muted">
                                                {{ expense.spent_on }}
                                                · paid by {{ expense.payer?.name ?? 'someone' }}
                                                · split between {{ expense.participants.length }}
                                                {{ expense.participants.length === 1 ? 'person' : 'people' }}
                                            </p>

                                            <p
                                                v-if="expense.note"
                                                class="mt-1 text-xs text-ink-muted"
                                            >
                                                {{ expense.note }}
                                            </p>

                                            <!-- Who it was split between, and how much
                                                 each of them owes. -->
                                            <ul class="mt-2 flex flex-wrap gap-1.5">
                                                <li
                                                    v-for="participant in expense.participants"
                                                    :key="participant.id"
                                                    class="inline-flex items-center gap-1.5 rounded-full bg-surface-sunken px-2 py-1 text-xs text-ink-muted"
                                                >
                                                    <UserAvatar
                                                        :url="participant.avatar_url"
                                                        :initials="participant.initials"
                                                        :name="participant.name"
                                                        size="xs"
                                                    />

                                                    {{ participant.name }}
                                                    <span class="font-medium text-ink">
                                                        {{ participant.share_display }}
                                                    </span>
                                                </li>
                                            </ul>

                                            <a
                                                v-if="expense.receipt_path"
                                                :href="route('tours.expenses.receipt', [tour.slug, expense.id])"
                                                class="mt-2 inline-flex min-h-[2rem] items-center gap-1.5 text-xs font-medium text-brand-700 hover:text-brand-800 hover:underline"
                                            >
                                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M4 6h16M4 6a2 2 0 00-2 2v10a2 2 0 002 2h16a2 2 0 002-2V8a2 2 0 00-2-2H4z" />
                                                </svg>

                                                {{ receiptLabel(expense) }}
                                            </a>
                                        </div>

                                        <div class="shrink-0 text-right">
                                            <p class="text-sm font-semibold text-ink">
                                                {{ expense.amount_display }}
                                            </p>

                                            <div class="mt-1 flex items-center justify-end gap-1">
                                                <button
                                                    type="button"
                                                    class="inline-flex min-h-[2rem] items-center rounded-lg px-2 text-xs font-medium text-ink-muted transition-colors hover:bg-surface-sunken hover:text-ink"
                                                    @click="openEdit(expense)"
                                                >
                                                    Edit
                                                </button>

                                                <button
                                                    type="button"
                                                    class="inline-flex min-h-[2rem] items-center rounded-lg px-2 text-xs font-medium text-danger-600 transition-colors hover:bg-surface-sunken hover:text-danger-700"
                                                    @click="confirmRemove(expense)"
                                                >
                                                    Remove
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            </ul>

                            <EmptyState
                                v-else
                                class="mt-4"
                                title="Nothing recorded yet"
                                description="Add the first expense and the trip's balances will start to add up."
                            >
                                <button
                                    type="button"
                                    class="btn-primary"
                                    @click="openCreate"
                                >
                                    Add expense
                                </button>
                            </EmptyState>

                            <!-- The pages. -->
                            <nav
                                v-if="expenses.last_page > 1"
                                class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4"
                                aria-label="Pagination"
                            >
                                <p class="text-sm text-ink-muted">
                                    Page {{ expenses.current_page }} of {{ expenses.last_page }}
                                </p>

                                <div class="flex flex-wrap items-center gap-1">
                                    <template
                                        v-for="(page, index) in expenses.links"
                                        :key="index"
                                    >
                                        <span
                                            v-if="typeof page === 'string'"
                                            class="px-2 text-sm text-ink-faint"
                                        >
                                            {{ page }}
                                        </span>

                                        <span
                                            v-else-if="! page.url"
                                            class="inline-flex min-h-[2.5rem] min-w-[2.5rem] cursor-default items-center justify-center rounded-lg px-3 text-sm font-medium text-ink-faint"
                                        >
                                            {{ page.label.replace(/&[a-z]+;/g, '‹') }}
                                        </span>

                                        <Link
                                            v-else
                                            :href="page.url"
                                            preserve-scroll
                                            class="inline-flex min-h-[2.5rem] min-w-[2.5rem] items-center justify-center rounded-lg px-3 text-sm font-medium transition-colors"
                                            :class="page.active
                                                ? 'bg-brand-600 text-white'
                                                : 'text-ink-muted hover:bg-surface-sunken hover:text-ink'"
                                            :aria-current="page.active ? 'page' : undefined"
                                        >
                                            {{ page.label.replace(/&[a-z]+;/g, '‹') }}
                                        </Link>
                                    </template>
                                </div>
                            </nav>
                        </Card>
                    </div>
                </div>
            </div>
        </div>

        <!-- Adding or changing an expense. -->
        <Modal
            :show="showForm"
            max-width="lg"
            @close="closeForm"
        >
            <div class="p-6">
                <h2 class="text-lg font-semibold text-ink">
                    {{ editing ? 'Change this expense' : 'Add an expense' }}
                </h2>

                <p class="mt-1 text-sm text-ink-muted">
                    Split equally between the people you choose. The last
                    share picks up the rounding, so the split always adds
                    up to the whole amount.
                </p>

                <div class="mt-5">
                    <ExpenseForm
                        :tour-slug="tour.slug"
                        :members="members"
                        :categories="categories"
                        :currency="tour.currency"
                        :expense="editing"
                        @cancelled="closeForm"
                        @saved="closeForm"
                    />
                </div>
            </div>
        </Modal>

        <!-- Removing an expense. -->
        <Modal
            :show="removing !== null"
            max-width="md"
            @close="removing = null"
        >
            <div class="p-6">
                <h2 class="text-lg font-semibold text-ink">
                    Remove this expense?
                </h2>

                <p
                    v-if="removing"
                    class="mt-2 text-sm text-ink-muted"
                >
                    "{{ removing.title }}" — {{ removing.amount_display }} — will be
                    removed and the balances will change.
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        class="btn-secondary"
                        @click="removing = null"
                    >
                        Cancel
                    </button>

                    <button
                        type="button"
                        class="btn-danger"
                        :disabled="deleting"
                        @click="remove"
                    >
                        {{ deleting ? 'Removing…' : 'Remove expense' }}
                    </button>
                </div>
            </div>
        </Modal>

        <!-- Recording or correcting money put into the fund. -->
        <Modal
            :show="showFundForm"
            max-width="lg"
            @close="closeFundForm"
        >
            <div class="p-6">
                <h2 class="text-lg font-semibold text-ink">
                    {{ editingContribution ? 'Change this contribution' : 'Money into the fund' }}
                </h2>

                <p class="mt-1 text-sm text-ink-muted">
                    What somebody handed in, before it was spent. Mark an
                    expense as paid from the fund to take money back out
                    of it.
                </p>

                <div class="mt-5">
                    <ContributionForm
                        :tour-slug="tour.slug"
                        :members="members"
                        :methods="methods"
                        :currency="tour.currency"
                        :contribution="editingContribution"
                        @cancelled="closeFundForm"
                        @saved="closeFundForm"
                    />
                </div>
            </div>
        </Modal>

        <!-- Striking a row from the fund. -->
        <Modal
            :show="removingContribution !== null"
            max-width="md"
            @close="removingContribution = null"
        >
            <div class="p-6">
                <h2 class="text-lg font-semibold text-ink">
                    Remove this contribution?
                </h2>

                <p
                    v-if="removingContribution"
                    class="mt-2 text-sm text-ink-muted"
                >
                    {{ removingContribution.contributor?.name }}'s
                    {{ removingContribution.amount_display }} will be taken
                    out of the fund and the balances will change.
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        class="btn-secondary"
                        @click="removingContribution = null"
                    >
                        Cancel
                    </button>

                    <button
                        type="button"
                        class="btn-danger"
                        :disabled="deletingContribution"
                        @click="removeContribution"
                    >
                        {{ deletingContribution ? 'Removing…' : 'Remove it' }}
                    </button>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
