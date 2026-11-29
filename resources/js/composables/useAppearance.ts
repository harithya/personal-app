import { computed, ref } from 'vue';

export type Appearance = 'light' | 'dark' | 'system';

const STORAGE_KEY = 'appearance';

function readStoredAppearance(): Appearance {
    if (typeof window === 'undefined') {
        return 'system';
    }

    try {
        const stored = window.localStorage.getItem(STORAGE_KEY);

        return stored === 'light' || stored === 'dark' || stored === 'system'
            ? stored
            : 'system';
    } catch {
        return 'system';
    }
}

function systemPrefersDark(): boolean {
    return (
        typeof window !== 'undefined' &&
        window.matchMedia('(prefers-color-scheme: dark)').matches
    );
}

function applyAppearance(value: Appearance): void {
    if (typeof document === 'undefined') {
        return;
    }

    const dark =
        value === 'dark' || (value === 'system' && systemPrefersDark());

    document.documentElement.classList.toggle('dark', dark);
    document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
}

const appearance = ref<Appearance>(readStoredAppearance());
const systemDark = ref(systemPrefersDark());

function setAppearance(value: Appearance): void {
    appearance.value = value;

    if (typeof window !== 'undefined') {
        try {
            window.localStorage.setItem(STORAGE_KEY, value);
        } catch {
            // Storage can be unavailable (private mode); the theme still applies.
        }
    }

    applyAppearance(value);
}

// Keep "system" mode in sync while the OS theme changes.
if (typeof window !== 'undefined') {
    window
        .matchMedia('(prefers-color-scheme: dark)')
        .addEventListener('change', (event) => {
            systemDark.value = event.matches;

            if (appearance.value === 'system') {
                applyAppearance('system');
            }
        });
}

/** Apply the persisted theme on boot; the inline head script prevents the flash. */
export function initializeAppearance(): void {
    appearance.value = readStoredAppearance();
    systemDark.value = systemPrefersDark();
    applyAppearance(appearance.value);
}

export function useAppearance() {
    const resolvedAppearance = computed<'light' | 'dark'>(() =>
        appearance.value === 'system'
            ? systemDark.value
                ? 'dark'
                : 'light'
            : appearance.value,
    );

    return {
        appearance,
        resolvedAppearance,
        updateAppearance: setAppearance,
    };
}
