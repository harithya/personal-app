<script setup lang="ts">
import AppSidebar from '@/components/AppSidebar.vue';
import AppearanceToggle from '@/components/AppearanceToggle.vue';
import { Separator } from '@/components/ui/separator';
import { SidebarInset, SidebarProvider, SidebarTrigger } from '@/components/ui/sidebar';
import { cn } from 'cn';

const props = withDefaults(
    defineProps<{
        title?: string;
        padded?: boolean;
        fullHeight?: boolean;
    }>(),
    {
        title: undefined,
        padded: true,
        fullHeight: false,
    },
);
</script>

<template>
    <SidebarProvider :class="cn(props.fullHeight && 'h-svh overflow-hidden')">
        <AppSidebar />
        <SidebarInset>
            <header class="flex h-16 shrink-0 items-center gap-2 border-b px-4">
                <SidebarTrigger class="-ml-1" />
                <Separator class="mr-2" orientation="vertical" />
                <div class="min-w-0 flex-1">
                    <slot name="header">
                        <h1 class="text-sm font-medium">{{ props.title }}</h1>
                    </slot>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <slot name="actions" />
                    <AppearanceToggle />
                </div>
            </header>
            <div :class="cn('flex flex-1 flex-col', props.padded && 'gap-4 p-4 pt-0', props.fullHeight && 'min-h-0 overflow-hidden')">
                <slot />
            </div>
        </SidebarInset>
    </SidebarProvider>
</template>
