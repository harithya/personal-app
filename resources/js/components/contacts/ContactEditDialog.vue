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
import { contactStatus, contactStatuses } from '@/lib/contact-status';
import type { ContactStatus, WhatsAppContact } from '@/types/contacts';

const props = defineProps<{
    open: boolean;
    contact: WhatsAppContact | null;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'save', value: WhatsAppContact): void;
}>();

const formatter = useWhatsAppFormat();

const name = ref('');
const avatarUrl = ref<string | null>(null);
const phone = ref('');
const company = ref('');
const email = ref('');
const status = ref<ContactStatus>('lead');
const notes = ref('');

const initials = computed(() => formatter.initials(name.value || props.contact?.name || ''));
const selectedStatus = computed(() => contactStatus(status.value));

watch(
    () => props.open,
    (open) => {
        if (!open) {
            return;
        }

        name.value = props.contact?.name ?? '';
        avatarUrl.value = props.contact?.avatar_url ?? null;
        phone.value = props.contact?.phone ?? '';
        company.value = props.contact?.company ?? '';
        email.value = props.contact?.email ?? '';
        status.value = props.contact?.status ?? 'lead';
        notes.value = props.contact?.notes ?? '';
    },
);

function submit(): void {
    if (name.value.trim() === '') {
        return;
    }

    const base: WhatsAppContact = props.contact ?? {
        id: Date.now(),
        name: '',
        avatar_url: null,
        phone: null,
        email: null,
        company: null,
        status: 'lead',
        labels: [],
        notes: null,
        last_contact_at: null,
        chat_url: null,
    };

    emit('save', {
        ...base,
        name: name.value.trim(),
        avatar_url: avatarUrl.value,
        phone: phone.value.trim() === '' ? null : phone.value.trim(),
        company: company.value.trim() === '' ? null : company.value.trim(),
        email: email.value.trim() === '' ? null : email.value.trim(),
        status: status.value,
        notes: notes.value.trim() === '' ? null : notes.value.trim(),
    });
    emit('update:open', false);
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
                <ImagePicker v-model="avatarUrl" :aspect-ratio="1" folder="contacts" :fallback-text="initials" />

                <div class="grid gap-2">
                    <Label for="contact-name">Nama</Label>
                    <Input id="contact-name" v-model="name" placeholder="Nama kontak" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="contact-phone">Nomor</Label>
                        <Input id="contact-phone" v-model="phone" placeholder="+62 812-3456-7890" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="contact-company">Organisasi</Label>
                        <Input id="contact-company" v-model="company" placeholder="Nama organisasi" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="contact-email">Email</Label>
                        <Input id="contact-email" v-model="email" type="email" placeholder="nama@email.com" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="contact-status">Status</Label>
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button id="contact-status" variant="ghost" type="button" class="h-9 w-full justify-between rounded-3xl border border-transparent bg-input/50 px-3 py-1 font-normal hover:bg-input/70">
                                    <span>{{ selectedStatus.label }}</span>
                                    <ChevronDown class="size-4 text-muted-foreground" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="start" class="w-[var(--reka-dropdown-menu-trigger-width)] rounded-xl">
                                <DropdownMenuItem
                                    v-for="option in contactStatuses"
                                    :key="option.value"
                                    :class="status === option.value ? 'bg-accent' : ''"
                                    @select="status = option.value">
                                    {{ option.label }}
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="contact-notes">Catatan</Label>
                    <Textarea id="contact-notes" v-model="notes" placeholder="Catatan tentang kontak ini" />
                </div>

                <DialogFooter>
                    <Button variant="outline" type="button" @click="emit('update:open', false)">Batal</Button>
                    <Button type="submit" :disabled="name.trim() === ''">Simpan</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
