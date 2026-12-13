import { ref } from 'vue';
import { HttpError, http } from '@/lib/http';
import { store } from '@/routes/app/whatsapp/messages';
import type { WhatsAppMessage } from '@/types/whatsapp';

export type PendingMessage = {
    tempId: number;
    deviceId: string;
    chatJid: string;
    body: string | null;
    type: string;
    filename: string | null;
    size: number | null;
    previewUrl?: string;
    status: 'pending' | 'failed';
    sent_at: string;
    reply_to_body?: string | null;
    reply_sender_name?: string | null;
};

export type ReplyTarget = {
    id: string;
    body: string | null;
    sender: string | null;
};

type SendResponse = {
    message: WhatsAppMessage;
};

type ChatMessageOptions = {
    onSent?: (
        message: WhatsAppMessage,
        context: { deviceId: string; chatJid: string },
    ) => void;
    onChanged?: () => Promise<void> | void;
};

export function useChatMessages(options: ChatMessageOptions = {}) {
    const pending = ref<PendingMessage[]>([]);
    const error = ref<string | null>(null);

    let nextTempId = -1;

    function removePending(message: PendingMessage): void {
        if (message.previewUrl) {
            URL.revokeObjectURL(message.previewUrl);
        }

        const index = pending.value.findIndex(
            (item) => item.tempId === message.tempId,
        );

        if (index !== -1) {
            pending.value.splice(index, 1);
        }
    }

    async function send(
        deviceId: string,
        chatJid: string,
        body: string,
        file?: File,
        replyTo?: ReplyTarget | null,
        mentions?: string[],
    ): Promise<boolean> {
        const trimmed = body.trim();

        if (trimmed === '' && file === undefined) {
            return false;
        }

        const type =
            file === undefined
                ? 'text'
                : file.type.startsWith('image/')
                  ? 'image'
                  : 'document';

        const message: PendingMessage = {
            tempId: nextTempId,
            deviceId,
            chatJid,
            body: trimmed !== '' ? trimmed : null,
            type,
            filename: file?.name ?? null,
            size: file?.size ?? null,
            previewUrl:
                file !== undefined && type === 'image'
                    ? URL.createObjectURL(file)
                    : undefined,
            status: 'pending',
            sent_at: new Date().toISOString(),
            reply_to_body: replyTo?.body ?? null,
            reply_sender_name: replyTo?.sender ?? null,
        };

        nextTempId -= 1;
        pending.value.push(message);
        error.value = null;

        const url = store({ device: deviceId, chat: chatJid }).url;

        try {
            const response =
                file === undefined
                    ? await http.post<SendResponse>(url, {
                          body: trimmed,
                          ...(replyTo !== undefined && replyTo !== null
                              ? { reply_to_message_id: replyTo.id }
                              : {}),
                          ...(mentions !== undefined && mentions.length > 0
                              ? { mentions }
                              : {}),
                      })
                    : await http.post<SendResponse>(
                          url,
                          buildForm(file, trimmed, replyTo?.id),
                      );

            if (response.message) {
                options.onSent?.(response.message, { deviceId, chatJid });
            }

            removePending(message);
            void options.onChanged?.();

            return true;
        } catch (exception) {
            const item = pending.value.find(
                (entry) => entry.tempId === message.tempId,
            );

            if (item) {
                item.status = 'failed';
            }

            error.value =
                exception instanceof HttpError
                    ? exception.firstError(
                          file === undefined ? undefined : 'file',
                      )
                    : 'Gagal mengirim pesan.';

            setTimeout(() => removePending(message), 5000);

            return false;
        }
    }

    return { pending, error, send };
}

function buildForm(file: File, caption: string, replyToId?: string): FormData {
    const form = new FormData();
    form.append('file', file);

    if (caption !== '') {
        form.append('body', caption);
    }

    if (replyToId !== undefined) {
        form.append('reply_to_message_id', replyToId);
    }

    return form;
}
