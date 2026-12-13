<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Check, ListFilter, RotateCcw, Settings2 } from '@lucide/vue';
import { PhCheckSquare, PhMagnifyingGlass, PhPencilSimple, PhPlus, PhTrash, PhUsersThree } from '@phosphor-icons/vue';
import AppShell from '@/components/AppShell.vue';
import ContactDetail from '@/components/contacts/ContactDetail.vue';
import ContactEditDialog from '@/components/contacts/ContactEditDialog.vue';
import ContactImportDialog from '@/components/contacts/ContactImportDialog.vue';
import ContactLabelDialog from '@/components/contacts/ContactLabelDialog.vue';
import ContactOrganizationDialog from '@/components/contacts/ContactOrganizationDialog.vue';
import ContactListItem from '@/components/contacts/ContactListItem.vue';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { ContextMenu, ContextMenuContent, ContextMenuItem, ContextMenuSeparator, ContextMenuTrigger } from '@/components/ui/context-menu';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { useWhatsAppFormat } from '@/composables/useWhatsAppFormat';
import { http } from '@/lib/http';
import { cn } from 'cn';
import type { ContactOrganizationItem, ContactStatusItem, WhatsAppContact } from '@/types/contacts';

const props = defineProps<{
    contacts: WhatsAppContact[];
    statuses: ContactStatusItem[];
    organizations: ContactOrganizationItem[];
}>();

const format = useWhatsAppFormat();

const contacts = ref<WhatsAppContact[]>([...props.contacts]);
const statuses = ref<ContactStatusItem[]>([...props.statuses]);
const organizations = ref<ContactOrganizationItem[]>([...props.organizations]);
const search = ref('');
const activeStatusId = ref<number | 'all'>('all');
const activeOrganizationId = ref<number | null>(null);
const labelDialogOpen = ref(false);
const organizationDialogOpen = ref(false);
const importDialogOpen = ref(false);
const importResultOpen = ref(false);
const importSummary = ref<{ imported: number; updated: number; skipped: number; skipped_rows: { row: number; label: string; reason: string }[] } | null>(null);
const selectedId = ref<number | null>(null);
const selectMode = ref(false);
const selectedIds = ref<Set<number>>(new Set());
const editOpen = ref(false);
const editTarget = ref<WhatsAppContact | null>(null);
const deleteOpen = ref(false);
const deleteTarget = ref<WhatsAppContact | null>(null);
const bulkDelete = ref(false);
const deleting = ref(false);

function onWindowKeydown(event: KeyboardEvent): void {
    if (
        event.key === 'Escape' &&
        selectMode.value &&
        !editOpen.value &&
        !deleteOpen.value &&
        !labelDialogOpen.value &&
        !organizationDialogOpen.value &&
        !importDialogOpen.value &&
        !importResultOpen.value
    ) {
        cancelSelection();
    }
}

onMounted(() => {
    window.addEventListener('keydown', onWindowKeydown);
    if (window.matchMedia('(min-width: 1024px)').matches) {
        selectedId.value = contacts.value[0]?.id ?? null;
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onWindowKeydown);
});

const filteredContacts = computed(() => {
    const term = search.value.trim().toLowerCase();

    return contacts.value.filter((contact) => {
        const matchesStatus = activeStatusId.value === 'all' || contact.contact_status_id === activeStatusId.value;
        const matchesOrganization = activeOrganizationId.value === null || contact.contact_organization_id === activeOrganizationId.value;
        const matchesSearch =
            term === '' ||
            contact.name.toLowerCase().includes(term) ||
            (contact.phone?.toLowerCase().includes(term) ?? false) ||
            (contact.organization?.name.toLowerCase().includes(term) ?? false);

        return matchesStatus && matchesOrganization && matchesSearch;
    });
});

function applyOrganizations(next: ContactOrganizationItem[]): void {
    organizations.value = next;
    const map = new Map(next.map((org) => [org.id, org]));

    contacts.value = contacts.value.map((contact) => {
        const matched = contact.contact_organization_id !== null ? (map.get(contact.contact_organization_id) ?? null) : null;

        return {
            ...contact,
            contact_organization_id: matched?.id ?? null,
            organization: matched,
        };
    });

    if (activeOrganizationId.value !== null && !map.has(activeOrganizationId.value)) {
        activeOrganizationId.value = null;
    }
}

const selectedContact = computed(() => contacts.value.find((contact) => contact.id === selectedId.value) ?? null);

const activeStatusOption = computed(() => (activeStatusId.value === 'all' ? null : (statuses.value.find((item) => item.id === activeStatusId.value) ?? null)));

const activeOrganizationOption = computed(() => (activeOrganizationId.value === null ? null : (organizations.value.find((item) => item.id === activeOrganizationId.value) ?? null)));

const activeFilterCount = computed(() => (activeStatusId.value === 'all' ? 0 : 1) + (activeOrganizationId.value === null ? 0 : 1));

const detailOpen = computed(() => selectedContact.value !== null);

const allSelected = computed(() => filteredContacts.value.length > 0 && filteredContacts.value.every((contact) => selectedIds.value.has(contact.id)));

function clearFilters(): void {
    activeStatusId.value = 'all';
    activeOrganizationId.value = null;
}

function applyLabels(next: ContactStatusItem[]): void {
    statuses.value = next;
    const map = new Map(next.map((status) => [status.id, status]));

    contacts.value = contacts.value.map((contact) => {
        const matched = contact.contact_status_id !== null ? (map.get(contact.contact_status_id) ?? null) : null;

        return {
            ...contact,
            contact_status_id: matched?.id ?? null,
            status: matched,
        };
    });

    if (activeStatusId.value !== 'all' && !map.has(activeStatusId.value)) {
        activeStatusId.value = 'all';
    }
}

function selectContact(contact: WhatsAppContact): void {
    selectedId.value = contact.id;
}

function startSelect(contact: WhatsAppContact): void {
    selectMode.value = true;
    selectedIds.value = new Set([...selectedIds.value, contact.id]);
}

function toggleSelected(contact: WhatsAppContact): void {
    const next = new Set(selectedIds.value);

    if (next.has(contact.id)) {
        next.delete(contact.id);
    } else {
        next.add(contact.id);
    }

    selectedIds.value = next;
}

function cancelSelection(): void {
    selectMode.value = false;
    selectedIds.value = new Set();
}

function toggleAll(): void {
    const next = new Set(selectedIds.value);

    if (allSelected.value) {
        filteredContacts.value.forEach((contact) => next.delete(contact.id));
    } else {
        filteredContacts.value.forEach((contact) => next.add(contact.id));
    }

    selectedIds.value = next;
    selectMode.value = next.size > 0;
}

function openCreate(): void {
    editTarget.value = null;
    editOpen.value = true;
}

function openEdit(contact: WhatsAppContact): void {
    editTarget.value = contact;
    editOpen.value = true;
}

function saveContact(updated: WhatsAppContact): void {
    const exists = contacts.value.some((contact) => contact.id === updated.id);

    if (exists) {
        contacts.value = contacts.value.map((contact) => (contact.id === updated.id ? updated : contact));
    } else {
        contacts.value = [updated, ...contacts.value];
        selectedId.value = updated.id;
    }
}

function openDelete(contact: WhatsAppContact): void {
    deleteTarget.value = contact;
    deleteOpen.value = true;
}

function requestBulkDelete(): void {
    if (selectedIds.value.size === 0) {
        return;
    }

    bulkDelete.value = true;
    deleteTarget.value = null;
    deleteOpen.value = true;
}

async function confirmDelete(): Promise<void> {
    if (deleting.value) {
        return;
    }

    deleting.value = true;

    try {
        if (bulkDelete.value) {
            const ids = [...selectedIds.value];
            await http.post('/app/contacts/bulk-delete', { ids });

            const idSet = new Set(ids);
            contacts.value = contacts.value.filter((contact) => !idSet.has(contact.id));

            if (selectedId.value !== null && idSet.has(selectedId.value)) {
                selectedId.value = null;
            }

            cancelSelection();
            deleteOpen.value = false;
            bulkDelete.value = false;
            return;
        }

        if (deleteTarget.value === null) {
            return;
        }

        const removedId = deleteTarget.value.id;
        await http.delete(`/app/contacts/${removedId}`);

        contacts.value = contacts.value.filter((contact) => contact.id !== removedId);

        if (selectedId.value === removedId) {
            selectedId.value = null;
        }

        const next = new Set(selectedIds.value);
        next.delete(removedId);
        selectedIds.value = next;

        deleteOpen.value = false;
        deleteTarget.value = null;
    } finally {
        deleting.value = false;
    }
}

function closeDetail(): void {
    selectedId.value = null;
}

function lastContact(value: string | null): string {
    return value === null ? 'Belum pernah' : format.chatTime(value);
}
</script>

<template>
    <Head title="Kontak" />

    <AppShell title="Kontak" :padded="false" full-height>
        <template #actions>
            <div class="flex items-center gap-2">
                <Button variant="outline" size="sm" type="button" @click="importDialogOpen = true">
                    Import
                </Button>
                <Button size="sm" type="button" class="gap-1" @click="openCreate">
                    <PhPlus class="size-3.5" />
                    Tambah kontak
                </Button>
            </div>
        </template>

        <div class="relative flex min-h-0 flex-1">
            <aside :class="cn('flex min-h-0 w-full flex-col', detailOpen ? 'hidden border-r lg:flex lg:w-[45rem]' : 'flex-1')">
                <div class="px-3 pt-3 pb-1">
                    <div class="flex items-center gap-1.5">
                        <div class="relative min-w-0 flex-1">
                            <PhMagnifyingGlass class="pointer-events-none absolute top-1/2 left-2.5 z-10 -translate-y-1/2 text-muted-foreground" weight="duotone" :size="16" />
                            <Input v-model="search" class="h-9 rounded-xl pl-8 text-sm" placeholder="Cari nama, nomor, atau organisasi" />
                        </div>

                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    type="button"
                                    class="relative shrink-0"
                                    aria-label="Filter kontak"
                                    :aria-pressed="activeStatusId !== 'all' || activeOrganizationId !== null">
                                    <ListFilter />
                                    <span
                                        v-if="activeFilterCount > 0"
                                        aria-hidden="true"
                                        class="absolute -top-1 -right-1 flex size-4 items-center justify-center rounded-full bg-red-500 text-[10px] font-semibold text-white ring-2 ring-background">
                                        {{ activeFilterCount }}
                                    </span>
                                </Button>
                            </DropdownMenuTrigger>

                            <DropdownMenuContent align="end" class="w-[19.25rem] rounded-xl">
                                <DropdownMenuSub>
                                    <DropdownMenuSubTrigger>
                                        <span class="flex-1 truncate">{{ activeStatusOption?.name ?? 'Semua Status' }}</span>
                                    </DropdownMenuSubTrigger>
                                    <DropdownMenuSubContent class="w-[18.25rem] rounded-xl">
                                        <DropdownMenuItem class="gap-2" :class="activeStatusId === 'all' ? 'bg-accent' : ''" @select="activeStatusId = 'all'">
                                            <span class="size-2.5 shrink-0 rounded-full border border-muted-foreground/60" aria-hidden="true" />
                                            <span class="flex-1 truncate">Semua status</span>
                                            <Check v-if="activeStatusId === 'all'" class="size-4" />
                                        </DropdownMenuItem>

                                        <DropdownMenuItem
                                            v-for="status in statuses"
                                            :key="status.id"
                                            class="gap-2"
                                            :class="activeStatusId === status.id ? 'bg-accent' : ''"
                                            @select="activeStatusId = status.id">
                                            <span class="size-2.5 shrink-0 rounded-full" :style="{ backgroundColor: status.hex }" aria-hidden="true" />
                                            <span class="flex-1 truncate">{{ status.name }}</span>
                                            <Check v-if="activeStatusId === status.id" class="size-4" />
                                        </DropdownMenuItem>

                                        <DropdownMenuSeparator />

                                        <DropdownMenuItem class="gap-2" @select="labelDialogOpen = true">
                                            <Settings2 class="size-3.5" />
                                            <span class="flex-1">Kelola status</span>
                                        </DropdownMenuItem>
                                    </DropdownMenuSubContent>
                                </DropdownMenuSub>

                                <DropdownMenuSub>
                                    <DropdownMenuSubTrigger>
                                        <span class="flex-1 truncate">{{ activeOrganizationOption?.name ?? 'Semua Organisasi' }}</span>
                                    </DropdownMenuSubTrigger>
                                    <DropdownMenuSubContent class="w-[18.25rem] rounded-xl">
                                        <DropdownMenuItem class="gap-2" :class="activeOrganizationId === null ? 'bg-accent' : ''" @select="activeOrganizationId = null">
                                            <span class="flex-1 truncate">Semua organisasi</span>
                                            <Check v-if="activeOrganizationId === null" class="size-4" />
                                        </DropdownMenuItem>

                                        <DropdownMenuItem
                                            v-for="org in organizations"
                                            :key="org.id"
                                            class="gap-2"
                                            :class="activeOrganizationId === org.id ? 'bg-accent' : ''"
                                            @select="activeOrganizationId = org.id">
                                            <span class="flex-1 truncate">{{ org.name }}</span>
                                            <Check v-if="activeOrganizationId === org.id" class="size-4" />
                                        </DropdownMenuItem>

                                        <DropdownMenuSeparator />

                                        <DropdownMenuItem class="gap-2" @select="organizationDialogOpen = true">
                                            <Settings2 class="size-3.5" />
                                            <span class="flex-1">Kelola organisasi</span>
                                        </DropdownMenuItem>
                                    </DropdownMenuSubContent>
                                </DropdownMenuSub>

                                <DropdownMenuSeparator />

                                <DropdownMenuItem class="gap-2" :disabled="activeFilterCount === 0" @select="clearFilters">
                                    <RotateCcw class="size-3.5" />
                                    <span class="flex-1">Reset filter</span>
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </div>

                <div v-if="selectMode" class="mx-2 mt-2 flex items-center justify-between gap-2 rounded-lg bg-muted/60 px-2.5 py-1.5">
                    <div class="flex items-center gap-2">
                        <Checkbox :model-value="allSelected" aria-label="Pilih semua kontak" @update:model-value="toggleAll" />
                        <button type="button" class="text-xs font-medium text-foreground/80 hover:text-foreground" @click="toggleAll">Pilih semua</button>
                        <span class="rounded-full bg-background px-1.5 py-0.5 text-[11px] font-medium tabular-nums text-muted-foreground shadow-2xs">{{ selectedIds.size }}</span>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <Button variant="destructive" size="sm" type="button" class="h-7 gap-1 px-2.5 text-xs" :disabled="selectedIds.size === 0" @click="requestBulkDelete">
                            <PhTrash weight="duotone" class="size-3.5" />
                            Hapus
                        </Button>
                    </div>
                </div>

                <div class="no-scrollbar min-h-0 flex-1 overflow-y-auto px-2 pt-2 pb-1">
                    <ContextMenu v-for="contact in filteredContacts" :key="contact.id">
                        <ContextMenuTrigger as-child>
                            <ContactListItem
                                :contact="contact"
                                :initials="format.initials(contact.name)"
                                :active="contact.id === selectedId"
                                :selectable="selectMode"
                                :selected="selectedIds.has(contact.id)"
                                @select="selectContact(contact)"
                                @toggle-selected="toggleSelected(contact)" />
                        </ContextMenuTrigger>

                        <ContextMenuContent class="w-48 rounded-xl">
                            <ContextMenuItem class="gap-2" @select="startSelect(contact)">
                                <PhCheckSquare weight="duotone" :size="16" />
                                <span class="flex-1">Pilih Kontak</span>
                            </ContextMenuItem>
                            <ContextMenuItem class="gap-2" @select="openEdit(contact)">
                                <PhPencilSimple weight="duotone" :size="16" />
                                <span class="flex-1">Edit Kontak</span>
                            </ContextMenuItem>
                            <ContextMenuSeparator />
                            <ContextMenuItem variant="destructive" class="gap-2" @select="openDelete(contact)">
                                <PhTrash weight="duotone" :size="16" />
                                <span class="flex-1">Hapus Kontak</span>
                            </ContextMenuItem>
                        </ContextMenuContent>
                    </ContextMenu>

                    <Empty v-if="filteredContacts.length === 0" class="border-0 p-8">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <PhMagnifyingGlass />
                            </EmptyMedia>
                            <EmptyTitle>Tidak ada kontak</EmptyTitle>
                            <EmptyDescription>Coba kata kunci atau filter lain.</EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                </div>
            </aside>

            <section v-if="selectedContact" class="flex min-w-0 flex-1">
                <ContactDetail
                    :contact="selectedContact"
                    :initials="format.initials(selectedContact.name)"
                    :last-contact="lastContact(selectedContact.last_contact_at)"
                    @back="closeDetail" />
            </section>

        </div>

        <ContactLabelDialog
            v-model:open="labelDialogOpen"
            :labels="statuses"
            title="Status kontak"
            description="Kelola status untuk mengelompokkan kontak."
            item-label="Status"
            @update:labels="applyLabels"
        />

        <ContactOrganizationDialog v-model:open="organizationDialogOpen" :organizations="organizations" @update:organizations="applyOrganizations" />

        <ContactEditDialog v-model:open="editOpen" :contact="editTarget" :statuses="statuses" :organizations="organizations" @save="saveContact" />

        <ContactImportDialog
            v-model:open="importDialogOpen"
            @imported="
                (payload) => {
                    contacts = payload.contacts;
                    statuses = payload.statuses;
                    organizations = payload.organizations;
                    if (payload.skipped > 0) {
                        importSummary = payload;
                        importResultOpen = true;
                    }
                }
            " />

        <Dialog v-model:open="importResultOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Hasil import kontak</DialogTitle>
                    <DialogDescription v-if="importSummary">
                        {{ importSummary.imported }} ditambahkan, {{ importSummary.updated }} diperbarui, {{ importSummary.skipped }} dilewati.
                    </DialogDescription>
                </DialogHeader>

                <div v-if="importSummary && importSummary.skipped_rows.length > 0" class="max-h-64 overflow-y-auto rounded-xl border">
                    <div class="border-b px-3 py-2 text-xs font-medium text-muted-foreground">Baris yang dilewati</div>
                    <ul class="divide-y">
                        <li v-for="item in importSummary.skipped_rows" :key="item.row" class="flex items-center justify-between gap-2 px-3 py-2 text-xs">
                            <span class="truncate font-medium">{{ item.label }} (Baris {{ item.row }})</span>
                            <span class="shrink-0 text-destructive">{{ item.reason }}</span>
                        </li>
                    </ul>
                </div>

                <DialogFooter>
                    <Button type="button" @click="importResultOpen = false">Tutup</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <AlertDialog v-model:open="deleteOpen">
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>{{ bulkDelete ? `Hapus ${selectedIds.size} kontak?` : 'Hapus kontak?' }}</AlertDialogTitle>
                    <AlertDialogDescription>
                        <template v-if="bulkDelete">{{ selectedIds.size }} kontak yang dipilih akan dihapus dari daftar. Tindakan ini tidak bisa dibatalkan.</template>
                        <template v-else>Kontak <span class="font-medium text-foreground">{{ deleteTarget?.name }}</span> akan dihapus dari daftar. Tindakan ini tidak bisa dibatalkan.</template>
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Batal</AlertDialogCancel>
                    <AlertDialogAction class="bg-destructive text-white hover:bg-destructive/90" @click="confirmDelete">Hapus</AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </AppShell>
</template>
