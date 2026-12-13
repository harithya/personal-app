<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Check, ListFilter, RotateCcw, Settings2 } from '@lucide/vue';
import { PhCheckSquare, PhMagnifyingGlass, PhPencilSimple, PhPlus, PhTrash, PhUsersThree } from '@phosphor-icons/vue';
import AppShell from '@/components/AppShell.vue';
import ContactDetail from '@/components/contacts/ContactDetail.vue';
import ContactEditDialog from '@/components/contacts/ContactEditDialog.vue';
import ContactLabelDialog from '@/components/contacts/ContactLabelDialog.vue';
import ContactOrganizationDialog from '@/components/contacts/ContactOrganizationDialog.vue';
import ContactListItem from '@/components/contacts/ContactListItem.vue';
import { AlertDialog, AlertDialogAction, AlertDialogCancel, AlertDialogContent, AlertDialogDescription, AlertDialogFooter, AlertDialogHeader, AlertDialogTitle } from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { ContextMenu, ContextMenuContent, ContextMenuItem, ContextMenuSeparator, ContextMenuTrigger } from '@/components/ui/context-menu';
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
import { cn } from 'cn';
import type { ContactStatus, WhatsAppContact } from '@/types/contacts';
import type { WhatsAppLabel } from '@/types/whatsapp';
import { contactStatus, contactStatuses } from '@/lib/contact-status';

const format = useWhatsAppFormat();

const daysAgo = (days: number): string => new Date(Date.now() - days * 24 * 60 * 60 * 1000).toISOString();

const previewContacts: WhatsAppContact[] = [
    {
        id: 1,
        name: 'Budi Santoso',
        phone: '+62 812-3456-7890',
        company: 'PT Maju Jaya',
        email: 'budi@majujaya.co.id',
        status: 'customer',
        notes: 'Langganan paket tahunan. Preferensi komunikasi lewat WhatsApp, biasanya membalas sore hari.',
        labels: [
            { id: 1, name: 'Pelanggan', color: 'green', hex: '#22c55e' },
            { id: 2, name: 'Prioritas', color: 'amber', hex: '#f59e0b' },
        ],
        last_contact_at: daysAgo(0),
        chat_url: '/app/whatsapp',
        avatar_url: null,
    },
    {
        id: 2,
        name: 'Siti Rahma',
        phone: '+62 813-2211-4455',
        company: 'Rahma Cookies',
        email: 'siti@rahmacookies.id',
        status: 'prospect',
        notes: 'Minta katalog dan daftar harga untuk pesanan katering kantor bulan depan.',
        labels: [{ id: 3, name: 'Prospek', color: 'blue', hex: '#3b82f6' }],
        last_contact_at: daysAgo(1),
        chat_url: '/app/whatsapp',
        avatar_url: null,
    },
    {
        id: 3,
        name: 'Andi Wijaya',
        phone: '+62 856-7788-9900',
        company: null,
        email: null,
        status: 'lead',
        notes: 'Baru menghubungi lewat iklan. Belum ada balasan setelah pesan pertama.',
        labels: [],
        last_contact_at: daysAgo(2),
        chat_url: '/app/whatsapp',
        avatar_url: null,
    },
    {
        id: 4,
        name: 'Dewi Lestari',
        phone: '+62 811-9000-1122',
        company: 'Butik Lestari',
        email: 'dewi@butiklestari.com',
        status: 'vip',
        notes: 'Pelanggan VIP. Sering order dalam jumlah besar dan sering merekomendasikan ke relasi.',
        labels: [
            { id: 2, name: 'Prioritas', color: 'amber', hex: '#f59e0b' },
            { id: 4, name: 'Reseller', color: 'purple', hex: '#a855f7' },
        ],
        last_contact_at: daysAgo(4),
        chat_url: '/app/whatsapp',
        avatar_url: null,
    },
    {
        id: 5,
        name: 'Rizky Pratama',
        phone: '+62 878-1234-5678',
        company: 'Kopi Senja',
        email: 'rizky@kopisenja.id',
        status: 'customer',
        notes: 'Order rutin setiap awal bulan. Suka dikirim invoice lewat email.',
        labels: [{ id: 1, name: 'Pelanggan', color: 'green', hex: '#22c55e' }],
        last_contact_at: daysAgo(7),
        chat_url: '/app/whatsapp',
        avatar_url: null,
    },
    {
        id: 6,
        name: 'Maya Putri',
        phone: '+62 812-5566-7788',
        company: null,
        email: 'maya.putri@email.com',
        status: 'churn',
        notes: 'Berhenti berlangganan tiga bulan lalu. Bisa dicoba follow up kalau ada promo baru.',
        labels: [],
        last_contact_at: daysAgo(32),
        chat_url: null,
        avatar_url: null,
    },
    {
        id: 7,
        name: 'Fajar Nugroho',
        phone: '+62 895-3344-5566',
        company: 'Toko Fajar',
        email: null,
        status: 'lead',
        notes: 'Tanya-tanya soal pengiriman luar kota. Potensi order pertama.',
        labels: [{ id: 3, name: 'Prospek', color: 'blue', hex: '#3b82f6' }],
        last_contact_at: daysAgo(9),
        chat_url: '/app/whatsapp',
        avatar_url: null,
    },
];

const contacts = ref<WhatsAppContact[]>(previewContacts);

const initialLabels = new Map<number, WhatsAppLabel>();
previewContacts.forEach((contact) => contact.labels.forEach((label) => initialLabels.set(label.id, label)));

const labels = ref<WhatsAppLabel[]>([...initialLabels.values()]);
const search = ref('');
const activeStatus = ref<ContactStatus | 'all'>('all');
const activeOrganization = ref<string | null>(null);
const labelDialogOpen = ref(false);
const organizationDialogOpen = ref(false);
const customOrganizations = ref<string[]>([]);
const selectedId = ref<number | null>(null);
const selectMode = ref(false);
const selectedIds = ref<Set<number>>(new Set());
const editOpen = ref(false);
const editTarget = ref<WhatsAppContact | null>(null);
const deleteOpen = ref(false);
const deleteTarget = ref<WhatsAppContact | null>(null);
const bulkDelete = ref(false);

onMounted(() => {
    if (window.matchMedia('(min-width: 1024px)').matches) {
        selectedId.value = contacts.value[0]?.id ?? null;
    }
});

const filteredContacts = computed(() => {
    const term = search.value.trim().toLowerCase();

    return contacts.value.filter((contact) => {
        const matchesStatus = activeStatus.value === 'all' || contact.status === activeStatus.value;
        const matchesOrganization = activeOrganization.value === null || contact.company === activeOrganization.value;
        const matchesSearch =
            term === '' || contact.name.toLowerCase().includes(term) || (contact.phone?.toLowerCase().includes(term) ?? false) || (contact.company?.toLowerCase().includes(term) ?? false);

        return matchesStatus && matchesOrganization && matchesSearch;
    });
});

const organizations = computed(() => {
    const names = [
        ...customOrganizations.value,
        ...contacts.value.map((contact) => contact.company).filter((company): company is string => company !== null && company.trim() !== ''),
    ];

    return [...new Set(names)].sort((a, b) => a.localeCompare(b));
});

function applyOrganizations(next: string[]): void {
    customOrganizations.value = next;
    const allowed = new Set(next);

    contacts.value = contacts.value.map((contact) => ({
        ...contact,
        company: contact.company !== null && allowed.has(contact.company) ? contact.company : null,
    }));

    if (activeOrganization.value !== null && !allowed.has(activeOrganization.value)) {
        activeOrganization.value = null;
    }
}

const selectedContact = computed(() => contacts.value.find((contact) => contact.id === selectedId.value) ?? null);

const activeStatusOption = computed(() => (activeStatus.value === 'all' ? null : contactStatus(activeStatus.value)));

const activeFilterCount = computed(() => (activeStatus.value === 'all' ? 0 : 1) + (activeOrganization.value === null ? 0 : 1));

const detailOpen = computed(() => selectedContact.value !== null);

const allSelected = computed(() => filteredContacts.value.length > 0 && filteredContacts.value.every((contact) => selectedIds.value.has(contact.id)));

function clearFilters(): void {
    activeStatus.value = 'all';
    activeOrganization.value = null;
}

function applyLabels(next: WhatsAppLabel[]): void {
    labels.value = next;

    contacts.value = contacts.value.map((contact) => ({
        ...contact,
        labels: contact.labels.map((label) => next.find((item) => item.id === label.id)).filter((label): label is WhatsAppLabel => label !== undefined),
    }));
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

function confirmDelete(): void {
    if (bulkDelete.value) {
        const ids = selectedIds.value;
        contacts.value = contacts.value.filter((contact) => !ids.has(contact.id));

        if (selectedId.value !== null && ids.has(selectedId.value)) {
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

    contacts.value = contacts.value.filter((contact) => contact.id !== removedId);

    if (selectedId.value === removedId) {
        selectedId.value = null;
    }

    const next = new Set(selectedIds.value);
    next.delete(removedId);
    selectedIds.value = next;

    deleteOpen.value = false;
    deleteTarget.value = null;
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
            <Button size="sm" type="button" class="gap-1" @click="openCreate">
                <PhPlus class="size-3.5" />
                Tambah kontak
            </Button>
        </template>

        <div class="relative flex min-h-0 flex-1">
            <aside :class="cn('flex min-h-0 w-full flex-col border-r lg:w-[45rem]', detailOpen && 'hidden lg:flex')">
                <div class="border-b px-3 py-3">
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
                                    :aria-pressed="activeStatus !== 'all' || activeOrganization !== null">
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
                                        <span class="flex-1 truncate">{{ activeStatusOption?.label ?? 'Semua Status' }}</span>
                                    </DropdownMenuSubTrigger>
                                    <DropdownMenuSubContent class="w-[18.25rem] rounded-xl">
                                        <DropdownMenuItem class="gap-2" :class="activeStatus === 'all' ? 'bg-accent' : ''" @select="activeStatus = 'all'">
                                            <span class="size-2.5 shrink-0 rounded-full border border-muted-foreground/60" aria-hidden="true" />
                                            <span class="flex-1 truncate">Semua status</span>
                                            <Check v-if="activeStatus === 'all'" class="size-4" />
                                        </DropdownMenuItem>

                                        <DropdownMenuItem
                                            v-for="status in contactStatuses"
                                            :key="status.value"
                                            class="gap-2"
                                            :class="activeStatus === status.value ? 'bg-accent' : ''"
                                            @select="activeStatus = status.value">
                                            <span :class="cn('size-2.5 shrink-0 rounded-full', status.dot)" aria-hidden="true" />
                                            <span class="flex-1 truncate">{{ status.label }}</span>
                                            <Check v-if="activeStatus === status.value" class="size-4" />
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
                                        <span class="flex-1 truncate">{{ activeOrganization ?? 'Semua Organisasi' }}</span>
                                    </DropdownMenuSubTrigger>
                                    <DropdownMenuSubContent class="w-[18.25rem] rounded-xl">
                                        <DropdownMenuItem class="gap-2" :class="activeOrganization === null ? 'bg-accent' : ''" @select="activeOrganization = null">
                                            <span class="flex-1 truncate">Semua organisasi</span>
                                            <Check v-if="activeOrganization === null" class="size-4" />
                                        </DropdownMenuItem>

                                        <DropdownMenuItem
                                            v-for="organization in organizations"
                                            :key="organization"
                                            class="gap-2"
                                            :class="activeOrganization === organization ? 'bg-accent' : ''"
                                            @select="activeOrganization = organization">
                                            <span class="flex-1 truncate">{{ organization }}</span>
                                            <Check v-if="activeOrganization === organization" class="size-4" />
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

            <section :class="cn('min-w-0 flex-1', !detailOpen && 'hidden lg:flex')">
                <ContactDetail
                    v-if="selectedContact"
                    :contact="selectedContact"
                    :initials="format.initials(selectedContact.name)"
                    :last-contact="lastContact(selectedContact.last_contact_at)"
                    @back="closeDetail" />

                <div v-else class="flex h-full items-center justify-center p-6">
                    <Empty class="border-0">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <PhUsersThree />
                            </EmptyMedia>
                            <EmptyTitle>Belum ada kontak dipilih</EmptyTitle>
                            <EmptyDescription>Pilih kontak di daftar untuk melihat detailnya.</EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                </div>
            </section>

        </div>

        <ContactLabelDialog
            v-model:open="labelDialogOpen"
            :labels="labels"
            title="Status kontak"
            description="Kelola status untuk mengelompokkan kontak."
            item-label="Status"
            @update:labels="applyLabels"
        />

        <ContactOrganizationDialog v-model:open="organizationDialogOpen" :organizations="organizations" @update:organizations="applyOrganizations" />

        <ContactEditDialog v-model:open="editOpen" :contact="editTarget" @save="saveContact" />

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
                    <AlertDialogAction class="text-destructive-foreground bg-destructive hover:bg-destructive/90" @click="confirmDelete">Hapus</AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    </AppShell>
</template>
