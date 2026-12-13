<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Check, Pin } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import ContactStatusBadge from '@/components/contacts/ContactStatusBadge.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { cn } from 'cn';
import type { ContactStatusItem } from '@/types/contacts';
import type { WhatsAppLabel } from '@/types/whatsapp';

const props = withDefaults(
    defineProps<{
        name: string;
        initials: string;
        preview: string;
        time: string;
        href?: string;
        avatar?: string;
        unread?: number;
        online?: boolean;
        active?: boolean;
        pinned?: boolean;
        contactStatus?: ContactStatusItem | null;
        labels?: WhatsAppLabel[];
        selectable?: boolean;
        selected?: boolean;
    }>(),
    {
        href: undefined,
        avatar: undefined,
        unread: 0,
        online: false,
        active: false,
        pinned: false,
        contactStatus: null,
        labels: () => [],
        selectable: false,
        selected: false,
    },
);

const avatarHost = ref<HTMLElement | null>(null);
const avatarSrc = ref<string | undefined>(undefined);

let observer: IntersectionObserver | null = null;

function revealAvatar(): void {
    const src = props.avatar;

    if (!src) {
        return;
    }

    if (typeof IntersectionObserver === 'undefined') {
        avatarSrc.value = src;

        return;
    }

    observer = new IntersectionObserver(
        (entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                avatarSrc.value = src;
                observer?.disconnect();
            }
        },
        { rootMargin: '200px' },
    );

    if (avatarHost.value) {
        observer.observe(avatarHost.value);
    }
}

onMounted(revealAvatar);

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <component
        :is="props.href ? Link : 'button'"
        :href="props.href"
        :preserve-scroll="props.href ? true : undefined"
        :preserve-state="props.href ? true : undefined"
        :type="props.href ? undefined : 'button'"
        :aria-pressed="props.selectable ? props.selected : undefined"
        :class="
            cn(
                'flex w-full items-center gap-3 rounded-lg px-2 py-2.5 text-left transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                props.active && 'bg-muted',
                props.selected && 'bg-muted',
            )
        ">
        <span
            v-if="props.selectable"
            :class="
                cn(
                    'flex size-5 shrink-0 items-center justify-center rounded-full border transition-colors',
                    props.selected ? 'border-primary bg-primary text-primary-foreground' : 'border-muted-foreground/40',
                )
            ">
            <Check v-if="props.selected" class="size-3.5" />
        </span>
        <div ref="avatarHost" class="relative shrink-0">
            <Avatar class="size-10">
                <AvatarImage v-if="avatarSrc" :src="avatarSrc" alt="" />
                <AvatarFallback class="text-xs font-medium">{{ props.initials }}</AvatarFallback>
            </Avatar>
            <span v-if="props.online" class="absolute right-0 bottom-0 size-2.5 rounded-full bg-primary ring-2 ring-background" />
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex items-center justify-between gap-2">
                <div class="flex min-w-0 items-center gap-1.5">
                    <span :class="props.unread ? 'font-semibold' : 'font-medium'" class="truncate text-sm">{{ props.name }}</span>
                    <ContactStatusBadge v-if="props.contactStatus" :status="props.contactStatus" class="h-4 shrink-0 px-1.5 text-[9px]" />
                </div>
                <span class="flex shrink-0 items-center gap-1 text-[10px] text-muted-foreground">
                    <Pin v-if="props.pinned" class="size-3" aria-label="Disematkan" />
                    {{ props.time }}
                </span>
            </div>
            <div class="mt-0.5 flex items-center justify-between gap-2">
                <span :class="props.unread ? 'text-foreground' : 'text-muted-foreground'" class="truncate text-xs">{{ props.preview }}</span>
                <Badge v-if="props.unread" class="h-4 min-w-4 px-1 text-[10px] tabular-nums">{{ props.unread }}</Badge>
            </div>
            <div v-if="props.labels.length" class="mt-1 flex flex-wrap items-center gap-1">
                <span
                    v-for="label in props.labels"
                    :key="label.id"
                    :style="{ backgroundColor: `${label.hex}1f`, color: label.hex }"
                    class="inline-flex max-w-28 items-center truncate rounded px-1.5 py-0.5 text-[10px] leading-none font-medium">
                    {{ label.name }}
                </span>
            </div>
        </div>
    </component>
</template>
