import { computed, ref } from 'vue';

export type NotificationSettings = {
    sound: boolean;
    title: boolean;
    desktop: boolean;
};

const STORAGE_KEY = 'notification-settings';

const DEFAULT_SETTINGS: NotificationSettings = {
    sound: true,
    title: true,
    desktop: false,
};

function readStoredSettings(): NotificationSettings {
    if (typeof window === 'undefined') {
        return { ...DEFAULT_SETTINGS };
    }

    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);

        if (raw === null) {
            return { ...DEFAULT_SETTINGS };
        }

        const parsed = JSON.parse(raw) as Partial<NotificationSettings>;

        return {
            sound:
                typeof parsed.sound === 'boolean'
                    ? parsed.sound
                    : DEFAULT_SETTINGS.sound,
            title:
                typeof parsed.title === 'boolean'
                    ? parsed.title
                    : DEFAULT_SETTINGS.title,
            desktop:
                typeof parsed.desktop === 'boolean'
                    ? parsed.desktop
                    : DEFAULT_SETTINGS.desktop,
        };
    } catch {
        return { ...DEFAULT_SETTINGS };
    }
}

const settings = ref<NotificationSettings>(readStoredSettings());

const desktopSupported = computed(
    () => typeof window !== 'undefined' && 'Notification' in window,
);

function persist(): void {
    if (typeof window === 'undefined') {
        return;
    }

    try {
        window.localStorage.setItem(
            STORAGE_KEY,
            JSON.stringify(settings.value),
        );
    } catch {
        // Storage can be unavailable (private mode); the setting still applies.
    }
}

function updateSettings(patch: Partial<NotificationSettings>): void {
    settings.value = { ...settings.value, ...patch };
    persist();
}

async function setDesktopNotifications(enabled: boolean): Promise<boolean> {
    if (!enabled) {
        updateSettings({ desktop: false });

        return true;
    }

    if (!desktopSupported.value) {
        return false;
    }

    if (Notification.permission === 'default') {
        const permission = await Notification.requestPermission();

        if (permission !== 'granted') {
            return false;
        }
    }

    if (Notification.permission !== 'granted') {
        return false;
    }

    updateSettings({ desktop: true });

    return true;
}

export function useNotificationSettings() {
    return {
        settings,
        desktopSupported,
        updateSettings,
        setDesktopNotifications,
    };
}

export { settings as notificationSettings };
