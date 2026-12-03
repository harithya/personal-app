import { onBeforeUnmount, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';

const EDITABLE_TAGS = new Set(['INPUT', 'TEXTAREA', 'SELECT']);

/**
 * Leave a settings subpage when Escape is pressed, but let dialogs and form
 * fields handle the key first.
 */
export function useEscapeNavigation(url: string) {
    function onKeydown(event: KeyboardEvent): void {
        if (event.key !== 'Escape' || event.defaultPrevented) {
            return;
        }

        if (event.metaKey || event.ctrlKey || event.altKey || event.shiftKey) {
            return;
        }

        const target = event.target;

        if (
            target instanceof HTMLElement &&
            (target.isContentEditable || EDITABLE_TAGS.has(target.tagName))
        ) {
            return;
        }

        if (
            document.querySelector(
                '[role="dialog"][data-state="open"], [role="alertdialog"][data-state="open"]',
            ) !== null
        ) {
            return;
        }

        router.visit(url);
    }

    onMounted(() => window.addEventListener('keydown', onKeydown));
    onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
}
