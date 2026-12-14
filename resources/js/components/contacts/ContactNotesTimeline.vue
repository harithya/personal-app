<script setup lang="ts">
import { ref, watch } from 'vue';
import { PhDotsThreeVertical, PhPaperPlaneTilt, PhPencilSimple, PhTrash } from '@phosphor-icons/vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Textarea } from '@/components/ui/textarea';
import type { ContactNoteItem } from '@/types/contacts';

const props = defineProps<{
    contactId: number;
    notes: ContactNoteItem[];
}>();

const items = ref<ContactNoteItem[]>([...props.notes]);
const modalOpen = ref(false);
const editingNoteId = ref<number | null>(null);
const draft = ref('');
const submitting = ref(false);
const deletingId = ref<number | null>(null);
const error = ref<string | null>(null);

function openAddModal(): void {
    editingNoteId.value = null;
    draft.value = '';
    error.value = null;
    modalOpen.value = true;
}

function openEditModal(note: ContactNoteItem): void {
    editingNoteId.value = note.id;
    draft.value = note.body;
    error.value = null;
    modalOpen.value = true;
}

defineExpose({ openAddModal });

watch(
    () => [props.contactId, props.notes] as const,
    ([, nextNotes]) => {
        items.value = [...nextNotes];
        draft.value = '';
        error.value = null;
    },
);

function csrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

async function saveNote(): Promise<void> {
    const body = draft.value.trim();
    if (!body || submitting.value) {
        return;
    }

    submitting.value = true;
    error.value = null;

    const isEditing = editingNoteId.value !== null;
    const url = isEditing
        ? `/app/contacts/${props.contactId}/notes/${editingNoteId.value}`
        : `/app/contacts/${props.contactId}/notes`;

    try {
        const response = await fetch(url, {
            method: isEditing ? 'PATCH' : 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify({ body }),
        });

        if (!response.ok) {
            error.value = 'Gagal menyimpan catatan.';
            return;
        }

        const data = (await response.json()) as { note: ContactNoteItem };
        if (isEditing) {
            items.value = items.value.map((item) => (item.id === data.note.id ? data.note : item));
        } else {
            items.value = [data.note, ...items.value];
        }
        draft.value = '';
        editingNoteId.value = null;
        modalOpen.value = false;
    } catch {
        error.value = 'Gagal menyimpan catatan.';
    } finally {
        submitting.value = false;
    }
}

async function deleteNote(noteId: number): Promise<void> {
    if (deletingId.value !== null) {
        return;
    }

    deletingId.value = noteId;
    error.value = null;

    try {
        const response = await fetch(`/app/contacts/${props.contactId}/notes/${noteId}`, {
            method: 'DELETE',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
        });

        if (!response.ok) {
            error.value = 'Gagal menghapus catatan.';
            return;
        }

        items.value = items.value.filter((item) => item.id !== noteId);
    } catch {
        error.value = 'Gagal menghapus catatan.';
    } finally {
        deletingId.value = null;
    }
}
</script>

<template>
    <div class="space-y-3">
        <div v-if="items.length" class="relative space-y-3 pl-5 before:absolute before:top-3 before:bottom-3 before:left-[5px] before:w-px before:bg-border">
            <div v-for="(note, index) in items" :key="note.id" class="relative">
                <span
                    class="absolute top-3.5 -left-5 size-[11px] rounded-full ring-2 ring-card"
                    :class="index === 0 ? 'bg-primary' : 'bg-muted-foreground/40'" />
                <div class="group flex items-start justify-between gap-2 rounded-lg bg-muted/50 px-3 py-2.5">
                    <div class="min-w-0 flex-1">
                        <p class="text-[13px] leading-relaxed whitespace-pre-line">{{ note.body }}</p>
                        <p class="mt-1 text-[11px] text-muted-foreground">{{ formatDate(note.created_at) }}</p>
                    </div>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon-sm"
                                class="shrink-0 text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100 data-[state=open]:opacity-100"
                                :disabled="deletingId === note.id"
                                aria-label="Aksi catatan">
                                <PhDotsThreeVertical weight="duotone" class="size-4" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-36 rounded-xl">
                            <DropdownMenuItem @select="openEditModal(note)">
                                <PhPencilSimple weight="duotone" class="size-4" />
                                Edit
                            </DropdownMenuItem>
                            <DropdownMenuItem class="text-destructive focus:text-destructive" @select="deleteNote(note.id)">
                                <PhTrash weight="duotone" class="size-4" />
                                Hapus
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </div>
        <p v-else class="text-xs text-muted-foreground">Belum ada catatan.</p>

        <Dialog v-model:open="modalOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{ editingNoteId !== null ? 'Edit Catatan' : 'Tambah Catatan' }}</DialogTitle>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="saveNote">
                    <div class="space-y-2">
                        <Textarea
                            v-model="draft"
                            rows="4"
                            placeholder="Tulis catatan..."
                            :disabled="submitting"
                            class="resize-none text-sm"
                            @keydown.meta.enter.prevent="saveNote"
                            @keydown.ctrl.enter.prevent="saveNote" />
                        <p v-if="error" class="text-xs text-destructive">{{ error }}</p>
                    </div>
                    <DialogFooter>
                        <Button type="button" variant="ghost" :disabled="submitting" @click="modalOpen = false">Batal</Button>
                        <Button type="submit" :disabled="submitting || !draft.trim()">
                            <PhPaperPlaneTilt weight="duotone" />
                            Simpan
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
