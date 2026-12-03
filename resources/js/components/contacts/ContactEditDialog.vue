<script setup lang="ts">
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { contactStatuses } from '@/lib/contact-status';
import type { ContactStatus, WhatsAppContact } from '@/types/contacts';

const props = defineProps<{
    open: boolean;
    contact: WhatsAppContact | null;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'save', value: WhatsAppContact): void;
}>();

const name = ref('');
const phone = ref('');
const company = ref('');
const email = ref('');
const status = ref<ContactStatus>('lead');
const notes = ref('');

watch(
    () => props.open,
    (open) => {
        if (!open || props.contact === null) {
            return;
        }

        name.value = props.contact.name;
        phone.value = props.contact.phone ?? '';
        company.value = props.contact.company ?? '';
        email.value = props.contact.email ?? '';
        status.value = props.contact.status;
        notes.value = props.contact.notes ?? '';
    },
);

function submit(): void {
    if (props.contact === null || name.value.trim() === '') {
        return;
    }

    emit('save', {
        ...props.contact,
        name: name.value.trim(),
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
                <DialogTitle>Edit kontak</DialogTitle>
                <DialogDescription>Perbarui informasi kontak ini.</DialogDescription>
            </DialogHeader>

            <form class="flex flex-col gap-4" @submit.prevent="submit">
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
                        <select
                            id="contact-status"
                            v-model="status"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
                            <option v-for="option in contactStatuses" :key="option.value" :value="option.value">{{ option.label }}</option>
                        </select>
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
