<script setup lang="ts">
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { PhDotsThreeVertical, PhPencilSimple, PhPlus, PhTrash } from '@phosphor-icons/vue';
import AppShell from '@/components/AppShell.vue';
import DataTable from '@/components/DataTable.vue';
import { AlertDialog, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useTemplateActions, type TemplatePayload } from '@/composables/useTemplateActions';
import { templates as templatesRoute } from '@/routes/app';
import type { DataTableColumn } from '@/types/datatable';
import type { Paginated, WhatsAppMessageTemplate } from '@/types/whatsapp';

const props = defineProps<{
    templates: Paginated<WhatsAppMessageTemplate>;
    filters: { search: string | null };
}>();

const columns: DataTableColumn[] = [
    { key: 'name', label: 'Nama', class: 'font-medium' },
    { key: 'shortcut', label: 'Shortcut' },
    { key: 'body', label: 'Isi pesan', class: 'hidden max-w-md md:table-cell' },
    { key: 'is_active', label: 'Status', class: 'w-32' },
];

const dialogOpen = ref(false);
const editing = ref<WhatsAppMessageTemplate | null>(null);
const pendingDelete = ref<WhatsAppMessageTemplate | null>(null);
const selectedIds = ref<number[]>([]);
const bulkDeleteOpen = ref(false);
const form = ref<TemplatePayload>({
    name: '',
    shortcut: '',
    body: '',
    is_active: true,
});
const togglingId = ref<number | null>(null);
const namaPlaceholder = '{{nama}}';
const tanggalPlaceholder = '{{tanggal}}';

const { processing, error, fieldErrors, create, save, remove, removeMany } = useTemplateActions(reloadTemplates);

function reloadTemplates(): void {
    router.reload({ only: ['templates'] });
}

function visit(params: Record<string, string | number | undefined>): void {
    router.get(
        templatesRoute.url(),
        {
            search: props.filters.search ?? undefined,
            per_page: props.templates.per_page !== 10 ? props.templates.per_page : undefined,
            ...params,
        },
        { only: ['templates', 'filters'], preserveState: true, preserveScroll: true, replace: true },
    );
}

function onSearch(value: string): void {
    visit({ search: value === '' ? undefined : value });
}

function onPage(page: number): void {
    visit({ page });
}

function onPerPage(perPage: number): void {
    visit({ per_page: perPage });
}

function onSelectionChange(keys: string[]): void {
    selectedIds.value = keys.map(Number);
}

function openCreate(): void {
    editing.value = null;
    form.value = { name: '', shortcut: '', body: '', is_active: true };
    dialogOpen.value = true;
}

function openEdit(template: WhatsAppMessageTemplate): void {
    editing.value = template;
    form.value = {
        name: template.name,
        shortcut: template.shortcut,
        body: template.body,
        is_active: template.is_active,
    };
    dialogOpen.value = true;
}

function closeDialog(open: boolean): void {
    dialogOpen.value = open;
}

async function submit(): Promise<void> {
    const payload: TemplatePayload = {
        name: form.value.name.trim(),
        shortcut: form.value.shortcut.trim(),
        body: form.value.body.trim(),
        is_active: form.value.is_active ?? true,
    };

    const result = editing.value === null ? await create(payload) : await save(editing.value, payload);

    if (result !== null) {
        dialogOpen.value = false;
    }
}

async function toggleActive(template: WhatsAppMessageTemplate): Promise<void> {
    if (togglingId.value !== null) {
        return;
    }

    togglingId.value = template.id;

    try {
        await save(template, {
            name: template.name,
            shortcut: template.shortcut,
            body: template.body,
            is_active: !template.is_active,
        });
    } finally {
        togglingId.value = null;
    }
}

async function confirmDelete(): Promise<void> {
    const template = pendingDelete.value;

    if (template === null) {
        return;
    }

    if (await remove(template)) {
        pendingDelete.value = null;
    }
}

async function confirmBulkDelete(): Promise<void> {
    if (selectedIds.value.length === 0) {
        return;
    }

    const deleted = await removeMany(selectedIds.value);

    if (deleted) {
        selectedIds.value = [];
        bulkDeleteOpen.value = false;
    }
}
</script>

<template>
    <Head title="Template Pesan" />

    <AppShell title="Template Pesan">
        <template #actions>
            <Button size="sm" type="button" class="gap-1" @click="openCreate">
                <PhPlus :size="14" weight="bold" />
                Tambah template
            </Button>
        </template>

        <div class="mx-auto w-full py-4">
            <DataTable
                :rows="templates.data"
                :columns="columns"
                row-key="id"
                :pagination="templates"
                :search="filters.search"
                search-placeholder="Cari nama atau shortcut"
                :empty-title="filters.search ? 'Template tidak ditemukan' : 'Belum ada template'"
                :empty-description="filters.search ? 'Coba kata kunci lain untuk mencari template.' : 'Tambahkan template baru.'"
                selectable
                draggable
                @search="onSearch"
                @page="onPage"
                @per-page="onPerPage"
                @selection-change="onSelectionChange">
                <template #toolbar>
                    <Button v-if="selectedIds.length > 0" variant="destructive" size="sm" type="button" class="gap-1" @click="bulkDeleteOpen = true">
                        <PhTrash weight="duotone" />
                        Hapus {{ selectedIds.length }} terpilih
                    </Button>
                </template>

                <template #cell-shortcut="{ row }">
                    <Badge variant="secondary" class="font-mono">/{{ row.shortcut }}</Badge>
                </template>

                <template #cell-body="{ row }">
                    <p class="line-clamp-2 whitespace-pre-line text-muted-foreground">{{ row.body }}</p>
                </template>

                <template #cell-is_active="{ row }">
                    <div class="flex items-center gap-2">
                        <Switch
                            :model-value="row.is_active"
                            :disabled="togglingId === row.id"
                            :aria-label="row.is_active ? 'Nonaktifkan template' : 'Aktifkan template'"
                            @update:model-value="toggleActive(row)" />
                        <span class="text-xs text-muted-foreground">{{ row.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                </template>

                <template #actions="{ row }">
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button variant="ghost" size="icon-sm" type="button" aria-label="Aksi template">
                                <PhDotsThreeVertical weight="duotone" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-40">
                            <DropdownMenuItem @select="openEdit(row)">
                                <PhPencilSimple weight="duotone" />
                                Edit
                            </DropdownMenuItem>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem variant="destructive" @select="pendingDelete = row">
                                <PhTrash weight="duotone" />
                                Hapus
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </template>
            </DataTable>
        </div>

        <Dialog :open="dialogOpen" @update:open="closeDialog">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>{{ editing === null ? 'Template baru' : 'Edit template' }}</DialogTitle>
                    <DialogDescription>{{ editing === null ? 'Buat template yang bisa dipanggil lewat shortcut di chat.' : 'Perbarui isi template yang sudah ada.' }}</DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submit">
                    <FieldGroup class="gap-3">
                        <Field>
                            <FieldLabel for="template-name">Nama</FieldLabel>
                            <Input id="template-name" v-model="form.name" maxlength="60" :aria-invalid="!!fieldErrors.name" placeholder="Salam pembuka" />
                            <FieldError :errors="fieldErrors.name" />
                        </Field>

                        <Field>
                            <FieldLabel for="template-shortcut">Shortcut</FieldLabel>
                            <Input id="template-shortcut" v-model="form.shortcut" maxlength="30" :aria-invalid="!!fieldErrors.shortcut" placeholder="salam" class="font-mono" />
                            <FieldDescription>Huruf kecil, angka, tanda hubung, atau garis bawah. Tanpa spasi.</FieldDescription>
                            <FieldError :errors="fieldErrors.shortcut" />
                        </Field>

                        <Field>
                            <FieldLabel for="template-body">Isi pesan</FieldLabel>
                            <Textarea id="template-body" v-model="form.body" rows="5" :aria-invalid="!!fieldErrors.body" placeholder="Halo {{nama}}, apa kabar?" />
                            <FieldDescription
                                >Gunakan <span class="font-mono">{{ namaPlaceholder }}</span> untuk nama chat dan <span class="font-mono">{{ tanggalPlaceholder }}</span> untuk tanggal hari
                                ini.</FieldDescription
                            >
                            <FieldError :errors="fieldErrors.body" />
                        </Field>
                    </FieldGroup>

                    <p v-if="error" class="text-sm text-destructive">{{ error }}</p>

                    <DialogFooter>
                        <Button variant="outline" type="button" :disabled="processing" @click="dialogOpen = false">Batal</Button>
                        <Button type="submit" :disabled="processing">{{ editing === null ? 'Simpan' : 'Perbarui' }}</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <AlertDialog :open="pendingDelete !== null" @update:open="(open) => !open && (pendingDelete = null)">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Hapus template?</AlertDialogTitle>
                    <AlertDialogDescription>
                        Template <span class="font-medium text-foreground">{{ pendingDelete?.name }}</span> tidak akan muncul lagi di daftar shortcut chat.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <p v-if="error" class="text-sm text-destructive">{{ error }}</p>
                <AlertDialogFooter>
                    <AlertDialogCancel :disabled="processing">Batal</AlertDialogCancel>
                    <Button variant="destructive" type="button" :disabled="processing" @click="confirmDelete">Hapus</Button>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>

        <AlertDialog :open="bulkDeleteOpen" @update:open="(open) => !open && (bulkDeleteOpen = false)">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Hapus {{ selectedIds.length }} template?</AlertDialogTitle>
                    <AlertDialogDescription>Template yang dipilih tidak akan muncul lagi di daftar shortcut chat.</AlertDialogDescription>
                </AlertDialogHeader>
                <p v-if="error" class="text-sm text-destructive">{{ error }}</p>
                <AlertDialogFooter>
                    <AlertDialogCancel :disabled="processing">Batal</AlertDialogCancel>
                    <Button variant="destructive" type="button" :disabled="processing" @click="confirmBulkDelete">Hapus</Button>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </AppShell>
</template>
