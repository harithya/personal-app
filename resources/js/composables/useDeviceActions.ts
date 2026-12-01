import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { HttpError, http } from '@/lib/http';
import { destroy, logout } from '@/routes/app/whatsapp/devices';
import type { WhatsAppDevice } from '@/types/whatsapp';

function message(exception: unknown): string {
    return exception instanceof HttpError
        ? exception.firstError()
        : 'Terjadi kesalahan. Coba lagi.';
}

export function useDeviceActions(onChanged: () => void) {
    const processingId = ref<string | null>(null);
    const error = ref<string | null>(null);

    async function disconnect(device: WhatsAppDevice): Promise<void> {
        processingId.value = device.gowa_device_id;
        error.value = null;

        try {
            await http.post(logout(device.gowa_device_id).url);
            onChanged();
        } catch (exception) {
            error.value = message(exception);
        } finally {
            processingId.value = null;
        }
    }

    async function remove(device: WhatsAppDevice): Promise<boolean> {
        processingId.value = device.gowa_device_id;
        error.value = null;

        try {
            await http.delete(destroy(device.gowa_device_id).url);
            onChanged();

            return true;
        } catch (exception) {
            error.value = message(exception);

            return false;
        } finally {
            processingId.value = null;
        }
    }

    return { processingId, error, disconnect, remove };
}

export function reloadDevices(): void {
    router.reload({ only: ['devices', 'sidebarDevices'] });
}
