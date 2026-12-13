<script setup lang="ts">
import type { Component } from 'vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { PhAddressBook, PhBell, PhCaretUpDown, PhChatCircleDots, PhGear, PhHouseLine, PhLightning, PhLockKey, PhMagnifyingGlass, PhPaintBrush, PhSignOut, PhUserCircle } from '@phosphor-icons/vue';
import AppLogo from '@/components/AppLogo.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { CommandDialog, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useSidebarVariant } from '@/composables/useSidebarVariant';
import { avatarColor } from '@/lib/avatar-color';
import { password as passwordSettingsRoute, profile as profileSettingsRoute } from '@/routes/app/settings';
import { cn } from 'cn';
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

function isNavActive(url?: string): boolean {
    if (url === '/app/whatsapp') {
        return page.url.split('?')[0] === url;
    }

    return isActive(url);
}
const { state } = useSidebar();
const { sidebarVariant } = useSidebarVariant();

type SidebarDevice = {
    gowa_device_id: string;
    name: string;
    avatar_url: string | null;
    is_connected: boolean;
};

const devices = computed<SidebarDevice[]>(() => (page.props.sidebarDevices as SidebarDevice[] | undefined) ?? []);

function deviceUrl(device: SidebarDevice): string {
    return `/app/whatsapp/${encodeURIComponent(device.gowa_device_id)}`;
}

function deviceInitial(device: SidebarDevice): string {
    return device.name.trim().charAt(0).toUpperCase() || '?';
}

const groups: NavGroup[] = [
    {
        label: 'Overview',
        items: [
            { title: 'Dashboard', url: '/app/dashboard', icon: PhHouseLine },
            { title: 'WhatsApp', url: '/app/whatsapp', icon: PhChatCircleDots },
            { title: 'Kontak', url: '/app/contacts', icon: PhAddressBook },
            { title: 'Setting', url: '/app/settings', icon: PhGear },
        ],
    },
];

const activeItemClass = 'data-active:bg-foreground/[0.07]! data-active:shadow-xs data-active:[&>svg]:text-foreground';
const navItemClass = 'h-auto py-2.5 [&_svg]:size-5! group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:p-0! group-data-[collapsible=icon]:[&>span:last-child]:hidden';

interface CommandEntry {
    title: string;
    url: string;
    icon: Component;
}

const commandItems: CommandEntry[] = [
    { title: 'Dashboard', url: '/app/dashboard', icon: PhHouseLine },
    { title: 'WhatsApp', url: '/app/whatsapp', icon: PhChatCircleDots },
    { title: 'Kontak', url: '/app/contacts', icon: PhAddressBook },
    { title: 'Setting', url: '/app/settings', icon: PhGear },
    { title: 'Profil', url: '/app/settings/profile', icon: PhUserCircle },
    { title: 'Kata Sandi', url: '/app/settings/password', icon: PhLockKey },
    { title: 'Notifikasi', url: '/app/settings/notifications', icon: PhBell },
    { title: 'Balasan cepat', url: '/app/settings/quick-replies', icon: PhLightning },
    { title: 'Tampilan', url: '/app/settings/appearance', icon: PhPaintBrush },
];

const searchOpen = ref(false);

function runCommand(url: string): void {
    searchOpen.value = false;
    router.visit(url);
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key.toLowerCase() !== 'k' || (!event.metaKey && !event.ctrlKey)) {
        return;
    }

    event.preventDefault();
    searchOpen.value = !searchOpen.value;
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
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
                <PhMagnifyingGlass class="pointer-events-none absolute top-1/2 left-2.5 z-10 -translate-y-1/2 text-muted-foreground" weight="duotone" :size="18" />
                <SidebarInput class="h-10 cursor-pointer pl-9 text-sm" placeholder="Search" readonly @click="searchOpen = true" />
            </div>
        </SidebarHeader>
        <SidebarContent>
            <SidebarGroup v-for="group in groups" :key="group.label">
                <SidebarGroupLabel class="text-sm">{{ group.label }}</SidebarGroupLabel>
                <SidebarGroupContent>
                    <SidebarMenu>
                        <SidebarMenuItem v-for="item in group.items" :key="item.title">
                            <SidebarMenuButton :is-active="isNavActive(item.url)" :tooltip="item.title" :class="cn(navItemClass, isNavActive(item.url) && activeItemClass)" as-child>
                                <component :is="item.url ? Link : 'button'" :href="item.url" :type="item.url ? undefined : 'button'">
                                    <component :is="item.icon" weight="duotone" :size="20" />
                                    <span>{{ item.title }}</span>
                                </component>
                            </SidebarMenuButton>
                            <SidebarMenuBadge v-if="item.badge">{{ item.badge }}</SidebarMenuBadge>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroupContent>
            </SidebarGroup>
            <SidebarGroup>
                <SidebarGroupLabel class="text-sm">
                    <span>Channel</span>
                </SidebarGroupLabel>
                <SidebarGroupContent>
                    <SidebarMenu>
                        <SidebarMenuItem v-for="device in devices" :key="device.gowa_device_id">
                            <SidebarMenuButton :is-active="isActive(deviceUrl(device))" :tooltip="device.name" :class="cn(navItemClass, isActive(deviceUrl(device)) && activeItemClass)" as-child>
                                <Link :href="deviceUrl(device)">
                                    <img v-if="device.avatar_url" :src="device.avatar_url" :alt="device.name" class="size-6 shrink-0 rounded-full object-cover" />
                                    <span v-else :class="['flex size-6 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold text-white', avatarColor(device.gowa_device_id)]">
                                        {{ deviceInitial(device) }}
                                    </span>
                                    <span class="truncate">{{ device.name }}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem v-if="devices.length === 0">
                            <span class="block px-2 py-1.5 text-xs text-muted-foreground group-data-[collapsible=icon]:hidden">Belum ada channel</span>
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
                                    <AvatarImage v-if="typeof user.avatar_url === 'string' && user.avatar_url !== ''" :src="user.avatar_url" :alt="user.name" class="object-cover" />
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

        <CommandDialog v-model:open="searchOpen">
            <CommandInput placeholder="Cari menu atau channel..." />
            <CommandList>
                <CommandEmpty>Tidak ada hasil.</CommandEmpty>

                <CommandGroup heading="Navigasi">
                    <CommandItem v-for="item in commandItems" :key="item.url" :value="`${item.title} ${item.url}`" @select="runCommand(item.url)">
                        <component :is="item.icon" weight="duotone" />
                        <span>{{ item.title }}</span>
                    </CommandItem>
                </CommandGroup>

                <CommandGroup v-if="devices.length > 0" heading="Channel">
                    <CommandItem v-for="device in devices" :key="device.gowa_device_id" :value="device.name" @select="runCommand(deviceUrl(device))">
                        <span :class="['flex size-4 shrink-0 items-center justify-center rounded-full text-[8px] font-semibold text-white', avatarColor(device.gowa_device_id)]">
                            {{ deviceInitial(device) }}
                        </span>
                        <span class="truncate">{{ device.name }}</span>
                    </CommandItem>
                </CommandGroup>
            </CommandList>
        </CommandDialog>
    </Sidebar>
</template>
