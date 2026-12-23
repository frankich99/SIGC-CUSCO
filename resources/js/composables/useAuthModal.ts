import { router } from '@inertiajs/vue3';
import {
    type MaybeRefOrGetter,
    onMounted,
    onUnmounted,
    ref,
    toValue,
    watch,
} from 'vue';

// Estado reactivo singleton global para los modales de autenticación
const isLoginModalOpen = ref(false);
const isRegisterModalOpen = ref(false);
let mountedModalHosts = 0;

export function registerModalHost(): void {
    mountedModalHosts += 1;
}

export function unregisterModalHost(): void {
    mountedModalHosts = Math.max(0, mountedModalHosts - 1);
}

/**
 * Registra el layout o página actual como anfitrión de los modales de
 * autenticación mientras el usuario sea invitado (`enabled === true`),
 * permitiendo interceptar enlaces `/login` y `/register` desde el primer clic
 * incluso antes de montar los chunks diferidos de `LoginModal`/`RegisterModal`.
 */
export function useAuthModalHost(
    enabled: MaybeRefOrGetter<boolean> = true,
): void {
    let isRegistered = false;

    function syncHost(shouldRegister: boolean): void {
        if (shouldRegister && !isRegistered) {
            registerModalHost();
            isRegistered = true;
        } else if (!shouldRegister && isRegistered) {
            unregisterModalHost();
            isRegistered = false;
        }
    }

    onMounted(() => {
        syncHost(Boolean(toValue(enabled)));
    });

    watch(
        () => Boolean(toValue(enabled)),
        (shouldRegister) => {
            syncHost(shouldRegister);
        },
    );

    onUnmounted(() => {
        syncHost(false);
    });
}

export function useAuthModal() {
    function openLogin() {
        isRegisterModalOpen.value = false;
        isLoginModalOpen.value = true;
    }

    function openRegister() {
        isLoginModalOpen.value = false;
        isRegisterModalOpen.value = true;
    }

    function switchToRegister() {
        isLoginModalOpen.value = false;
        isRegisterModalOpen.value = true;
    }

    function switchToLogin() {
        isRegisterModalOpen.value = false;
        isLoginModalOpen.value = true;
    }

    function closeAuthModals() {
        isLoginModalOpen.value = false;
        isRegisterModalOpen.value = false;
    }

    return {
        isLoginModalOpen,
        isRegisterModalOpen,
        openLogin,
        openRegister,
        switchToRegister,
        switchToLogin,
        closeAuthModals,
    };
}

// Inicializar escuchas globales en el navegador
if (typeof window !== 'undefined') {
    const ventanaConModales = window as Window & {
        openLoginModal?: () => void;
        openRegisterModal?: () => void;
    };

    // Exponer helpers en window para disparadores globales
    ventanaConModales.openLoginModal = () => {
        isRegisterModalOpen.value = false;
        isLoginModalOpen.value = true;
    };

    ventanaConModales.openRegisterModal = () => {
        isLoginModalOpen.value = false;
        isRegisterModalOpen.value = true;
    };

    // Revisar hash o query params al cargar la página
    function checkUrlAuthIntent() {
        try {
            const hash = window.location.hash.toLowerCase();
            const search = new URLSearchParams(window.location.search);
            const authParam = search.get('auth') || search.get('modal');

            if (
                hash === '#login' ||
                authParam === 'login' ||
                search.has('login')
            ) {
                isRegisterModalOpen.value = false;
                isLoginModalOpen.value = true;
            } else if (
                hash === '#register' ||
                authParam === 'register' ||
                search.has('register')
            ) {
                isLoginModalOpen.value = false;
                isRegisterModalOpen.value = true;
            }
        } catch {
            // Silencioso
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', checkUrlAuthIntent, {
            once: true,
        });
    } else {
        setTimeout(checkUrlAuthIntent, 50);
    }

    window.addEventListener('hashchange', checkUrlAuthIntent);

    // Cerrar modales automáticamente al completar cualquier navegación Inertia y evaluar intención en URL
    router.on('navigate', () => {
        isLoginModalOpen.value = false;
        isRegisterModalOpen.value = false;
        checkUrlAuthIntent();
    });

    // Interceptor global para enlaces hacia /login y /register en el portal público
    document.addEventListener(
        'click',
        (event: MouseEvent) => {
            // Solo interceptar si existe al menos un modal de autenticación montado en la vista actual
            if (mountedModalHosts <= 0) return;

            // Ignorar clics con modificadores (Ctrl, Cmd, Shift, etc.) o clic derecho/central
            if (
                event.defaultPrevented ||
                event.button !== 0 ||
                event.ctrlKey ||
                event.metaKey ||
                event.shiftKey ||
                event.altKey
            ) {
                return;
            }

            const target = (event.target as HTMLElement)?.closest('a');
            if (!target) return;

            if (target.hasAttribute('download')) return;

            const linkTarget = target.getAttribute('target');
            if (linkTarget && linkTarget !== '_self') return;

            const href = target.getAttribute('href');
            if (!href || href.startsWith('#')) return;

            let parsedUrl: URL;
            try {
                parsedUrl = new URL(href, window.location.origin);
            } catch {
                return;
            }

            if (parsedUrl.origin !== window.location.origin) return;

            const pathname = parsedUrl.pathname;

            // Si el enlace apunta exactamente a /login
            if (pathname === '/login') {
                // Si la URL actual ya es /login, permitir comportamiento normal
                if (window.location.pathname === '/login') return;

                event.preventDefault();
                event.stopPropagation();
                isRegisterModalOpen.value = false;
                isLoginModalOpen.value = true;
            }
            // Si el enlace apunta exactamente a /register
            else if (pathname === '/register') {
                // Si la URL actual ya es /register, permitir comportamiento normal
                if (window.location.pathname === '/register') return;

                event.preventDefault();
                event.stopPropagation();
                isLoginModalOpen.value = false;
                isRegisterModalOpen.value = true;
            }
        },
        true, // Capture phase para interceptar antes de la navegación de Inertia
    );
}
