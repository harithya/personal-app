<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { PhArrowLeft, PhBuildingOffice, PhCaretDown, PhChatCircleDots, PhClock, PhEnvelopeSimple, PhPhone, PhPlus } from '@phosphor-icons/vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { avatarColor } from '@/lib/avatar-color';
import { cn } from 'cn';
import type { WhatsAppContact } from '@/types/contacts';
import ContactNotesTimeline from './ContactNotesTimeline.vue';
import ContactStatusBadge from './ContactStatusBadge.vue';

const props = defineProps<{
    contact: WhatsAppContact;
    initials: string;
    lastContact: string;
}>();

const emit = defineEmits<{
    (e: 'back'): void;
}>();

const phone = computed(() => props.contact.phone ?? 'Nomor belum tersedia');
const notesTimelineRef = ref<InstanceType<typeof ContactNotesTimeline> | null>(null);

const page = usePage();
const devices = computed(() => (page.props.sidebarDevices ?? []) as Array<{ gowa_device_id: string; name: string; avatar_url: string | null; is_connected: boolean }>);

function chatHref(deviceId: string): string {
    if (props.contact.phone_normalized) {
        return `/app/whatsapp/${deviceId}/chat/${encodeURIComponent(`${props.contact.phone_normalized}@s.whatsapp.net`)}`;
    }

    return `/app/whatsapp/${deviceId}`;
}
</script>

<template>
    <div class="flex h-full min-h-0 w-full flex-1 flex-col">
        <div class="flex items-center gap-2 border-b px-4 py-3 lg:hidden">
            <Button variant="ghost" size="icon-sm" type="button" aria-label="Kembali ke daftar kontak" @click="emit('back')">
                <PhArrowLeft />
            </Button>
            <span class="text-sm font-medium">Detail kontak</span>
        </div>

        <div class="no-scrollbar min-h-0 flex-1 overflow-y-auto">
            <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-6 lg:px-8">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex min-w-0 items-center gap-4">
                        <Avatar class="size-16 shrink-0">
                            <AvatarImage v-if="props.contact.avatar_url" :src="props.contact.avatar_url" alt="" />
                            <AvatarFallback :class="cn('text-lg font-semibold text-white', avatarColor(String(props.contact.id)))">
                                {{ props.initials }}
                            </AvatarFallback>
                        </Avatar>
                        <div class="min-w-0">
                            <h2 class="truncate text-xl font-semibold">{{ props.contact.name }}</h2>
                            <div v-if="props.contact.status" class="mt-1">
                                <ContactStatusBadge :status="props.contact.status" />
                            </div>
                        </div>
                    </div>

                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button variant="secondary" class="shrink-0">
                                <PhChatCircleDots weight="duotone" />
                                Buka chat
                                <PhCaretDown class="size-3.5 text-muted-foreground" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-56 rounded-xl">
                            <DropdownMenuLabel class="text-xs font-normal text-muted-foreground">Pilih perangkat WhatsApp</DropdownMenuLabel>
                            <DropdownMenuSeparator />
                            <template v-if="devices.length">
                                <DropdownMenuItem v-for="device in devices" :key="device.gowa_device_id" as-child>
                                    <Link :href="chatHref(device.gowa_device_id)" class="flex items-center justify-between gap-2">
                                        <span class="truncate">{{ device.name }}</span>
                                        <span class="size-2 shrink-0 rounded-full" :class="device.is_connected ? 'bg-emerald-500' : 'bg-muted-foreground/40'" />
                                    </Link>
                                </DropdownMenuItem>
                            </template>
                            <DropdownMenuItem v-else as-child>
                                <Link href="/app/whatsapp">Kelola perangkat WhatsApp</Link>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>

                <div class="rounded-xl border bg-card">
                    <div class="border-b px-4 py-3">
                        <h3 class="text-sm font-medium">Informasi</h3>
                    </div>
                    <dl class="divide-y">
                        <div class="flex items-start gap-3 px-4 py-3">
                            <PhPhone weight="duotone" :size="18" class="mt-0.5 shrink-0 text-muted-foreground" />
                            <div class="min-w-0">
                                <dt class="text-xs text-muted-foreground">Nomor WhatsApp</dt>
                                <dd class="mt-0.5 text-sm font-medium tabular-nums">{{ phone }}</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 px-4 py-3">
                            <PhEnvelopeSimple weight="duotone" :size="18" class="mt-0.5 shrink-0 text-muted-foreground" />
                            <div class="min-w-0">
                                <dt class="text-xs text-muted-foreground">Email</dt>
                                <dd class="mt-0.5 truncate text-sm">{{ props.contact.email ?? 'Belum diisi' }}</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 px-4 py-3">
                            <PhBuildingOffice weight="duotone" :size="18" class="mt-0.5 shrink-0 text-muted-foreground" />
                            <div class="min-w-0">
                                <dt class="text-xs text-muted-foreground">Organisasi</dt>
                                <dd class="mt-0.5 truncate text-sm">{{ props.contact.organization?.name ?? 'Belum diisi' }}</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 px-4 py-3">
                            <PhClock weight="duotone" :size="18" class="mt-0.5 shrink-0 text-muted-foreground" />
                            <div class="min-w-0">
                                <dt class="text-xs text-muted-foreground">Terakhir dihubungi</dt>
                                <dd class="mt-0.5 truncate text-sm">{{ props.lastContact }}</dd>
                            </div>
                        </div>
                    </dl>
                </div>

                <div class="rounded-xl border bg-card">
                    <div class="border-b px-4 py-3">
                        <h3 class="text-sm font-medium">Deskripsi</h3>
                    </div>
                    <p class="px-4 py-3 text-sm whitespace-pre-line text-muted-foreground">
                        {{ props.contact.notes ?? 'Belum ada deskripsi untuk kontak ini.' }}
                    </p>
                </div>

                <div class="rounded-xl border bg-card">
                    <div class="flex items-center justify-between border-b px-4 py-2.5">
                        <h3 class="text-sm font-medium">Catatan</h3>
                        <Button type="button" variant="ghost" size="sm" class="h-7 gap-1 px-2 text-xs" @click="notesTimelineRef?.openAddModal()">
                            <PhPlus class="size-3.5" />
                            Tambah
                        </Button>
                    </div>
                    <div class="p-4">
                        <ContactNotesTimeline ref="notesTimelineRef" :contact-id="props.contact.id" :notes="props.contact.timeline_notes ?? []" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
