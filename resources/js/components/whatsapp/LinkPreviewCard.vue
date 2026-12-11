<script lang="ts">
type Preview = {
    url: string;
    title: string | null;
    description: string | null;
    image: string | null;
    site: string | null;
};

const cache = new Map<string, Preview | null>();
</script>

<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { http } from '@/lib/http';
import { linkPreview as linkPreviewRoute } from '@/routes/app/whatsapp';

const props = withDefaults(
    defineProps<{
        url: string;
        outgoing?: boolean;
    }>(),
    {
        outgoing: false,
    },
);

const preview = ref<Preview | null>(null);
const imageFailed = ref(false);
let requested = '';

async function load(): Promise<void> {
    const url = props.url;

    if (url === '' || url === requested) {
        return;
    }

    requested = url;
    imageFailed.value = false;

    if (cache.has(url)) {
        preview.value = cache.get(url) ?? null;

        return;
    }

    preview.value = null;

    try {
        const response = await http.get<{ preview: Preview | null }>(linkPreviewRoute.url({ query: { url } }));

        cache.set(url, response.preview);

        if (props.url === url) {
            preview.value = response.preview;
        }
    } catch {
        cache.set(url, null);
    }
}

onMounted(load);
watch(() => props.url, load);
</script>

<template>
    <a
        v-if="preview"
        :href="preview.url"
        target="_blank"
        rel="noopener noreferrer"
        :class="props.outgoing ? 'border-primary-foreground/25 bg-primary-foreground/10 dark:border-foreground/20 dark:bg-foreground/5' : 'border-foreground/15 bg-foreground/5'"
        class="mt-2 block overflow-hidden rounded-lg border transition-opacity hover:opacity-90"
        @click.stop>
        <img v-if="preview.image && !imageFailed" :src="preview.image" alt="" loading="lazy" referrerpolicy="no-referrer" class="max-h-44 w-full object-cover" @error="imageFailed = true" />
        <span class="block px-2.5 py-2">
            <span v-if="preview.site" class="block truncate text-[10px] font-medium tracking-wide uppercase opacity-60">{{ preview.site }}</span>
            <span v-if="preview.title" class="mt-0.5 line-clamp-2 block text-xs font-semibold">{{ preview.title }}</span>
            <span v-if="preview.description" class="mt-0.5 line-clamp-2 block text-[11px] leading-snug opacity-70">{{ preview.description }}</span>
        </span>
    </a>
</template>
