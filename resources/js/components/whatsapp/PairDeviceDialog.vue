<script setup lang="ts">
import { CheckCircle2, Loader2, RefreshCw, Smartphone, TriangleAlert } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Skeleton } from '@/components/ui/skeleton';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { usePairingPoll } from '@/composables/usePairingPoll';
import { HttpError, http } from '@/lib/http';
import { pair, qr, store } from '@/routes/app/whatsapp/devices';
import type { PairingCodePayload, PairingQrPayload, WhatsAppDevice, WhatsAppDevicePayload } from '@/types/whatsapp';

const props = withDefaults(
    defineProps<{
        open?: boolean;
        device?: WhatsAppDevice | null;
    }>(),
    {
        open: false,
        device: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
    created: [device: WhatsAppDevice];
    connected: [device: WhatsAppDevice];
}>();

const isOpen = computed({
    get: () => props.open,
    set: (value: boolean) => emit('update:open', value),
});

const step = ref<'name' | 'pair'>('name');
const name = ref('');
const nameError = ref<string | null>(null);
const isCreating = ref(false);
const createdDevice = ref<WhatsAppDevice | null>(null);

const qrDataUrl = ref<string | null>(null);
const qrError = ref<string | null>(null);
const isQrLoading = ref(false);
const secondsLeft = ref(0);

const phone = ref('');
const pairCode = ref<string | null>(null);
const pairError = ref<string | null>(null);
const isPairing = ref(false);

const target = computed<WhatsAppDevice | null>(() => props.device ?? createdDevice.value);
const isExistingDevice = computed(() => props.device !== null);

const { start: startPoll, stop: stopPoll } = usePairingPoll((device) => {
    emit('connected', device);
    emit('update:open', false);
});

let countdown: ReturnType<typeof setInterval> | null = null;

function stopCountdown(): void {
    if (countdown !== null) {
        clearInterval(countdown);
        countdown = null;
    }
}

function describeError(exception: unknown): string {
    return exception instanceof HttpError ? exception.firstError() : 'Terjadi kesalahan. Coba lagi.';
}

function reset(): void {
    stopCountdown();
    stopPoll();

    step.value = props.device ? 'pair' : 'name';
    name.value = '';
    nameError.value = null;
    isCreating.value = false;
    createdDevice.value = null;

    qrDataUrl.value = null;
    qrError.value = null;
    isQrLoading.value = false;
    secondsLeft.value = 0;

    phone.value = '';
    pairCode.value = null;
    pairError.value = null;
    isPairing.value = false;

    if (props.device) {
        void loadQr();
    }
}

watch(
    () => props.open,
    (open) => {
        if (open) {
            reset();
        } else {
            stopCountdown();
            stopPoll();
        }
    },
);

onBeforeUnmount(stopCountdown);

function startCountdown(): void {
    stopCountdown();

    countdown = setInterval(() => {
        secondsLeft.value = Math.max(0, secondsLeft.value - 1);

        if (secondsLeft.value === 0) {
            stopCountdown();

            if (props.open && qrDataUrl.value !== null) {
                void loadQr();
            }
        }
    }, 1000);
}

async function createDevice(): Promise<void> {
    if (name.value.trim() === '') {
        nameError.value = 'Nama perangkat wajib diisi.';

        return;
    }

    isCreating.value = true;
    nameError.value = null;

    try {
        const { device } = await http.post<WhatsAppDevicePayload>(store().url, { name: name.value.trim() });

        createdDevice.value = device;
        step.value = 'pair';
        emit('created', device);

        await loadQr();
    } catch (exception) {
        nameError.value = describeError(exception);
    } finally {
        isCreating.value = false;
    }
}

async function loadQr(): Promise<void> {
    const device = target.value;

    if (!device || isQrLoading.value) {
        return;
    }

    isQrLoading.value = true;
    qrError.value = null;

    try {
        const payload = await http.post<PairingQrPayload>(qr(device.gowa_device_id).url);

        qrDataUrl.value = payload.qr_data_url;
        secondsLeft.value = payload.expires_in;
        startCountdown();
        startPoll(device.gowa_device_id);
    } catch (exception) {
        qrError.value = describeError(exception);
    } finally {
        isQrLoading.value = false;
    }
}

async function requestPairing(): Promise<void> {
    const device = target.value;

    if (!device) {
        return;
    }

    const normalized = phone.value.trim();

    if (!/^\+?[0-9]{1,15}$/.test(normalized)) {
        pairError.value = 'Nomor telepon hanya boleh angka dan kode negara, contoh 6281234567890.';

        return;
    }

    isPairing.value = true;
    pairError.value = null;

    try {
        const payload = await http.post<PairingCodePayload>(pair(device.gowa_device_id).url, { phone: normalized });

        pairCode.value = payload.pair_code;
        startPoll(device.gowa_device_id);
    } catch (exception) {
        pairError.value = describeError(exception);
    } finally {
        isPairing.value = false;
    }
}
</script>

<template>
    <Dialog v-model:open="isOpen">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ isExistingDevice ? `Hubungkan ${device?.name}` : 'Tambah channel WhatsApp' }}</DialogTitle>
                <DialogDescription>
                    {{
                        isExistingDevice
                            ? 'Pilih QR code atau kode pairing untuk menautkan perangkat ini.'
                            : 'Setiap channel tersimpan sebagai perangkat sendiri. Kamu bisa menautkan beberapa nomor sekaligus.'
                    }}
                </DialogDescription>
            </DialogHeader>

            <div v-if="step === 'name'" class="flex flex-col gap-3">
                <div class="flex flex-col gap-1.5">
                    <Label for="device-name" class="text-xs font-medium">Nama perangkat</Label>
                    <Input id="device-name" v-model="name" placeholder="Pribadi, Kantor, Jualan" @keydown.enter="createDevice" />
                    <p v-if="nameError" class="flex items-center gap-1.5 text-xs text-destructive">
                        <TriangleAlert class="size-3.5" />
                        {{ nameError }}
                    </p>
                </div>
                <Button type="button" size="sm" class="w-full" :disabled="isCreating" @click="createDevice">
                    <Loader2 v-if="isCreating" class="animate-spin" />
                    Lanjutkan
                </Button>
                <p class="text-xs text-muted-foreground">Nama dipakai untuk membedakan channel di daftar perangkat.</p>
            </div>

            <Tabs v-else default-value="qr" class="flex-col gap-4">
                <TabsList class="grid w-full grid-cols-2">
                    <TabsTrigger value="qr">QR code</TabsTrigger>
                    <TabsTrigger value="code">Kode pairing</TabsTrigger>
                </TabsList>

                <TabsContent value="qr" class="flex flex-col items-center gap-4">
                    <div class="flex size-[224px] items-center justify-center rounded-xl border bg-white p-3">
                        <img v-if="qrDataUrl" :src="qrDataUrl" alt="QR code WhatsApp" class="size-full object-contain" />
                        <Skeleton v-else-if="isQrLoading" class="size-full rounded-md" />
                        <Button v-else variant="outline" size="sm" type="button" @click="loadQr">Muat QR code</Button>
                    </div>
                    <p v-if="qrError" class="flex items-center gap-1.5 text-center text-xs text-destructive">
                        <TriangleAlert class="size-3.5 shrink-0" />
                        {{ qrError }}
                    </p>
                    <p class="text-center text-xs text-muted-foreground">
                        Buka WhatsApp di HP → <span class="font-medium text-foreground">Setelan</span> → <span class="font-medium text-foreground">Perangkat tertaut</span> →
                        <span class="font-medium text-foreground">Tautkan perangkat</span>
                    </p>
                    <div class="flex w-full items-center justify-between gap-2 rounded-lg border px-3 py-2">
                        <span class="flex items-center gap-2 text-xs text-muted-foreground">
                            <RefreshCw class="size-3.5" />
                            {{ secondsLeft > 0 ? `QR diperbarui dalam ${secondsLeft} detik` : 'QR kedaluwarsa' }}
                        </span>
                        <Button variant="outline" size="sm" type="button" :disabled="isQrLoading" @click="loadQr">
                            <RefreshCw />
                            Muat ulang
                        </Button>
                    </div>
                </TabsContent>

                <TabsContent value="code" class="flex flex-col gap-3">
                    <div v-if="pairCode" class="flex flex-col items-center gap-2 rounded-xl border bg-muted/40 p-4">
                        <span class="flex items-center gap-1.5 text-xs text-muted-foreground">
                            <CheckCircle2 class="size-3.5 text-primary" />
                            Masukkan kode ini di HP
                        </span>
                        <p class="font-mono text-2xl font-semibold tracking-[0.3em]">{{ pairCode }}</p>
                    </div>
                    <template v-else>
                        <div class="flex flex-col gap-1.5">
                            <Label for="pairing-phone" class="text-xs font-medium">Nomor WhatsApp</Label>
                            <Input id="pairing-phone" v-model="phone" placeholder="628123456789" inputmode="tel" @keydown.enter="requestPairing" />
                        </div>
                        <Button type="button" size="sm" class="w-full" :disabled="isPairing" @click="requestPairing">
                            <Loader2 v-if="isPairing" class="animate-spin" />
                            Minta kode pairing
                        </Button>
                        <p v-if="pairError" class="flex items-center gap-1.5 text-xs text-destructive">
                            <TriangleAlert class="size-3.5 shrink-0" />
                            {{ pairError }}
                        </p>
                    </template>
                    <p class="text-xs text-muted-foreground">Di HP pilih <span class="font-medium text-foreground">Tautkan dengan nomor telepon</span>, lalu masukkan 8 karakter yang muncul.</p>
                </TabsContent>
            </Tabs>

            <DialogFooter class="flex items-center justify-between gap-2 sm:justify-between">
                <span class="flex items-center gap-1.5 text-xs text-muted-foreground">
                    <Smartphone class="size-3.5" />
                    Menunggu koneksi dari HP
                </span>
                <Button variant="outline" type="button" @click="isOpen = false">Tutup</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
