<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ImagePicker from '@/components/ImagePicker.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useWhatsAppFormat } from '@/composables/useWhatsAppFormat';
import { HttpError, http } from '@/lib/http';
import type { ContactOrganizationItem, ContactStatusItem, WhatsAppContact } from '@/types/contacts';

const props = defineProps<{
    open: boolean;
    contact: WhatsAppContact | null;
    statuses: ContactStatusItem[];
    organizations: ContactOrganizationItem[];
    defaultName?: string;
    defaultPhone?: string | null;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'save', value: WhatsAppContact): void;
}>();

const formatter = useWhatsAppFormat();

const name = ref('');
const avatarUrl = ref<string | null>(null);
const phone = ref('');
const contactOrganizationId = ref<number | null>(null);
const email = ref('');
const contactStatusId = ref<number | null>(null);
const notes = ref('');
const saving = ref(false);
const error = ref<string | null>(null);

const initials = computed(() => formatter.initials(name.value || props.contact?.name || ''));
const selectedStatus = computed(() => props.statuses.find((item) => item.id === contactStatusId.value) ?? null);
const selectedOrganization = computed(() => props.organizations.find((item) => item.id === contactOrganizationId.value) ?? null);

watch(
    () => props.open,
    (open) => {
        if (!open) {
            return;
        }

        error.value = null;
        saving.value = false;
        name.value = props.contact?.name ?? props.defaultName ?? '';
        avatarUrl.value = props.contact?.avatar_url ?? null;
        phone.value = props.contact?.phone ?? props.defaultPhone ?? '';
        contactOrganizationId.value = props.contact?.contact_organization_id ?? null;
        email.value = props.contact?.email ?? '';
        contactStatusId.value = props.contact?.contact_status_id ?? props.statuses[0]?.id ?? null;
        notes.value = props.contact?.notes ?? '';
    },
);

async function submit(): Promise<void> {
    if (name.value.trim() === '' || saving.value) {
        return;
    }

    saving.value = true;
    error.value = null;

    const payload = {
        name: name.value.trim(),
        avatar_url: avatarUrl.value,
        phone: phone.value.trim() === '' ? null : phone.value.trim(),
        contact_organization_id: contactOrganizationId.value,
        email: email.value.trim() === '' ? null : email.value.trim(),
        contact_status_id: contactStatusId.value,
        notes: notes.value.trim() === '' ? null : notes.value.trim(),
    };

    try {
        const response = props.contact
            ? await http.patch<{ contact: WhatsAppContact }>(`/app/contacts/${props.contact.id}`, payload)
            : await http.post<{ contact: WhatsAppContact }>('/app/contacts', payload);

        emit('save', response.contact);
        emit('update:open', false);
    } catch (exception) {
        error.value = exception instanceof HttpError ? exception.firstError('phone') || exception.firstError('name') || exception.message : 'Gagal menyimpan kontak.';
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <Dialog :open="props.open" @update:open="emit('update:open', $event)">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ props.contact ? 'Edit kontak' : 'Tambah kontak' }}</DialogTitle>
                <DialogDescription>{{ props.contact ? 'Perbarui informasi kontak ini.' : 'Tambahkan kontak baru ke daftar.' }}</DialogDescription>
            </DialogHeader>

            <form class="flex flex-col gap-4" @submit.prevent="submit">
                <ImagePicker v-model="avatarUrl" :aspect-ratio="1" folder="contacts" :fallback-text="initials" :disabled="saving" />

                <div class="grid gap-2">
                    <Label for="contact-name">Nama</Label>
                    <Input id="contact-name" v-model="name" placeholder="Nama kontak" :disabled="saving" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="contact-phone">Nomor</Label>
                        <Input id="contact-phone" v-model="phone" placeholder="+62 812-3456-7890" :disabled="saving" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="contact-organization">Organisasi</Label>
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button id="contact-organization" variant="ghost" type="button" :disabled="saving" class="h-9 w-full justify-between rounded-3xl border border-transparent bg-input/50 px-3 py-1 font-normal hover:bg-input/70">
                                    <span class="truncate">{{ selectedOrganization?.name ?? 'Tanpa organisasi' }}</span>
                                    <ChevronDown class="size-4 shrink-0 text-muted-foreground" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="start" class="w-[var(--reka-dropdown-menu-trigger-width)] rounded-xl">
                                <DropdownMenuItem :class="contactOrganizationId === null ? 'bg-accent' : ''" @select="contactOrganizationId = null">
                                    Tanpa organisasi
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    v-for="org in props.organizations"
                                    :key="org.id"
                                    :class="contactOrganizationId === org.id ? 'bg-accent' : ''"
                                    @select="contactOrganizationId = org.id">
                                    {{ org.name }}
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="contact-email">Email</Label>
                        <Input id="contact-email" v-model="email" type="email" placeholder="nama@email.com" :disabled="saving" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="contact-status">Status</Label>
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button id="contact-status" variant="ghost" type="button" :disabled="saving" class="h-9 w-full justify-between rounded-3xl border border-transparent bg-input/50 px-3 py-1 font-normal hover:bg-input/70">
                                    <span class="truncate">{{ selectedStatus?.name ?? 'Tanpa status' }}</span>
                                    <ChevronDown class="size-4 shrink-0 text-muted-foreground" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="start" class="w-[var(--reka-dropdown-menu-trigger-width)] rounded-xl">
                                <DropdownMenuItem :class="contactStatusId === null ? 'bg-accent' : ''" @select="contactStatusId = null">
                                    Tanpa status
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    v-for="option in props.statuses"
                                    :key="option.id"
                                    :class="contactStatusId === option.id ? 'bg-accent' : ''"
                                    @select="contactStatusId = option.id">
                                    {{ option.name }}
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="contact-notes">Deskripsi</Label>
                    <Textarea id="contact-notes" v-model="notes" placeholder="Deskripsi tentang kontak ini" :disabled="saving" />
                </div>

                <p v-if="error" class="text-xs text-destructive">{{ error }}</p>

                <DialogFooter>
                    <Button variant="outline" type="button" :disabled="saving" @click="emit('update:open', false)">Batal</Button>
                    <Button type="submit" :disabled="saving || name.trim() === ''">Simpan</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
