<script setup lang="ts">
import { Check, MoreVertical, Pencil, Plus, Trash2, X } from '@lucide/vue';
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { http } from '@/lib/http';
import type { ContactStatusItem } from '@/types/contacts';

const props = withDefaults(
    defineProps<{
        open: boolean;
        labels: ContactStatusItem[];
        title?: string;
        description?: string;
        itemLabel?: string;
    }>(),
    {
        title: 'Status kontak',
        description: 'Kelola status untuk mengelompokkan kontak.',
        itemLabel: 'Status',
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'update:labels', value: ContactStatusItem[]): void;
}>();

const draftLabels = ref<ContactStatusItem[]>([]);
const creating = ref(false);
const draftName = ref('');
const draftColor = ref('#3b82f6');
const editingId = ref<number | null>(null);
const editName = ref('');
const editColor = ref('#3b82f6');
const busy = ref(false);

function resetForm(): void {
    creating.value = false;
    draftName.value = '';
    editingId.value = null;
    editName.value = '';
}

watch(
    () => props.open,
    (open) => {
        if (open) {
            draftLabels.value = props.labels.map((label) => ({ ...label }));
            resetForm();
        }
    },
);

function startCreate(): void {
    creating.value = true;
    editingId.value = null;
    draftName.value = '';
    draftColor.value = '#3b82f6';
}

async function create(): Promise<void> {
    const name = draftName.value.trim();

    if (name === '' || busy.value) {
        return;
    }

    busy.value = true;

    try {
        const payload = await http.post<{ status: ContactStatusItem }>('/app/contacts/statuses', {
            name,
            color: draftColor.value,
        });
        draftLabels.value.push(payload.status);
        emit('update:labels', [...draftLabels.value]);
        resetForm();
    } finally {
        busy.value = false;
    }
}

function startEdit(label: ContactStatusItem): void {
    editingId.value = label.id;
    editName.value = label.name;
    editColor.value = label.hex;
    creating.value = false;
}

async function saveEdit(): Promise<void> {
    if (editingId.value === null || busy.value) {
        return;
    }

    const name = editName.value.trim();

    if (name === '') {
        return;
    }

    busy.value = true;

    try {
        const payload = await http.patch<{ status: ContactStatusItem }>(`/app/contacts/statuses/${editingId.value}`, {
            name,
            color: editColor.value,
        });
        draftLabels.value = draftLabels.value.map((item) => (item.id === payload.status.id ? payload.status : item));
        emit('update:labels', [...draftLabels.value]);
        resetForm();
    } finally {
        busy.value = false;
    }
}

async function remove(label: ContactStatusItem): Promise<void> {
    if (busy.value) {
        return;
    }

    busy.value = true;

    try {
        await http.delete(`/app/contacts/statuses/${label.id}`);
        draftLabels.value = draftLabels.value.filter((item) => item.id !== label.id);
        emit('update:labels', [...draftLabels.value]);

        if (editingId.value === label.id) {
            resetForm();
        }
    } finally {
        busy.value = false;
    }
}

function close(): void {
    emit('update:open', false);
}
</script>

<template>
    <Dialog :open="props.open" @update:open="emit('update:open', $event)">
        <DialogContent :show-close-button="false" class="gap-0 overflow-hidden rounded-2xl p-0 sm:max-w-sm">
            <DialogHeader class="border-b px-5 py-4 pr-12">
                <DialogTitle>{{ props.title }}</DialogTitle>
                <DialogDescription>{{ props.description }}</DialogDescription>
            </DialogHeader>

            <div class="no-scrollbar max-h-80 overflow-y-auto py-1">
                <ul v-if="draftLabels.length">
                    <li v-for="label in draftLabels" :key="label.id" class="group px-3 py-2 transition-colors hover:bg-muted/60">
                        <div v-if="editingId === label.id" class="py-1">
                            <div class="flex items-center gap-2">
                                <input
                                    v-model="editColor"
                                    type="color"
                                    aria-label="Pilih warna status"
                                    class="size-4 shrink-0 cursor-pointer appearance-none rounded-full border border-black/10 bg-transparent p-0 [&::-moz-color-swatch]:rounded-full [&::-moz-color-swatch]:border-0 [&::-webkit-color-swatch]:rounded-full [&::-webkit-color-swatch]:border-0 [&::-webkit-color-swatch-wrapper]:p-0" />
                                <Input v-model="editName" class="h-7 flex-1 text-sm" maxlength="40" :disabled="busy" @keydown.enter.prevent="saveEdit" @keydown.esc.prevent="resetForm" />
                                <Button variant="ghost" size="icon-xs" type="button" :disabled="busy" aria-label="Simpan perubahan" @click="saveEdit">
                                    <Check />
                                </Button>
                                <Button variant="ghost" size="icon-xs" type="button" :disabled="busy" aria-label="Batalkan perubahan" @click="resetForm">
                                    <X />
                                </Button>
                            </div>
                        </div>

                        <div v-else class="flex items-center gap-2.5">
                            <span class="size-3 shrink-0 rounded-full" :style="{ backgroundColor: label.hex }" aria-hidden="true" />
                            <span class="min-w-0 flex-1 truncate text-sm">{{ label.name }}</span>

                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <Button
                                        variant="ghost"
                                        size="icon-xs"
                                        type="button"
                                        class="text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100 focus-visible:opacity-100 aria-expanded:opacity-100"
                                        :aria-label="`Aksi ${label.name}`">
                                        <MoreVertical />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" class="w-40 rounded-xl">
                                    <DropdownMenuItem class="gap-2" @select="startEdit(label)">
                                        <Pencil />
                                        <span>Ubah</span>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem variant="destructive" class="gap-2" @select="remove(label)">
                                        <Trash2 />
                                        <span>Hapus</span>
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>
                    </li>
                </ul>

                <div v-if="creating" class="flex items-center gap-2.5 px-3 py-2">
                    <input
                        v-model="draftColor"
                        type="color"
                        aria-label="Pilih warna status"
                        class="size-4 shrink-0 cursor-pointer appearance-none rounded-full border border-black/10 bg-transparent p-0 [&::-moz-color-swatch]:rounded-full [&::-moz-color-swatch]:border-0 [&::-webkit-color-swatch]:rounded-full [&::-webkit-color-swatch]:border-0 [&::-webkit-color-swatch-wrapper]:p-0" />
                    <Input v-model="draftName" class="h-7 flex-1 text-sm" :placeholder="`${props.itemLabel} baru`" maxlength="40" autofocus :disabled="busy" @keydown.enter.prevent="create" />
                    <Button variant="ghost" size="icon-xs" type="button" :disabled="busy || draftName.trim() === ''" :aria-label="`Tambah ${props.itemLabel.toLowerCase()}`" @click="create">
                        <Check />
                    </Button>
                    <Button variant="ghost" size="icon-xs" type="button" :disabled="busy" :aria-label="`Batalkan ${props.itemLabel.toLowerCase()} baru`" @click="resetForm">
                        <X />
                    </Button>
                </div>

                <button
                    v-else
                    type="button"
                    class="flex w-full items-center gap-1.5 px-3 py-2.5 text-left text-xs font-semibold tracking-wide text-primary uppercase hover:bg-muted/60"
                    @click="startCreate">
                    <Plus class="size-3.5" />
                    {{ props.itemLabel }} baru
                </button>
            </div>

            <DialogFooter class="border-t px-5 py-3">
                <Button type="button" @click="close">Selesai</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
