<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { PhGear } from '@phosphor-icons/vue';
import SettingsLayout from '@/components/settings/SettingsLayout.vue';
</script>

<template>
    <Head title="Setting" />

    <SettingsLayout title="Setting" centered>
        <PhGear weight="duotone" :size="56" class="text-muted-foreground" />
        <h2 class="mt-6 text-2xl font-semibold">Pengaturan</h2>
        <p class="mt-2 max-w-md text-sm text-pretty text-muted-foreground">Pilih menu di samping untuk mengatur aplikasi sesuai kebutuhan Anda.</p>
    </SettingsLayout>
</template>
