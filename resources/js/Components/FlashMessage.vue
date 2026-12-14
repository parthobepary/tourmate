<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

/**
 * The message the server sends back after something happens.
 *
 * The server writes it to the session — "Your interest has been sent to
 * the planner", "The expense was added" — and the layout shares it with
 * every page. This component is where it finally becomes visible.
 *
 * `success` and `status` are the same thing said two ways, so whichever
 * one the controller used, it is shown. An `error` is shown in red,
 * because it says something did not work.
 */
const page = usePage();

const message = computed(() => {
    const flash = page.props.flash ?? {};

    if (flash.error) {
        return { text: flash.error, tone: 'error' };
    }

    if (flash.success) {
        return { text: flash.success, tone: 'success' };
    }

    if (flash.status && flash.status !== 'verification-link-sent') {
        return { text: flash.status, tone: 'success' };
    }

    return null;
});
</script>

<template>
    <div
        v-if="message"
        class="flash-message"
        :class="message.tone === 'error' ? 'flash-error' : 'flash-success'"
        role="status"
    >
        <svg
            v-if="message.tone === 'success'"
            class="size-5 shrink-0"
            viewBox="0 0 20 20"
            fill="currentColor"
            aria-hidden="true"
        >
            <path
                fill-rule="evenodd"
                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z"
                clip-rule="evenodd"
            />
        </svg>

        <svg
            v-else
            class="size-5 shrink-0"
            viewBox="0 0 20 20"
            fill="currentColor"
            aria-hidden="true"
        >
            <path
                fill-rule="evenodd"
                d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-8-4a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 6zm0 8a1 1 0 100-2 1 1 0 000 2z"
                clip-rule="evenodd"
            />
        </svg>

        <p class="text-sm">
            {{ message.text }}
        </p>
    </div>
</template>
