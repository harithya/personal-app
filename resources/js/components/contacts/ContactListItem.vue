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
        selectable?: boolean;
        selected?: boolean;
    }>(),
    {
        active: false,
        selectable: false,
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
                'group grid cursor-pointer items-center gap-3 rounded-lg px-2 py-2 transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                props.selectable ? 'grid-cols-[1.25rem_2.5rem_minmax(0,1fr)_11rem_4rem_6.5rem]' : 'grid-cols-[2.5rem_minmax(0,1fr)_11rem_4rem_6.5rem]',
                (props.active || props.selected) && 'bg-muted',
            )
        "
        @click="emit('select')"
        @keydown.enter.prevent="emit('select')"
        @keydown.space.prevent="emit('select')">
        <span v-if="props.selectable" class="flex items-center justify-center" @click.stop>
            <Checkbox :model-value="props.selected" aria-label="Pilih kontak" @update:model-value="emit('toggle-selected')" />
        </span>

        <Avatar class="size-10 shrink-0">
            <AvatarImage v-if="props.contact.avatar_url" :src="props.contact.avatar_url" alt="" />
            <AvatarFallback :class="cn('text-[11px] font-semibold text-white', avatarColor(String(props.contact.id)))">
                {{ props.initials }}
            </AvatarFallback>
        </Avatar>

        <p class="min-w-0 truncate text-sm font-medium">{{ props.contact.name }}</p>

        <span class="min-w-0 truncate text-left text-xs text-muted-foreground tabular-nums">{{ phoneLabel(props.contact.phone) }}</span>

        <span aria-hidden="true" />

        <ContactStatusBadge v-if="props.contact.status" :status="props.contact.status" class="h-5 max-w-full shrink-0 justify-self-end truncate px-2 text-[10px]" />
        <span v-else class="justify-self-end text-xs text-muted-foreground">—</span>
    </div>
</template>
