<script setup lang="ts">
import { Loader2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import type { WhatsAppLabel } from '@/types/whatsapp';

const props = defineProps<{
    open: boolean;
    labels: WhatsAppLabel[];
    count: number;
    processing: boolean;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'apply', labelIds: number[]): void;
}>();

const selected = ref<Set<number>>(new Set());

const isClearing = computed(() => selected.value.size === 0);

watch(
    () => props.open,
    (open) => {
        if (open) {
            selected.value = new Set();
        }
    },
);

function toggle(labelId: number): void {
    if (props.processing) {
        return;
    }

    const next = new Set(selected.value);

    if (next.has(labelId)) {
        next.delete(labelId);
    } else {
        next.add(labelId);
    }

    selected.value = next;
}

function apply(): void {
    if (props.processing) {
        return;
    }

    emit('apply', [...selected.value]);
}
</script>

<template>
    <Dialog :open="props.open" @update:open="emit('update:open', $event)">
        <DialogContent class="gap-0 overflow-hidden p-0 sm:max-w-sm">
            <DialogHeader class="border-b px-5 py-4">
                <DialogTitle>Label obrolan</DialogTitle>
                <DialogDescription>
                    <template v-if="isClearing"> {{ props.count }} obrolan dipilih. Tidak ada label dipilih, jadi semua label akan dihapus dari obrolan tersebut. </template>
                    <template v-else> {{ props.count }} obrolan dipilih. Label akan ditambahkan tanpa menghapus label yang sudah ada. </template>
                </DialogDescription>
            </DialogHeader>

            <div class="no-scrollbar max-h-80 overflow-y-auto py-1">
                <ul v-if="props.labels.length">
                    <li v-for="label in props.labels" :key="label.id">
                        <button
                            type="button"
                            :aria-pressed="selected.has(label.id)"
                            :disabled="props.processing"
                            class="flex w-full items-center gap-2.5 px-4 py-2.5 text-left transition-colors hover:bg-muted/60 disabled:opacity-60"
                            @click="toggle(label.id)">
                            <span class="size-3 shrink-0 rounded-full" :style="{ backgroundColor: label.hex }" aria-hidden="true" />
                            <span class="min-w-0 flex-1 truncate text-sm">{{ label.name }}</span>
                            <Checkbox :model-value="selected.has(label.id)" tabindex="-1" aria-hidden="true" class="pointer-events-none" />
                        </button>
                    </li>
                </ul>

                <p v-else class="px-4 py-6 text-center text-xs text-muted-foreground">Belum ada label. Buat label dari filter label di daftar chat.</p>
            </div>

            <DialogFooter class="border-t px-4 py-3">
                <Button variant="outline" size="sm" type="button" :disabled="props.processing" @click="emit('update:open', false)">Batal</Button>
                <Button v-if="isClearing" variant="destructive" size="sm" type="button" :disabled="props.processing" @click="apply">
                    <Loader2 v-if="props.processing" class="animate-spin" />
                    Hapus semua label
                </Button>
                <Button v-else size="sm" type="button" :disabled="props.processing" @click="apply">
                    <Loader2 v-if="props.processing" class="animate-spin" />
                    Terapkan
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
