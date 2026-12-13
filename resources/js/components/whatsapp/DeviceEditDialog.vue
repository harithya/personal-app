<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import ImagePicker from '@/components/ImagePicker.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useWhatsAppFormat } from '@/composables/useWhatsAppFormat';
import { HttpError, http } from '@/lib/http';
import { update } from '@/routes/app/whatsapp/devices';
import type { WhatsAppDevice, WhatsAppDevicePayload } from '@/types/whatsapp';

const props = withDefaults(
    defineProps<{
        open?: boolean;
        device?: WhatsAppDevice | null;
    }>(),
    {
        open: false,
        device: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    saved: [device: WhatsAppDevice];
}>();

const formatter = useWhatsAppFormat();

const isOpen = computed({
    get: () => props.open,
    set: (value: boolean) => emit('update:open', value),
});

const name = ref('');
const avatarUrl = ref<string | null>(null);
const error = ref<string | null>(null);
const saving = ref(false);

const initials = computed(() => formatter.initials(name.value || props.device?.name || ''));

watch(
    () => props.open,
    (open) => {
        if (open) {
            name.value = props.device?.name ?? '';
            avatarUrl.value = props.device?.avatar_url ?? null;
            error.value = null;
            saving.value = false;
        }
    },
);

function close(): void {
    isOpen.value = false;
}

async function save(): Promise<void> {
    const device = props.device;

    if (device === null || saving.value) {
        return;
    }

    saving.value = true;
    error.value = null;

    try {
        const payload = await http.patch<WhatsAppDevicePayload>(update(device.gowa_device_id).url, {
            name: name.value.trim(),
            avatar_url: avatarUrl.value,
        });

        emit('saved', payload.device);
        close();
    } catch (exception) {
        error.value = exception instanceof HttpError ? exception.firstError('name') : 'Terjadi kesalahan. Coba lagi.';
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <Dialog :open="isOpen" @update:open="isOpen = $event">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Edit perangkat</DialogTitle>
                <DialogDescription>Ubah label perangkat supaya mudah dibedakan.</DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="save">
                <ImagePicker v-model="avatarUrl" :aspect-ratio="1" folder="whatsapp-devices" :fallback-text="initials" :disabled="saving" />

                <div class="grid gap-1.5">
                    <Label for="device-name">Label perangkat</Label>
                    <Input id="device-name" v-model="name" maxlength="50" autocomplete="off" placeholder="Contoh: Pribadi" />
                    <p v-if="error" class="text-xs text-destructive">{{ error }}</p>
                </div>

                <DialogFooter>
                    <Button type="button" variant="outline" @click="close">Batal</Button>
                    <Button type="submit" :disabled="saving || name.trim() === ''">Simpan</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
