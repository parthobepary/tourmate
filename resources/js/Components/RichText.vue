<script setup>
import { computed } from 'vue';

/**
 * Text a person typed, with three simple marks: "## " starts a heading,
 * "- " starts a list item, and an empty line starts a new paragraph.
 *
 * It is drawn as text and never as HTML, so nothing typed here can run.
 */
const props = defineProps({
    text: { type: String, default: '' },
});

const blocks = computed(() => {
    const out = [];

    for (const raw of (props.text ?? '').split(/\r?\n/)) {
        const line = raw.trim();
        const last = out[out.length - 1];

        if (line === '') {
            out.push({ type: 'gap' });
        } else if (/^#{1,3} /.test(line)) {
            out.push({ type: 'heading', text: line.replace(/^#+ /, '') });
        } else if (/^[-*•] /.test(line)) {
            if (last?.type === 'list') {
                last.items.push(line.slice(2));
            } else {
                out.push({ type: 'list', items: [line.slice(2)] });
            }
        } else if (last?.type === 'paragraph') {
            last.text += `\n${line}`;
        } else {
            out.push({ type: 'paragraph', text: line });
        }
    }

    return out.filter((block) => block.type !== 'gap');
});
</script>

<template>
    <div class="space-y-4 break-words text-base leading-relaxed text-ink">
        <template v-for="(block, index) in blocks" :key="index">
            <h2 v-if="block.type === 'heading'" class="pt-3 text-lg font-bold">{{ block.text }}</h2>

            <ul v-else-if="block.type === 'list'" class="list-disc space-y-1.5 pl-5 marker:text-brand-600">
                <li v-for="(item, position) in block.items" :key="position">{{ item }}</li>
            </ul>

            <p v-else class="whitespace-pre-line">{{ block.text }}</p>
        </template>
    </div>
</template>
