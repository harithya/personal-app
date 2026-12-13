<script setup lang="ts">
import { PhCamera, PhSpinnerGap, PhTrash } from '@phosphor-icons/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { HttpError, http } from '@/lib/http';

const props = withDefaults(
    defineProps<{
        modelValue?: string | null;
        aspectRatio?: number;
        outputWidth?: number;
        uploadUrl?: string;
        folder?: string;
        fallbackText?: string;
        disabled?: boolean;
        rounded?: 'full' | 'lg' | 'md';
    }>(),
    {
        modelValue: null,
        aspectRatio: 1,
        outputWidth: 512,
        uploadUrl: '/app/uploads/image',
        folder: 'uploads',
        fallbackText: '?',
        disabled: false,
        rounded: 'full',
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string | null];
    uploaded: [url: string];
    error: [message: string];
}>();

const fileInput = ref<HTMLInputElement | null>(null);
const cropOpen = ref(false);
const uploading = ref(false);
const localError = ref<string | null>(null);

const sourceUrl = ref<string | null>(null);
const naturalWidth = ref(0);
const naturalHeight = ref(0);
const zoom = ref(1);
const offsetX = ref(0);
const offsetY = ref(0);
const dragging = ref(false);
const dragStartX = ref(0);
const dragStartY = ref(0);
const dragOriginX = ref(0);
const dragOriginY = ref(0);

const FRAME_WIDTH = 280;
const frameHeight = computed(() => Math.round(FRAME_WIDTH / Math.max(props.aspectRatio, 0.2)));

const roundedClass = computed(() => {
    if (props.rounded === 'lg') {
        return 'rounded-xl';
    }
    if (props.rounded === 'md') {
        return 'rounded-lg';
    }
    return 'rounded-full';
});

const baseScale = computed(() => {
    if (naturalWidth.value === 0 || naturalHeight.value === 0) {
        return 1;
    }
    return Math.max(FRAME_WIDTH / naturalWidth.value, frameHeight.value / naturalHeight.value);
});

const effectiveScale = computed(() => baseScale.value * zoom.value);

const imageStyle = computed(() => {
    const width = naturalWidth.value * effectiveScale.value;
    const height = naturalHeight.value * effectiveScale.value;
    return {
        width: `${width}px`,
        height: `${height}px`,
        transform: `translate(calc(-50% + ${offsetX.value}px), calc(-50% + ${offsetY.value}px))`,
    };
});

function clampOffsets(): void {
    const scaledWidth = naturalWidth.value * effectiveScale.value;
    const scaledHeight = naturalHeight.value * effectiveScale.value;
    const maxOffsetX = Math.max(0, (scaledWidth - FRAME_WIDTH) / 2);
    const maxOffsetY = Math.max(0, (scaledHeight - frameHeight.value) / 2);
    offsetX.value = Math.min(maxOffsetX, Math.max(-maxOffsetX, offsetX.value));
    offsetY.value = Math.min(maxOffsetY, Math.max(-maxOffsetY, offsetY.value));
}

function revokeSource(): void {
    if (sourceUrl.value) {
        URL.revokeObjectURL(sourceUrl.value);
        sourceUrl.value = null;
    }
}

onBeforeUnmount(() => {
    revokeSource();
});

function triggerPick(): void {
    if (props.disabled || uploading.value) {
        return;
    }
    localError.value = null;
    fileInput.value?.click();
}

function onFileChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    target.value = '';

    if (!file) {
        return;
    }

    if (!file.type.startsWith('image/')) {
        const message = 'Pilih file gambar yang valid.';
        localError.value = message;
        emit('error', message);
        return;
    }

    revokeSource();
    const objectUrl = URL.createObjectURL(file);
    const img = new Image();
    img.onload = () => {
        naturalWidth.value = img.naturalWidth;
        naturalHeight.value = img.naturalHeight;
        sourceUrl.value = objectUrl;
        zoom.value = 1;
        offsetX.value = 0;
        offsetY.value = 0;
        cropOpen.value = true;
    };
    img.onerror = () => {
        URL.revokeObjectURL(objectUrl);
        const message = 'Gagal memuat gambar.';
        localError.value = message;
        emit('error', message);
    };
    img.src = objectUrl;
}

function onPointerDown(event: PointerEvent): void {
    dragging.value = true;
    dragStartX.value = event.clientX;
    dragStartY.value = event.clientY;
    dragOriginX.value = offsetX.value;
    dragOriginY.value = offsetY.value;
    (event.currentTarget as HTMLElement).setPointerCapture(event.pointerId);
}

function onPointerMove(event: PointerEvent): void {
    if (!dragging.value) {
        return;
    }
    offsetX.value = dragOriginX.value + (event.clientX - dragStartX.value);
    offsetY.value = dragOriginY.value + (event.clientY - dragStartY.value);
    clampOffsets();
}

function onPointerUp(event: PointerEvent): void {
    if (!dragging.value) {
        return;
    }
    dragging.value = false;
    (event.currentTarget as HTMLElement).releasePointerCapture(event.pointerId);
}

function onZoomInput(event: Event): void {
    zoom.value = Number((event.target as HTMLInputElement).value);
    clampOffsets();
}

function cancelCrop(): void {
    cropOpen.value = false;
    revokeSource();
}

async function applyCrop(): Promise<void> {
    if (!sourceUrl.value || uploading.value) {
        return;
    }

    uploading.value = true;
    localError.value = null;

    try {
        const img = new Image();
        img.src = sourceUrl.value;
        await new Promise<void>((resolve, reject) => {
            if (img.complete) {
                resolve();
            } else {
                img.onload = () => resolve();
                img.onerror = () => reject(new Error('Image load failed'));
            }
        });

        const outW = props.outputWidth;
        const outH = Math.round(outW / Math.max(props.aspectRatio, 0.2));
        const canvas = document.createElement('canvas');
        canvas.width = outW;
        canvas.height = outH;

        const ctx = canvas.getContext('2d');
        if (!ctx) {
            throw new Error('Canvas not supported');
        }

        const scale = effectiveScale.value;
        const scaledW = naturalWidth.value * scale;
        const scaledH = naturalHeight.value * scale;

        const imgLeftInFrame = FRAME_WIDTH / 2 + offsetX.value - scaledW / 2;
        const imgTopInFrame = frameHeight.value / 2 + offsetY.value - scaledH / 2;

        const srcX = Math.max(0, -imgLeftInFrame / scale);
        const srcY = Math.max(0, -imgTopInFrame / scale);
        const srcW = Math.min(naturalWidth.value - srcX, FRAME_WIDTH / scale);
        const srcH = Math.min(naturalHeight.value - srcY, frameHeight.value / scale);

        ctx.drawImage(img, srcX, srcY, srcW, srcH, 0, 0, outW, outH);

        const blob = await new Promise<Blob | null>((resolve) => {
            canvas.toBlob((result) => resolve(result), 'image/webp', 0.9);
        });

        if (!blob) {
            throw new Error('Gagal memproses gambar');
        }

        const formData = new FormData();
        formData.append('image', blob, 'cropped.webp');
        if (props.folder) {
            formData.append('folder', props.folder);
        }

        const payload = await http.post<{ url: string }>(props.uploadUrl, formData);
        emit('update:modelValue', payload.url);
        emit('uploaded', payload.url);
        cropOpen.value = false;
        revokeSource();
    } catch (exception) {
        const message = exception instanceof HttpError ? exception.firstError('image') : 'Gagal mengunggah gambar.';
        localError.value = message;
        emit('error', message);
    } finally {
        uploading.value = false;
    }
}

function removeImage(): void {
    if (props.disabled || uploading.value) {
        return;
    }
    localError.value = null;
    emit('update:modelValue', null);
}
</script>

<template>
    <div class="flex items-center gap-3">
        <div :class="['relative flex size-14 shrink-0 items-center justify-center overflow-hidden bg-muted text-base font-medium text-muted-foreground', roundedClass]">
            <img v-if="modelValue" :src="modelValue" alt="Preview" class="size-full object-cover" />
            <span v-else>{{ fallbackText }}</span>
        </div>

        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <Button type="button" variant="outline" size="sm" class="gap-1.5" :disabled="disabled || uploading" @click="triggerPick">
                    <PhSpinnerGap v-if="uploading" class="size-3.5 animate-spin" />
                    <PhCamera v-else weight="duotone" class="size-3.5" />
                    {{ modelValue ? 'Ganti foto' : 'Pilih foto' }}
                </Button>
                <Button v-if="modelValue" type="button" variant="ghost" size="sm" class="gap-1 text-destructive hover:text-destructive" :disabled="disabled || uploading" @click="removeImage">
                    <PhTrash weight="duotone" class="size-3.5" />
                    Hapus
                </Button>
            </div>
            <p v-if="localError" class="mt-1.5 text-xs text-destructive">{{ localError }}</p>
            <p v-else class="mt-1.5 text-[11px] text-muted-foreground">Format gambar, maksimal 5 MB.</p>
        </div>

        <input ref="fileInput" type="file" accept="image/*" class="hidden" @change="onFileChange" />

        <Dialog :open="cropOpen" @update:open="(val) => !val && cancelCrop()">
            <DialogContent class="sm:max-w-sm">
                <DialogHeader>
                    <DialogTitle>Sesuaikan foto</DialogTitle>
                    <DialogDescription>Geser dan perbesar gambar sesuai bingkai.</DialogDescription>
                </DialogHeader>

                <div class="flex flex-col items-center gap-4">
                    <div
                        class="relative flex h-72 w-full cursor-grab items-center justify-center overflow-hidden rounded-xl bg-black/90 select-none active:cursor-grabbing"
                        @pointerdown="onPointerDown"
                        @pointermove="onPointerMove"
                        @pointerup="onPointerUp"
                        @pointercancel="onPointerUp"
                    >
                        <img v-if="sourceUrl" :src="sourceUrl" alt="Crop preview" draggable="false" class="pointer-events-none absolute top-1/2 left-1/2 max-w-none" :style="imageStyle" />

                        <div
                            class="pointer-events-none relative z-10 border-2 border-white shadow-[0_0_0_9999px_rgba(0,0,0,0.55)]"
                            :class="rounded === 'full' && aspectRatio === 1 ? 'rounded-full' : 'rounded-lg'"
                            :style="{ width: `${FRAME_WIDTH}px`, height: `${frameHeight}px` }"
                        >
                            <div class="absolute inset-0 grid grid-cols-3 grid-rows-3 opacity-35">
                                <div class="border-r border-b border-white/70" />
                                <div class="border-r border-b border-white/70" />
                                <div class="border-b border-white/70" />
                                <div class="border-r border-b border-white/70" />
                                <div class="border-r border-b border-white/70" />
                                <div class="border-b border-white/70" />
                                <div class="border-r border-white/70" />
                                <div class="border-r border-white/70" />
                                <div />
                            </div>
                        </div>
                    </div>

                    <div class="flex w-full items-center gap-3 px-1">
                        <span class="text-xs text-muted-foreground">Zoom</span>
                        <input type="range" min="1" max="3" step="0.05" :value="zoom" class="h-1.5 w-full cursor-pointer accent-primary" @input="onZoomInput" />
                        <span class="w-9 text-right text-xs tabular-nums text-muted-foreground">{{ zoom.toFixed(1) }}x</span>
                    </div>
                </div>

                <DialogFooter>
                    <Button type="button" variant="outline" :disabled="uploading" @click="cancelCrop">Batal</Button>
                    <Button type="button" :disabled="uploading" @click="applyCrop">
                        <PhSpinnerGap v-if="uploading" class="mr-1.5 size-4 animate-spin" />
                        Terapkan
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
