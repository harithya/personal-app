<script setup lang="ts">
import { Download, FileText, ImageOff, Play } from '@lucide/vue';
import { PhBuildingOffice, PhEnvelopeSimple, PhPhone, PhPlus, PhUserPlus } from '@phosphor-icons/vue';
import { computed, ref, watch } from 'vue';
import ContactEditDialog from '@/components/contacts/ContactEditDialog.vue';
import ContactStatusBadge from '@/components/contacts/ContactStatusBadge.vue';
import ContactNotesTimeline from '@/components/contacts/ContactNotesTimeline.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useChatAvatar } from '@/composables/useChatAvatar';
import { useWhatsAppFormat } from '@/composables/useWhatsAppFormat';
import { media as messageMedia } from '@/routes/app/whatsapp/messages';
import type { WhatsAppChat, WhatsAppChatInfo, WhatsAppGroupParticipant, WhatsAppMessage } from '@/types/whatsapp';

const props = defineProps<{
    open: boolean;
    device: string | null;
    chat: WhatsAppChat | null;
    info: WhatsAppChatInfo | null;
    loading: boolean;
    error: string | null;
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    preview: [message: WhatsAppMessage];
    'contact-saved': [];
}>();

const formatter = useWhatsAppFormat();
const chatAvatar = useChatAvatar();
const failedMedia = ref(new Set<number>());
const notesTimelineRef = ref<InstanceType<typeof ContactNotesTimeline> | null>(null);

const savedContact = computed(() => props.info?.contact?.contact ?? null);
const statuses = computed(() => props.info?.statuses ?? []);
const organizations = computed(() => props.info?.organizations ?? []);
const activeTab = ref<'info' | 'media' | 'documents'>('info');
const addContactOpen = ref(false);

function onContactSaved(): void {
    emit('contact-saved');
}

const isOpen = computed({
    get: () => props.open,
    set: (value: boolean) => emit('update:open', value),
});

const avatarUrl = computed(() => (props.chat === null ? undefined : chatAvatar.url(props.device, props.chat.jid)));

const contactLine = computed(() => {
    if (props.chat === null) {
        return '';
    }

    return props.info?.contact.phone ?? formatter.chatSubtitle(props.chat.jid, props.chat.is_group);
});

const mediaItems = computed(() => props.info?.media ?? []);
const participants = computed(() => props.info?.participants ?? []);

function memberLabel(member: WhatsAppGroupParticipant): string {
    return member.name ?? member.phone ?? member.jid.split('@')[0] ?? member.jid;
}
const documents = computed(() => props.info?.documents ?? []);

function mediaUrl(message: WhatsAppMessage): string | undefined {
    if (props.device === null || props.chat === null) {
        return undefined;
    }

    return messageMedia.url({
        device: props.device,
        chat: props.chat.jid,
        message: message.id,
    });
}

function isImage(message: WhatsAppMessage): boolean {
    return message.type === 'image';
}

watch(
    () => [props.open, props.chat?.id] as const,
    ([open]) => {
        if (open) {
            activeTab.value = 'info';
        }
        failedMedia.value.clear();
    },
);
</script>

<template>
    <Sheet v-model:open="isOpen">
        <SheetContent side="right" class="w-full gap-0 p-0 sm:max-w-sm">
            <SheetHeader class="border-b px-4 pt-6 pb-4">
                <SheetTitle class="sr-only">Info kontak</SheetTitle>
                <SheetDescription class="sr-only">Detail kontak dan lampiran yang dibagikan di percakapan ini.</SheetDescription>

                <div class="flex flex-col items-center gap-2 text-center">
                    <Avatar class="size-20 ring-2 ring-border/60">
                        <AvatarImage v-if="avatarUrl" :src="avatarUrl" alt="" class="object-cover" />
                        <AvatarFallback class="text-lg font-medium">{{ formatter.initials(chat?.name ?? '') }}</AvatarFallback>
                    </Avatar>
                    <div class="space-y-1">
                        <p class="text-base font-semibold leading-tight">{{ chat?.name }}</p>
                        <p class="text-xs text-muted-foreground tabular-nums">{{ contactLine }}</p>
                    </div>
                    <ContactStatusBadge v-if="savedContact?.status" :status="savedContact.status" />
                    <Badge v-else-if="chat?.is_group" variant="secondary">Grup</Badge>
                </div>
            </SheetHeader>

            <div class="min-h-0 flex-1 overflow-y-auto">
                <p v-if="loading" class="py-12 text-center text-xs text-muted-foreground">Memuat info kontak…</p>
                <p v-else-if="error" class="py-12 text-center text-xs text-destructive">{{ error }}</p>

                <Tabs v-else v-model="activeTab" class="flex h-full flex-col gap-0">
                    <div class="px-4 pt-3">
                        <TabsList class="grid w-full grid-cols-3">
                            <TabsTrigger value="info" class="text-xs">Info</TabsTrigger>
                            <TabsTrigger value="media" class="text-xs">
                                Media<span v-if="mediaItems.length > 0" class="ml-1 text-[10px] text-muted-foreground">({{ mediaItems.length }})</span>
                            </TabsTrigger>
                            <TabsTrigger value="documents" class="text-xs">
                                Dokumen<span v-if="documents.length > 0" class="ml-1 text-[10px] text-muted-foreground">({{ documents.length }})</span>
                            </TabsTrigger>
                        </TabsList>
                    </div>

                    <TabsContent value="info" class="m-0 space-y-4 p-4">
                        <div v-if="!chat?.is_group" class="rounded-xl border bg-card">
                            <div class="border-b px-4 py-3">
                                <h3 class="text-sm font-medium">Informasi</h3>
                            </div>
                            <dl class="divide-y">
                                <div class="flex items-start gap-3 px-4 py-3">
                                    <PhPhone weight="duotone" :size="18" class="mt-0.5 shrink-0 text-muted-foreground" />
                                    <div class="min-w-0">
                                        <dt class="text-xs text-muted-foreground">Nomor WhatsApp</dt>
                                        <dd class="mt-0.5 text-sm font-medium tabular-nums">{{ contactLine }}</dd>
                                    </div>
                                </div>
                                <div v-if="savedContact?.organization" class="flex items-start gap-3 px-4 py-3">
                                    <PhBuildingOffice weight="duotone" :size="18" class="mt-0.5 shrink-0 text-muted-foreground" />
                                    <div class="min-w-0">
                                        <dt class="text-xs text-muted-foreground">Organisasi</dt>
                                        <dd class="mt-0.5 truncate text-sm">{{ savedContact.organization.name }}</dd>
                                    </div>
                                </div>
                                <div v-if="savedContact?.email" class="flex items-start gap-3 px-4 py-3">
                                    <PhEnvelopeSimple weight="duotone" :size="18" class="mt-0.5 shrink-0 text-muted-foreground" />
                                    <div class="min-w-0">
                                        <dt class="text-xs text-muted-foreground">Email</dt>
                                        <dd class="mt-0.5 truncate text-sm">{{ savedContact.email }}</dd>
                                    </div>
                                </div>
                            </dl>
                        </div>

                        <div v-if="!chat?.is_group && savedContact?.notes" class="rounded-xl border bg-card">
                            <div class="border-b px-4 py-3">
                                <h3 class="text-sm font-medium">Deskripsi</h3>
                            </div>
                            <p class="px-4 py-3 text-sm whitespace-pre-line text-muted-foreground">
                                {{ savedContact.notes }}
                            </p>
                        </div>

                        <div v-if="!chat?.is_group && savedContact" class="rounded-xl border bg-card">
                            <div class="flex items-center justify-between border-b px-4 py-2.5">
                                <h3 class="text-sm font-medium">Catatan</h3>
                                <Button type="button" variant="ghost" size="sm" class="h-7 gap-1 px-2 text-xs" @click="notesTimelineRef?.openAddModal()">
                                    <PhPlus class="size-3.5" />
                                    Tambah
                                </Button>
                            </div>
                            <div class="p-4">
                                <ContactNotesTimeline ref="notesTimelineRef" :contact-id="savedContact.id" :notes="savedContact.timeline_notes ?? []" />
                            </div>
                        </div>

                        <div v-if="!chat?.is_group && !savedContact">
                            <Button variant="secondary" size="sm" type="button" class="w-full gap-1.5" @click="addContactOpen = true">
                                <PhUserPlus weight="duotone" class="size-4" />
                                Simpan ke Kontak
                            </Button>
                        </div>

                        <section v-if="chat?.is_group && participants.length > 0">
                            <h3 class="mb-2 text-[11px] font-medium tracking-wide text-muted-foreground uppercase">Anggota ({{ participants.length }})</h3>
                            <ul class="flex flex-col gap-0.5">
                                <li v-for="member in participants" :key="member.jid" class="flex items-center gap-2 rounded-md px-1 py-1.5">
                                    <Avatar class="size-8 shrink-0">
                                        <AvatarImage v-if="member.avatar_url" :src="member.avatar_url" alt="" class="object-cover" />
                                        <AvatarFallback class="text-[10px]">{{ formatter.initials(memberLabel(member)) }}</AvatarFallback>
                                    </Avatar>
                                    <div class="min-w-0 flex-1">
                                        <p class="flex items-center gap-1 text-xs font-medium">
                                            <span class="truncate">{{ memberLabel(member) }}</span>
                                            <Badge v-if="member.is_admin" variant="secondary" class="shrink-0 px-1 py-0 text-[9px]">Admin</Badge>
                                        </p>
                                        <p class="truncate text-[10px] text-muted-foreground">{{ member.phone ?? member.jid }}</p>
                                    </div>
                                </li>
                            </ul>
                        </section>
                    </TabsContent>

                    <TabsContent value="media" class="m-0 p-4">
                        <template v-if="activeTab === 'media'">
                            <div v-if="mediaItems.length > 0" class="grid grid-cols-3 gap-1.5">
                            <template v-for="item in mediaItems" :key="item.id">
                                <button
                                    v-if="isImage(item)"
                                    type="button"
                                    class="relative aspect-square overflow-hidden rounded-md bg-muted"
                                    :aria-label="`Lihat ${item.media_filename ?? 'gambar'}`"
                                    @click="emit('preview', item)">
                                    <img v-if="!failedMedia.has(item.id)" :src="mediaUrl(item)" alt="" loading="lazy" class="size-full object-cover" @error="failedMedia.add(item.id)" />
                                    <ImageOff v-else class="absolute top-1/2 left-1/2 size-4 -translate-x-1/2 -translate-y-1/2 text-muted-foreground" />
                                </button>
                                <a
                                    v-else
                                    :href="mediaUrl(item)"
                                    target="_blank"
                                    rel="noopener"
                                    class="relative flex aspect-square items-center justify-center overflow-hidden rounded-md bg-muted"
                                    :aria-label="`Buka ${item.media_filename ?? 'video'}`">
                                    <Play class="size-5 text-muted-foreground" />
                                </a>
                            </template>
                        </div>
                            <p v-else class="py-10 text-center text-xs text-muted-foreground">Belum ada media yang dibagikan.</p>
                        </template>
                    </TabsContent>

                    <TabsContent value="documents" class="m-0 p-4">
                        <template v-if="activeTab === 'documents'">
                            <ul v-if="documents.length > 0" class="flex flex-col gap-1">
                            <li v-for="item in documents" :key="item.id">
                                <a :href="mediaUrl(item)" target="_blank" rel="noopener" class="flex items-center gap-2 rounded-md px-2 py-2 text-xs transition-colors hover:bg-muted">
                                    <FileText class="size-4 shrink-0 text-muted-foreground" />
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-medium">{{ item.media_filename ?? 'Dokumen' }}</span>
                                        <span class="block text-[10px] text-muted-foreground">
                                            {{ formatter.fileSize(item.media_size) }}
                                            <template v-if="item.media_size !== null"> · </template>
                                            {{ formatter.chatTime(item.sent_at) }}
                                        </span>
                                    </span>
                                    <Download class="size-3.5 shrink-0 text-muted-foreground" />
                                </a>
                            </li>
                        </ul>
                            <p v-else class="py-10 text-center text-xs text-muted-foreground">Belum ada dokumen yang dibagikan.</p>
                        </template>
                    </TabsContent>
                </Tabs>
            </div>
        </SheetContent>
    </Sheet>

    <ContactEditDialog
        v-model:open="addContactOpen"
        :contact="null"
        :default-name="chat?.name ?? ''"
        :default-phone="info?.contact?.phone ?? null"
        :statuses="statuses"
        :organizations="organizations"
        @save="onContactSaved" />
</template>
