<script setup lang="ts">
import { computed } from 'vue';
import LinkPreviewCard from '@/components/whatsapp/LinkPreviewCard.vue';

type Part = {
    type: 'text' | 'link';
    value: string;
    href?: string;
};

const props = withDefaults(
    defineProps<{
        text: string;
        outgoing?: boolean;
        preview?: boolean;
    }>(),
    {
        outgoing: false,
        preview: true,
    },
);

const pattern = /\b(?:https?:\/\/|www\.)[^\s<>"'`]+/gi;

function trimTrailing(value: string): string {
    let url = value;

    while (/[.,!?;:]$/.test(url)) {
        url = url.slice(0, -1);
    }

    while (url.endsWith(')') && (url.match(/\)/g)?.length ?? 0) > (url.match(/\(/g)?.length ?? 0)) {
        url = url.slice(0, -1);
    }

    return url;
}

function hrefFor(value: string): string {
    return /^https?:\/\//i.test(value) ? value : `https://${value}`;
}

const parts = computed<Part[]>(() => {
    const text = props.text;
    const result: Part[] = [];
    let lastIndex = 0;

    pattern.lastIndex = 0;

    for (let match = pattern.exec(text); match !== null; match = pattern.exec(text)) {
        const url = trimTrailing(match[0]);

        if (url === '') {
            continue;
        }

        if (match.index > lastIndex) {
            result.push({ type: 'text', value: text.slice(lastIndex, match.index) });
        }

        result.push({ type: 'link', value: url, href: hrefFor(url) });
        lastIndex = match.index + url.length;

        if (url.length < match[0].length) {
            pattern.lastIndex = lastIndex;
        }
    }

    if (lastIndex < text.length) {
        result.push({ type: 'text', value: text.slice(lastIndex) });
    }

    return result;
});

const firstUrl = computed(() => parts.value.find((part) => part.type === 'link')?.href ?? null);
</script>

<template>
    <div class="min-w-0">
        <p class="break-words whitespace-pre-line">
            <template v-for="(part, index) in parts" :key="index">
                <a
                    v-if="part.type === 'link'"
                    :href="part.href"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="break-all underline decoration-current/50 underline-offset-2 hover:decoration-current"
                    @click.stop>
                    {{ part.value }}</a
                >
                <template v-else>{{ part.value }}</template>
            </template>
        </p>
        <LinkPreviewCard v-if="firstUrl && props.preview" :url="firstUrl" :outgoing="props.outgoing" />
    </div>
</template>
