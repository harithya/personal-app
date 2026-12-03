<script setup lang="ts">
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { PhBell, PhDesktop, PhSpeakerHigh, PhTextAa } from '@phosphor-icons/vue';
import SettingsLayout from '@/components/settings/SettingsLayout.vue';
import { Switch } from '@/components/ui/switch';
import { useEscapeNavigation } from '@/composables/useEscapeNavigation';
import { useNotificationSettings } from '@/composables/useNotificationSettings';

const { settings, desktopSupported, updateSettings, setDesktopNotifications } = useNotificationSettings();

const desktopDenied = ref(false);

async function toggleDesktop(value: boolean): Promise<void> {
    const enabled = await setDesktopNotifications(value);

    desktopDenied.value = value && !enabled;
}

useEscapeNavigation('/app/settings');
</script>

<template>
    <Head title="Notifikasi" />

    <SettingsLayout title="Notifikasi">
        <div class="mx-auto w-full max-w-6xl">
            <section class="w-full max-w-3xl space-y-8">
                <header class="space-y-1">
                    <h1 class="text-lg font-semibold">Notifikasi</h1>
                    <p class="text-sm text-muted-foreground">Atur bagaimana Anda diberi tahu saat ada pesan baru. Pengaturan disimpan di perangkat ini.</p>
                </header>

                <div class="divide-y rounded-xl border">
                    <div class="flex items-start gap-4 p-4">
                        <PhSpeakerHigh weight="duotone" :size="24" class="mt-0.5 shrink-0 text-muted-foreground" />
                        <div class="min-w-0 flex-1 space-y-1">
                            <p class="text-sm font-medium">Suara notifikasi</p>
                            <p class="text-sm text-muted-foreground">Bunyikan nada singkat saat pesan baru masuk.</p>
                        </div>
                        <Switch :model-value="settings.sound" aria-label="Suara notifikasi" @update:model-value="(value) => updateSettings({ sound: value })" />
                    </div>

                    <div class="flex items-start gap-4 p-4">
                        <PhTextAa weight="duotone" :size="24" class="mt-0.5 shrink-0 text-muted-foreground" />
                        <div class="min-w-0 flex-1 space-y-1">
                            <p class="text-sm font-medium">Angka di judul tab</p>
                            <p class="text-sm text-muted-foreground">Tampilkan jumlah pesan belum dibaca di judul tab browser.</p>
                        </div>
                        <Switch :model-value="settings.title" aria-label="Angka di judul tab" @update:model-value="(value) => updateSettings({ title: value })" />
                    </div>

                    <div class="flex items-start gap-4 p-4">
                        <PhDesktop weight="duotone" :size="24" class="mt-0.5 shrink-0 text-muted-foreground" />
                        <div class="min-w-0 flex-1 space-y-1">
                            <p class="text-sm font-medium">Notifikasi desktop</p>
                            <p class="text-sm text-muted-foreground">Tampilkan notifikasi browser saat tab sedang tidak aktif.</p>
                            <p v-if="!desktopSupported" class="text-xs text-muted-foreground">Browser ini tidak mendukung notifikasi desktop.</p>
                            <p v-else-if="desktopDenied" class="text-xs text-destructive">Izin notifikasi ditolak. Aktifkan lewat pengaturan browser.</p>
                        </div>
                        <Switch :model-value="settings.desktop" :disabled="!desktopSupported" aria-label="Notifikasi desktop" @update:model-value="toggleDesktop" />
                    </div>
                </div>

                <div class="flex items-start gap-3 rounded-xl border bg-muted/40 p-4">
                    <PhBell weight="duotone" :size="20" class="mt-0.5 shrink-0 text-muted-foreground" />
                    <p class="text-sm text-muted-foreground">Suara dan notifikasi browser baru aktif setelah Anda berinteraksi dengan halaman WhatsApp.</p>
                </div>
            </section>
        </div>
    </SettingsLayout>
</template>
