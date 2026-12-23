import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import type { FlashToast } from '@/types/ui';

export type ToastIcon = 'success' | 'error' | 'warning' | 'info' | 'question';
export type ToastPosition =
    | 'top-end'
    | 'top-start'
    | 'top-center'
    | 'bottom-end'
    | 'bottom-start'
    | 'bottom-center'
    | 'center';

export interface ToastOptions {
    id?: string | number;
    icon?: ToastIcon;
    title: string;
    text?: string;
    position?: ToastPosition;
    timer?: number;
    timerProgressBar?: boolean;
    showConfirmButton?: boolean;
}

export interface ActiveToast extends ToastOptions {
    id: number;
    icon: ToastIcon;
    position: ToastPosition;
    timer: number;
    timerProgressBar: boolean;
    remaining: number;
    createdAt: number;
}

// Estado reactivo global compartido de toasts: garantiza MÁXIMO 1 toast activo
export const activeToasts = ref<ActiveToast[]>([]);

let toastCounter = 0;
let lastProcessedFlash: string | null = null;
let currentTimerId: ReturnType<typeof setTimeout> | null = null;
let lastToastSignature: string = '';
let lastToastTimestamp: number = 0;

export function addToast(options: ToastOptions | string): number {
    const opts: ToastOptions =
        typeof options === 'string' ? { title: options } : options;
    const title = (opts.title || '').trim();
    const text = (opts.text || '').trim();
    const icon = opts.icon || 'success';
    const signature = `${icon}:${title}:${text}`;
    const now = Date.now();

    // Debounce: no duplicar la misma notificación en menos de 1500ms
    if (signature === lastToastSignature && now - lastToastTimestamp < 1500) {
        return activeToasts.value[0]?.id || 0;
    }
    lastToastSignature = signature;
    lastToastTimestamp = now;

    // Limpiar temporizador previo para evitar que cierre prematuramente la nueva notificación
    if (currentTimerId) {
        clearTimeout(currentTimerId);
        currentTimerId = null;
    }

    const id = ++toastCounter;

    // Duración equilibrada respetando duraciones explícitas del invocador
    let duration = 4800;
    if (opts.timer !== undefined) {
        duration = opts.timer;
    } else {
        if (icon === 'error') duration = 5800;
        else if (icon === 'warning') duration = 5200;
        else if (text && text.length > 35) duration = 5200;
        else duration = 4800;
    }

    const toast: ActiveToast = {
        ...opts,
        id,
        icon,
        position: opts.position || 'top-end',
        timer: duration,
        timerProgressBar:
            opts.timerProgressBar !== undefined ? opts.timerProgressBar : true,
        remaining: duration,
        createdAt: now,
    };

    // REEMPLAZAR: estrictamente una sola notificación visible en pantalla a la vez
    activeToasts.value = [toast];

    return id;
}

export function removeToast(id: number): void {
    if (currentTimerId) {
        clearTimeout(currentTimerId);
        currentTimerId = null;
    }
    activeToasts.value = activeToasts.value.filter((t) => t.id !== id);
}

export function clearToasts(): void {
    if (currentTimerId) {
        clearTimeout(currentTimerId);
        currentTimerId = null;
    }
    activeToasts.value = [];
}

// API de notificación compatible y simplificada
export const notify = {
    fire(options: ToastOptions | string): number {
        return addToast(options);
    },
    success(title: string, text?: string, timer = 4800): number {
        return addToast({ icon: 'success', title, text, timer });
    },
    error(title: string, text?: string, timer = 5800): number {
        return addToast({ icon: 'error', title, text, timer });
    },
    warning(title: string, text?: string, timer = 5200): number {
        return addToast({ icon: 'warning', title, text, timer });
    },
    info(title: string, text?: string, timer = 4800): number {
        return addToast({ icon: 'info', title, text, timer });
    },
    remove: removeToast,
    clear: clearToasts,
};

// Exponer Swal en window para compatibilidad directa con SweetAlert2
if (typeof window !== 'undefined') {
    (window as any).Swal = {
        fire: (opts: ToastOptions | string) => notify.fire(opts),
        mixin: (baseOpts: Partial<ToastOptions>) => ({
            fire: (opts: ToastOptions | string) => {
                const merged =
                    typeof opts === 'string'
                        ? { ...baseOpts, title: opts }
                        : { ...baseOpts, ...opts };
                return notify.fire(merged as ToastOptions);
            },
        }),
        toast: (opts: ToastOptions | string) => notify.fire(opts),
    };
}

// Listener global para mensajes flash de Laravel / Inertia
let isListenerInitialized = false;

const MENSAJES_ESTADO_FORTIFY: Record<string, string> = {
    'verification-link-sent':
        'Se ha enviado un nuevo enlace de verificación a tu correo electrónico.',
    'passwords.sent':
        'Te hemos enviado por correo electrónico el enlace para restablecer tu contraseña.',
    'passwords.reset': 'Tu contraseña ha sido restablecida correctamente.',
    'passwords.throttled':
        'Por favor espera antes de volver a intentar restablecer tu contraseña.',
    'passwords.token':
        'El enlace para restablecer la contraseña no es válido o ha expirado.',
    'passwords.user':
        'No encontramos ningún usuario con esa dirección de correo electrónico.',
    'profile-information-updated':
        'La información de tu perfil ha sido actualizada.',
    'password-updated': 'Tu contraseña ha sido actualizada.',
    'recovery-codes-generated':
        'Se han generado nuevos códigos de recuperación.',
    'two-factor-authentication-enabled':
        'La autenticación de dos factores ha sido habilitada.',
    'two-factor-authentication-confirmed':
        'La autenticación de dos factores ha sido confirmada.',
    'two-factor-authentication-disabled':
        'La autenticación de dos factores ha sido deshabilitada.',
};

const TIPOS_FLASH_VALIDOS = ['success', 'info', 'warning', 'error'] as const;

export function setupInertiaFlashListener(): void {
    if (typeof window === 'undefined' || isListenerInitialized) return;
    isListenerInitialized = true;

    let initialNavigateHandled = false;
    let lastProcessedVisitToken: string | null = null;

    function traducirEstado(estado: string): string {
        return MENSAJES_ESTADO_FORTIFY[estado] ?? estado;
    }

    function checkFlash(pageProps: any, visitToken?: string | null) {
        const flash = pageProps?.flash as
            | Record<string, string | null>
            | undefined;
        if (!flash) return;

        const flashKey = JSON.stringify(flash);
        if (
            flashKey === '{}' ||
            flashKey === 'null' ||
            Object.values(flash).every((valor) => !valor)
        ) {
            lastProcessedFlash = null;
            return;
        }

        if (visitToken) {
            if (visitToken === lastProcessedVisitToken) {
                return;
            }
            lastProcessedVisitToken = visitToken;
        } else if (flashKey === lastProcessedFlash) {
            return;
        }

        lastProcessedFlash = flashKey;

        if (flash.success) {
            notify.success(flash.success);
        } else if (flash.error) {
            notify.error(flash.error);
        } else if (flash.warning) {
            notify.warning(flash.warning);
        } else if (flash.info) {
            notify.info(flash.info);
        } else if (flash.message) {
            notify.info(flash.message);
        } else if (flash.status) {
            notify.success(traducirEstado(flash.status));
        }
    }

    // En Inertia v3 `Inertia::flash('toast', ...)` emite el evento `flash`.
    router.on('flash', (event: any) => {
        const data = event?.detail?.flash?.toast as FlashToast | undefined;

        if (
            !data ||
            typeof data.message !== 'string' ||
            !TIPOS_FLASH_VALIDOS.includes(data.type)
        ) {
            return;
        }

        notify[data.type](data.message);
    });

    let visitSequence = 0;

    // En Inertia v3 `success` se dispara en cada respuesta exitosa del servidor (incluso con el mismo mensaje consecutivo).
    router.on('success', (event: any) => {
        const props = event?.detail?.page?.props;
        if (props) {
            visitSequence += 1;
            const token = String(
                event?.detail?.visitId ?? `success-${visitSequence}`,
            );
            checkFlash(props, token);
        }
    });

    // `navigate` cubre la carga inicial en Inertia v3; ignoramos `popstate` posteriores para no repetir flashes cacheados.
    router.on('navigate', (event: any) => {
        if (initialNavigateHandled) {
            return;
        }
        initialNavigateHandled = true;
        const props = event?.detail?.page?.props;
        if (props) {
            const token = event?.detail?.visitId
                ? String(event.detail.visitId)
                : 'initial-navigate';
            checkFlash(props, token);
        }
    });
}
