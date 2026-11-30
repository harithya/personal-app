import { ref } from 'vue';
import { HttpError, http } from '@/lib/http';
import { bulkDestroy, destroy, store, update } from '@/routes/app/templates';
import type { WhatsAppMessageTemplate } from '@/types/whatsapp';

export type TemplatePayload = {
    name: string;
    shortcut: string;
    body: string;
    is_active?: boolean;
};

function message(exception: unknown): string {
    return exception instanceof HttpError
        ? exception.firstError()
        : 'Terjadi kesalahan. Coba lagi.';
}

export function useTemplateActions(onChanged: () => void) {
    const processing = ref(false);
    const error = ref<string | null>(null);
    const fieldErrors = ref<Record<string, string[]>>({});

    function fail(exception: unknown): void {
        error.value = message(exception);
        fieldErrors.value =
            exception instanceof HttpError ? exception.errors : {};
    }

    async function create(
        payload: TemplatePayload,
    ): Promise<WhatsAppMessageTemplate | null> {
        processing.value = true;
        error.value = null;
        fieldErrors.value = {};

        try {
            const response = await http.post<{ data: WhatsAppMessageTemplate }>(
                store.url(),
                payload,
            );
            onChanged();

            return response.data;
        } catch (exception) {
            fail(exception);

            return null;
        } finally {
            processing.value = false;
        }
    }

    async function save(
        template: WhatsAppMessageTemplate,
        payload: TemplatePayload,
    ): Promise<WhatsAppMessageTemplate | null> {
        processing.value = true;
        error.value = null;
        fieldErrors.value = {};

        try {
            const response = await http.patch<{
                data: WhatsAppMessageTemplate;
            }>(update.url({ template: template.id }), payload);
            onChanged();

            return response.data;
        } catch (exception) {
            fail(exception);

            return null;
        } finally {
            processing.value = false;
        }
    }

    async function remove(template: WhatsAppMessageTemplate): Promise<boolean> {
        processing.value = true;
        error.value = null;
        fieldErrors.value = {};

        try {
            await http.delete(destroy.url({ template: template.id }));
            onChanged();

            return true;
        } catch (exception) {
            fail(exception);

            return false;
        } finally {
            processing.value = false;
        }
    }

    async function removeMany(ids: number[]): Promise<boolean> {
        processing.value = true;
        error.value = null;
        fieldErrors.value = {};

        try {
            await http.delete(bulkDestroy.url(), { ids });
            onChanged();

            return true;
        } catch (exception) {
            fail(exception);

            return false;
        } finally {
            processing.value = false;
        }
    }

    return {
        processing,
        error,
        fieldErrors,
        create,
        save,
        remove,
        removeMany,
    };
}
