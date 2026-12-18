<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    Archive,
    ArchiveX,
    ArrowLeft,
    Check,
    CheckCheck,
    ChevronDown,
    Info,
    ListChecks,
    Loader2,
    Mail,
    MessageSquareOff,
    MessageSquarePlus,
    Pin,
    PinOff,
    Plus,
    Reply,
    Send,
    Star,
    StarOff,
    X,
    Tag,
} from '@lucide/vue';
import { PhDotsThreeVertical, PhFileText, PhLinkBreak, PhLinkSimple, PhMagnifyingGlass, PhPaperclip, PhPencilSimple, PhTrash } from '@phosphor-icons/vue';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppShell from '@/components/AppShell.vue';
import { AlertDialog, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { ContextMenu, ContextMenuContent, ContextMenuItem, ContextMenuTrigger } from '@/components/ui/context-menu';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Breadcrumb, BreadcrumbItem, BreadcrumbLink, BreadcrumbList, BreadcrumbPage, BreadcrumbSeparator } from '@/components/ui/breadcrumb';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { ScrollArea } from '@/components/ui/scroll-area';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { Textarea } from '@/components/ui/textarea';
import ChatInfoPanel from '@/components/whatsapp/ChatInfoPanel.vue';
import ContactStatusBadge from '@/components/contacts/ContactStatusBadge.vue';
import BulkChatLabelDialog from '@/components/whatsapp/BulkChatLabelDialog.vue';
import ChatLabelFilter from '@/components/whatsapp/ChatLabelFilter.vue';
import ChatLabelDialog from '@/components/whatsapp/ChatLabelDialog.vue';
import ChatListItem from '@/components/whatsapp/ChatListItem.vue';
import EmojiPicker from '@/components/whatsapp/EmojiPicker.vue';
import DeviceCard from '@/components/whatsapp/DeviceCard.vue';
import DeviceEditDialog from '@/components/whatsapp/DeviceEditDialog.vue';
import MessageStatus from '@/components/whatsapp/MessageStatus.vue';
import MessageText from '@/components/whatsapp/MessageText.vue';
import PairDeviceDialog from '@/components/whatsapp/PairDeviceDialog.vue';
import StarredMessagesDrawer from '@/components/whatsapp/StarredMessagesDrawer.vue';
import { useChatAvatar } from '@/composables/useChatAvatar';
import { useChatInfo } from '@/composables/useChatInfo';
import { sync as chatSyncRoute } from '@/routes/app/whatsapp';
import { sync as deviceSyncRoute, readAll as deviceReadAllRoute } from '@/routes/app/whatsapp/device';
import { media as messageMedia, star as messageStarRoute } from '@/routes/app/whatsapp/messages';
import { chatFilterOptions, useChatFilter } from '@/composables/useChatFilter';
import { useChatMessages, type ReplyTarget } from '@/composables/useChatMessages';
import { setLocalUnreadTotal, syncNotificationState, type NotificationState } from '@/composables/useChatNotifications';
import { useChatPoll } from '@/composables/useChatPoll';
import { useChatScroll } from '@/composables/useChatScroll';
import { reloadDevices, useDeviceActions } from '@/composables/useDeviceActions';
import { deviceFilterOptions, useDeviceFilter } from '@/composables/useDeviceFilter';
import { useWhatsAppFormat } from '@/composables/useWhatsAppFormat';
import { avatarColor } from '@/lib/avatar-color';
import { http } from '@/lib/http';
import { cn } from 'cn';
import { unread as chatUnreadRoute, archive as chatArchiveRoute, pin as chatPinRoute } from '@/routes/app/whatsapp/chat';
import { bulk as chatBulkRoute } from '@/routes/app/whatsapp/chats';
import { index as devicesIndexRoute } from '@/routes/app/whatsapp/devices';
import type { WhatsAppChat, WhatsAppDevice, WhatsAppDeviceStatus, WhatsAppLabel, WhatsAppMessage, WhatsAppMessageTemplate } from '@/types/whatsapp';

const props = defineProps<{
    device: string | null;
    chat: string | null;
    devices: WhatsAppDevice[];
    activeDevice: WhatsAppDevice | null;
    chats: WhatsAppChat[];
    activeChat: WhatsAppChat | null;
    messages: WhatsAppMessage[];
    gatewayAvailable: boolean;
    unreadTotal: number;
    labels: WhatsAppLabel[];
    templates: WhatsAppMessageTemplate[];
    savedContacts?: { id: number; name: string; phone: string | null; avatar_url: string | null }[];
}>();

const page = usePage();
const formatter = useWhatsAppFormat();
const chatAvatar = useChatAvatar();

watch(
    () => page.url,
    (url) => {
        if (!url.includes('pair=')) {
            return;
        }

        openPairing(null);

        const next = new URL(window.location.href);
        next.searchParams.delete('pair');
        window.history.replaceState(window.history.state, '', next);
    },
    { immediate: true },
);

const deviceList = ref<WhatsAppDevice[]>(props.devices);

watch(
    () => props.devices,
    (value) => {
        deviceList.value = value;
    },
);

const { filter, filtered, setFilter } = useDeviceFilter(deviceList);
const { processingId, error: actionError, disconnect, remove } = useDeviceActions(reloadDevices);

const chatList = ref<WhatsAppChat[]>(props.chats);
const messageList = ref<WhatsAppMessage[]>(props.messages);
const gatewayAvailable = ref(props.gatewayAvailable);
const activeDeviceStatus = ref<WhatsAppDeviceStatus | null>(props.activeDevice?.status ?? null);
let messageListChatId: number | null = props.activeChat?.id ?? null;

watch(
    () => props.gatewayAvailable,
    (value) => {
        gatewayAvailable.value = value;
    },
);

watch(
    () => [props.activeDevice?.gowa_device_id, props.activeDevice?.status] as const,
    ([deviceId, status], [previousDeviceId]) => {
        if (deviceId !== previousDeviceId) {
            abortChatPolls();
        }

        activeDeviceStatus.value = status ?? null;
    },
);

watch(
    () => props.chats,
    (value) => {
        chatList.value = value;
    },
);

const unreadTotal = ref(props.unreadTotal);

watch(
    () => props.unreadTotal,
    (value) => {
        unreadTotal.value = value;
        setLocalUnreadTotal(value);
    },
);

watch([() => props.activeChat?.id, () => props.messages], ([chatId, value]) => {
    const id = chatId ?? null;

    if (id !== messageListChatId) {
        messageListChatId = id;
        messageList.value = value;

        return;
    }

    mergeMessages(value);
});

const { filter: chatFilter, search: chatSearch, label: chatLabel, archived: chatArchived, filtered: filteredChats, setFilter: setChatFilter, setArchived: setChatArchived } = useChatFilter(chatList);
const visibleChats = computed(() => filteredChats.value.filter((item) => item.last_message_preview !== null || item.last_message_at !== null));

const labelDialogOpen = ref(false);
const labelDialogChat = ref<WhatsAppChat | null>(null);

const pairingOpen = ref(false);
const pairingDevice = ref<WhatsAppDevice | null>(null);
const pendingDelete = ref<WhatsAppDevice | null>(null);
const editingDevice = ref<WhatsAppDevice | null>(null);

const draft = ref('');
const emojiOpen = ref(false);
const failedMedia = ref(new Set<number>());
const chatInfoOpen = ref(false);
const replyingTo = ref<WhatsAppMessage | null>(null);
const starredOpen = ref(false);
const messageSearchOpen = ref(false);
const messageQuery = ref('');
const messageSearchBar = ref<HTMLElement | null>(null);
const lightboxOpen = ref(false);
const lightboxSrc = ref<string | undefined>(undefined);
const selectingChats = ref(false);
const selectedChatJids = ref<string[]>([]);
const bulkProcessing = ref(false);
const bulkLabelOpen = ref(false);
const messageViewport = ref<HTMLElement | null>(null);
const composerForm = ref<HTMLFormElement | null>(null);
const fileInput = ref<HTMLInputElement | null>(null);

type QueuedAttachment = {
    id: number;
    file: File;
    previewUrl?: string;
};

const attachmentOpen = ref(false);
const attachmentFiles = ref<QueuedAttachment[]>([]);
const attachmentCaption = ref('');
const attachmentSending = ref(false);
const activeAttachmentId = ref<number | null>(null);
let nextAttachmentId = -1;

const activeAttachment = computed<QueuedAttachment | null>(() => {
    return attachmentFiles.value.find((item) => item.id === activeAttachmentId.value) ?? attachmentFiles.value[0] ?? null;
});

function revokeAttachmentPreviews(items: QueuedAttachment[]): void {
    for (const item of items) {
        if (item.previewUrl) {
            URL.revokeObjectURL(item.previewUrl);
        }
    }
}

function queueAttachments(files: File[]): void {
    if (files.length === 0) {
        return;
    }

    for (const file of files) {
        attachmentFiles.value.push({
            id: nextAttachmentId,
            file,
            previewUrl: file.type.startsWith('image/') ? URL.createObjectURL(file) : undefined,
        });
        nextAttachmentId -= 1;
    }

    activeAttachmentId.value = attachmentFiles.value[attachmentFiles.value.length - 1]?.id ?? null;

    attachmentOpen.value = true;
}

function removeAttachment(id: number): void {
    const index = attachmentFiles.value.findIndex((item) => item.id === id);

    if (index === -1) {
        return;
    }

    revokeAttachmentPreviews([attachmentFiles.value[index]]);
    attachmentFiles.value.splice(index, 1);

    if (attachmentFiles.value.length === 0) {
        closeAttachmentDialog(false);

        return;
    }

    if (activeAttachmentId.value === id) {
        activeAttachmentId.value = attachmentFiles.value[Math.min(index, attachmentFiles.value.length - 1)]?.id ?? null;
    }
}

function closeAttachmentDialog(open: boolean): void {
    if (open || attachmentSending.value) {
        return;
    }

    attachmentOpen.value = false;
    activeAttachmentId.value = null;
    revokeAttachmentPreviews(attachmentFiles.value);
    attachmentFiles.value = [];
    attachmentCaption.value = '';
}

async function sendQueuedAttachments(): Promise<void> {
    const account = selectedAccount.value;
    const chat = selectedChat.value;

    if (account === null || chat === null || attachmentFiles.value.length === 0) {
        return;
    }

    const items = [...attachmentFiles.value];
    const caption = attachmentCaption.value.trim();
    const previousReply = replyingTo.value;
    const replyTo = previousReply === null ? null : replyTarget(previousReply);
    attachmentSending.value = true;
    replyingTo.value = null;

    let allSent = true;

    try {
        for (const [index, item] of items.entries()) {
            const ok = await send(account.gowa_device_id, chat.jid, index === 0 ? caption : '', item.file, index === 0 ? replyTo : null);

            if (!ok) {
                allSent = false;

                if (index === 0 && replyingTo.value === null) {
                    replyingTo.value = previousReply;
                }

                break;
            }

            removeAttachment(item.id);
        }
    } finally {
        attachmentSending.value = false;

        if (allSent && attachmentFiles.value.length === 0) {
            closeAttachmentDialog(false);
        }
    }
}

function reloadChat(): Promise<void> {
    return new Promise((resolve) => {
        router.reload({
            only: ['chats', 'messages', 'activeChat', 'gatewayAvailable'],
            onFinish: () => resolve(),
        });
    });
}

const { pending: pendingMessages, error: sendError, send } = useChatMessages({ onSent: insertMessage, onChanged: reloadChat });
const { scrollToBottom, onChatScroll } = useChatScroll(messageViewport, () => messageList.value.length + pendingMessages.value.length);

function focusComposer(): void {
    void nextTick(() => {
        composerForm.value?.querySelector<HTMLElement>('[data-composer-input]')?.focus();
    });
}

function focusAttachmentCaption(): void {
    void nextTick(() => {
        document.querySelector<HTMLElement>('[data-attachment-caption]')?.focus();
    });
}

function resizeComposer(): void {
    void nextTick(() => {
        const element = composerForm.value?.querySelector<HTMLTextAreaElement>('[data-composer-input]');

        if (!element) {
            return;
        }

        element.style.height = 'auto';
        element.style.height = `${Math.min(element.scrollHeight, 128)}px`;
    });
}

watch(draft, resizeComposer);

const templateToken = computed<{ start: number; query: string } | null>(() => {
    const match = /(?:^|\s)\/([a-z0-9_-]*)$/i.exec(draft.value);

    if (match === null) {
        return null;
    }

    const query = match[1] ?? '';

    return { start: match.index + match[0].length - query.length - 1, query };
});

const templateDismissed = ref(false);

watch(draft, () => {
    templateDismissed.value = false;
});

const templateResults = computed<WhatsAppMessageTemplate[]>(() => {
    const token = templateToken.value;

    if (token === null) {
        return [];
    }

    const term = token.query.toLowerCase();

    return props.templates.filter((template) => template.shortcut.includes(term) || template.name.toLowerCase().includes(term)).sort((a, b) => a.shortcut.localeCompare(b.shortcut));
});

const templateMenuOpen = computed(() => templateToken.value !== null && !templateDismissed.value && templateResults.value.length > 0);
const templateIndex = ref(0);

watch(templateResults, () => {
    templateIndex.value = 0;
});

function expandTemplate(template: WhatsAppMessageTemplate): string {
    const name = selectedChat.value?.name ?? '';
    const date = new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date());

    return template.body.replaceAll('{{nama}}', name).replaceAll('{{tanggal}}', date);
}

function insertTemplate(template: WhatsAppMessageTemplate): void {
    const token = templateToken.value;

    if (token === null) {
        return;
    }

    draft.value = `${draft.value.slice(0, token.start)}${expandTemplate(template)}`;
    templateDismissed.value = true;
    focusComposer();
}

function moveTemplateSelection(delta: number): void {
    const count = templateResults.value.length;

    if (count === 0) {
        return;
    }

    templateIndex.value = (templateIndex.value + delta + count) % count;
}

function onComposerKeydown(event: KeyboardEvent): void {
    if (mentionMenuOpen.value) {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            moveMentionSelection(1);

            return;
        }

        if (event.key === 'ArrowUp') {
            event.preventDefault();
            moveMentionSelection(-1);

            return;
        }

        if (event.key === 'Enter' || event.key === 'Tab') {
            event.preventDefault();

            const member = mentionResults.value[mentionIndex.value];

            if (member !== undefined) {
                insertMention(member);
            }

            return;
        }
    }

    if (templateMenuOpen.value) {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            moveTemplateSelection(1);

            return;
        }

        if (event.key === 'ArrowUp') {
            event.preventDefault();
            moveTemplateSelection(-1);

            return;
        }

        if (event.key === 'Enter' || event.key === 'Tab') {
            event.preventDefault();

            const template = templateResults.value[templateIndex.value];

            if (template !== undefined) {
                insertTemplate(template);
            }

            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            templateDismissed.value = true;

            return;
        }
    }

    if (event.key !== 'Enter' || event.shiftKey || event.isComposing || draft.value.trim() === '') {
        return;
    }

    event.preventDefault();
    void sendMessage();
}

watch(
    () => props.activeChat?.id,
    () => {
        void scrollToBottom();
        focusComposer();
    },
);

const selectedAccount = computed(() => props.activeDevice);
const selectedChat = computed(() => props.activeChat);
const activeChatAvatar = computed(() => (selectedChat.value === null ? undefined : chatAvatarUrl(selectedChat.value)));
const { info: chatInfo, loading: chatInfoLoading, error: chatInfoError, load: loadChatInfo, reset: resetChatInfo } = useChatInfo();

watch(chatInfoOpen, (open) => {
    const account = selectedAccount.value;
    const chat = selectedChat.value;

    if (!open) {
        return;
    }

    if (account === null || chat === null) {
        chatInfoOpen.value = false;

        return;
    }

    void loadChatInfo(account.gowa_device_id, chat.jid);
});

watch(
    () => props.activeChat?.id,
    () => {
        chatMessagesAbort?.abort();
        chatMessagesAbort = null;
        failedMedia.value.clear();
        chatInfoOpen.value = false;
        replyingTo.value = null;
        closeMessageSearch();
        resetChatInfo();
    },
);

watch(gatewayAvailable, (available, wasAvailable) => {
    if (available && !wasAvailable) {
        failedMedia.value.clear();
    }
});

watch(
    () => props.messages.length,
    () => {
        const account = selectedAccount.value;
        const chat = selectedChat.value;

        if (chatInfoOpen.value && account !== null && chat !== null) {
            void loadChatInfo(account.gowa_device_id, chat.jid, true);
        }
    },
);

const mentionedJids = ref<string[]>([]);

watch(
    () => [selectedAccount.value?.gowa_device_id, selectedChat.value?.jid, selectedChat.value?.is_group] as const,
    ([deviceId, chatJid, isGroup]) => {
        mentionedJids.value = [];

        if (deviceId && chatJid && isGroup && chatInfo.value?.contact.jid !== chatJid) {
            void loadChatInfo(deviceId, chatJid);
        }
    },
    { immediate: true },
);

const mentionDismissed = ref(false);
const mentionIndex = ref(0);

watch(draft, () => {
    mentionDismissed.value = false;
});

const mentionToken = computed<{ start: number; query: string } | null>(() => {
    if (!selectedChat.value?.is_group) {
        return null;
    }

    const match = /(?:^|\s)@([^\s@]*)$/.exec(draft.value);

    if (match === null) {
        return null;
    }

    const atIndex = draft.value.lastIndexOf('@');

    return atIndex === -1 ? null : { start: atIndex, query: match[1] };
});

const mentionResults = computed(() => {
    const token = mentionToken.value;
    const participants = chatInfo.value?.participants ?? [];

    if (token === null || participants.length === 0) {
        return [];
    }

    const term = token.query.toLowerCase();
    const ownDigits = selectedAccount.value?.phone_number?.replace(/\D+/g, '') ?? '';

    return participants
        .filter((member) => {
            if (ownDigits !== '') {
                const memberDigits = (member.phone ?? member.jid.split('@')[0]).replace(/\D+/g, '');
                if (memberDigits === ownDigits) {
                    return false;
                }
            }

            if (term === '') {
                return true;
            }

            return (
                (member.name?.toLowerCase().includes(term) ?? false) ||
                (member.phone?.toLowerCase().includes(term) ?? false) ||
                member.jid.toLowerCase().includes(term)
            );
        })
        .slice(0, 12);
});

const mentionMenuOpen = computed(() => mentionToken.value !== null && !mentionDismissed.value);

const mentionNameByNumber = computed(() => {
    const map = new Map<string, string>();
    for (const member of chatInfo.value?.participants ?? []) {
        const displayName = member.name?.trim();
        if (!displayName) {
            continue;
        }
        const jidNumber = member.jid.split('@')[0]?.trim();
        if (jidNumber) {
            map.set(jidNumber, displayName);
        }
        const phoneDigits = member.phone?.replace(/\D+/g, '');
        if (phoneDigits) {
            map.set(phoneDigits, displayName);
        }
    }
    return map;
});

function formatMessageText(text: string): string {
    if (mentionNameByNumber.value.size === 0) {
        return text;
    }

    return text.replace(/@(\d{5,})/g, (match, digits: string) => {
        const name = mentionNameByNumber.value.get(digits);
        return name ? `@${name}` : match;
    });
}

watch(mentionResults, () => {
    mentionIndex.value = 0;
});

function insertMention(member: { jid: string; phone: string | null; name: string | null }): void {
    const token = mentionToken.value;

    if (token === null) {
        return;
    }

    const handle = member.phone?.replace(/\D+/g, '') || member.jid.split('@')[0];
    draft.value = `${draft.value.slice(0, token.start)}@${handle} `;
    if (!mentionedJids.value.includes(member.jid)) {
        mentionedJids.value.push(member.jid);
    }
    mentionDismissed.value = true;
    focusComposer();
}

function moveMentionSelection(delta: number): void {
    const count = mentionResults.value.length;

    if (count === 0) {
        return;
    }

    mentionIndex.value = (mentionIndex.value + delta + count) % count;
}

const newChatOpen = ref(false);
const newChatSearch = ref('');
const startingChat = ref(false);

const filteredSavedContacts = computed(() => {
    const list = props.savedContacts ?? [];
    const term = newChatSearch.value.trim().toLowerCase();

    if (term === '') {
        return list;
    }

    return list.filter((item) => item.name.toLowerCase().includes(term) || (item.phone?.toLowerCase().includes(term) ?? false));
});

async function startChatWithContact(contactId: number): Promise<void> {
    if (selectedAccount.value === null || startingChat.value) {
        return;
    }

    startingChat.value = true;

    try {
        const payload = await http.post<{ href: string }>(`/app/whatsapp/${selectedAccount.value.gowa_device_id}/chats`, {
            contact_id: contactId,
        });
        newChatOpen.value = false;
        router.visit(payload.href, { preserveState: true, preserveScroll: true });
    } finally {
        startingChat.value = false;
    }
}

const isConnected = computed(() => activeDeviceStatus.value === 'connected');
const canSend = computed(() => isConnected.value && draft.value.trim() !== '');

function insertEmoji(emoji: string): void {
    draft.value += emoji;
}

let chatListMutationVersion = 0;

function replaceChat(updated: WhatsAppChat): void {
    chatListMutationVersion += 1;
    chatList.value = chatList.value.map((item) => (item.id === updated.id ? { ...item, ...updated } : item));
}

function patchChats(updated: WhatsAppChat[]): void {
    if (updated.length === 0) {
        return;
    }

    chatListMutationVersion += 1;
    const byId = new Map(updated.map((item) => [item.id, item]));

    chatList.value = chatList.value.map((item) => {
        const patch = byId.get(item.id);

        return patch !== undefined ? { ...item, ...patch } : item;
    });
}

function replyTargetLabel(message: WhatsAppMessage): string {
    if (message.is_outgoing) {
        return 'Anda';
    }

    if (selectedChat.value?.is_group) {
        return senderLabel(message);
    }

    return selectedChat.value?.name ?? 'Kontak';
}

function replyTargetBody(message: WhatsAppMessage): string {
    const body = message.body?.trim() ?? '';

    if (body !== '') {
        return body;
    }

    return message.media_filename ?? `[${message.type}]`;
}

function replyTarget(message: WhatsAppMessage): ReplyTarget | null {
    if (message.gowa_message_id === null) {
        return null;
    }

    return {
        id: message.gowa_message_id,
        body: replyTargetBody(message),
        sender: replyTargetLabel(message),
    };
}

function startReply(message: WhatsAppMessage): void {
    if (message.gowa_message_id === null) {
        return;
    }

    replyingTo.value = message;
    focusComposer();
}

function cancelReply(): void {
    replyingTo.value = null;
}

async function toggleMessageStarred(message: WhatsAppMessage): Promise<void> {
    const account = selectedAccount.value;
    const chat = selectedChat.value;

    if (account === null || chat === null || message.gowa_message_id === null) {
        return;
    }

    const payload = await http.put<{ message: WhatsAppMessage }>(
        messageStarRoute.url({
            device: account.gowa_device_id,
            chat: chat.jid,
            message: message.id,
        }),
        { starred: !message.is_starred },
    );

    mergeMessages([payload.message]);
}

async function markChatUnread(chat: WhatsAppChat): Promise<void> {
    const account = selectedAccount.value;

    if (account === null) {
        return;
    }

    const payload = await http.post<{ chat: WhatsAppChat }>(chatUnreadRoute.url({ device: account.gowa_device_id, chat: chat.jid }));

    replaceChat(payload.chat);

    if (!chat.is_archived) {
        unreadTotal.value = Math.max(0, unreadTotal.value + (payload.chat.unread_count - chat.unread_count));
        setLocalUnreadTotal(unreadTotal.value);
    }

    if (chat.id === selectedChat.value?.id) {
        router.visit(`/app/whatsapp/${account.gowa_device_id}`, {
            preserveState: true,
            preserveScroll: true,
        });
    }
}

async function toggleChatArchived(chat: WhatsAppChat): Promise<void> {
    const account = selectedAccount.value;

    if (account === null) {
        return;
    }

    const payload = await http.put<{ chat: WhatsAppChat }>(
        chatArchiveRoute.url({
            device: account.gowa_device_id,
            chat: chat.jid,
        }),
        {
            archived: !chat.is_archived,
        },
    );

    replaceChat(payload.chat);

    if (payload.chat.is_archived !== chat.is_archived) {
        const delta = payload.chat.is_archived ? -chat.unread_count : chat.unread_count;
        unreadTotal.value = Math.max(0, unreadTotal.value + delta);
        setLocalUnreadTotal(unreadTotal.value);
    }
}

async function toggleChatPinned(chat: WhatsAppChat): Promise<void> {
    const account = selectedAccount.value;

    if (account === null) {
        return;
    }

    const payload = await http.put<{ chat: WhatsAppChat }>(
        chatPinRoute.url({
            device: account.gowa_device_id,
            chat: chat.jid,
        }),
        {
            pinned: !chat.is_pinned,
        },
    );

    replaceChat(payload.chat);
}

async function markAllChatsRead(): Promise<void> {
    const account = selectedAccount.value;

    if (account === null) {
        return;
    }

    const payload = await http.post<{ chats: WhatsAppChat[] }>(deviceReadAllRoute.url({ device: account.gowa_device_id }));

    const cleared = chatList.value.filter((chat) => !chat.is_archived).reduce((sum, chat) => sum + chat.unread_count, 0);

    chatListMutationVersion += 1;
    chatList.value = chatList.value.map((chat) => ({
        ...chat,
        unread_count: 0,
    }));

    mergeChatList(payload.chats.map((chat) => ({ ...chat, unread_count: 0 })));
    unreadTotal.value = Math.max(0, unreadTotal.value - cleared);
    setLocalUnreadTotal(unreadTotal.value);
}

function startChatSelection(): void {
    selectedChatJids.value = [];
    selectingChats.value = true;
}

function stopChatSelection(): void {
    selectingChats.value = false;
    selectedChatJids.value = [];
    bulkLabelOpen.value = false;
}

function isChatSelected(chat: WhatsAppChat): boolean {
    return selectedChatJids.value.includes(chat.jid);
}

function toggleChatSelection(chat: WhatsAppChat): void {
    selectedChatJids.value = isChatSelected(chat) ? selectedChatJids.value.filter((jid) => jid !== chat.jid) : [...selectedChatJids.value, chat.jid];
}

async function runBulkChatAction(action: 'archive' | 'unarchive' | 'read' | 'unread'): Promise<void> {
    const account = selectedAccount.value;

    if (account === null || selectedChatJids.value.length === 0 || bulkProcessing.value) {
        return;
    }

    bulkProcessing.value = true;

    try {
        const payload = await http.post<{ chats: WhatsAppChat[] }>(chatBulkRoute.url({ device: account.gowa_device_id }), {
            action,
            chats: selectedChatJids.value,
        });

        const beforeById = new Map(chatList.value.map((item) => [item.id, item]));
        let unreadDelta = 0;

        for (const updated of payload.chats) {
            const before = beforeById.get(updated.id);

            if (before !== undefined) {
                const prevContribution = before.is_archived ? 0 : before.unread_count;
                const nextContribution = updated.is_archived ? 0 : updated.unread_count;
                unreadDelta += nextContribution - prevContribution;
            }
        }

        patchChats(payload.chats);
        unreadTotal.value = Math.max(0, unreadTotal.value + unreadDelta);
        setLocalUnreadTotal(unreadTotal.value);
        stopChatSelection();
    } finally {
        bulkProcessing.value = false;
    }
}

async function runBulkLabelAction(labelIds: number[]): Promise<void> {
    const account = selectedAccount.value;

    if (account === null || selectedChatJids.value.length === 0 || bulkProcessing.value) {
        return;
    }

    bulkProcessing.value = true;

    try {
        const payload = await http.post<{ chats: WhatsAppChat[] }>(chatBulkRoute.url({ device: account.gowa_device_id }), {
            action: 'label',
            labels: labelIds,
            chats: selectedChatJids.value,
        });

        patchChats(payload.chats);
        bulkLabelOpen.value = false;
        stopChatSelection();
    } finally {
        bulkProcessing.value = false;
    }
}

watch([chatArchived, () => selectedAccount.value?.gowa_device_id], () => stopChatSelection());

function openLabelDialog(chat: WhatsAppChat | null): void {
    labelDialogChat.value = chat;
    labelDialogOpen.value = true;
}

function reloadLabels(): void {
    chatListMutationVersion += 1;
    router.reload({ only: ['labels', 'chats'] });
}

const messageSearchTerm = computed(() => messageQuery.value.trim().toLowerCase());

const isSearchingMessages = computed(() => messageSearchOpen.value && messageSearchTerm.value !== '');

const visibleMessages = computed<WhatsAppMessage[]>(() => {
    if (!isSearchingMessages.value) {
        return messageList.value;
    }

    const term = messageSearchTerm.value;

    return messageList.value.filter((message) => (message.body ?? '').toLowerCase().includes(term) || (message.media_filename ?? '').toLowerCase().includes(term));
});

const visiblePendingMessages = computed(() => {
    if (isSearchingMessages.value) {
        return [];
    }

    const deviceId = selectedAccount.value?.gowa_device_id;
    const chatJid = selectedChat.value?.jid;

    if (!deviceId || !chatJid) {
        return [];
    }

    return pendingMessages.value.filter((item) => {
        if (item.deviceId !== deviceId || item.chatJid !== chatJid) {
            return false;
        }

        if (item.status !== 'failed') {
            return true;
        }

        const itemTime = new Date(item.sent_at).getTime();

        return !messageList.value.some((persisted) => {
            if (!persisted.is_outgoing || persisted.status !== 'failed') {
                return false;
            }

            if ((persisted.body ?? null) !== item.body || (persisted.media_filename ?? null) !== item.filename) {
                return false;
            }

            const persistedTime = new Date(persisted.sent_at).getTime();

            return Math.abs(persistedTime - itemTime) <= 30_000;
        });
    });
});

function isGroupIncomingMessage(message: WhatsAppMessage): boolean {
    return (selectedChat.value?.is_group ?? false) && !message.is_outgoing && (message.sender_jid !== null || message.sender_name !== null);
}

function showGroupSender(message: WhatsAppMessage, index: number): boolean {
    if (!isGroupIncomingMessage(message)) {
        return false;
    }

    const previous = visibleMessages.value[index - 1];

    return previous === undefined || previous.is_outgoing || previous.sender_jid !== message.sender_jid;
}

function senderLabel(message: WhatsAppMessage): string {
    if (message.sender_name !== null && message.sender_name !== '') {
        return message.sender_name;
    }

    const digits = message.sender_jid?.split('@')[0] ?? '';

    return digits !== '' ? `+${digits}` : 'Anggota grup';
}

function senderInitials(message: WhatsAppMessage): string {
    if (message.sender_name !== null && message.sender_name !== '') {
        return formatter.initials(message.sender_name);
    }

    const digits = message.sender_jid?.split('@')[0] ?? '';

    return digits !== '' ? digits.slice(-2) : 'WA';
}

function senderAvatar(message: WhatsAppMessage): string | undefined {
    return message.sender_jid === null ? undefined : chatAvatar.url(selectedAccount.value?.gowa_device_id, message.sender_jid);
}

function quotedSenderLabel(message: WhatsAppMessage): string {
    const original = message.reply_to_message_id === null ? undefined : messageList.value.find((item) => item.gowa_message_id === message.reply_to_message_id);

    if (original !== undefined) {
        if (original.is_outgoing) {
            return 'Anda';
        }

        if (original.sender_name !== null && original.sender_name !== '') {
            return original.sender_name;
        }

        return selectedChat.value?.is_group ? senderLabel(original) : (selectedChat.value?.name ?? senderLabel(original));
    }

    const jid = message.reply_to_sender_jid;

    if (jid === null) {
        return 'Pesan';
    }

    if (jid === selectedChat.value?.jid) {
        return selectedChat.value?.name ?? 'Kontak';
    }

    const accountPhone = selectedAccount.value?.phone_number;

    if (accountPhone !== null && accountPhone !== undefined && jid.startsWith(accountPhone)) {
        return 'Anda';
    }

    return `+${jid.split('@')[0]}`;
}

function quotedBody(message: WhatsAppMessage): string {
    const body = message.reply_to_body?.trim() ?? '';

    return body !== '' ? body : 'Media';
}

function toggleMessageSearch(): void {
    messageSearchOpen.value = !messageSearchOpen.value;

    if (!messageSearchOpen.value) {
        messageQuery.value = '';
    }
}

function closeMessageSearch(): void {
    messageSearchOpen.value = false;
    messageQuery.value = '';
}

watch(messageSearchOpen, (open) => {
    if (open) {
        void nextTick(() => messageSearchBar.value?.querySelector('input')?.focus());
    }
});

function hasOpenOverlay(): boolean {
    if (
        attachmentOpen.value ||
        chatInfoOpen.value ||
        lightboxOpen.value ||
        pairingOpen.value ||
        pendingDelete.value !== null ||
        editingDevice.value !== null ||
        emojiOpen.value ||
        starredOpen.value ||
        labelDialogOpen.value ||
        bulkLabelOpen.value ||
        templateMenuOpen.value
    ) {
        return true;
    }

    return (
        document.querySelector(
            '[role="dialog"][data-state="open"], [role="alertdialog"][data-state="open"], [role="menu"][data-state="open"], [data-slot="popover-content"][data-state="open"]',
        ) !== null
    );
}

function onWindowKeydown(event: KeyboardEvent): void {
    if (event.key !== 'Escape' || event.defaultPrevented) {
        return;
    }

    if (messageSearchOpen.value) {
        event.preventDefault();
        closeMessageSearch();

        return;
    }

    if (hasOpenOverlay()) {
        return;
    }

    if (replyingTo.value !== null) {
        event.preventDefault();
        cancelReply();

        return;
    }

    const account = selectedAccount.value;

    if (selectedChat.value === null || account === null) {
        return;
    }

    event.preventDefault();
    router.visit(`/app/whatsapp/${account.gowa_device_id}`);
}

onMounted(() => {
    window.addEventListener('keydown', onWindowKeydown);
    focusComposer();
});
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onWindowKeydown);
    abortChatPolls();
    deviceListAbort?.abort();
    deviceListAbort = null;
});

function openPairing(device: WhatsAppDevice | null): void {
    pairingDevice.value = device;
    pairingOpen.value = true;
}

function requestDelete(device: WhatsAppDevice): void {
    pendingDelete.value = device;
}

function openEdit(device: WhatsAppDevice): void {
    editingDevice.value = device;
}

function closeEditDialog(open: boolean): void {
    if (!open) {
        editingDevice.value = null;
    }
}

async function confirmDelete(): Promise<void> {
    const device = pendingDelete.value;

    if (device === null) {
        return;
    }

    if (await remove(device)) {
        pendingDelete.value = null;
    }
}

function closeDeleteDialog(open: boolean): void {
    if (!open) {
        pendingDelete.value = null;
    }
}

const mediaTypes = new Set(['image', 'sticker', 'video', 'video_note', 'audio', 'ptt', 'document']);

function isMediaMessage(message: WhatsAppMessage): boolean {
    return mediaTypes.has(message.type);
}

function openLightbox(message: WhatsAppMessage): void {
    const src = mediaUrl(message);

    if (!src) {
        return;
    }

    lightboxSrc.value = src;
    lightboxOpen.value = true;
}

function mediaUrl(message: WhatsAppMessage): string | undefined {
    const account = selectedAccount.value;
    const chat = selectedChat.value;

    if (!account || !chat || !message.gowa_message_id) {
        return undefined;
    }

    return messageMedia.url({
        device: account.gowa_device_id,
        chat: chat.jid,
        message: message.id,
    });
}

function chatAvatarUrl(chat: WhatsAppChat): string | undefined {
    return chat.avatar_url ?? chatAvatar.url(selectedAccount.value?.gowa_device_id, chat.jid);
}

function chatHref(chat: WhatsAppChat): string {
    const account = selectedAccount.value;

    return account === null ? '#' : `/app/whatsapp/${account.gowa_device_id}/${encodeURIComponent(chat.jid)}`;
}

async function sendMessage(): Promise<void> {
    const account = selectedAccount.value;
    const chat = selectedChat.value;
    const body = draft.value;

    if (account === null || chat === null || body.trim() === '') {
        return;
    }

    const replyTo = replyingTo.value === null ? null : replyTarget(replyingTo.value);
    const mentions = [...mentionedJids.value];

    draft.value = '';
    replyingTo.value = null;
    mentionedJids.value = [];
    await send(account.gowa_device_id, chat.jid, body, undefined, replyTo, mentions);
}

type ChatSyncPayload = {
    chat: WhatsAppChat;
    chats: WhatsAppChat[];
    messages: WhatsAppMessage[];
    gateway_available?: boolean;
    device_status?: WhatsAppDeviceStatus | null;
};

type DeviceSyncPayload = {
    chats: WhatsAppChat[];
    gateway_available: boolean;
    device_status?: WhatsAppDeviceStatus;
} & NotificationState;

function applyNotificationPayload(payload: DeviceSyncPayload): void {
    unreadTotal.value = payload.unread_total;
    syncNotificationState({
        unread_total: payload.unread_total,
        latest_unread_id: payload.latest_unread_id ?? null,
        latest_unread_at: payload.latest_unread_at ?? null,
        latest_incoming_id: payload.latest_incoming_id ?? null,
        latest_incoming_at: payload.latest_incoming_at ?? null,
    });
}

let chatListAbort: AbortController | null = null;
let chatMessagesAbort: AbortController | null = null;
let gatewayRefreshAbort: AbortController | null = null;
let deviceListAbort: AbortController | null = null;

function abortChatPolls(): void {
    chatListAbort?.abort();
    chatListAbort = null;
    chatMessagesAbort?.abort();
    chatMessagesAbort = null;
    gatewayRefreshAbort?.abort();
    gatewayRefreshAbort = null;
}

function mergeMessages(incoming: WhatsAppMessage[]): void {
    const merged = new Map(messageList.value.map((message) => [message.id, message]));

    for (const message of incoming) {
        merged.set(message.id, message);
    }

    messageList.value = [...merged.values()].sort(bySentAtThenId);
}

function insertMessage(message: WhatsAppMessage, context: { deviceId: string; chatJid: string }): void {
    if (selectedAccount.value?.gowa_device_id !== context.deviceId || selectedChat.value?.jid !== context.chatJid) {
        return;
    }

    mergeMessages([message]);
}

function bySentAtThenId(a: WhatsAppMessage, b: WhatsAppMessage): number {
    const left = new Date(a.sent_at).getTime();
    const right = new Date(b.sent_at).getTime();

    if (Number.isNaN(left) || Number.isNaN(right) || left === right) {
        return a.id - b.id;
    }

    return left - right;
}

// The sidebar is read straight from GOWA on every tick so new conversations and
// their last activity appear without opening anything. Stored entries are kept
// when they carry newer activity than the payload, so the slower message poll
// cannot undo a fresh preview.
async function pollChatList(): Promise<void> {
    const account = selectedAccount.value;

    if (account === null) {
        return;
    }

    const targetDeviceId = account.gowa_device_id;
    const mutationVersion = chatListMutationVersion;

    chatListAbort?.abort();
    chatListAbort = new AbortController();

    const payload = await http.get<DeviceSyncPayload>(deviceSyncRoute.url({ device: targetDeviceId }), {
        signal: chatListAbort.signal,
    });

    if (selectedAccount.value?.gowa_device_id !== targetDeviceId) {
        return;
    }

    gatewayAvailable.value = payload.gateway_available;

    if (payload.device_status) {
        activeDeviceStatus.value = payload.device_status;
    }

    applyNotificationPayload(payload);

    if (mutationVersion === chatListMutationVersion) {
        mergeChatList(payload.chats);
    }
}

function chatActivity(chat: WhatsAppChat): number {
    const value = chat.last_message_at === null ? Number.NaN : new Date(chat.last_message_at).getTime();

    return Number.isNaN(value) ? 0 : value;
}

function mergeChatList(incoming: WhatsAppChat[]): void {
    const current = new Map(chatList.value.map((chat) => [chat.id, chat]));

    chatList.value = incoming.map((chat) => {
        const existing = current.get(chat.id);

        return existing !== undefined && chatActivity(existing) > chatActivity(chat) ? existing : chat;
    });
}

// Messages of the open conversation come from the database on every tick. The
// payload also carries the stored chat list with that conversation's refreshed
// preview, so the sidebar entry for the open chat stays current.
async function pollChatMessages(): Promise<void> {
    const account = selectedAccount.value;
    const chat = selectedChat.value;

    if (account === null || chat === null) {
        return;
    }

    const targetDeviceId = account.gowa_device_id;
    const targetChatId = chat.id;
    const mutationVersion = chatListMutationVersion;

    chatMessagesAbort?.abort();
    chatMessagesAbort = new AbortController();

    const payload = await http.get<ChatSyncPayload>(
        chatSyncRoute.url({
            device: targetDeviceId,
            chat: chat.jid,
        }),
        { signal: chatMessagesAbort.signal },
    );

    if (selectedAccount.value?.gowa_device_id !== targetDeviceId || selectedChat.value?.id !== targetChatId) {
        return;
    }

    if (typeof payload.gateway_available === 'boolean') {
        gatewayAvailable.value = payload.gateway_available;
    }

    if (payload.device_status) {
        activeDeviceStatus.value = payload.device_status;
    }

    mergeMessages(payload.messages);

    const prevChat = chatList.value.find((item) => item.id === payload.chat.id);

    if (prevChat && !prevChat.is_archived && prevChat.unread_count > 0 && payload.chat.unread_count === 0) {
        unreadTotal.value = Math.max(0, unreadTotal.value - prevChat.unread_count);
        setLocalUnreadTotal(unreadTotal.value);
    }

    if (mutationVersion === chatListMutationVersion) {
        mergeChatList(payload.chats);
    }
}

// Slower poll that backfills stored messages from GOWA, so chat previews and
// unread badges fill in even while the webhook cannot reach this app.
async function refreshFromGateway(): Promise<void> {
    const account = selectedAccount.value;

    if (account === null) {
        return;
    }

    const targetDeviceId = account.gowa_device_id;
    const mutationVersion = chatListMutationVersion;

    gatewayRefreshAbort?.abort();
    gatewayRefreshAbort = new AbortController();

    const url = deviceSyncRoute.url({ device: targetDeviceId });

    const payload = await http.get<DeviceSyncPayload>(`${url}?messages=1`, {
        signal: gatewayRefreshAbort.signal,
    });

    if (selectedAccount.value?.gowa_device_id !== targetDeviceId) {
        return;
    }

    gatewayAvailable.value = payload.gateway_available;

    if (payload.device_status) {
        activeDeviceStatus.value = payload.device_status;
    }

    applyNotificationPayload(payload);

    if (mutationVersion === chatListMutationVersion) {
        mergeChatList(payload.chats);
    }
}

async function pollDeviceList(): Promise<void> {
    if (selectedAccount.value !== null) {
        return;
    }

    deviceListAbort?.abort();
    deviceListAbort = new AbortController();

    const payload = await http.get<{ data: WhatsAppDevice[] }>(devicesIndexRoute.url(), {
        signal: deviceListAbort.signal,
    });

    if (selectedAccount.value !== null) {
        return;
    }

    deviceList.value = payload.data;
}

useChatPoll(pollChatList, 4000, { immediate: true, runWhenHidden: true });
useChatPoll(pollChatMessages, 4000, { immediate: true });
useChatPoll(refreshFromGateway, 12000, { runWhenHidden: true });
useChatPoll(pollDeviceList, 8000);

function pickFile(): void {
    fileInput.value?.click();
}

function onFileSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []);
    input.value = '';

    queueAttachments(files);
}

function onPaste(event: ClipboardEvent): void {
    if (!isConnected.value) {
        return;
    }

    const directFiles = Array.from(event.clipboardData?.files ?? []);
    const itemFiles =
        directFiles.length > 0
            ? directFiles
            : Array.from(event.clipboardData?.items ?? [])
                  .filter((item) => item.kind === 'file')
                  .map((item) => item.getAsFile())
                  .filter((file): file is File => file !== null);

    if (itemFiles.length === 0) {
        return;
    }

    event.preventDefault();
    queueAttachments(itemFiles);
}
</script>

<template>
    <Head title="WhatsApp" />

    <AppShell title="WhatsApp" :padded="false" full-height>
        <template #header>
            <Breadcrumb v-if="selectedAccount">
                <BreadcrumbList>
                    <BreadcrumbItem>
                        <BreadcrumbLink as-child>
                            <Link href="/app/whatsapp">WhatsApp</Link>
                        </BreadcrumbLink>
                    </BreadcrumbItem>
                    <BreadcrumbSeparator />
                    <BreadcrumbItem>
                        <BreadcrumbLink as-child>
                            <Link :href="`/app/whatsapp/${selectedAccount.gowa_device_id}`">{{ selectedAccount.name }}</Link>
                        </BreadcrumbLink>
                    </BreadcrumbItem>
                    <template v-if="selectedChat">
                        <BreadcrumbSeparator />
                        <BreadcrumbItem>
                            <BreadcrumbPage>{{ selectedChat.name }}</BreadcrumbPage>
                        </BreadcrumbItem>
                    </template>
                </BreadcrumbList>
            </Breadcrumb>
            <h1 v-else class="truncate text-sm font-medium">WhatsApp</h1>
        </template>

        <template #actions>
            <Button v-if="!selectedAccount" size="sm" type="button" class="gap-1" @click="openPairing(null)">
                <Plus class="size-3.5" />
                Tambah channel
            </Button>
            <DropdownMenu v-if="selectedAccount">
                <DropdownMenuTrigger as-child>
                    <Button variant="ghost" size="icon-sm" type="button" aria-label="Menu lainnya">
                        <PhDotsThreeVertical class="size-4" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-auto whitespace-nowrap">
                    <DropdownMenuItem @select="setChatArchived(!chatArchived)">
                        <Archive class="size-4" />
                        Diarsipkan
                        <Check v-if="chatArchived" class="ml-auto size-4" />
                    </DropdownMenuItem>
                    <DropdownMenuItem @select="starredOpen = true">
                        <Star class="size-4" />
                        Pesan berbintang
                    </DropdownMenuItem>
                    <DropdownMenuItem @select="startChatSelection">
                        <ListChecks class="size-4" />
                        Pilih Obrolan
                    </DropdownMenuItem>
                    <DropdownMenuItem @select="markAllChatsRead">
                        <CheckCheck class="size-4" />
                        Tandai Semua Sudah Dibaca
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </template>

        <PairDeviceDialog v-model:open="pairingOpen" :device="pairingDevice" @created="reloadDevices" @connected="reloadDevices" />

        <DeviceEditDialog :open="editingDevice !== null" :device="editingDevice" @update:open="closeEditDialog" @saved="reloadDevices" />

        <AlertDialog :open="pendingDelete !== null" @update:open="closeDeleteDialog">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Hapus perangkat?</AlertDialogTitle>
                    <AlertDialogDescription>
                        <span class="font-medium text-foreground">{{ pendingDelete?.name }}</span>
                        akan dilepas dari channel ini. Riwayat chat di perangkatmu tidak terhapus.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <p v-if="actionError" class="text-sm text-destructive">{{ actionError }}</p>
                <AlertDialogFooter>
                    <AlertDialogCancel :disabled="processingId !== null">Batal</AlertDialogCancel>
                    <Button variant="destructive" type="button" :disabled="processingId !== null" @click="confirmDelete">Hapus</Button>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>

        <div v-if="!selectedAccount" class="flex h-full min-h-0 flex-col">
            <Tabs :model-value="filter" class="flex-col gap-0" @update:model-value="setFilter">
                <div class="flex shrink-0 items-center px-4 pt-4 pb-2">
                    <TabsList>
                        <TabsTrigger v-for="option in deviceFilterOptions" :key="option.value" :value="option.value" class="text-xs">
                            {{ option.label }}
                        </TabsTrigger>
                    </TabsList>
                </div>
            </Tabs>

            <ScrollArea class="min-h-0 flex-1">
                <div v-if="actionError" class="mx-4 mt-4 rounded-lg border border-destructive/40 bg-destructive/5 px-3 py-2 text-xs text-destructive">
                    {{ actionError }}
                </div>

                <div v-if="filtered.length" class="grid gap-3 px-4 pt-2 pb-4 sm:grid-cols-2 xl:grid-cols-3">
                    <DeviceCard
                        v-for="item in filtered"
                        :key="item.gowa_device_id"
                        :name="item.name"
                        :phone="formatter.phone(item.phone_number)"
                        :initials="formatter.initials(item.name)"
                        :avatar="item.avatar_url"
                        :seed="item.gowa_device_id"
                        :status="item.status"
                        :chats="item.chats_count"
                        :unread="item.unread_count"
                        :href="`/app/whatsapp/${item.gowa_device_id}`">
                        <template #menu>
                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <Button variant="ghost" size="icon-sm" type="button" aria-label="Menu perangkat">
                                        <PhDotsThreeVertical weight="duotone" />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" class="w-auto whitespace-nowrap">
                                    <DropdownMenuItem v-if="item.status === 'connected'" :disabled="processingId === item.gowa_device_id" @select="disconnect(item)">
                                        <Loader2 v-if="processingId === item.gowa_device_id" class="animate-spin" />
                                        <PhLinkBreak v-else weight="duotone" />
                                        Putuskan sambungan
                                    </DropdownMenuItem>
                                    <DropdownMenuItem v-else :disabled="processingId === item.gowa_device_id" @select="openPairing(item)">
                                        <PhLinkSimple weight="duotone" />
                                        Hubungkan
                                    </DropdownMenuItem>
                                    <DropdownMenuItem :disabled="processingId === item.gowa_device_id" @select="openEdit(item)">
                                        <PhPencilSimple weight="duotone" />
                                        Edit perangkat
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem variant="destructive" :disabled="processingId === item.gowa_device_id" @select="requestDelete(item)">
                                        <Loader2 v-if="processingId === item.gowa_device_id" class="animate-spin" />
                                        <PhTrash v-else weight="duotone" />
                                        Hapus perangkat
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </template>
                    </DeviceCard>
                </div>

                <Empty v-else class="border-0">
                    <EmptyHeader>
                        <EmptyMedia variant="icon">
                            <MessageSquareOff />
                        </EmptyMedia>
                        <EmptyTitle>Tidak ada perangkat</EmptyTitle>
                        <EmptyDescription>Belum ada channel pada filter ini.</EmptyDescription>
                    </EmptyHeader>
                </Empty>
            </ScrollArea>
        </div>

        <div v-else class="flex h-full min-h-0">
            <aside :class="['w-full min-w-0 flex-col border-r md:flex md:w-80 md:shrink-0', selectedChat ? 'hidden' : 'flex']">
                <div class="flex h-14 shrink-0 items-center gap-1 border-b px-2">
                    <template v-if="selectingChats">
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button variant="ghost" size="icon-sm" type="button" aria-label="Batal pilih" @click="stopChatSelection">
                                    <X class="size-4" />
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Batal pilih</TooltipContent>
                        </Tooltip>
                        <span class="min-w-0 flex-1 truncate text-sm font-medium">{{ selectedChatJids.length }} dipilih</span>
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    type="button"
                                    :disabled="selectedChatJids.length === 0 || bulkProcessing"
                                    :aria-label="chatArchived ? 'Keluarkan dari arsip' : 'Arsipkan'"
                                    @click="runBulkChatAction(chatArchived ? 'unarchive' : 'archive')">
                                    <Loader2 v-if="bulkProcessing" class="animate-spin" />
                                    <ArchiveX v-else-if="chatArchived" />
                                    <Archive v-else />
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>{{ chatArchived ? 'Keluarkan dari arsip' : 'Arsipkan' }}</TooltipContent>
                        </Tooltip>
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    type="button"
                                    aria-label="Tandai sudah dibaca"
                                    :disabled="selectedChatJids.length === 0 || bulkProcessing"
                                    @click="runBulkChatAction('read')">
                                    <CheckCheck />
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Tandai sudah dibaca</TooltipContent>
                        </Tooltip>
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    type="button"
                                    aria-label="Tandai belum dibaca"
                                    :disabled="selectedChatJids.length === 0 || bulkProcessing"
                                    @click="runBulkChatAction('unread')">
                                    <Mail />
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Tandai belum dibaca</TooltipContent>
                        </Tooltip>
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button variant="ghost" size="icon-sm" type="button" aria-label="Set label" :disabled="selectedChatJids.length === 0 || bulkProcessing" @click="bulkLabelOpen = true">
                                    <Tag />
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Set label</TooltipContent>
                        </Tooltip>
                    </template>
                    <template v-else-if="chatArchived">
                        <Button variant="ghost" size="icon-sm" type="button" aria-label="Kembali" @click="setChatArchived(false)">
                            <ArrowLeft class="size-4" />
                        </Button>
                        <span class="text-sm font-medium">Diarsipkan</span>
                    </template>
                    <template v-else>
                        <div class="relative min-w-0 flex-1">
                            <PhMagnifyingGlass weight="duotone" class="pointer-events-none absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-muted-foreground" />
                            <Input v-model="chatSearch" class="h-8 pl-8 text-xs" placeholder="Cari chat atau nama" />
                        </div>
                        <ChatLabelFilter v-model="chatLabel" :labels="props.labels" @manage="openLabelDialog(null)" />
                    </template>
                </div>

                <div v-if="!gatewayAvailable" class="border-b bg-muted/50 px-3 py-2 text-[11px] text-muted-foreground">Gateway tidak tersedia. Menampilkan data tersimpan.</div>

                <Tabs v-if="!chatArchived" :model-value="chatFilter" class="flex-col" @update:model-value="setChatFilter">
                    <div class="px-2 pt-2">
                        <TabsList class="grid w-full grid-cols-3">
                            <TabsTrigger v-for="option in chatFilterOptions" :key="option.value" :value="option.value" class="text-xs">
                                {{ option.label }}
                            </TabsTrigger>
                        </TabsList>
                    </div>
                </Tabs>

                <ScrollArea class="min-h-0 flex-1">
                    <div v-if="visibleChats.length" class="flex flex-col gap-0.5 p-2">
                        <template v-for="item in visibleChats" :key="item.id">
                            <ChatListItem
                                v-if="selectingChats"
                                :name="item.name"
                                :initials="formatter.initials(item.name)"
                                :preview="item.last_message_preview ?? 'Belum ada pesan tersimpan'"
                                :time="formatter.chatTime(item.last_message_at)"
                                :avatar="chatAvatarUrl(item)"
                                :unread="item.unread_count"
                                :labels="item.labels"
                                :contact-status="item.contact_status ?? null"
                                :pinned="item.is_pinned"
                                :active="item.id === selectedChat?.id"
                                selectable
                                :selected="isChatSelected(item)"
                                @click="toggleChatSelection(item)" />
                            <ContextMenu v-else>
                                <ContextMenuTrigger as-child>
                                    <ChatListItem
                                        :name="item.name"
                                        :initials="formatter.initials(item.name)"
                                        :preview="item.last_message_preview ?? 'Belum ada pesan tersimpan'"
                                        :time="formatter.chatTime(item.last_message_at)"
                                        :avatar="chatAvatarUrl(item)"
                                        :unread="item.unread_count"
                                        :labels="item.labels"
                                        :contact-status="item.contact_status ?? null"
                                        :pinned="item.is_pinned"
                                        :href="chatHref(item)"
                                        :active="item.id === selectedChat?.id" />
                                </ContextMenuTrigger>

                                <ContextMenuContent class="w-56">
                                    <ContextMenuItem @select="toggleChatPinned(item)">
                                        <PinOff v-if="item.is_pinned" />
                                        <Pin v-else />
                                        {{ item.is_pinned ? 'Lepas pin' : 'Pin chat' }}
                                    </ContextMenuItem>
                                    <ContextMenuItem @select="markChatUnread(item)">
                                        <Mail />
                                        Tandai belum dibaca
                                    </ContextMenuItem>
                                    <ContextMenuItem @select="openLabelDialog(item)">
                                        <Tag />
                                        Label
                                    </ContextMenuItem>
                                    <ContextMenuItem @select="toggleChatArchived(item)">
                                        <ArchiveX v-if="item.is_archived" />
                                        <Archive v-else />
                                        {{ item.is_archived ? 'Keluarkan dari arsip' : 'Arsipkan chat' }}
                                    </ContextMenuItem>
                                </ContextMenuContent>
                            </ContextMenu>
                        </template>
                    </div>

                    <Empty v-else class="border-0">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <MessageSquareOff />
                            </EmptyMedia>
                            <EmptyTitle>{{ chatArchived ? 'Tidak ada obrolan diarsipkan' : 'Belum ada chat' }}</EmptyTitle>
                            <EmptyDescription>{{ chatArchived ? 'Obrolan yang kamu arsipkan akan muncul di sini.' : 'Chat muncul setelah perangkat tersinkron dengan WhatsApp.' }}</EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                </ScrollArea>
            </aside>

            <section v-if="selectedChat" class="flex min-w-0 flex-1 flex-col overflow-hidden">
                <div class="flex h-14 shrink-0 items-center gap-3 border-b px-4">
                    <Button
                        v-if="selectedAccount"
                        variant="ghost"
                        size="icon-sm"
                        type="button"
                        class="-ml-1 shrink-0 md:hidden"
                        aria-label="Kembali ke daftar chat"
                        @click="router.visit(`/app/whatsapp/${selectedAccount.gowa_device_id}`, { preserveState: true, preserveScroll: true })">
                        <ArrowLeft class="size-4" />
                    </Button>
                    <div class="relative shrink-0">
                        <Avatar class="size-9">
                            <AvatarImage v-if="activeChatAvatar" :src="activeChatAvatar" alt="" />
                            <AvatarFallback class="text-xs font-medium">{{ formatter.initials(selectedChat.name) }}</AvatarFallback>
                        </Avatar>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">
                            {{ selectedChat.name }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ formatter.chatSubtitle(selectedChat.jid, selectedChat.is_group) }}
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <ContactStatusBadge v-if="selectedChat.contact_status" :status="selectedChat.contact_status" class="mr-1 h-5 shrink-0 px-2 text-[10px]" />
                        <Button variant="ghost" size="icon-sm" type="button" aria-label="Cari pesan" :aria-expanded="messageSearchOpen" @click="toggleMessageSearch">
                            <PhMagnifyingGlass weight="duotone" />
                        </Button>
                        <Button variant="ghost" size="icon-sm" type="button" aria-label="Info kontak" @click="chatInfoOpen = true">
                            <Info />
                        </Button>
                    </div>
                </div>

                <div v-if="messageSearchOpen" ref="messageSearchBar" class="flex h-11 shrink-0 items-center gap-2 border-b px-3">
                    <PhMagnifyingGlass weight="duotone" class="size-3.5 shrink-0 text-muted-foreground" />
                    <Input
                        v-model="messageQuery"
                        type="search"
                        class="h-7 flex-1 border-0 bg-transparent px-0 text-xs shadow-none focus-visible:ring-0 dark:bg-transparent"
                        placeholder="Cari pesan di percakapan ini"
                        aria-label="Cari pesan di percakapan ini" />
                    <span v-if="isSearchingMessages" class="shrink-0 text-[11px] text-muted-foreground tabular-nums">{{ visibleMessages.length }} hasil</span>
                    <Button variant="ghost" size="icon-sm" type="button" aria-label="Tutup pencarian" @click="closeMessageSearch">
                        <X />
                    </Button>
                </div>

                <div ref="messageViewport" class="min-h-0 min-w-0 flex-1 [scrollbar-width:none] overflow-x-hidden overflow-y-auto [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden" @scroll="onChatScroll">
                    <div class="flex min-w-0 flex-col gap-2 p-4">
                        <p v-if="messageList.length === 0" class="py-12 text-center text-xs text-muted-foreground">Belum ada pesan tersimpan untuk percakapan ini.</p>
                        <p v-else-if="isSearchingMessages && visibleMessages.length === 0" class="py-12 text-center text-xs text-muted-foreground">Tidak ada pesan yang cocok.</p>
                        <div v-for="(message, index) in visibleMessages" :key="message.id" :class="message.is_outgoing ? 'justify-end' : 'justify-start'" class="flex min-w-0 items-start gap-2">
                            <Avatar v-if="showGroupSender(message, index)" class="size-7 shrink-0">
                                <AvatarImage v-if="senderAvatar(message)" :src="senderAvatar(message) ?? ''" alt="" />
                                <AvatarFallback class="text-[10px]">{{ senderInitials(message) }}</AvatarFallback>
                            </Avatar>
                            <div v-else-if="selectedChat?.is_group && !message.is_outgoing" class="size-7 shrink-0" />
                            <div :class="['flex max-w-[75%] min-w-0 flex-col', message.is_outgoing ? 'items-end' : 'items-start', isMediaMessage(message) && message.type !== 'document' ? 'w-72' : '']">
                                <div class="group relative w-full min-w-0">
                                    <div
                                        :class="[
                                            message.is_outgoing
                                                ? 'rounded-br-sm bg-primary text-primary-foreground dark:bg-primary/10 dark:text-foreground dark:ring-1 dark:ring-primary/15'
                                                : 'rounded-bl-sm bg-muted text-foreground',
                                        ]"
                                        class="min-w-0 overflow-hidden rounded-2xl px-3 py-2 break-words [overflow-wrap:anywhere] select-text">
                                    <p v-if="showGroupSender(message, index)" class="mb-0.5 text-xs font-semibold text-foreground/80">
                                        {{ senderLabel(message) }}
                                    </p>
                                    <div
                                        v-if="message.reply_to_message_id"
                                        :class="
                                            message.is_outgoing
                                                ? 'border-primary-foreground/40 bg-primary-foreground/10 dark:border-foreground/25 dark:bg-foreground/5'
                                                : 'border-foreground/25 bg-foreground/5'
                                        "
                                        class="mb-1.5 rounded border-l-2 px-2 py-1">
                                        <p class="text-[11px] leading-tight font-semibold opacity-90">
                                            {{ quotedSenderLabel(message) }}
                                        </p>
                                        <p class="line-clamp-2 text-xs leading-snug opacity-75">
                                            {{ quotedBody(message) }}
                                        </p>
                                    </div>
                                    <template v-if="message.type === 'image' || message.type === 'sticker'">
                                        <button
                                            v-if="mediaUrl(message) && !failedMedia.has(message.id)"
                                            type="button"
                                            class="block w-full cursor-zoom-in"
                                            @pointerdown.stop
                                            @click.stop="openLightbox(message)">
                                            <img :src="mediaUrl(message)" alt="" loading="lazy" class="max-h-80 w-full rounded-lg object-contain" @error="failedMedia.add(message.id)" />
                                        </button>
                                        <p v-else class="text-sm">
                                            {{ message.type === 'sticker' ? 'Stiker tidak tersedia' : 'Gambar tidak tersedia' }}
                                        </p>
                                    </template>
                                    <template v-else-if="message.type === 'video' || message.type === 'video_note'">
                                        <video
                                            v-if="mediaUrl(message) && !failedMedia.has(message.id)"
                                            :src="mediaUrl(message)"
                                            controls
                                            class="max-h-80 w-full rounded-lg object-contain"
                                            @pointerdown.stop
                                            @click.stop
                                            @error="failedMedia.add(message.id)" />
                                        <p v-else class="text-sm">Video tidak tersedia</p>
                                    </template>
                                    <template v-else-if="message.type === 'audio' || message.type === 'ptt'">
                                        <audio
                                            v-if="mediaUrl(message) && !failedMedia.has(message.id)"
                                            :src="mediaUrl(message)"
                                            controls
                                            class="w-64 max-w-full"
                                            @pointerdown.stop
                                            @click.stop
                                            @error="failedMedia.add(message.id)" />
                                        <p v-else class="text-sm">Pesan suara tidak tersedia</p>
                                    </template>
                                    <a
                                        v-else-if="message.type === 'document' && mediaUrl(message)"
                                        :href="mediaUrl(message)"
                                        target="_blank"
                                        rel="noopener"
                                        class="flex items-center gap-2 py-0.5"
                                        @pointerdown.stop
                                        @click.stop>
                                        <PhFileText weight="duotone" class="size-5 shrink-0 opacity-80" />
                                        <span class="min-w-0 flex-1 truncate text-sm">{{ message.media_filename ?? 'Dokumen' }}</span>
                                        <span class="shrink-0 text-[10px] tabular-nums opacity-70">{{ formatter.fileSize(message.media_size) }}</span>
                                    </a>
                                    <MessageText v-else class="text-sm" :text="message.body ? formatMessageText(message.body) : `[${message.type}]`" :outgoing="message.is_outgoing" :preview="!isMediaMessage(message)" />
                                    <MessageText v-if="isMediaMessage(message) && message.body" class="mt-1 text-sm" :text="formatMessageText(message.body)" :outgoing="message.is_outgoing" :preview="false" />
                                    <span
                                        :class="message.is_outgoing ? 'text-primary-foreground/70 dark:text-muted-foreground' : 'text-muted-foreground'"
                                        class="mt-1 flex items-center justify-end gap-1 text-[10px]">
                                        <Star v-if="message.is_starred" class="size-3 fill-current" />
                                        {{ formatter.messageTime(message.sent_at) }}
                                        <MessageStatus v-if="message.is_outgoing" :status="message.status" />
                                    </span>
                                </div>
                                <DropdownMenu>
                                    <DropdownMenuTrigger as-child>
                                        <button
                                            type="button"
                                            aria-label="Menu pesan"
                                            :class="message.is_outgoing ? 'bg-primary text-primary-foreground/70 dark:bg-primary/10 dark:text-muted-foreground' : 'bg-muted text-muted-foreground'"
                                            class="absolute top-1 right-1 z-10 inline-flex items-center justify-center rounded-full p-0.5 opacity-0 shadow-sm transition-opacity group-hover:opacity-100 focus-visible:opacity-100 focus-visible:outline-none">
                                            <ChevronDown class="size-3.5" />
                                        </button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent
                                        :align="message.is_outgoing ? 'end' : 'start'"
                                        class="w-auto whitespace-nowrap"
                                        @close-auto-focus="(event) => { if (replyingTo) { event.preventDefault(); focusComposer(); } }">
                                        <DropdownMenuItem :disabled="message.gowa_message_id === null" @select="startReply(message)">
                                            <Reply />
                                            Balas
                                        </DropdownMenuItem>
                                        <DropdownMenuItem :disabled="message.gowa_message_id === null" @select="toggleMessageStarred(message)">
                                            <StarOff v-if="message.is_starred" />
                                            <Star v-else />
                                            {{ message.is_starred ? 'Hapus bintang' : 'Beri bintang' }}
                                        </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </div>
                                <span v-if="message.status === 'failed'" class="mt-0.5 text-[10px] text-destructive">Gagal terkirim</span>
                            </div>
                        </div>
                        <div v-for="message in visiblePendingMessages" :key="message.tempId" class="flex flex-col items-end">
                            <div
                                class="max-w-[75%] min-w-0 rounded-2xl rounded-br-sm bg-primary px-3 py-2 break-words text-primary-foreground dark:bg-primary/10 dark:text-foreground dark:ring-1 dark:ring-primary/15"
                                :class="message.type !== 'document' && message.previewUrl ? 'w-72' : ''">
                                <div
                                    v-if="message.reply_sender_name"
                                    class="mb-1.5 rounded border-l-2 border-primary-foreground/40 bg-primary-foreground/10 px-2 py-1 dark:border-foreground/25 dark:bg-foreground/5">
                                    <p class="text-[11px] leading-tight font-semibold opacity-90">
                                        {{ message.reply_sender_name }}
                                    </p>
                                    <p class="line-clamp-2 text-xs leading-snug opacity-75">
                                        {{ message.reply_to_body }}
                                    </p>
                                </div>
                                <img v-if="message.previewUrl" :src="message.previewUrl" alt="" class="max-h-80 w-full rounded-lg object-contain" />
                                <div v-else-if="message.type === 'document'" class="flex items-center gap-2 py-0.5">
                                    <PhFileText weight="duotone" class="size-5 shrink-0 opacity-80" />
                                    <span class="min-w-0 flex-1 truncate text-sm">{{ message.filename ?? 'Dokumen' }}</span>
                                    <span class="shrink-0 text-[10px] tabular-nums opacity-70">{{ formatter.fileSize(message.size) }}</span>
                                </div>
                                <p v-if="message.body" class="text-sm break-words whitespace-pre-line">
                                    {{ message.body }}
                                </p>
                                <span class="mt-1 flex items-center justify-end gap-1 text-[10px] text-primary-foreground/70 dark:text-muted-foreground">
                                    {{ formatter.messageTime(message.sent_at) }}
                                    <MessageStatus :status="message.status" />
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="shrink-0 border-t">
                    <div v-if="replyingTo" class="mx-3 mt-2 flex items-start gap-2 rounded-lg border-l-2 border-primary bg-muted/60 px-2 py-1.5">
                        <div class="min-w-0 flex-1">
                            <p class="text-[11px] font-semibold text-primary">Membalas {{ replyTargetLabel(replyingTo) }}</p>
                            <p class="line-clamp-2 text-xs text-muted-foreground">
                                {{ replyTargetBody(replyingTo) }}
                            </p>
                        </div>
                        <Button variant="ghost" size="icon-sm" type="button" aria-label="Batal balas" @click="cancelReply">
                            <X />
                        </Button>
                    </div>
                    <p v-if="!isConnected" class="px-3 pt-2 text-[11px] text-muted-foreground">Perangkat belum terhubung. Tautkan dulu sebelum mengirim pesan.</p>
                    <p v-if="sendError" class="px-3 pt-2 text-[11px] text-destructive">
                        {{ sendError }}
                    </p>
                    <Popover :open="templateMenuOpen || mentionMenuOpen">
                        <PopoverTrigger as-child>
                            <form ref="composerForm" class="flex items-end gap-2 px-3 py-2" @submit.prevent="sendMessage" @paste="onPaste">
                                <input ref="fileInput" type="file" multiple class="hidden" @change="onFileSelected" />
                                <Textarea
                                    v-model="draft"
                                    data-composer-input
                                    rows="1"
                                    class="max-h-32 min-h-9 resize-none [scrollbar-width:none] py-2 [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden"
                                    placeholder="Ketik pesan atau tempel file"
                                    :disabled="!isConnected"
                                    @keydown="onComposerKeydown" />
                                <EmojiPicker v-model:open="emojiOpen" :disabled="!isConnected" @select="insertEmoji" />
                                <Button variant="ghost" size="icon-sm" type="button" aria-label="Lampirkan file" :disabled="!isConnected" @click="pickFile">
                                    <PhPaperclip weight="duotone" />
                                </Button>
                                <Button size="icon-sm" type="submit" aria-label="Kirim pesan" :disabled="!canSend">
                                    <Send />
                                </Button>
                            </form>
                        </PopoverTrigger>

                        <PopoverContent
                            side="top"
                            align="start"
                            :side-offset="4"
                            class="w-[var(--reka-popover-trigger-width)] rounded-lg border bg-popover p-0 shadow-md ring-0"
                            @open-auto-focus.prevent
                            @close-auto-focus.prevent>
                            <ul v-if="mentionMenuOpen" class="max-h-60 overflow-y-auto py-1">
                                <li v-if="chatInfoLoading" class="px-3 py-2 text-xs text-muted-foreground">Memuat anggota grup…</li>
                                <li v-else-if="mentionResults.length === 0" class="px-3 py-2 text-xs text-muted-foreground">Tidak ada anggota ditemukan.</li>
                                <li v-for="(member, index) in mentionResults" v-else :key="member.jid">
                                    <button
                                        type="button"
                                        class="flex w-full items-center gap-2 px-3 py-1.5 text-left"
                                        :class="index === mentionIndex ? 'bg-muted' : ''"
                                        @mousedown.prevent
                                        @mouseenter="mentionIndex = index"
                                        @click="insertMention(member)">
                                        <Avatar class="size-6 shrink-0">
                                            <AvatarImage v-if="member.avatar_url" :src="member.avatar_url" alt="" class="object-cover" />
                                            <AvatarFallback class="text-[10px]">{{ formatter.initials(member.name ?? member.phone ?? member.jid) }}</AvatarFallback>
                                        </Avatar>
                                        <span class="truncate text-xs font-medium">{{ member.name ?? member.phone ?? member.jid }}</span>
                                    </button>
                                </li>
                            </ul>
                            <ul v-else class="max-h-60 overflow-y-auto py-1">
                                <li v-for="(template, index) in templateResults" :key="template.id">
                                    <button
                                        type="button"
                                        class="flex w-full flex-col gap-0.5 px-3 py-1.5 text-left"
                                        :class="index === templateIndex ? 'bg-muted' : ''"
                                        @mousedown.prevent
                                        @mouseenter="templateIndex = index"
                                        @click="insertTemplate(template)">
                                        <span class="font-mono text-sm font-medium text-foreground">/{{ template.shortcut }}</span>
                                        <span class="truncate text-xs text-muted-foreground">{{ template.body }}</span>
                                    </button>
                                </li>
                            </ul>
                        </PopoverContent>
                    </Popover>
                </div>
            </section>

            <Empty v-else class="hidden border-0 md:flex">
                <EmptyHeader>
                    <EmptyMedia variant="icon">
                        <MessageSquarePlus />
                    </EmptyMedia>
                    <EmptyTitle>Pilih percakapan</EmptyTitle>
                    <EmptyDescription>Pilih chat di sidebar untuk mulai membaca pesan.</EmptyDescription>
                </EmptyHeader>
            </Empty>

            <Button
                v-if="!selectedChat"
                size="icon-lg"
                type="button"
                class="fixed right-6 bottom-6 z-20 size-12 rounded-full shadow-lg"
                aria-label="Mulai percakapan baru"
                @click="newChatOpen = true">
                <MessageSquarePlus class="size-5" />
            </Button>

            <Dialog v-model:open="newChatOpen">
                <DialogContent class="gap-0 overflow-hidden rounded-2xl p-0 sm:max-w-sm">
                    <DialogHeader class="border-b px-5 py-4">
                        <DialogTitle>Mulai percakapan baru</DialogTitle>
                        <DialogDescription>Pilih kontak tersimpan untuk memulai chat.</DialogDescription>
                    </DialogHeader>
                    <div class="px-3 pt-3 pb-1">
                        <Input v-model="newChatSearch" placeholder="Cari nama atau nomor…" class="h-9 text-sm" />
                    </div>
                    <div class="no-scrollbar max-h-80 overflow-y-auto py-1">
                        <ul v-if="filteredSavedContacts.length > 0">
                            <li v-for="contact in filteredSavedContacts" :key="contact.id">
                                <button
                                    type="button"
                                    class="flex w-full items-center gap-3 px-4 py-2 text-left transition-colors hover:bg-muted/60"
                                    :disabled="startingChat"
                                    @click="startChatWithContact(contact.id)">
                                    <Avatar class="size-9 shrink-0">
                                        <AvatarImage v-if="contact.avatar_url" :src="contact.avatar_url" alt="" class="object-cover" />
                                        <AvatarFallback :class="cn('text-xs font-semibold text-white', avatarColor(String(contact.id)))">{{ formatter.initials(contact.name) }}</AvatarFallback>
                                    </Avatar>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium">{{ contact.name }}</p>
                                        <p class="truncate text-xs text-muted-foreground tabular-nums">{{ contact.phone }}</p>
                                    </div>
                                </button>
                            </li>
                        </ul>
                        <p v-else class="px-4 py-8 text-center text-xs text-muted-foreground">Tidak ada kontak tersimpan dengan nomor WhatsApp.</p>
                    </div>
                </DialogContent>
            </Dialog>
        </div>

        <Dialog :open="attachmentOpen" @update:open="closeAttachmentDialog">
            <DialogContent class="sm:max-w-2xl" @paste="onPaste" @open-auto-focus.prevent="focusAttachmentCaption">
                <DialogHeader>
                    <DialogTitle>Kirim lampiran</DialogTitle>
                    <DialogDescription>Tempel atau tambah file lewat tombol +. Teks dikirim sebagai caption file pertama.</DialogDescription>
                </DialogHeader>

                <div v-if="activeAttachment" class="relative flex min-h-[36vh] items-center justify-center rounded-xl bg-muted/50 p-3">
                    <img v-if="activeAttachment.previewUrl" :src="activeAttachment.previewUrl" alt="" class="max-h-[45vh] max-w-full rounded-lg object-contain" />
                    <div v-else class="flex flex-col items-center gap-3 text-center">
                        <PhFileText weight="duotone" class="size-12 text-muted-foreground" />
                        <div>
                            <p class="max-w-xs truncate text-sm font-medium">
                                {{ activeAttachment.file.name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ formatter.fileSize(activeAttachment.file.size) }}
                            </p>
                        </div>
                    </div>
                    <Button
                        variant="secondary"
                        size="icon-sm"
                        type="button"
                        class="absolute top-2 right-2 rounded-full"
                        :disabled="attachmentSending"
                        aria-label="Hapus file ini"
                        @click="removeAttachment(activeAttachment.id)">
                        <X />
                    </Button>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-2">
                    <Button
                        v-for="item in attachmentFiles"
                        :key="item.id"
                        variant="ghost"
                        type="button"
                        class="size-14 overflow-hidden rounded-lg border border-border p-0"
                        :class="item.id === activeAttachment?.id ? 'ring-2 ring-primary' : ''"
                        @click="activeAttachmentId = item.id">
                        <img v-if="item.previewUrl" :src="item.previewUrl" alt="" class="size-full object-cover" />
                        <PhFileText v-else weight="duotone" class="size-5 text-muted-foreground" />
                    </Button>
                    <Button variant="outline" type="button" class="size-14 shrink-0 rounded-lg" :disabled="attachmentSending" aria-label="Tambah file" @click="pickFile">
                        <Plus />
                    </Button>
                </div>

                <Textarea v-model="attachmentCaption" data-attachment-caption :disabled="attachmentSending" rows="2" placeholder="Tambah keterangan" />

                <p v-if="sendError" class="text-[11px] text-destructive">
                    {{ sendError }}
                </p>

                <DialogFooter>
                    <Button variant="outline" type="button" :disabled="attachmentSending" @click="closeAttachmentDialog(false)">Batal</Button>
                    <Button type="button" class="gap-2" :disabled="attachmentSending || attachmentFiles.length === 0" @click="sendQueuedAttachments">
                        <Loader2 v-if="attachmentSending" class="animate-spin" />
                        <Send v-else />
                        Kirim{{ attachmentFiles.length > 1 ? ` ${attachmentFiles.length} file` : '' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <ChatLabelDialog v-model:open="labelDialogOpen" :labels="props.labels" :chat="labelDialogChat" :device="selectedAccount?.gowa_device_id ?? null" @changed="reloadLabels" @saved="replaceChat" />

        <BulkChatLabelDialog v-model:open="bulkLabelOpen" :labels="props.labels" :count="selectedChatJids.length" :processing="bulkProcessing" @apply="runBulkLabelAction" />

        <StarredMessagesDrawer v-model:open="starredOpen" :device="selectedAccount?.gowa_device_id ?? null" />

        <ChatInfoPanel
            v-model:open="chatInfoOpen"
            :device="selectedAccount?.gowa_device_id ?? null"
            :chat="selectedChat"
            :info="chatInfo"
            :loading="chatInfoLoading"
            :error="chatInfoError"
            @contact-saved="() => { if (selectedAccount && selectedChat) { void loadChatInfo(selectedAccount.gowa_device_id, selectedChat.jid); void pollChatList(); } }"
            @preview="openLightbox" />

        <Dialog v-model:open="lightboxOpen">
            <DialogContent class="flex w-auto max-w-none items-center justify-center bg-transparent p-0 shadow-none ring-0 sm:max-w-none">
                <DialogTitle class="sr-only">Lihat gambar</DialogTitle>
                <DialogDescription class="sr-only">Pratinjau gambar pesan WhatsApp</DialogDescription>
                <img v-if="lightboxSrc" :src="lightboxSrc" alt="" class="max-h-[85vh] max-w-[92vw] rounded-lg object-contain" />
            </DialogContent>
        </Dialog>
    </AppShell>
</template>
