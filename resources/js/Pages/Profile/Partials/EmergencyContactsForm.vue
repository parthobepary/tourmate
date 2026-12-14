<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    // The traveller's own contacts. The phone number is included
    // because this is the traveller's own list — nobody else ever
    // receives it, and the only time it travels is inside an SOS
    // message to the people the traveller named.
    contacts: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    name: '',
    phone: '',
    relationship: '',
});

const editing = ref(null);
const editForm = useForm({
    _method: 'patch',
    name: '',
    phone: '',
    relationship: '',
});

function submit() {
    form.post(route('emergency-contacts.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function startEditing(contact) {
    editing.value = contact.id;
    editForm.name = contact.name;
    editForm.phone = contact.phone;
    editForm.relationship = contact.relationship ?? '';
}

function cancelEditing() {
    editing.value = null;
    editForm.reset();
    editForm.clearErrors();
}

function saveEdit(id) {
    editForm.post(route('emergency-contacts.update', id), {
        preserveScroll: true,
        onSuccess: cancelEditing,
    });
}

function remove(id) {
    router.delete(route('emergency-contacts.destroy', id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-semibold text-ink">
                Emergency contacts
            </h2>

            <p class="mt-1 text-sm text-ink-muted">
                The people somebody should call if you cannot reach your own
                phone. This list is private — nobody sees it, and the people
                in the traveller directory do not see it.
            </p>

            <p class="mt-2 text-sm text-ink-muted">
                The one time it is passed on is when you press the help
                button on a trip: the people you name there are sent your
                contacts, so they can actually call somebody rather than
                only read a notification.
            </p>
        </header>

        <!-- The list. -->
        <ul
            v-if="contacts.length"
            class="mt-6 divide-y divide-line rounded-lg border border-line"
        >
            <li
                v-for="contact in contacts"
                :key="contact.id"
                class="flex flex-wrap items-center justify-between gap-3 p-4"
            >
                <div v-if="editing === contact.id" class="w-full space-y-3">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <InputLabel
                                for="edit_name"
                                value="Name"
                            />

                            <input
                                id="edit_name"
                                v-model="editForm.name"
                                type="text"
                                maxlength="120"
                                class="input mt-1.5"
                            >

                            <InputError
                                class="mt-2"
                                :message="editForm.errors.name"
                            />
                        </div>

                        <div>
                            <InputLabel
                                for="edit_phone"
                                value="Phone"
                            />

                            <input
                                id="edit_phone"
                                v-model="editForm.phone"
                                type="tel"
                                maxlength="32"
                                class="input mt-1.5"
                            >

                            <InputError
                                class="mt-2"
                                :message="editForm.errors.phone"
                            />
                        </div>
                    </div>

                    <div>
                        <InputLabel
                            for="edit_relationship"
                            value="Relationship (optional)"
                        />

                        <input
                            id="edit_relationship"
                            v-model="editForm.relationship"
                            type="text"
                            maxlength="60"
                            placeholder="Sister, colleague, neighbour"
                            class="input mt-1.5"
                        >

                        <InputError
                            class="mt-2"
                            :message="editForm.errors.relationship"
                        />
                    </div>

                    <div class="flex items-center gap-3">
                        <PrimaryButton :disabled="editForm.processing">
                            {{ editForm.processing ? 'Saving…' : 'Save' }}
                        </PrimaryButton>

                        <button
                            type="button"
                            class="inline-flex min-h-[2.5rem] min-w-[2.5rem] items-center justify-center px-1 text-sm text-ink-muted underline-offset-2 hover:text-ink hover:underline"
                            @click="cancelEditing"
                        >
                            Cancel
                        </button>
                    </div>
                </div>

                <template v-else>
                    <div class="min-w-0">
                        <p class="font-medium text-ink">
                            {{ contact.name }}
                        </p>

                        <p class="text-sm text-ink-muted">
                            {{ contact.phone }}
                            <template v-if="contact.relationship">
                                · {{ contact.relationship }}
                            </template>
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-4">
                        <button
                            type="button"
                            class="inline-flex min-h-[2.5rem] min-w-[2.5rem] items-center justify-center px-1 text-sm text-ink-muted underline-offset-2 hover:text-ink hover:underline"
                            @click="startEditing(contact)"
                        >
                            Edit
                        </button>

                        <button
                            type="button"
                            class="inline-flex min-h-[2.5rem] min-w-[2.5rem] items-center justify-center px-1 text-sm text-danger-600 underline-offset-2 hover:text-danger-700 hover:underline"
                            @click="remove(contact.id)"
                        >
                            Remove
                        </button>
                    </div>
                </template>
            </li>
        </ul>

        <p
            v-else
            class="mt-6 rounded-lg border border-dashed border-line px-4 py-6 text-center text-sm text-ink-muted"
        >
            You have not added anybody yet. Adding one is optional — the
            help button still works without it — but it is the difference
            between your group being told and your group being able to
            act.
        </p>

        <!-- Adding somebody. -->
        <form @submit.prevent="submit" class="mt-6 space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="contact_name" value="Name" />

                    <input
                        id="contact_name"
                        v-model="form.name"
                        type="text"
                        maxlength="120"
                        autocomplete="name"
                        class="input mt-1.5"
                    >

                    <InputError
                        class="mt-2"
                        :message="form.errors.name"
                    />
                </div>

                <div>
                    <InputLabel for="contact_phone" value="Phone" />

                    <input
                        id="contact_phone"
                        v-model="form.phone"
                        type="tel"
                        maxlength="32"
                        autocomplete="tel"
                        class="input mt-1.5"
                    >

                    <InputError
                        class="mt-2"
                        :message="form.errors.phone"
                    />
                </div>
            </div>

            <div>
                <InputLabel
                    for="contact_relationship"
                    value="Relationship (optional)"
                />

                <input
                    id="contact_relationship"
                    v-model="form.relationship"
                    type="text"
                    maxlength="60"
                    placeholder="Sister, colleague, neighbour"
                    class="input mt-1.5"
                >

                <InputError
                    class="mt-2"
                    :message="form.errors.relationship"
                />
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">
                    {{ form.processing ? 'Adding…' : 'Add contact' }}
                </PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm text-ink-muted"
                    >
                        Added.
                    </p>
                </Transition>
            </div>
        </form>

        <p class="mt-6 text-xs text-ink-faint">
            Your contacts are not shared with the traveller directory, with
            other travellers, or on any public page. See the
            <Link
                :href="route('emergency.index')"
                class="inline-flex min-h-[2rem] items-center underline underline-offset-2 hover:text-ink"
            >
                emergency numbers
            </Link>
            for the services you can call directly.
        </p>
    </section>
</template>
