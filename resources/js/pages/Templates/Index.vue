<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import SettingsLayout from '@/components/settings/SettingsLayout.vue';
import QuickReplyManager from '@/components/whatsapp/QuickReplyManager.vue';
import { useEscapeNavigation } from '@/composables/useEscapeNavigation';
import type { Paginated, WhatsAppMessageTemplate } from '@/types/whatsapp';

defineProps<{
    templates: Paginated<WhatsAppMessageTemplate>;
    filters: { search: string | null };
}>();

useEscapeNavigation('/app/settings');
</script>

<template>
    <Head title="Balasan cepat" />

    <SettingsLayout title="Balasan cepat">
        <QuickReplyManager :templates="templates" :filters="filters" />
    </SettingsLayout>
</template>
