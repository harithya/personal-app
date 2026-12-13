<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { PhArrowLeft, PhBuildingOffice, PhChatCircleDots, PhClock, PhEnvelopeSimple, PhPhone } from '@phosphor-icons/vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { avatarColor } from '@/lib/avatar-color';
import { cn } from 'cn';
import type { WhatsAppContact } from '@/types/contacts';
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
</script>

<template>
    <div class="flex h-full min-h-0 flex-col">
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
                            <div class="mt-1">
                                <ContactStatusBadge :status="props.contact.status" />
                            </div>
                        </div>
                    </div>

                    <Button v-if="props.contact.chat_url" variant="secondary" as-child class="shrink-0">
                        <Link :href="props.contact.chat_url">
                            <PhChatCircleDots weight="duotone" />
                            Buka chat
                        </Link>
                    </Button>
                    <Button v-else variant="outline" class="shrink-0" disabled>Belum ada chat</Button>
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
                                <dd class="mt-0.5 truncate text-sm">{{ props.contact.company ?? 'Belum diisi' }}</dd>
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

                <div v-if="props.contact.labels.length" class="rounded-xl border bg-card">
                    <div class="border-b px-4 py-3">
                        <h3 class="text-sm font-medium">Label</h3>
                    </div>
                    <div class="flex flex-wrap gap-1.5 px-4 py-3">
                        <span
                            v-for="label in props.contact.labels"
                            :key="label.id"
                            :style="{ backgroundColor: `${label.hex}1f`, color: label.hex }"
                            class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium">
                            {{ label.name }}
                        </span>
                    </div>
                </div>

                <div class="rounded-xl border bg-card">
                    <div class="border-b px-4 py-3">
                        <h3 class="text-sm font-medium">Catatan</h3>
                    </div>
                    <p class="px-4 py-3 text-sm whitespace-pre-line text-muted-foreground">
                        {{ props.contact.notes ?? 'Belum ada catatan untuk kontak ini.' }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
