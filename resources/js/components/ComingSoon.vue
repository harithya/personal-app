<script setup lang="ts">
import { PhHourglassMedium } from '@phosphor-icons/vue';
import { Badge } from '@/components/ui/badge';

withDefaults(
    defineProps<{
        title: string;
        description?: string;
    }>(),
    {
        description: 'Fitur ini sedang kami siapkan. Cek lagi nanti ya.',
    },
);
</script>

<template>
    <div class="absolute inset-0 z-20 flex items-center justify-center bg-background/70 p-6 backdrop-blur-sm">
        <div class="flex w-full max-w-md flex-col items-center gap-3 rounded-2xl border bg-card p-8 text-center shadow-sm">
            <div class="flex size-12 items-center justify-center rounded-full bg-muted">
                <PhHourglassMedium weight="duotone" :size="24" class="text-muted-foreground" />
            </div>
            <Badge variant="secondary">Coming soon</Badge>
            <h2 class="text-lg font-semibold">{{ title }}</h2>
            <p class="text-sm text-muted-foreground">{{ description }}</p>
        </div>
    </div>
</template>
