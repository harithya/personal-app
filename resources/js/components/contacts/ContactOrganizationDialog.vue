<script setup lang="ts">
import { Check, MoreVertical, Pencil, Plus, Trash2, X } from '@lucide/vue';
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { http } from '@/lib/http';
import type { ContactOrganizationItem } from '@/types/contacts';

const props = defineProps<{
    open: boolean;
    organizations: ContactOrganizationItem[];
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'update:organizations', value: ContactOrganizationItem[]): void;
}>();

const draftOrganizations = ref<ContactOrganizationItem[]>([]);
const creating = ref(false);
const draftName = ref('');
const editingId = ref<number | null>(null);
const editName = ref('');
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
            draftOrganizations.value = props.organizations.map((org) => ({ ...org }));
            resetForm();
        }
    },
);

function startCreate(): void {
    creating.value = true;
    editingId.value = null;
    draftName.value = '';
}

async function create(): Promise<void> {
    const name = draftName.value.trim();

    if (name === '' || busy.value) {
        return;
    }

    busy.value = true;

    try {
        const payload = await http.post<{ organization: ContactOrganizationItem }>('/app/contacts/organizations', { name });
        draftOrganizations.value.push(payload.organization);
        emit('update:organizations', [...draftOrganizations.value]);
        resetForm();
    } finally {
        busy.value = false;
    }
}

function startEdit(org: ContactOrganizationItem): void {
    editingId.value = org.id;
    editName.value = org.name;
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
        const payload = await http.patch<{ organization: ContactOrganizationItem }>(`/app/contacts/organizations/${editingId.value}`, { name });
        draftOrganizations.value = draftOrganizations.value.map((item) => (item.id === payload.organization.id ? payload.organization : item));
        emit('update:organizations', [...draftOrganizations.value]);
        resetForm();
    } finally {
        busy.value = false;
    }
}

async function remove(org: ContactOrganizationItem): Promise<void> {
    if (busy.value) {
        return;
    }

    busy.value = true;

    try {
        await http.delete(`/app/contacts/organizations/${org.id}`);
        draftOrganizations.value = draftOrganizations.value.filter((item) => item.id !== org.id);
        emit('update:organizations', [...draftOrganizations.value]);

        if (editingId.value === org.id) {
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
                <DialogTitle>Organisasi kontak</DialogTitle>
                <DialogDescription>Kelola daftar organisasi untuk mengelompokkan kontak.</DialogDescription>
            </DialogHeader>

            <div class="no-scrollbar max-h-80 overflow-y-auto py-1">
                <ul v-if="draftOrganizations.length">
                    <li v-for="org in draftOrganizations" :key="org.id" class="group px-3 py-2 transition-colors hover:bg-muted/60">
                        <div v-if="editingId === org.id" class="py-1">
                            <div class="flex items-center gap-2">
                                <Input v-model="editName" class="h-7 flex-1 text-sm" maxlength="80" :disabled="busy" @keydown.enter.prevent="saveEdit" @keydown.esc.prevent="resetForm" />
                                <Button variant="ghost" size="icon-xs" type="button" :disabled="busy" aria-label="Simpan perubahan" @click="saveEdit">
                                    <Check />
                                </Button>
                                <Button variant="ghost" size="icon-xs" type="button" :disabled="busy" aria-label="Batalkan perubahan" @click="resetForm">
                                    <X />
                                </Button>
                            </div>
                        </div>

                        <div v-else class="flex items-center gap-2.5">
                            <span class="min-w-0 flex-1 truncate text-sm">{{ org.name }}</span>

                            <DropdownMenu>
                                <DropdownMenuTrigger as-child>
                                    <Button
                                        variant="ghost"
                                        size="icon-xs"
                                        type="button"
                                        class="text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100 focus-visible:opacity-100 aria-expanded:opacity-100"
                                        :aria-label="`Aksi ${org.name}`">
                                        <MoreVertical />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end" class="w-40 rounded-xl">
                                    <DropdownMenuItem class="gap-2" @select="startEdit(org)">
                                        <Pencil />
                                        <span>Ubah</span>
                                    </DropdownMenuItem>
                                    <DropdownMenuItem variant="destructive" class="gap-2" @select="remove(org)">
                                        <Trash2 />
                                        <span>Hapus</span>
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>
                    </li>
                </ul>

                <div v-if="creating" class="flex items-center gap-2.5 px-3 py-2">
                    <Input v-model="draftName" class="h-7 flex-1 text-sm" placeholder="Organisasi baru" maxlength="80" autofocus :disabled="busy" @keydown.enter.prevent="create" />
                    <Button variant="ghost" size="icon-xs" type="button" :disabled="busy || draftName.trim() === ''" aria-label="Tambah organisasi" @click="create">
                        <Check />
                    </Button>
                    <Button variant="ghost" size="icon-xs" type="button" :disabled="busy" aria-label="Batalkan organisasi baru" @click="resetForm">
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
