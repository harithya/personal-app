<script setup lang="ts">
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Checkbox } from '@/components/ui/checkbox';
import { avatarColor } from '@/lib/avatar-color';
import { cn } from 'cn';
import type { WhatsAppContact } from '@/types/contacts';
import ContactStatusBadge from './ContactStatusBadge.vue';

const props = withDefaults(
    defineProps<{
        contact: WhatsAppContact;
        initials: string;
        active?: boolean;
        selected?: boolean;
    }>(),
    {
        active: false,
        selected: false,
    },
);

const emit = defineEmits<{
    (e: 'select'): void;
    (e: 'toggle-selected'): void;
}>();

function phoneLabel(phone: string | null): string {
    return phone ?? '—';
}
</script>

<template>
    <div
        role="button"
        tabindex="0"
        :aria-pressed="props.active"
        :class="
            cn(
                'group flex cursor-pointer items-center gap-2.5 border-b px-2 py-2.5 transition-colors last:border-b-0 hover:bg-muted/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                props.active && 'bg-muted',
            )
        "
        @click="emit('select')"
        @keydown.enter.prevent="emit('select')"
        @keydown.space.prevent="emit('select')">
        <span class="flex size-6 shrink-0 items-center justify-center" @click.stop>
            <Checkbox :model-value="props.selected" aria-label="Pilih kontak" @update:model-value="emit('toggle-selected')" />
        </span>

        <Avatar class="size-9 shrink-0">
            <AvatarImage v-if="props.contact.avatar_url" :src="props.contact.avatar_url" alt="" />
            <AvatarFallback :class="cn('text-[11px] font-semibold text-white', avatarColor(String(props.contact.id)))">
                {{ props.initials }}
            </AvatarFallback>
        </Avatar>

        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium">{{ props.contact.name }}</p>
        </div>

        <span class="w-32 shrink-0 truncate text-right text-xs text-muted-foreground tabular-nums">{{ phoneLabel(props.contact.phone) }}</span>

        <ContactStatusBadge :status="props.contact.status" class="h-5 shrink-0 px-2 text-[10px]" />
    </div>
</template>
