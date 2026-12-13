<script setup lang="ts">
import { Check, MoreVertical, Pencil, Plus, Trash2, X } from '@lucide/vue';
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';

const props = defineProps<{
    open: boolean;
    organizations: string[];
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'update:organizations', value: string[]): void;
}>();

const draftOrganizations = ref<string[]>([]);
const creating = ref(false);
const draftName = ref('');
const editingIndex = ref<number | null>(null);
const editName = ref('');

function resetForm(): void {
    creating.value = false;
    draftName.value = '';
    editingIndex.value = null;
    editName.value = '';
}

watch(
    () => props.open,
    (open) => {
        if (open) {
            draftOrganizations.value = [...props.organizations];
            resetForm();
        }
    },
);

function startCreate(): void {
    creating.value = true;
    editingIndex.value = null;
    draftName.value = '';
}

function create(): void {
    const name = draftName.value.trim();

    if (name === '' || draftOrganizations.value.includes(name)) {
        return;
    }

    draftOrganizations.value.push(name);
    resetForm();
}

function startEdit(index: number): void {
    editingIndex.value = index;
    editName.value = draftOrganizations.value[index] ?? '';
    creating.value = false;
}

function saveEdit(): void {
    if (editingIndex.value === null) {
        return;
    }

    const name = editName.value.trim();

    if (name === '') {
        return;
    }

    const duplicateIndex = draftOrganizations.value.findIndex((item, idx) => item === name && idx !== editingIndex.value);

    if (duplicateIndex !== -1) {
        return;
    }

    draftOrganizations.value[editingIndex.value] = name;
    resetForm();
}

function remove(index: number): void {
    draftOrganizations.value.splice(index, 1);

    if (editingIndex.value === index) {
        resetForm();
    }
}

function close(): void {
    emit('update:organizations', [...draftOrganizations.value]);
    emit('update:open', false);
}
</script>

<template>
    <Dialog :open="props.open" @update:open="emit('update:open', $event)">
        <DialogContent :show-close-button="false" class="gap-0 overflow-hidden rounded-2xl p-0 sm:max-w-sm">
            <DialogHeader class="border-b px-5 py-4 pr-12">
                <DialogTitle>Organisasi kontak</DialogTitle>
                <DialogDescription>Kelola daftar organisasi untuk mengelompokkan kontak.</DialogDescription>
            </DialogHeader>

            <div class="no-scrollbar max-h-80 overflow-y-auto py-1">
                <ul v-if="draftOrganizations.length">
                    <li v-for="(org, index) in draftOrganizations" :key="`${org}-${index}`" class="group px-3 py-2 transition-colors hover:bg-muted/60">
                        <div v-if="editingIndex === index" class="py-1">
                            <div class="flex items-center gap-2">
                                <Input v-model="editName" class="h-7 flex-1 text-sm" maxlength="80" @keydown.enter.prevent="saveEdit" @keydown.esc.prevent="resetForm" />
                                <Button variant="ghost" size="icon-xs" type="button" aria-label="Simpan perubahan" @click="saveEdit">
                                    <Check />
                                </Button>
                                <Button variant="ghost" size="icon-xs" type="button" aria-label="Batalkan perubahan" @click="resetForm">
                                    <X />
                                </Button>
                            </div>
                        </div>

                        <div v-else class="flex items-center gap-2.5">
                            <span class="min-w-0 flex-1 truncate text-sm">{{ org }}</span>

                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <Button
                                        variant="ghost"
                                        size="icon-xs"
                                        type="button"
                                        class="text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100 focus-visible:opacity-100 aria-expanded:opacity-100"
                                        :aria-label="`Aksi ${org}`">
                                        <MoreVertical />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" class="w-40 rounded-xl">
                                    <DropdownMenuItem class="gap-2" @select="startEdit(index)">
                                        <Pencil />
                                        <span>Ubah</span>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem variant="destructive" class="gap-2" @select="remove(index)">
                                        <Trash2 />
                                        <span>Hapus</span>
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>
                    </li>
                </ul>

                <p v-else-if="!creating" class="px-3 py-6 text-center text-xs text-muted-foreground">Belum ada organisasi.</p>

                <div v-if="creating" class="flex items-center gap-2.5 px-3 py-2">
                    <Input v-model="draftName" class="h-7 flex-1 text-sm" placeholder="Organisasi baru" maxlength="80" autofocus @keydown.enter.prevent="create" />
                    <Button variant="ghost" size="icon-xs" type="button" :disabled="draftName.trim() === ''" aria-label="Tambah organisasi" @click="create">
                        <Check />
                    </Button>
                    <Button variant="ghost" size="icon-xs" type="button" aria-label="Batalkan organisasi baru" @click="resetForm">
                        <X />
                    </Button>
                </div>

                <button
                    v-else
                    type="button"
                    class="flex w-full items-center gap-1.5 px-3 py-2.5 text-left text-xs font-semibold tracking-wide text-primary uppercase hover:bg-muted/60"
                    @click="startCreate">
                    <Plus class="size-3.5" />
                    Organisasi baru
                </button>
            </div>

            <DialogFooter class="border-t px-5 py-3">
                <Button type="button" @click="close">Selesai</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
