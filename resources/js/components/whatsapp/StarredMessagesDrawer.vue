<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ArrowLeft, BookmarkX, ChevronRight, FileText, Loader2, Star, StarOff } from '@lucide/vue';
import { PhDotsThreeVertical, PhMagnifyingGlass } from '@phosphor-icons/vue';
import { computed, ref, watch } from 'vue';
import { AlertDialog, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { ScrollArea } from '@/components/ui/scroll-area';
import { Sheet, SheetContent, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import MessageStatus from '@/components/whatsapp/MessageStatus.vue';
import { useWhatsAppFormat } from '@/composables/useWhatsAppFormat';
import { http } from '@/lib/http';
import { starred as starredMessagesRoute } from '@/routes/app/whatsapp/device';
import { clear as clearStarredRoute } from '@/routes/app/whatsapp/device/starred';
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
const search = ref('');
const clearDialogOpen = ref(false);
const clearing = ref(false);
const clearError = ref<string | null>(null);

watch(
    () => props.open,
    (open) => {
        if (open) {
            search.value = '';
            clearDialogOpen.value = false;
            clearError.value = null;
            void load();
        }
    },
);

const visibleMessages = computed(() => {
    const term = search.value.trim().toLowerCase();

    if (term === '') {
        return messages.value;
    }

    return messages.value.filter((message) =>
        [message.chat.name, message.sender_name, message.body, message.media_filename]
            .filter((value): value is string => typeof value === 'string')
            .some((value) => value.toLowerCase().includes(term)),
    );
});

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

async function clearAll(): Promise<void> {
    if (props.device === null || clearing.value) {
        return;
    }

    clearing.value = true;
    clearError.value = null;

    try {
        await http.delete(clearStarredRoute.url({ device: props.device }));
        messages.value = [];
        clearDialogOpen.value = false;
    } catch {
        clearError.value = 'Gagal menghapus semua bintang.';
    } finally {
        clearing.value = false;
    }
}

function openChat(message: WhatsAppStarredMessage): void {
    if (props.device === null) {
        return;
    }

    emit('update:open', false);
    router.visit(`/app/whatsapp/${props.device}/${encodeURIComponent(message.chat.jid)}`);
}

function senderName(message: WhatsAppStarredMessage): string {
    if (message.is_outgoing) {
        return 'Anda';
    }

    return message.sender_name ?? message.chat.name;
}

function recipientName(message: WhatsAppStarredMessage): string {
    return message.is_outgoing ? message.chat.name : 'Anda';
}

function preview(message: WhatsAppStarredMessage): string {
    const body = message.body?.trim() ?? '';

    if (body !== '') {
        return body;
    }

    return message.media_filename ?? `[${message.type}]`;
}
</script>

<template>
    <Sheet :open="open" @update:open="emit('update:open', $event)">
        <SheetContent side="left" :show-close-button="false" class="w-full gap-0 p-0 sm:max-w-sm">
            <SheetHeader class="flex-row items-center gap-1 space-y-0 border-b p-2">
                <Button variant="ghost" size="icon-sm" type="button" aria-label="Tutup" @click="emit('update:open', false)">
                    <ArrowLeft class="size-4" />
                </Button>
                <SheetTitle class="min-w-0 flex-1 truncate text-sm font-medium">Pesan berbintang</SheetTitle>
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button variant="ghost" size="icon-sm" type="button" aria-label="Menu pesan berbintang">
                            <PhDotsThreeVertical class="size-5" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-auto whitespace-nowrap">
                        <DropdownMenuItem :disabled="loading || props.device === null" @select="load">Muat ulang</DropdownMenuItem>
                        <DropdownMenuItem variant="destructive" class="gap-2" :disabled="loading || clearing || props.device === null || messages.length === 0" @select="clearDialogOpen = true">
                            <Loader2 v-if="clearing" class="animate-spin" />
                            <StarOff v-else />
                            Hapus semua bintang
                        </DropdownMenuItem>
                        <DropdownMenuItem @select="emit('update:open', false)">Tutup</DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </SheetHeader>

            <div class="border-b px-3 py-2">
                <div class="relative">
                    <PhMagnifyingGlass weight="duotone" class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input v-model="search" class="h-9 rounded-full pl-8 text-xs" placeholder="Cari" aria-label="Cari pesan berbintang" />
                </div>
            </div>

            <div v-if="loading" class="flex flex-1 items-center justify-center text-muted-foreground">
                <Loader2 class="size-5 animate-spin" />
            </div>

            <p v-else-if="error" class="flex flex-1 items-center justify-center p-6 text-center text-xs text-destructive">{{ error }}</p>

            <ScrollArea v-else-if="visibleMessages.length" class="min-h-0 flex-1">
                <div class="flex flex-col gap-1 p-2">
                    <button
                        v-for="message in visibleMessages"
                        :key="message.id"
                        type="button"
                        class="flex w-full flex-col gap-1.5 rounded-lg px-1 py-2 text-left transition-colors hover:bg-muted/40"
                        @click="openChat(message)">
                        <div class="flex items-center gap-2">
                            <Avatar class="size-7 shrink-0">
                                <AvatarFallback class="text-[10px]">{{ formatter.initials(message.chat.name) }}</AvatarFallback>
                            </Avatar>
                            <span class="min-w-0 flex-1 truncate text-xs font-medium">{{ senderName(message) }} &rsaquo; {{ recipientName(message) }}</span>
                            <span class="shrink-0 text-[10px] text-muted-foreground">{{ formatter.chatTime(message.sent_at) }}</span>
                            <ChevronRight class="size-3.5 shrink-0 text-muted-foreground" />
                        </div>

                        <div :class="message.is_outgoing ? 'justify-end' : 'justify-start'" class="flex w-full">
                            <div
                                :class="[
                                    message.is_outgoing
                                        ? 'rounded-br-sm bg-primary text-primary-foreground dark:bg-primary/10 dark:text-foreground dark:ring-1 dark:ring-primary/15'
                                        : 'rounded-bl-sm bg-muted text-foreground',
                                ]"
                                class="max-w-[85%] min-w-0 rounded-2xl px-3 py-2 break-words">
                                <div v-if="message.media_filename" class="flex items-center gap-2 py-0.5">
                                    <FileText class="size-4 shrink-0 opacity-80" />
                                    <span class="min-w-0 flex-1 truncate text-sm">{{ message.media_filename }}</span>
                                    <span class="shrink-0 text-[10px] tabular-nums opacity-70">{{ formatter.fileSize(message.media_size) }}</span>
                                </div>
                                <p v-if="message.body" class="text-sm break-words whitespace-pre-line">{{ message.body }}</p>
                                <p v-else-if="!message.media_filename" class="text-sm break-words whitespace-pre-line">{{ preview(message) }}</p>
                                <span
                                    :class="message.is_outgoing ? 'text-primary-foreground/70 dark:text-muted-foreground' : 'text-muted-foreground'"
                                    class="mt-1 flex items-center justify-end gap-1 text-[10px]">
                                    <Star class="size-3 fill-current" />
                                    {{ formatter.messageTime(message.sent_at) }}
                                    <MessageStatus v-if="message.is_outgoing" :status="message.status" />
                                </span>
                            </div>
                        </div>
                    </button>
                </div>
            </ScrollArea>

            <div v-else class="flex flex-1 items-center justify-center p-4">
                <Empty class="border-0">
                    <EmptyHeader>
                        <EmptyMedia variant="icon">
                            <BookmarkX />
                        </EmptyMedia>
                        <EmptyTitle>{{ search.trim() !== '' ? 'Pesan tidak ditemukan' : 'Belum ada pesan berbintang' }}</EmptyTitle>
                        <EmptyDescription>{{ search.trim() !== '' ? 'Coba kata kunci lain.' : 'Pesan yang kamu bintangi akan muncul di sini.' }}</EmptyDescription>
                    </EmptyHeader>
                </Empty>
            </div>
        </SheetContent>
    </Sheet>

    <AlertDialog :open="clearDialogOpen" @update:open="clearDialogOpen = $event">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>Hapus semua bintang?</AlertDialogTitle>
                <AlertDialogDescription>Semua pesan berbintang di perangkat ini akan kehilangan bintangnya.</AlertDialogDescription>
            </AlertDialogHeader>
            <p v-if="clearError" class="text-sm text-destructive">{{ clearError }}</p>
            <AlertDialogFooter>
                <AlertDialogCancel :disabled="clearing">Batal</AlertDialogCancel>
                <Button variant="destructive" type="button" class="gap-2" :disabled="clearing" @click="clearAll">
                    <Loader2 v-if="clearing" class="animate-spin" />
                    Hapus semua
                </Button>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
