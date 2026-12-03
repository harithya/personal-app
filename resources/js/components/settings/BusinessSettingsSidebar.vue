<script setup lang="ts">
import type { Component } from 'vue';
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { PhBell, PhLightning, PhLockKey, PhPaintBrush, PhUserCircle } from '@phosphor-icons/vue';
import { cn } from 'cn';

type SettingsNavItem = {
    title: string;
    description: string;
    icon: Component;
    url: string;
    matches?: string[];
};

type SettingsNavGroup = {
    label: string;
    items: SettingsNavItem[];
};

const groups: SettingsNavGroup[] = [
    {
        label: 'Akun',
        items: [
            {
                title: 'Profil',
                description: 'Perbarui nama dan alamat email',
                icon: PhUserCircle,
                url: '/app/settings/profile',
                matches: ['/app/settings/profile'],
            },
            {
                title: 'Kata Sandi',
                description: 'Jaga keamanan akun Anda',
                icon: PhLockKey,
                url: '/app/settings/password',
                matches: ['/app/settings/password'],
            },
        ],
    },
    {
        label: 'Aplikasi',
        items: [
            {
                title: 'Notifikasi',
                description: 'Atur suara dan pemberitahuan',
                icon: PhBell,
                url: '/app/settings/notifications',
                matches: ['/app/settings/notifications'],
            },
            {
                title: 'Balasan cepat',
                description: 'Gunakan kembali pesan yang sering dikirim',
                icon: PhLightning,
                url: '/app/settings/quick-replies',
                matches: ['/app/settings/quick-replies', '/app/templates'],
            },
            {
                title: 'Tampilan',
                description: 'Atur tema dan tipe sidebar',
                icon: PhPaintBrush,
                url: '/app/settings/appearance',
                matches: ['/app/settings/appearance'],
            },
        ],
    },
];

const page = usePage();

const currentPath = computed(() => page.url.split('?')[0] ?? '');

function isActive(item: SettingsNavItem): boolean {
    return item.matches?.some((url) => currentPath.value === url || currentPath.value.startsWith(`${url}/`)) ?? false;
}
</script>

<template>
    <aside class="flex w-full shrink-0 flex-col gap-0.5 overflow-y-auto border-b p-2 lg:w-80 lg:border-r lg:border-b-0">
        <div v-for="(group, index) in groups" :key="group.label" class="flex flex-col gap-0.5">
            <p :class="cn('px-3 pt-3 pb-1 text-xs font-medium text-muted-foreground', index === 0 && 'pt-1')">
                {{ group.label }}
            </p>

            <Link
                v-for="item in group.items"
                :key="item.url"
                :href="item.url"
                :class="cn('flex items-start gap-3 rounded-md px-3 py-2.5 text-left transition-colors hover:bg-accent', isActive(item) && 'bg-accent')">
                <component :is="item.icon" weight="duotone" :size="20" class="mt-0.5 shrink-0 text-muted-foreground" />
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-medium">{{ item.title }}</span>
                    <span class="mt-0.5 block text-xs leading-snug text-muted-foreground">{{ item.description }}</span>
                </span>
            </Link>
        </div>
    </aside>
</template>
