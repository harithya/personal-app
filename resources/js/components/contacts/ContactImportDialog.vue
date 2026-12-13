<script setup lang="ts">
import { Download, FileSpreadsheet, Upload } from '@lucide/vue';
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { HttpError, http } from '@/lib/http';
import type { ContactOrganizationItem, ContactStatusItem, WhatsAppContact } from '@/types/contacts';

type SkippedRow = {
    row: number;
    label: string;
    reason: string;
};

type ImportResponse = {
    imported: number;
    updated: number;
    skipped: number;
    skipped_rows: SkippedRow[];
    contacts: WhatsAppContact[];
    statuses: ContactStatusItem[];
    organizations: ContactOrganizationItem[];
};

const props = defineProps<{
    open: boolean;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'imported', payload: ImportResponse): void;
}>();

const fileInput = ref<HTMLInputElement | null>(null);
const selectedFile = ref<File | null>(null);
const uploading = ref(false);
const error = ref<string | null>(null);

watch(
    () => props.open,
    (open) => {
        if (open) {
            selectedFile.value = null;
            error.value = null;
            uploading.value = false;
        }
    },
);

function pickFile(): void {
    fileInput.value?.click();
}

function onFileChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;
    target.value = '';

    if (file === null) {
        return;
    }

    selectedFile.value = file;
    error.value = null;
}

async function submit(): Promise<void> {
    if (selectedFile.value === null || uploading.value) {
        return;
    }

    uploading.value = true;
    error.value = null;

    const formData = new FormData();
    formData.append('file', selectedFile.value);

    try {
        const payload = await http.post<ImportResponse>('/app/contacts/import', formData);
        emit('imported', payload);
        emit('update:open', false);
    } catch (exception) {
        error.value = exception instanceof HttpError ? exception.firstError('file') || exception.message : 'Gagal mengimpor file.';
    } finally {
        uploading.value = false;
    }
}
</script>

<template>
    <Dialog :open="props.open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Import kontak</DialogTitle>
                <DialogDescription>Unggah file Excel (.xlsx, .xls) atau CSV sesuai template.</DialogDescription>
            </DialogHeader>

            <div class="space-y-4">
                <div class="flex items-center justify-between gap-3 rounded-xl border px-3.5 py-3">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <FileSpreadsheet class="size-5 shrink-0 text-primary" />
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium">Template import kontak</p>
                            <p class="truncate text-xs text-muted-foreground">Format .xlsx dengan contoh kolom</p>
                        </div>
                    </div>
                    <Button variant="outline" size="sm" as-child class="shrink-0 gap-1.5">
                        <a href="/app/contacts/import/template" download="template-import-kontak.xlsx">
                            <Download class="size-3.5" />
                            Unduh
                        </a>
                    </Button>
                </div>

                <button
                    type="button"
                    class="flex w-full cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border border-dashed px-4 py-6 text-center transition-colors hover:bg-muted/40"
                    :disabled="uploading"
                    @click="pickFile">
                    <Upload class="size-6 text-muted-foreground" />
                    <div v-if="selectedFile" class="space-y-0.5">
                        <p class="text-sm font-medium">{{ selectedFile.name }}</p>
                        <p class="text-xs text-muted-foreground">Klik untuk mengganti file</p>
                    </div>
                    <div v-else class="space-y-0.5">
                        <p class="text-sm font-medium">Pilih file Excel atau CSV</p>
                        <p class="text-xs text-muted-foreground">Maksimal 5 MB (.xlsx, .xls, .csv)</p>
                    </div>
                </button>

                <input ref="fileInput" type="file" accept=".xlsx,.xls,.csv" class="hidden" @change="onFileChange" />

                <p v-if="error" class="text-xs text-destructive">{{ error }}</p>
            </div>

            <DialogFooter>
                <Button variant="outline" type="button" :disabled="uploading" @click="emit('update:open', false)">Batal</Button>
                <Button type="button" :disabled="uploading || selectedFile === null" @click="submit">
                    {{ uploading ? 'Mengimpor…' : 'Import' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
