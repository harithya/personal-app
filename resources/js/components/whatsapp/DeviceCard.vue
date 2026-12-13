<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { PhChat, PhChats } from '@phosphor-icons/vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { avatarColor } from '@/lib/avatar-color';
import { cn } from 'cn';

type AccountStatus = 'connected' | 'pairing' | 'disconnected';

const props = withDefaults(
    defineProps<{
        name: string;
        phone: string;
        initials: string;
        avatar?: string | null;
        href: string;
        seed: string;
        status?: AccountStatus;
        chats?: number;
        unread?: number;
    }>(),
    {
        avatar: null,
        status: 'connected',
        chats: 0,
        unread: 0,
    },
);

const dotClass: Record<AccountStatus, string> = {
    connected: 'bg-primary',
    pairing: 'bg-muted-foreground',
    disconnected: 'bg-border',
};

const statusLabel: Record<AccountStatus, string> = {
    connected: 'Terhubung',
    pairing: 'Menunggu tautan',
    disconnected: 'Belum tertaut',
};
</script>

<template>
    <div
        :class="
            cn(
                'group relative rounded-xl border bg-card transition-colors focus-within:ring-2 focus-within:ring-ring hover:border-foreground/20 hover:bg-muted/40',
                props.status === 'disconnected' && 'border-dashed',
            )
        ">
        <Link :href="props.href" class="flex flex-col gap-4 rounded-xl p-4 text-left focus-visible:outline-none">
            <div class="flex items-start gap-3 pr-8">
                <div class="relative shrink-0">
                    <Avatar class="size-11">
                        <AvatarImage v-if="props.avatar" :src="props.avatar" :alt="props.name" class="object-cover" />
                        <AvatarFallback :class="cn('text-sm font-semibold text-white', avatarColor(props.seed))">{{ props.initials }}</AvatarFallback>
                    </Avatar>
                    <span :class="cn('absolute right-0 bottom-0 size-3 rounded-full ring-2 ring-card', dotClass[props.status])" />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium">{{ props.name }}</p>
                    <p class="truncate text-xs text-muted-foreground">{{ props.phone }}</p>
                </div>
            </div>

            <div class="flex items-center justify-between gap-2 border-t pt-3">
                <span class="flex items-center gap-1.5 text-xs text-muted-foreground">
                    <PhChat weight="duotone" class="size-3.5" />
                    {{ props.chats }} chat
                    <template v-if="props.unread">
                        <span class="text-muted-foreground/60">·</span>
                        <PhChats weight="duotone" class="size-3.5" />
                        {{ props.unread }} baru
                    </template>
                </span>
                <Badge :variant="props.status === 'connected' ? 'secondary' : 'outline'" class="shrink-0">
                    {{ statusLabel[props.status] }}
                </Badge>
            </div>
        </Link>

        <div class="absolute top-2 right-2">
            <slot name="menu" />
        </div>
    </div>
</template>
