import { router } from '@inertiajs/vue3';
import {
    nextTick,
    onBeforeUnmount,
    onMounted,
    readonly,
    ref,
    watch,
    type WatchStopHandle,
} from 'vue';
import { notificationSettings } from '@/composables/useNotificationSettings';

export type NotificationState = {
    unread_total: number;
    latest_unread_id: number | null;
    latest_unread_at: string | null;
    latest_incoming_id: number | null;
    latest_incoming_at: string | null;
};

const TITLE = 'WhatsApp';
const BEEP_FREQUENCIES = [880, 660];
const MAX_SEEN_IDS = 200;

const unreadCount = ref(0);

let initialized = false;
let highWaterAt = 0;
const seenIds = new Set<number>();

let activeConsumers = 0;
let audioContext: AudioContext | null = null;
let stopSettingsWatch: WatchStopHandle | null = null;
let stopNavigateListener: (() => void) | null = null;
let stopSuccessListener: (() => void) | null = null;

function appName(): string {
    if (typeof document === 'undefined') {
        return TITLE;
    }

    const meta = document.querySelector<HTMLMetaElement>(
        'meta[name="app-name"]',
    );

    return meta?.content.trim() || TITLE;
}

function parseTimestamp(value: string | null): number {
    if (!value) {
        return 0;
    }

    const time = new Date(value).getTime();

    return Number.isNaN(time) ? 0 : time;
}

function rememberId(id: number | null): void {
    if (id === null) {
        return;
    }

    seenIds.add(id);

    while (seenIds.size > MAX_SEEN_IDS) {
        const oldest = seenIds.values().next().value;

        if (oldest === undefined) {
            break;
        }

        seenIds.delete(oldest);
    }
}

function syncTitle(count: number): void {
    if (typeof document === 'undefined') {
        return;
    }

    const clean = document.title.replace(/^\(\d+\)\s+/, '').trim() || appName();
    const target =
        notificationSettings.value.title && count > 0
            ? `(${count}) ${clean}`
            : clean;

    if (document.title !== target) {
        document.title = target;
    }
}

function resumeAudio(): void {
    if (audioContext !== null && audioContext.state === 'suspended') {
        void audioContext.resume().catch(() => {});
    }
}

function unlockAudio(): void {
    if (audioContext !== null) {
        resumeAudio();

        return;
    }

    const Audio = window.AudioContext;

    if (Audio === undefined) {
        return;
    }

    audioContext = new Audio();
    resumeAudio();
}

async function playBeep(): Promise<void> {
    if (!notificationSettings.value.sound || audioContext === null) {
        return;
    }

    if (audioContext.state === 'suspended') {
        try {
            await audioContext.resume();
        } catch {
            return;
        }
    }

    if (audioContext.state !== 'running') {
        return;
    }

    const start = audioContext.currentTime;

    BEEP_FREQUENCIES.forEach((frequency, index) => {
        const oscillator = audioContext!.createOscillator();
        const gain = audioContext!.createGain();
        const at = start + index * 0.14;

        oscillator.type = 'sine';
        oscillator.frequency.value = frequency;

        gain.gain.setValueAtTime(0.0001, at);
        gain.gain.exponentialRampToValueAtTime(0.16, at + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, at + 0.24);

        oscillator.connect(gain);
        gain.connect(audioContext!.destination);

        oscillator.start(at);
        oscillator.stop(at + 0.26);
    });
}

async function showDesktopNotification(count: number): Promise<void> {
    if (!notificationSettings.value.desktop || !document.hidden) {
        return;
    }

    if (
        typeof Notification === 'undefined' ||
        Notification.permission !== 'granted'
    ) {
        return;
    }

    const title = 'Pesan baru';
    const body =
        count === 1
            ? 'Ada 1 pesan baru di WhatsApp.'
            : `Ada ${count} pesan baru di WhatsApp.`;

    if ('serviceWorker' in navigator) {
        try {
            const registration =
                await navigator.serviceWorker.getRegistration();

            if (registration?.active) {
                const options: NotificationOptions & { renotify?: boolean } = {
                    body,
                    tag: 'whatsapp-unread',
                    renotify: true,
                    icon: '/icons/icon-192.png',
                    badge: '/icons/icon-192.png',
                    data: { url: '/app/whatsapp' },
                };

                await registration.showNotification(title, options);

                return;
            }
        } catch {
            // Fall back to window.Notification if the service worker cannot display it.
        }
    }

    try {
        const notification = new Notification(title, {
            body,
            tag: 'whatsapp-unread',
            icon: '/icons/icon-192.png',
        });

        notification.onclick = (): void => {
            window.focus();
            notification.close();
        };
    } catch {
        // Ignore when browser blocks direct Notification constructor.
    }
}

export function syncNotificationState(
    state: NotificationState,
    options: { silent?: boolean } = {},
): void {
    unreadCount.value = Math.max(0, state.unread_total);
    syncTitle(unreadCount.value);

    const incomingAt = parseTimestamp(state.latest_incoming_at);
    const unreadAt = parseTimestamp(state.latest_unread_at);

    if (!initialized) {
        initialized = true;
        highWaterAt = Math.max(incomingAt, unreadAt);
        rememberId(state.latest_incoming_id);
        rememberId(state.latest_unread_id);

        return;
    }

    const hasNewMessage =
        !options.silent &&
        state.unread_total > 0 &&
        state.latest_unread_id !== null &&
        !seenIds.has(state.latest_unread_id) &&
        unreadAt >= highWaterAt;

    if (hasNewMessage) {
        void playBeep();
        void showDesktopNotification(state.unread_total);
    }

    highWaterAt = Math.max(highWaterAt, incomingAt, unreadAt);
    rememberId(state.latest_incoming_id);
    rememberId(state.latest_unread_id);
}

export function setLocalUnreadTotal(count: number): void {
    unreadCount.value = Math.max(0, count);
    syncTitle(unreadCount.value);
}

function onVisibilityChange(): void {
    if (!document.hidden) {
        resumeAudio();
    }
}

function syncTitleAfterNavigation(): void {
    void nextTick(() => syncTitle(unreadCount.value));
}

export function useGlobalChatNotifications() {
    onMounted(() => {
        activeConsumers += 1;

        if (activeConsumers === 1) {
            window.addEventListener('pointerdown', unlockAudio, { once: true });
            window.addEventListener('keydown', unlockAudio, { once: true });
            document.addEventListener('visibilitychange', onVisibilityChange);

            stopSettingsWatch = watch(
                notificationSettings,
                () => syncTitle(unreadCount.value),
                { deep: true },
            );

            stopNavigateListener = router.on(
                'navigate',
                syncTitleAfterNavigation,
            );
            stopSuccessListener = router.on(
                'success',
                syncTitleAfterNavigation,
            );
        }

        syncTitle(unreadCount.value);
    });

    onBeforeUnmount(() => {
        activeConsumers = Math.max(0, activeConsumers - 1);

        if (activeConsumers === 0) {
            window.removeEventListener('pointerdown', unlockAudio);
            window.removeEventListener('keydown', unlockAudio);
            document.removeEventListener('visibilitychange', onVisibilityChange);

            stopSettingsWatch?.();
            stopSettingsWatch = null;

            stopNavigateListener?.();
            stopNavigateListener = null;

            stopSuccessListener?.();
            stopSuccessListener = null;

            if (audioContext !== null) {
                void audioContext.close();
                audioContext = null;
            }

            syncTitle(0);
        }
    });

    return { unreadCount: readonly(unreadCount) };
}
