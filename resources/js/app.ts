import { createInertiaApp, router } from '@inertiajs/vue3';
import { defineAsyncComponent } from 'vue';
import { initializeTheme } from '@/composables/useAppearance';
import PublicLayout from '@/layouts/public/PublicLayout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'));
const AuthLayout = defineAsyncComponent(
    () => import('@/layouts/AuthLayout.vue'),
);
const SettingsLayout = defineAsyncComponent(
    () => import('@/layouts/settings/Layout.vue'),
);

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => title || appName,
    layout: (name) => {
        switch (true) {
            case name === 'Welcome':
                return null;
            case name.startsWith('public/'):
                return PublicLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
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

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();

// Sync browser tab favicon with uploaded site logo dynamically
let currentFaviconUrl: string | null = null;

function applyFavicon(logoUrl?: string | null): void {
    const target = logoUrl || '/favicon.ico';
    if (currentFaviconUrl === target) return;
    currentFaviconUrl = target;

    document
        .querySelectorAll<HTMLLinkElement>(
            'link[rel="icon"], link[rel="shortcut icon"], link[rel="apple-touch-icon"]',
        )
        .forEach((el) => el.remove());

    const href = logoUrl
        ? `${logoUrl}${logoUrl.includes('?') ? '&' : '?'}v=${Date.now()}`
        : '/favicon.ico';

    for (const rel of ['icon', 'shortcut icon', 'apple-touch-icon']) {
        const link = document.createElement('link');
        link.rel = rel;
        link.href = href;
        document.head.appendChild(link);
    }
}

router.on('success', (event) => {
    const logoUrl = (
        event.detail.page.props.site as { logo_url?: string | null } | undefined
    )?.logo_url;
    applyFavicon(logoUrl);

    const locale = event.detail.page.props.locale as string | undefined;
    if (locale) {
        document.documentElement.lang = locale;
    }
});
