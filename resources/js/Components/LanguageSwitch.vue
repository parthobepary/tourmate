<script setup>
import { useLocale } from '@/Composables/useLocale';

const { locale, setLocale } = useLocale();

const options = [
    { key: 'en', label: 'EN', name: 'English' },
    { key: 'bn', label: 'বাং', name: 'বাংলা' },
];
</script>

<template>
    <div class="inline-flex shrink-0 rounded-lg bg-surface-sunken p-0.5" role="group" aria-label="Language">
        <button
            v-for="option in options"
            :key="option.key"
            type="button"
            class="min-h-[2rem] rounded-md px-2.5 text-xs font-bold transition-colors"
            :class="locale === option.key ? 'bg-brand-600 text-white' : 'text-ink-muted hover:text-ink'"
            :aria-pressed="locale === option.key"
            :title="option.name"
            @click.stop="setLocale(option.key)"
        >
            {{ option.label }}
        </button>
    </div>
</template>
