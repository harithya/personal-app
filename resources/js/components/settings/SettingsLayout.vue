<script setup lang="ts">
import AppShell from '@/components/AppShell.vue';
import BusinessSettingsSidebar from '@/components/settings/BusinessSettingsSidebar.vue';

withDefaults(
    defineProps<{
        title?: string;
        centered?: boolean;
    }>(),
    {
        title: 'Setting',
        centered: false,
    },
);
</script>

<template>
    <AppShell :title="title" :padded="false" full-height>
        <div class="flex min-h-0 flex-1 flex-col lg:flex-row">
            <BusinessSettingsSidebar />

            <div v-if="centered" class="flex min-w-0 flex-1 flex-col items-center justify-center px-6 py-10 text-center">
                <slot />
            </div>

            <div v-else class="min-w-0 flex-1 overflow-y-auto px-4 py-6 lg:px-8">
                <slot />
            </div>
        </div>
    </AppShell>
</template>
