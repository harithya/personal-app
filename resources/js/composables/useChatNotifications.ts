import { onBeforeUnmount, onMounted, watch, type Ref } from 'vue';
import { notificationSettings } from '@/composables/useNotificationSettings';

const TITLE = 'WhatsApp';
const BEEP_FREQUENCIES = [880, 660];

export function useChatNotifications(
    unread: Ref<number>,
    context: Ref<string | null>,
) {
    let previous = unread.value;
    let suppressUntil = 0;
    let audioContext: AudioContext | null = null;

    function appName(): string {
        const meta = document.querySelector('meta[name="app-name"]');

        return meta?.getAttribute('content')?.trim() || TITLE;
    }

    function syncTitle(count: number): void {
        document.title =
            notificationSettings.value.title && count > 0
                ? `(${count}) ${appName()}`
                : appName();
    }

    function unlockAudio(): void {
        if (audioContext !== null) {
            if (audioContext.state === 'suspended') {
                void audioContext.resume();
            }

            return;
        }

        const Audio = window.AudioContext;

        if (Audio === undefined) {
            return;
        }

        audioContext = new Audio();

        if (audioContext.state === 'suspended') {
            void audioContext.resume();
        }
    }

    function playBeep(): void {
        if (!notificationSettings.value.sound) {
            return;
        }

        if (audioContext === null || audioContext.state !== 'running') {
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

    function showDesktopNotification(count: number): void {
        if (!notificationSettings.value.desktop || !document.hidden) {
            return;
        }

        if (
            typeof Notification === 'undefined' ||
            Notification.permission !== 'granted'
        ) {
            return;
        }

        try {
            const notification = new Notification('Pesan baru', {
                body:
                    count === 1
                        ? 'Ada 1 pesan baru di WhatsApp.'
                        : `Ada ${count} pesan baru di WhatsApp.`,
                tag: 'whatsapp-unread',
            });

            notification.onclick = (): void => {
                window.focus();
                notification.close();
            };
        } catch {
            // Some browsers block notifications outside a service worker.
        }
    }

    // Switching device swaps the whole chat list; that is not an incoming
    // message, so skip the alert right after the context changes.
    watch(
        context,
        () => {
            previous = unread.value;
            suppressUntil = Date.now() + 1500;
            syncTitle(unread.value);
        },
        { flush: 'sync' },
    );

    watch(notificationSettings, () => syncTitle(unread.value), { deep: true });

    watch(
        unread,
        (count) => {
            syncTitle(count);

            if (count > previous && Date.now() >= suppressUntil) {
                playBeep();
                showDesktopNotification(count);
            }

            previous = count;
        },
        { immediate: true },
    );

    function onVisibilityChange(): void {
        if (!document.hidden) {
            unlockAudio();
        }
    }

    onMounted(() => {
        window.addEventListener('pointerdown', unlockAudio, { once: true });
        window.addEventListener('keydown', unlockAudio, { once: true });
        document.addEventListener('visibilitychange', onVisibilityChange);
    });

    onBeforeUnmount(() => {
        window.removeEventListener('pointerdown', unlockAudio);
        window.removeEventListener('keydown', unlockAudio);
        document.removeEventListener('visibilitychange', onVisibilityChange);

        if (audioContext !== null) {
            void audioContext.close();
            audioContext = null;
        }

        document.title = appName();
    });
}
