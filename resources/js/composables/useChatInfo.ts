import { onBeforeUnmount, ref } from 'vue';
import { HttpError, http } from '@/lib/http';
import { info as chatInfoRoute } from '@/routes/app/whatsapp/chat';
import type { WhatsAppChatInfo } from '@/types/whatsapp';

const CACHE_TTL_MS = 30_000;

let cache: { key: string; at: number; data: WhatsAppChatInfo } | null = null;

export function useChatInfo() {
    const info = ref<WhatsAppChatInfo | null>(null);
    const loading = ref(false);
    const error = ref<string | null>(null);

    let requestId = 0;
    let activeAbort: AbortController | null = null;

    function reset(): void {
        requestId += 1;
        activeAbort?.abort();
        activeAbort = null;
        info.value = null;
        error.value = null;
        loading.value = false;
    }

    async function load(
        device: string,
        chatJid: string,
        force = false,
    ): Promise<void> {
        const currentRequest = ++requestId;
        activeAbort?.abort();
        activeAbort = null;

        const key = `${device}:${chatJid}`;

        if (
            !force &&
            cache?.key === key &&
            Date.now() - cache.at < CACHE_TTL_MS
        ) {
            info.value = cache.data;
            error.value = null;
            loading.value = false;

            return;
        }

        loading.value = true;
        error.value = null;
        activeAbort = new AbortController();

        try {
            const data = await http.get<WhatsAppChatInfo>(
                chatInfoRoute.url({ device, chat: chatJid }),
                { signal: activeAbort.signal },
            );

            cache = { key, at: Date.now(), data };

            if (currentRequest === requestId) {
                info.value = data;
            }
        } catch (exception) {
            if (currentRequest !== requestId) {
                return;
            }

            error.value =
                exception instanceof HttpError
                    ? exception.firstError()
                    : 'Gagal memuat info kontak.';
        } finally {
            if (currentRequest === requestId) {
                loading.value = false;
                activeAbort = null;
            }
        }
    }

    onBeforeUnmount(() => {
        requestId += 1;
        activeAbort?.abort();
        activeAbort = null;
    });

    return { info, loading, error, load, reset };
}
