<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, watch } from 'vue';
import AppSidebar from '@/components/AppSidebar.vue';
import { Separator } from '@/components/ui/separator';
import { SidebarInset, SidebarProvider, SidebarTrigger } from '@/components/ui/sidebar';
import { syncNotificationState, useGlobalChatNotifications, type NotificationState } from '@/composables/useChatNotifications';
import { useChatPoll } from '@/composables/useChatPoll';
import { http } from '@/lib/http';
import { notifications as whatsappNotificationsRoute } from '@/routes/app/whatsapp';
import { cn } from 'cn';

const sidebarDefaultOpen = typeof document === 'undefined' ? true : !document.cookie.includes('sidebar_state=false');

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

const page = usePage();
useGlobalChatNotifications();

watch(
    () => page.props.whatsappNotifications as NotificationState | null | undefined,
    (value) => {
        if (value) {
            syncNotificationState(value);
        }
    },
    { immediate: true },
);

let notificationsAbort: AbortController | null = null;

async function pollNotifications(): Promise<void> {
    if (page.url.startsWith('/app/whatsapp/')) {
        return;
    }

    notificationsAbort?.abort();
    notificationsAbort = new AbortController();

    const payload = await http.get<NotificationState>(whatsappNotificationsRoute.url(), {
        signal: notificationsAbort.signal,
    });

    syncNotificationState(payload);
}

useChatPoll(pollNotifications, 6000, { runWhenHidden: true });

onBeforeUnmount(() => {
    notificationsAbort?.abort();
    notificationsAbort = null;
});
</script>

<template>
    <SidebarProvider :default-open="sidebarDefaultOpen" :class="cn(props.fullHeight && 'h-svh overflow-hidden')">
        <AppSidebar />
        <SidebarInset>
            <header class="flex h-16 shrink-0 items-center gap-2 border-b px-4">
                <SidebarTrigger class="-ml-1" />
                <Separator class="mr-2 h-5 self-center!" orientation="vertical" />
                <div class="min-w-0 flex-1">
                    <slot name="header">
                        <h1 class="text-sm font-medium">{{ props.title }}</h1>
                    </slot>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <slot name="actions" />
                </div>
            </header>
            <div :class="cn('flex flex-1 flex-col', props.padded && 'gap-4 p-4 pt-0', props.fullHeight && 'min-h-0 overflow-hidden')">
                <slot />
            </div>
        </SidebarInset>
    </SidebarProvider>
</template>
