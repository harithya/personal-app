<script setup lang="ts">
import type { Component } from 'vue';
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { PhCaretRight, PhCaretUpDown, PhChatCircleDots, PhHouseLine, PhLockKey, PhMagnifyingGlass, PhNotepad, PhPlus, PhSignOut, PhUserCircle } from '@phosphor-icons/vue';
import AppLogo from '@/components/AppLogo.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useSidebarVariant } from '@/composables/useSidebarVariant';
import { password as passwordSettingsRoute, profile as profileSettingsRoute } from '@/routes/settings';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarInput,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarRail,
    useSidebar,
} from '@/components/ui/sidebar';

interface NavItem {
    title: string;
    icon: Component;
    url?: string;
    badge?: string;
}

interface NavGroup {
    label: string;
    items: NavItem[];
}

const page = usePage();
const user = computed(() => page.props.auth.user);
const initials = computed(() =>
    user.value.name
        .split(' ')
        .filter(Boolean)
        .map((part) => part.charAt(0))
        .slice(0, 2)
        .join('')
        .toUpperCase(),
);

function visit(url: string): void {
    router.visit(url);
}

function logout(): void {
    router.post('/logout');
}

function isActive(url?: string): boolean {
    if (!url) {
        return false;
    }

    return page.url === url || page.url.startsWith(`${url}/`);
}
const { state } = useSidebar();
const { sidebarVariant } = useSidebarVariant();

type SidebarDevice = {
    gowa_device_id: string;
    name: string;
    is_connected: boolean;
};

const devices = computed<SidebarDevice[]>(() => (page.props.sidebarDevices as SidebarDevice[] | undefined) ?? []);

const deviceColors = ['bg-blue-500', 'bg-violet-500', 'bg-orange-500', 'bg-emerald-500', 'bg-rose-500', 'bg-cyan-500', 'bg-amber-500', 'bg-indigo-500'];

function deviceUrl(device: SidebarDevice): string {
    return `/app/whatsapp/${encodeURIComponent(device.gowa_device_id)}`;
}

function deviceInitial(device: SidebarDevice): string {
    return device.name.trim().charAt(0).toUpperCase() || '?';
}

function deviceColor(device: SidebarDevice): string {
    let hash = 0;

    for (const character of device.gowa_device_id) {
        hash = (hash * 31 + character.charCodeAt(0)) % deviceColors.length;
    }

    return deviceColors[hash] ?? deviceColors[0];
}

function addDevice(): void {
    router.visit(`/app/whatsapp?pair=${Date.now()}`);
}

const groups: NavGroup[] = [
    {
        label: 'Overview',
        items: [
            { title: 'Dashboard', url: '/app/dashboard', icon: PhHouseLine },
            { title: 'WhatsApp', url: '/app/whatsapp', icon: PhChatCircleDots },
            { title: 'Template', url: '/app/templates', icon: PhNotepad },
        ],
    },
];

const activeItemClass = 'data-active:bg-foreground/[0.07]! data-active:shadow-xs data-active:[&>svg]:text-foreground';
</script>

<template>
    <Sidebar collapsible="icon" :variant="sidebarVariant">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton as-child size="lg">
                        <Link href="/app/dashboard">
                            <AppLogo :show-text="state !== 'collapsed'" class="group-data-[collapsible=icon]:w-full group-data-[collapsible=icon]:justify-center" />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <div class="relative mt-1 group-data-[collapsible=icon]:hidden">
                <PhMagnifyingGlass class="pointer-events-none absolute top-1/2 left-2 -translate-y-1/2 text-muted-foreground" weight="duotone" :size="16" />
                <SidebarInput class="pl-8" placeholder="Search" />
            </div>
        </SidebarHeader>
        <SidebarContent>
            <SidebarGroup v-for="group in groups" :key="group.label">
                <SidebarGroupLabel>{{ group.label }}</SidebarGroupLabel>
                <SidebarGroupContent>
                    <SidebarMenu>
                        <SidebarMenuItem v-for="item in group.items" :key="item.title">
                            <SidebarMenuButton :is-active="isActive(item.url)" :tooltip="item.title" :class="isActive(item.url) && activeItemClass" as-child>
                                <component :is="item.url ? Link : 'button'" :href="item.url" :type="item.url ? undefined : 'button'">
                                    <component :is="item.icon" weight="duotone" :size="18" />
                                    <span>{{ item.title }}</span>
                                </component>
                            </SidebarMenuButton>
                            <SidebarMenuBadge v-if="item.badge">{{ item.badge }}</SidebarMenuBadge>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroupContent>
            </SidebarGroup>
            <SidebarGroup>
                <SidebarGroupLabel class="justify-between gap-1 pr-1">
                    <span>Perangkat</span>
                    <button
                        type="button"
                        class="flex size-5 items-center justify-center rounded text-muted-foreground transition-colors hover:bg-sidebar-accent hover:text-foreground"
                        aria-label="Tambah perangkat"
                        @click="addDevice">
                        <PhPlus :size="14" />
                    </button>
                </SidebarGroupLabel>
                <SidebarGroupContent>
                    <SidebarMenu>
                        <SidebarMenuItem v-for="device in devices" :key="device.gowa_device_id">
                            <SidebarMenuButton :is-active="isActive(deviceUrl(device))" :tooltip="device.name" :class="isActive(deviceUrl(device)) && activeItemClass" as-child>
                                <Link :href="deviceUrl(device)">
                                    <span :class="['flex size-[18px] shrink-0 items-center justify-center rounded-full text-[10px] font-semibold text-white', deviceColor(device)]">
                                        {{ deviceInitial(device) }}
                                    </span>
                                    <span class="truncate">{{ device.name }}</span>
                                    <PhCaretRight class="ml-auto text-muted-foreground group-data-[collapsible=icon]:hidden" :size="14" />
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem v-if="devices.length === 0">
                            <span class="block px-2 py-1.5 text-xs text-muted-foreground group-data-[collapsible=icon]:hidden">Belum ada perangkat</span>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroupContent>
            </SidebarGroup>
        </SidebarContent>
        <SidebarFooter>
            <SidebarMenu>
                <SidebarMenuItem>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <SidebarMenuButton size="lg" tooltip="Akun" class="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground">
                                <Avatar class="size-8 rounded-lg">
                                    <AvatarFallback class="rounded-lg">{{ initials }}</AvatarFallback>
                                </Avatar>
                                <div class="grid flex-1 text-left text-sm leading-tight">
                                    <span class="truncate font-medium">{{ user.name }}</span>
                                    <span class="truncate text-sm text-muted-foreground">{{ user.email }}</span>
                                </div>
                                <PhCaretUpDown class="ml-auto group-data-[collapsible=icon]:hidden" weight="duotone" :size="16" />
                            </SidebarMenuButton>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent side="top" align="start" class="w-56">
                            <DropdownMenuLabel class="font-normal">
                                <div class="flex flex-col">
                                    <span class="truncate font-medium">{{ user.name }}</span>
                                    <span class="truncate text-sm text-muted-foreground">{{ user.email }}</span>
                                </div>
                            </DropdownMenuLabel>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem class="gap-2" @select="visit(profileSettingsRoute.url())">
                                <PhUserCircle weight="duotone" :size="16" />
                                Profil
                            </DropdownMenuItem>
                            <DropdownMenuItem class="gap-2" @select="visit(passwordSettingsRoute.url())">
                                <PhLockKey weight="duotone" :size="16" />
                                Kata Sandi
                            </DropdownMenuItem>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem variant="destructive" class="gap-2" @select="logout">
                                <PhSignOut weight="duotone" :size="16" />
                                Keluar
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarFooter>
        <SidebarRail />
    </Sidebar>
</template>
