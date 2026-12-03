<script setup lang="ts">
import { PhMonitor, PhMoon, PhRectangle, PhSidebarSimple, PhSquareSplitHorizontal, PhSun } from '@phosphor-icons/vue';
import SettingOptionButton from '@/components/SettingOptionButton.vue';
import { useAppearance, type Appearance } from '@/composables/useAppearance';
import { useSidebarVariant, type SidebarVariant } from '@/composables/useSidebarVariant';

const { appearance, updateAppearance } = useAppearance();
const { sidebarVariant, updateSidebarVariant } = useSidebarVariant();

const appearanceOptions: { value: Appearance; label: string; description: string; icon: typeof PhSun }[] = [
    { value: 'light', label: 'Terang', description: 'Selalu tampil terang', icon: PhSun },
    { value: 'dark', label: 'Gelap', description: 'Selalu tampil gelap', icon: PhMoon },
    { value: 'system', label: 'Ikuti sistem', description: 'Menyesuaikan pengaturan perangkat', icon: PhMonitor },
];

const sidebarOptions: { value: SidebarVariant; label: string; description: string; icon: typeof PhSun }[] = [
    { value: 'sidebar', label: 'Default', description: 'Sidebar menempel di tepi', icon: PhSidebarSimple },
    { value: 'floating', label: 'Mengambang', description: 'Sidebar terpisah dari konten', icon: PhRectangle },
    { value: 'inset', label: 'Inset', description: 'Sidebar menyatu dengan konten', icon: PhSquareSplitHorizontal },
];
</script>

<template>
    <section class="w-full max-w-3xl space-y-8">
        <header class="space-y-1">
            <h1 class="text-lg font-semibold">Tampilan</h1>
            <p class="text-sm text-muted-foreground">Pilih tema aplikasi. Pilihan disimpan di perangkat ini.</p>
        </header>

        <div class="flex flex-col gap-2">
            <SettingOptionButton
                v-for="option in appearanceOptions"
                :key="option.value"
                :selected="appearance === option.value"
                :label="option.label"
                :description="option.description"
                :icon="option.icon"
                @select="updateAppearance(option.value)" />
        </div>

        <div class="space-y-3">
            <div class="space-y-1">
                <h2 class="text-sm font-medium">Tipe sidebar</h2>
                <p class="text-sm text-muted-foreground">Pilih tampilan sidebar. Pilihan disimpan di perangkat ini.</p>
            </div>

            <div class="flex flex-col gap-2">
                <SettingOptionButton
                    v-for="option in sidebarOptions"
                    :key="option.value"
                    :selected="sidebarVariant === option.value"
                    :label="option.label"
                    :description="option.description"
                    :icon="option.icon"
                    @select="updateSidebarVariant(option.value)" />
            </div>
        </div>
    </section>
</template>
