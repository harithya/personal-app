<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from 'cn';

const props = withDefaults(
    defineProps<{
        showText?: boolean;
        class?: HTMLAttributes['class'];
    }>(),
    {
        showText: true,
    },
);
</script>

<template>
    <div :class="cn('flex items-center gap-2', props.class)">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" :class="cn('size-6 shrink-0', !showText && 'size-4')" aria-hidden="true">
            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" />
        </svg>
        <span v-if="showText" class="text-base font-bold tracking-tight">Kaiwa Inc.</span>
    </div>
</template>
