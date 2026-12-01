<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { BookmarkX, Loader2 } from '@lucide/vue';
import { ref, watch } from 'vue';
import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/components/ui/empty';
import { ScrollArea } from '@/components/ui/scroll-area';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { useWhatsAppFormat } from '@/composables/useWhatsAppFormat';
import { http } from '@/lib/http';
import { starred as starredMessagesRoute } from '@/routes/app/whatsapp/device';
import type { WhatsAppStarredMessage } from '@/types/whatsapp';

const props = defineProps<{
    open: boolean;
    device: string | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const formatter = useWhatsAppFormat();
const messages = ref<WhatsAppStarredMessage[]>([]);
const loading = ref(false);
const error = ref<string | null>(null);

watch(
    () => props.open,
    (open) => {
        if (open) {
            void load();
        }
    },
);

async function load(): Promise<void> {
    if (props.device === null) {
        return;
    }

    loading.value = true;
    error.value = null;

    try {
        const payload = await http.get<{ messages: WhatsAppStarredMessage[] }>(starredMessagesRoute.url({ device: props.device }));
        messages.value = payload.messages;
    } catch {
        error.value = 'Gagal memuat pesan berbintang.';
    } finally {
        loading.value = false;
    }
}

function openChat(message: WhatsAppStarredMessage): void {
    if (props.device === null) {
        return;
    }

    emit('update:open', false);
    router.visit(`/app/whatsapp/${props.device}/${encodeURIComponent(message.chat.jid)}`);
}

function preview(message: WhatsAppStarredMessage): string {
    const body = message.body?.trim() ?? '';

    if (body !== '') {
        return body;
    }

    return message.media_filename ?? `[${message.type}]`;
}

function sender(message: WhatsAppStarredMessage): string {
    if (message.is_outgoing) {
        return 'Anda';
    }

    return message.sender_name ?? (message.sender_jid === null ? message.chat.name : `+${message.sender_jid.split('@')[0]}`);
}
</script>

<template>
    <Sheet :open="open" @update:open="emit('update:open', $event)">
        <SheetContent side="left" class="w-full gap-0 p-0 sm:max-w-sm">
            <SheetHeader class="border-b px-4 py-3 pr-12">
                <SheetTitle>Pesan berbintang</SheetTitle>
                <SheetDescription>Pesan yang kamu bintangi di perangkat ini.</SheetDescription>
            </SheetHeader>

            <div v-if="loading" class="flex flex-1 items-center justify-center text-muted-foreground">
                <Loader2 class="size-5 animate-spin" />
            </div>

            <p v-else-if="error" class="flex flex-1 items-center justify-center p-6 text-center text-xs text-destructive">{{ error }}</p>

            <ScrollArea v-else-if="messages.length" class="min-h-0 flex-1">
                <div class="flex flex-col gap-1.5 p-3">
                    <button
                        v-for="message in messages"
                        :key="message.id"
                        type="button"
                        class="flex w-full flex-col gap-1 rounded-lg border px-3 py-2 text-left transition-colors hover:bg-muted"
                        @click="openChat(message)">
                        <div class="flex items-center justify-between gap-3">
                            <span class="truncate text-xs font-medium">{{ message.chat.name }}</span>
                            <span class="shrink-0 text-[10px] text-muted-foreground">{{ formatter.chatTime(message.sent_at) }}</span>
                        </div>
                        <p class="line-clamp-2 text-xs text-muted-foreground">{{ preview(message) }}</p>
                        <span class="text-[10px] text-muted-foreground">{{ sender(message) }}</span>
                    </button>
                </div>
            </ScrollArea>

            <div v-else class="flex flex-1 items-center justify-center p-4">
                <Empty class="border-0">
                    <EmptyHeader>
                        <EmptyMedia variant="icon">
                            <BookmarkX />
                        </EmptyMedia>
                        <EmptyTitle>Belum ada pesan berbintang</EmptyTitle>
                        <EmptyDescription>Pesan yang kamu bintangi akan muncul di sini.</EmptyDescription>
                    </EmptyHeader>
                </Empty>
            </div>
        </SheetContent>
    </Sheet>
</template>
