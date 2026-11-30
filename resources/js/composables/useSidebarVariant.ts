import { ref } from 'vue';

export type SidebarVariant = 'sidebar' | 'floating' | 'inset';

const STORAGE_KEY = 'sidebar-variant';
const VALID_VARIANTS: SidebarVariant[] = ['sidebar', 'floating', 'inset'];
const DEFAULT_VARIANT: SidebarVariant = 'inset';

function readStoredSidebarVariant(): SidebarVariant {
    if (typeof window === 'undefined') {
        return DEFAULT_VARIANT;
    }

    try {
        const stored = window.localStorage.getItem(
            STORAGE_KEY,
        ) as SidebarVariant | null;

        return stored && VALID_VARIANTS.includes(stored)
            ? stored
            : DEFAULT_VARIANT;
    } catch {
        return DEFAULT_VARIANT;
    }
}

const sidebarVariant = ref<SidebarVariant>(readStoredSidebarVariant());

function setSidebarVariant(value: SidebarVariant): void {
    sidebarVariant.value = value;

    if (typeof window !== 'undefined') {
        try {
            window.localStorage.setItem(STORAGE_KEY, value);
        } catch {
            // Storage can be unavailable (private mode); the variant still applies.
        }
    }
}

export function useSidebarVariant() {
    return {
        sidebarVariant,
        updateSidebarVariant: setSidebarVariant,
    };
}
