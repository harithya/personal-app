<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceSettings from '@/components/settings/AppearanceSettings.vue';
import SettingsLayout from '@/components/settings/SettingsLayout.vue';
import { useEscapeNavigation } from '@/composables/useEscapeNavigation';

useEscapeNavigation('/app/settings');
</script>

<template>
    <Head title="Tampilan" />

    <SettingsLayout title="Tampilan">
        <div class="mx-auto w-full max-w-6xl">
            <AppearanceSettings />
        </div>
    </SettingsLayout>
</template>
