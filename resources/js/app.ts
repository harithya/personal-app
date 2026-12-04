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

if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => {
        void navigator.serviceWorker.register('/sw.js').catch(() => {
            // PWA features degrade gracefully when registration fails.
        });
    });
}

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
