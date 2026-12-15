<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Card from '@/Components/Card.vue';
import PageHeader from '@/Components/PageHeader.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import EmergencyContactsForm from './Partials/EmergencyContactsForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import UpdateTravelPreferencesForm from './Partials/UpdateTravelPreferencesForm.vue';
import { Head } from '@inertiajs/vue3';
import { usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    genders: {
        type: Array,
        default: () => [],
    },
    preferences: {
        type: Object,
        default: () => ({}),
    },
    travelStyles: {
        type: Object,
        default: () => ({}),
    },
    paces: {
        type: Object,
        default: () => ({}),
    },
    // The traveller's own emergency contacts. Private to them.
    contacts: {
        type: Array,
        default: () => [],
    },
});

const user = usePage().props.auth.user;
</script>

<template>
    <Head title="Profile" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Profile"
                description="Your details, your photo and your password."
                width="max-w-3xl"
            />
        </template>

        <div class="page-body">
            <div class="mx-auto max-w-3xl space-y-6 page-gutter">
                <Card>
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        :genders="genders"
                    />
                </Card>

                <Card>
                    <UpdateTravelPreferencesForm
                        :preferences="preferences"
                        :travel-styles="travelStyles"
                        :paces="paces"
                    />
                </Card>

                <!-- The people somebody should call if the traveller
                     cannot reach their own phone. -->
                <Card>
                    <EmergencyContactsForm :contacts="contacts" />
                </Card>

                <Card>
                    <UpdatePasswordForm />
                </Card>

                <!-- The dangerous one, on its own and clearly separate
                     from the rest. -->
                <Card class="border-danger-100">
                    <DeleteUserForm />
                </Card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
