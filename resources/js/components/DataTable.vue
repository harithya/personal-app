<script setup lang="ts" generic="T extends Record<string, unknown>">
import { ChevronDown, ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight, GripVertical, Inbox } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { PhMagnifyingGlass } from '@phosphor-icons/vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import type { DataTableColumn, DataTablePagination } from '@/types/datatable';

const props = withDefaults(
    defineProps<{
        rows: T[];
        columns: DataTableColumn[];
        rowKey: keyof T & string;
        pagination?: DataTablePagination | null;
        search?: string | null;
        searchPlaceholder?: string;
        emptyTitle?: string;
        emptyDescription?: string;
        perPageOptions?: number[];
        selectable?: boolean;
        draggable?: boolean;
    }>(),
    {
        pagination: null,
        search: '',
        searchPlaceholder: 'Cari…',
        emptyTitle: 'Tidak ada data.',
        emptyDescription: undefined,
        perPageOptions: () => [10, 25, 50, 100],
        selectable: false,
        draggable: false,
    },
);

const emit = defineEmits<{
    (e: 'search', value: string): void;
    (e: 'page', page: number): void;
    (e: 'per-page', perPage: number): void;
    (e: 'selection-change', keys: string[]): void;
}>();

const slots = defineSlots<{
    toolbar?: () => unknown;
    actions?: (props: { row: T }) => unknown;
    [key: `cell-${string}`]: (props: { row: T; value: unknown }) => unknown;
}>();

const searchInput = ref(props.search ?? '');
const selected = ref<Set<string>>(new Set());
let searchTimer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => props.search,
    (value) => {
        searchInput.value = value ?? '';
    },
);

watch(searchInput, (value) => {
    const term = value.trim();

    if (term === (props.search ?? '')) {
        return;
    }

    if (searchTimer !== null) {
        clearTimeout(searchTimer);
    }

    searchTimer = setTimeout(() => emit('search', term), 300);
});

watch(
    () => props.rows,
    () => {
        setSelected(new Set());
    },
);

onBeforeUnmount(() => {
    if (searchTimer !== null) {
        clearTimeout(searchTimer);
    }
});

function rowKeyOf(row: T): string {
    return String(row[props.rowKey]);
}

const rowKeys = computed(() => props.rows.map(rowKeyOf));
const allSelected = computed(() => rowKeys.value.length > 0 && rowKeys.value.every((key) => selected.value.has(key)));
const someSelected = computed(() => rowKeys.value.some((key) => selected.value.has(key)));
const headerCheckbox = computed<boolean | 'indeterminate'>(() => (allSelected.value ? true : someSelected.value ? 'indeterminate' : false));

function setSelected(next: Set<string>): void {
    selected.value = next;
    emit('selection-change', [...next]);
}

function toggleAll(value: boolean | 'indeterminate'): void {
    setSelected(value === true ? new Set(rowKeys.value) : new Set());
}

function toggleRow(key: string, value: boolean | 'indeterminate'): void {
    const next = new Set(selected.value);

    if (value === true) {
        next.add(key);
    } else {
        next.delete(key);
    }

    setSelected(next);
}

const currentPage = computed(() => props.pagination?.current_page ?? 1);
const lastPage = computed(() => props.pagination?.last_page ?? 1);
const total = computed(() => props.pagination?.total ?? props.rows.length);
const from = computed(() => props.pagination?.from ?? 0);
const to = computed(() => props.pagination?.to ?? 0);
const perPage = computed(() => props.pagination?.per_page ?? props.perPageOptions[0] ?? 10);
const columnCount = computed(() => props.columns.length + (props.selectable ? 1 : 0) + (props.draggable ? 1 : 0) + (slots.actions ? 1 : 0));

function goTo(page: number): void {
    if (page < 1 || page > lastPage.value || page === currentPage.value) {
        return;
    }

    emit('page', page);
}
</script>

<template>
    <div class="w-full">
        <div class="mb-3 flex items-center justify-between gap-3">
            <div class="relative w-full max-w-xs">
                <PhMagnifyingGlass class="pointer-events-none absolute top-1/2 left-2 -translate-y-1/2 text-muted-foreground" weight="duotone" :size="16" />
                <Input v-model="searchInput" class="pl-8" :placeholder="searchPlaceholder" />
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <slot name="toolbar" />
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border">
            <Table>
                <TableHeader class="bg-muted/50 text-xs">
                    <TableRow class="hover:bg-transparent">
                        <TableHead v-if="draggable" class="w-8" />
                        <TableHead v-if="selectable" class="w-10">
                            <Checkbox :model-value="headerCheckbox" aria-label="Pilih semua baris" @update:model-value="toggleAll" />
                        </TableHead>
                        <TableHead v-for="column in columns" :key="column.key" :class="column.class">{{ column.label }}</TableHead>
                        <TableHead v-if="$slots.actions" class="w-10 text-right" />
                    </TableRow>
                </TableHeader>

                <TableBody>
                    <TableRow v-for="row in rows" :key="rowKeyOf(row)">
                        <TableCell v-if="draggable" class="w-8 pl-3">
                            <GripVertical class="size-4 text-muted-foreground/60" />
                        </TableCell>
                        <TableCell v-if="selectable" class="w-10">
                            <Checkbox :model-value="selected.has(rowKeyOf(row))" :aria-label="`Pilih baris ${rowKeyOf(row)}`" @update:model-value="(value) => toggleRow(rowKeyOf(row), value)" />
                        </TableCell>
                        <TableCell v-for="column in columns" :key="column.key" :class="column.class">
                            <slot :name="`cell-${column.key}`" :row="row" :value="row[column.key]">
                                {{ row[column.key] }}
                            </slot>
                        </TableCell>
                        <TableCell v-if="$slots.actions" class="w-10 text-right">
                            <slot name="actions" :row="row" />
                        </TableCell>
                    </TableRow>

                    <TableRow v-if="rows.length === 0" class="hover:bg-transparent">
                        <TableCell :colspan="columnCount" class="p-0">
                            <Empty class="border-0">
                                <EmptyHeader>
                                    <EmptyMedia variant="icon">
                                        <Inbox />
                                    </EmptyMedia>
                                    <EmptyTitle>{{ emptyTitle }}</EmptyTitle>
                                    <EmptyDescription v-if="emptyDescription">{{ emptyDescription }}</EmptyDescription>
                                </EmptyHeader>
                            </Empty>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>

            <div v-if="pagination" class="flex flex-col items-center justify-between gap-3 border-t px-4 py-3 text-sm text-muted-foreground sm:flex-row">
                <p>{{ selectable ? `${selected.size} dari ${total} baris dipilih.` : `Menampilkan ${from ?? 0}–${to ?? 0} dari ${total} baris.` }}</p>

                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-2">
                        <span>Baris per halaman</span>
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button variant="outline" size="sm" class="h-8 w-[72px] justify-between px-2 font-normal">
                                    {{ perPage }}
                                    <ChevronDown class="size-3.5 opacity-60" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" class="min-w-[72px]">
                                <DropdownMenuItem v-for="option in perPageOptions" :key="option" @select="emit('per-page', option)">
                                    {{ option }}
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>

                    <span>Halaman {{ currentPage }} dari {{ lastPage }}</span>

                    <div class="flex items-center gap-1">
                        <Button variant="outline" size="icon-sm" type="button" aria-label="Halaman pertama" :disabled="currentPage <= 1" @click="goTo(1)">
                            <ChevronsLeft />
                        </Button>
                        <Button variant="outline" size="icon-sm" type="button" aria-label="Halaman sebelumnya" :disabled="currentPage <= 1" @click="goTo(currentPage - 1)">
                            <ChevronLeft />
                        </Button>
                        <Button variant="outline" size="icon-sm" type="button" aria-label="Halaman berikutnya" :disabled="currentPage >= lastPage" @click="goTo(currentPage + 1)">
                            <ChevronRight />
                        </Button>
                        <Button variant="outline" size="icon-sm" type="button" aria-label="Halaman terakhir" :disabled="currentPage >= lastPage" @click="goTo(lastPage)">
                            <ChevronsRight />
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
