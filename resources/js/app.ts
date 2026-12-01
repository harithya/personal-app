import { createInertiaApp } from '@inertiajs/vue3';
import { initializeAppearance } from '@/composables/useAppearance';

function resolveAppName(): string {
    if (typeof document !== 'undefined') {
        const meta = document.querySelector<HTMLMetaElement>(
            'meta[name="app-name"]',
        );

        if (meta?.content) {
            return meta.content;
        }
    }

    return import.meta.env.VITE_APP_NAME || 'Laravel';
}

const appName = resolveAppName();

initializeAppearance();

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#4B5563',
    },
});
