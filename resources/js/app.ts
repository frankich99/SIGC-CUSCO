import { createInertiaApp, http, router } from '@inertiajs/vue3';
import { defineAsyncComponent } from 'vue';
import { initializeTheme } from '@/composables/useAppearance';
import { loadBranding } from '@/composables/useBranding';
import { setupInertiaFlashListener } from '@/lib/notify';

const AppLayout = defineAsyncComponent(() => import('@/layouts/AppLayout.vue'));
const AuthLayout = defineAsyncComponent(
    () => import('@/layouts/AuthLayout.vue'),
);
const SettingsLayout = defineAsyncComponent(
    () => import('@/layouts/settings/Layout.vue'),
);

const appName = import.meta.env.VITE_APP_NAME || 'SIGC-MDSJ';

function obtenerMetaContenido(nombre: string): string {
    if (typeof document === 'undefined') {
        return '';
    }

    return (
        document.querySelector<HTMLMetaElement>(`meta[name="${nombre}"]`)
            ?.content ?? ''
    );
}

function sincronizarTokenCsrf(token: unknown): void {
    if (
        typeof document === 'undefined' ||
        typeof token !== 'string' ||
        !token
    ) {
        return;
    }

    const meta = document.querySelector<HTMLMetaElement>(
        'meta[name="csrf-token"]',
    );

    if (meta) {
        meta.content = token;
    }
}

http.onRequest((config) => {
    const tokenCsrf = obtenerMetaContenido('csrf-token');

    if (tokenCsrf) {
        const cabeceras = { ...config.headers };
        const yaTieneCsrf = Object.keys(cabeceras).some(
            (clave) => clave.toLowerCase() === 'x-csrf-token',
        );

        if (!yaTieneCsrf) {
            cabeceras['X-CSRF-TOKEN'] = tokenCsrf;
        }

        return {
            ...config,
            headers: cabeceras,
        };
    }

    return config;
});

router.on('navigate', (event) => {
    sincronizarTokenCsrf(event.detail.page.props.csrf_token);
});

router.on('success', (event) => {
    sincronizarTokenCsrf(event.detail.page.props.csrf_token);
});

const cspNonce = obtenerMetaContenido('csp-nonce') || undefined;

void createInertiaApp({
    nonce: cspNonce,
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'Bienvenida':
            case name.startsWith('certificados/'):
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return null;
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

// This will load and apply customized institutional branding / colors...
loadBranding();

// This will listen for flash notifications and SweetAlert toasts from the server...
setupInertiaFlashListener();
