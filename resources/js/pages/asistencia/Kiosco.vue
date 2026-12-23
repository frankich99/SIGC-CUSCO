<script setup lang="ts">
/**
 * Kiosco de ingreso/salida con lector de DNI (SC-32 / HU-03.2).
 *
 * El lector USB de código de barras funciona como teclado: escribe el número
 * y envía Enter. El campo de lectura mantiene el foco para que cada servidor
 * solo tenga que pasar su DNI.
 */
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import PanelPadronSesion from '@/components/PanelPadronSesion.vue';
import { firstErrorMessage, postJson } from '@/lib/http';
import { useOnlineStatus } from '@/composables/useOnlineStatus';
import {
    contarMarcasPendientes,
    descartarTodasLasRechazadas,
    descartarMarcaRechazada,
    almacenamientoOfflineDisponible,
    listarMarcasRechazadas,
    type MarcaRechazada,
} from '@/lib/sin-conexion/colaMarcas';
import { encolarMarcaSinConexion } from '@/lib/sin-conexion/encolarMarcaSinConexion';
import {
    RESULTADOS_RECHAZADOS,
    ErrorSincronizacionRechazada,
    crearBucleSincronizacion,
    sincronizarLotePendiente,
    type PasoSincronizacion,
} from '@/lib/sin-conexion/sincronizarMarcas';
import {
    insigniaSincronizacion,
    type EstadoInsigniaSincronizacion,
} from '@/lib/sin-conexion/estadoSincronizacion';
import {
    formatearHoraLima,
    type OrigenMarca,
    type ResultadoMarca,
    type TipoMarca,
    type PadronSesion,
} from '@/types/asistencia';
import type { BreadcrumbItem } from '@/types';
import {
    ArrowLeft,
    CheckCircle2,
    Clock,
    CloudCheck,
    CloudOff,
    CloudUpload,
    Keyboard,
    Loader2,
    LogIn,
    LogOut,
    Maximize2,
    ScanBarcode,
    ShieldCheck,
    TriangleAlert,
    CircleX,
    X,
} from '@lucide/vue';

const props = defineProps<{
    curso: {
        id: number;
        codigo: string;
        titulo: string;
        total_sesiones: number;
        acta_cerrada: boolean;
    };
    padron: PadronSesion;
    modo_inicial: TipoMarca;
}>();
const course = computed(() => props.curso);

const session = computed(() => props.padron.sesion);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    { title: 'Capacitaciones', href: '/cursos' },
    { title: props.curso.titulo, href: `/cursos/${props.curso.id}` },
    {
        title: `Kiosco · Sesión ${props.padron.sesion}`,
        href: `/cursos/${props.curso.id}/kiosco/${props.padron.sesion}`,
    },
]);

const mode = ref<TipoMarca>(props.modo_inicial);
const origin = ref<OrigenMarca>('dni_lector');
const identifier = ref('');
const isSubmitting = ref(false);
const inputRef = ref<InstanceType<typeof Input> | null>(null);
const rosterPanel = ref<InstanceType<typeof PanelPadronSesion> | null>(null);
const summary = ref(props.padron.resumen);

type Tone = 'success' | 'partial' | 'warning' | 'error' | 'offline';

/** Resultado que muestra el kiosco: el del servidor o «guardada sin conexión» (SC-46). */
type KioskResultKind = ResultadoMarca['resultado'] | 'guardada_offline';
type KioskResult = Omit<ResultadoMarca, 'resultado'> & {
    resultado: KioskResultKind;
};

const lastResult = ref<(KioskResult & { tone: Tone }) | null>(null);
const pendingOffline = ref(0);

/** Modo offline (SC-38, ADR 0001). */
const connection = useOnlineStatus();
const isOffline = connection.isOffline;
/** Sin respuesta en este tiempo, la marcación se guarda en el dispositivo. */
const MARK_TIMEOUT_MS = 8000;
/** Tras un fallo de red, cada cuánto se vuelve a intentar con el servidor. */
const SERVER_RETRY_MS = 30000;
let lastNetworkFailureAt = 0;

/** Sincronización de la cola local (SC-53). */
const isSyncing = ref(false);
const syncedCount = ref(0);
const syncRejectedCount = ref(0);
const syncError = ref<string | null>(null);

/** Indicador del encabezado (SC-55). */
const badge = computed(() =>
    insigniaSincronizacion({
        sinConexion: isOffline.value,
        sincronizando: isSyncing.value,
        pendientes: pendingOffline.value,
        sincronizadas: syncedCount.value,
    }),
);

const BADGE_CLASSES: Record<EstadoInsigniaSincronizacion, string> = {
    sin_conexion: 'border-sky-300/60 bg-sky-500/25 text-sky-50',
    sincronizando: 'border-amber-300/60 bg-amber-400/20 text-amber-100',
    pendiente: 'border-amber-300/60 bg-amber-400/20 text-amber-100',
    sincronizado: 'border-emerald-300/60 bg-emerald-500/25 text-emerald-50',
    oculto: '',
};

/** Marcaciones guardadas sin conexión que el servidor no registró (SC-56). */
const rejectedMarks = ref<MarcaRechazada[]>([]);

const REJECTED_REASON_LABELS: Record<string, string> = {
    no_inscrito: 'No inscrito',
    sin_ingreso: 'Salida sin ingreso',
    dni_invalido: 'DNI inválido',
    hora_invalida: 'Hora inválida',
};
const showPrivacyNotice = ref(false);
let resultTimer: ReturnType<typeof setTimeout> | null = null;
let privacyTimer: ReturnType<typeof setTimeout> | null = null;

const TONE_BY_RESULT: Record<KioskResultKind, Tone> = {
    ingreso_registrado: 'success',
    asistida: 'success',
    parcial: 'partial',
    duplicada: 'warning',
    sin_ingreso: 'error',
    no_inscrito: 'error',
    dni_invalido: 'error',
    hora_invalida: 'error',
    guardada_offline: 'offline',
};

const TONE_CLASSES: Record<Tone, string> = {
    success:
        'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200',
    partial:
        'border-orange-300 bg-orange-50 text-orange-900 dark:border-orange-900 dark:bg-orange-950/40 dark:text-orange-200',
    warning:
        'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200',
    error: 'border-red-300 bg-red-50 text-red-900 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200',
    offline:
        'border-sky-300 bg-sky-50 text-sky-900 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200',
};

function focusInput(): void {
    void nextTick(() => {
        const el = (inputRef.value as unknown as { $el?: HTMLElement })?.$el;
        const input =
            el instanceof HTMLInputElement
                ? el
                : (el?.querySelector?.('input') ?? null);
        input?.focus();
    });
}

function beep(tone: Tone): void {
    try {
        const AudioCtx =
            window.AudioContext ||
            (window as unknown as { webkitAudioContext?: typeof AudioContext })
                .webkitAudioContext;
        if (!AudioCtx) return;
        const ctx = new AudioCtx();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.frequency.value =
            tone === 'success' ? 880 : tone === 'error' ? 220 : 520;
        gain.gain.value = 0.08;
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start();
        osc.stop(ctx.currentTime + (tone === 'error' ? 0.35 : 0.15));
        osc.onended = () => void ctx.close();
    } catch {
        // Sin audio disponible: el aviso visual es suficiente.
    }
}

function showResult(result: KioskResult): void {
    const tone = TONE_BY_RESULT[result.resultado] ?? 'error';
    lastResult.value = { ...result, tone };
    beep(tone);

    if (resultTimer) clearTimeout(resultTimer);
    resultTimer = setTimeout(() => (lastResult.value = null), 8000);

    if (result.primera_marca) {
        showPrivacyNotice.value = true;
        if (privacyTimer) clearTimeout(privacyTimer);
        privacyTimer = setTimeout(
            () => (showPrivacyNotice.value = false),
            10000,
        );
    }
}

async function submitMark(): Promise<void> {
    const value = identifier.value.trim();
    if (!value || isSubmitting.value) return;

    isSubmitting.value = true;
    identifier.value = '';

    try {
        if (shouldSkipServer()) {
            await saveMarkOffline(value);
            return;
        }

        const { data, status } = await postJson<ResultadoMarca>(
            `/cursos/${props.curso.id}/sesiones/${session.value}/marcas`,
            { identificador: value, tipo: mode.value, origen: origin.value },
            { timeoutMs: MARK_TIMEOUT_MS },
        );
        connection.reportNetworkSuccess();

        if (data && typeof data === 'object' && 'resultado' in data) {
            showResult(data);
        } else {
            showResult({
                resultado: 'dni_invalido',
                mensaje: firstErrorMessage(
                    data,
                    status === 419
                        ? 'La sesión del kiosco expiró. Recargue la página.'
                        : 'No se pudo registrar la marca.',
                ),
                primera_marca: false,
                participante: null,
                marcado_en: null,
                permanencia: null,
            });
        }

        void rosterPanel.value?.refresh(true);

        // El servidor vuelve a responder: enviar lo que quedó guardado.
        if (pendingOffline.value > 0) void syncLoop.activar();
    } catch {
        // Sin red o sin respuesta a tiempo: el servidor no decidió nada.
        connection.reportNetworkFailure();
        lastNetworkFailureAt = Date.now();
        await saveMarkOffline(value);
    } finally {
        isSubmitting.value = false;
        focusInput();
    }
}

/**
 * No intentar con el servidor si el navegador dice que no hay red, o si el
 * último envío falló hace menos de SERVER_RETRY_MS (evita esperar 8 s en cada
 * lectura mientras la red sigue caída).
 */
function shouldSkipServer(): boolean {
    if (!connection.browserOnline.value) return true;

    return (
        connection.serverUnreachable.value &&
        Date.now() - lastNetworkFailureAt < SERVER_RETRY_MS
    );
}

/**
 * Sin conexión la marcación se guarda en el dispositivo (IndexedDB) en lugar
 * de perderse. La sincronización con el servidor llega en SC-39.
 */
async function saveMarkOffline(value: string): Promise<void> {
    const failure: KioskResult = {
        resultado: 'dni_invalido',
        mensaje:
            'Sin conexión con el servidor. Use el registro manual de la pestaña Asistencia cuando vuelva la red.',
        primera_marca: false,
        participante: null,
        marcado_en: null,
        permanencia: null,
    };

    if (!almacenamientoOfflineDisponible()) {
        showResult(failure);
        return;
    }

    try {
        const outcome = await encolarMarcaSinConexion({
            cursoId: props.curso.id,
            sesion: session.value,
            identificador: value,
            tipo: mode.value,
            origen: origin.value,
        });

        if (outcome.estado === 'dni_invalido') {
            showResult({
                ...failure,
                mensaje:
                    'La lectura no contiene un DNI válido de 8 dígitos. Vuelva a escanear.',
            });
            return;
        }

        if (outcome.estado === 'ya_pendiente') {
            showResult({
                ...failure,
                resultado: 'duplicada',
                mensaje: `Sin conexión: la ${mode.value} del DNI ${outcome.marca.dni ?? outcome.marca.identificador} ya estaba guardada en este dispositivo. No se registró de nuevo.`,
                marcado_en: outcome.marca.capturado_en,
            });
            return;
        }

        await refreshPendingOffline();
        showResult({
            ...failure,
            resultado: 'guardada_offline',
            mensaje: `Sin conexión: la ${mode.value} del DNI ${outcome.marca.dni ?? outcome.marca.identificador} quedó guardada en este dispositivo y se enviará cuando vuelva la red.`,
            marcado_en: outcome.marca.capturado_en,
        });
    } catch {
        showResult(failure);
    }
}

/**
 * Un paso de la sincronización: envía un lote de la cola de esta sesión.
 * Sin red devuelve `retry` (crearBucleSincronizacion reintenta con espera creciente).
 */
async function syncStep(): Promise<PasoSincronizacion> {
    if (!almacenamientoOfflineDisponible() || props.curso.acta_cerrada) {
        return 'detener';
    }
    if (!connection.browserOnline.value) return 'reintentar';

    isSyncing.value = true;
    try {
        const summary = await sincronizarLotePendiente(
            props.curso.id,
            session.value,
        );
        connection.reportNetworkSuccess();
        syncError.value = null;

        if (summary.resultados.length > 0) {
            syncedCount.value += summary.resultados.length;
            syncRejectedCount.value += summary.resultados.filter((result) =>
                RESULTADOS_RECHAZADOS.has(result.resultado),
            ).length;
            void rosterPanel.value?.refresh(true);
        }

        if (summary.rechazadas.length > 0) await refreshRejected();
        await refreshPendingOffline();

        if (summary.restantes === 0) return 'terminado';
        if (summary.faltantes > 0) return 'reintentar';
        // Si el servidor no contestó ninguna, no insistir en bucle.
        return summary.resultados.length > 0 ? 'mas' : 'detener';
    } catch (error) {
        if (error instanceof ErrorSincronizacionRechazada) {
            syncError.value = error.message;
            return 'detener';
        }

        connection.reportNetworkFailure();
        lastNetworkFailureAt = Date.now();
        return 'reintentar';
    } finally {
        isSyncing.value = false;
    }
}

const syncLoop = crearBucleSincronizacion(syncStep);

// Al volver la red, enviar enseguida lo guardado.
watch(connection.browserOnline, (online) => {
    if (online) void syncLoop.activar();
});

watch(session, () => {
    summary.value = props.padron.resumen;
    lastResult.value = null;
    syncedCount.value = 0;
    syncRejectedCount.value = 0;
    syncError.value = null;
    void refreshPendingOffline();
    void refreshRejected();
});

function syncNow(): void {
    void syncLoop.activar();
    focusInput();
}

async function refreshRejected(): Promise<void> {
    if (!almacenamientoOfflineDisponible()) return;

    try {
        rejectedMarks.value = await listarMarcasRechazadas(
            props.curso.id,
            session.value,
        );
    } catch {
        rejectedMarks.value = [];
    }
}

async function dismissRejected(clientUuid: string): Promise<void> {
    await descartarMarcaRechazada(clientUuid);
    await refreshRejected();
    focusInput();
}

async function dismissAllRejected(): Promise<void> {
    await descartarTodasLasRechazadas(props.curso.id, session.value);
    await refreshRejected();
    focusInput();
}

async function refreshPendingOffline(): Promise<void> {
    if (!almacenamientoOfflineDisponible()) return;

    try {
        pendingOffline.value = await contarMarcasPendientes(
            props.curso.id,
            session.value,
        );
    } catch {
        pendingOffline.value = 0;
    }
}

function setMode(next: TipoMarca): void {
    mode.value = next;
    if (typeof window !== 'undefined') {
        const url = new URL(window.location.href);
        url.searchParams.set('modo', next);
        window.history.replaceState(window.history.state, '', url);
    }
    focusInput();
}

function goToSession(n: number): void {
    router.get(
        `/cursos/${props.curso.id}/kiosco/${n}`,
        { modo: mode.value },
        { preserveScroll: true },
    );
}

function toggleFullscreen(): void {
    if (typeof document === 'undefined') return;
    if (document.fullscreenElement) {
        void document.exitFullscreen();
    } else {
        void document.documentElement.requestFullscreen?.();
    }
}

const currentTime = ref('');
let clockTimer: ReturnType<typeof setInterval> | null = null;

function tick(): void {
    currentTime.value = formatearHoraLima(new Date().toISOString());
}

// Mantener el foco en el campo de lectura salvo cuando se usa otro control o un diálogo.
function onWindowClick(event: MouseEvent): void {
    const target = event.target as HTMLElement | null;
    if (
        target?.closest(
            'input, textarea, select, button, a, [role="dialog"], [role="menu"], [role="listbox"], [data-radix-popper-content-wrapper], [data-reka-popper-content-wrapper]',
        )
    ) {
        return;
    }
    focusInput();
}

onMounted(() => {
    tick();
    clockTimer = setInterval(tick, 1000);
    focusInput();
    window.addEventListener('click', onWindowClick);
    void refreshRejected();
    void refreshPendingOffline().then(() => {
        if (pendingOffline.value > 0) void syncLoop.activar();
    });
});

onUnmounted(() => {
    if (clockTimer) clearInterval(clockTimer);
    if (resultTimer) clearTimeout(resultTimer);
    if (privacyTimer) clearTimeout(privacyTimer);
    window.removeEventListener('click', onWindowClick);
    syncLoop.detener();
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Kiosco de asistencia · ${course.codigo}`" />

        <div
            class="mx-auto w-full max-w-7xl min-w-0 space-y-6 overflow-x-clip px-4 py-6 sm:px-6 sm:py-8 lg:px-8"
        >
            <!-- Encabezado -->
            <div
                class="flex flex-col gap-3 rounded-2xl bg-gradient-to-br from-[#0b1e27] via-[#153542] to-[#296d88] p-5 text-white shadow-md lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="min-w-0 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <div
                            class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-black tracking-wider text-amber-300 uppercase"
                        >
                            <Clock class="size-3.5 shrink-0" />
                            {{ currentTime }}
                        </div>
                        <!-- Estado de sincronización (SC-55) -->
                        <div
                            v-if="badge.estado !== 'oculto'"
                            :class="[
                                'inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-black',
                                BADGE_CLASSES[badge.estado],
                            ]"
                            role="status"
                            aria-live="polite"
                        >
                            <CloudOff
                                v-if="badge.estado === 'sin_conexion'"
                                class="size-3.5 shrink-0"
                            />
                            <Loader2
                                v-else-if="badge.estado === 'sincronizando'"
                                class="size-3.5 shrink-0 animate-spin"
                            />
                            <CloudUpload
                                v-else-if="badge.estado === 'pendiente'"
                                class="size-3.5 shrink-0"
                            />
                            <CloudCheck v-else class="size-3.5 shrink-0" />
                            {{ badge.etiqueta }}
                        </div>
                    </div>
                    <h1
                        class="text-xl font-black tracking-tight break-words sm:text-2xl"
                    >
                        Control de ingreso y salida · Sesión {{ session }}
                    </h1>
                    <p class="text-xs break-words text-sky-200">
                        {{ course.titulo }} ({{ course.codigo }})
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <Button
                        as-child
                        size="sm"
                        variant="outline"
                        class="min-h-10 border-white/30 bg-white/10 text-xs font-bold text-white hover:bg-white/20 hover:text-white lg:min-h-9 dark:border-white/30 dark:bg-white/10 dark:hover:bg-white/20"
                    >
                        <Link :href="`/cursos/${course.id}`">
                            <ArrowLeft class="mr-1.5 size-3.5" />
                            Volver al curso
                        </Link>
                    </Button>
                    <Button
                        size="sm"
                        variant="outline"
                        class="min-h-10 border-white/30 bg-white/10 text-xs font-bold text-white hover:bg-white/20 hover:text-white lg:min-h-9 dark:border-white/30 dark:bg-white/10 dark:hover:bg-white/20"
                        @click="toggleFullscreen"
                    >
                        <Maximize2 class="mr-1.5 size-3.5" />
                        Pantalla completa
                    </Button>
                </div>
            </div>

            <div
                v-if="course.acta_cerrada"
                class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm font-bold text-red-800 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200"
            >
                El acta oficial de esta capacitación está cerrada. No se pueden
                registrar marcas.
            </div>

            <div
                v-if="isOffline"
                class="flex items-center gap-3 rounded-xl border border-sky-300 bg-sky-50 p-3 text-sm font-bold text-sky-900 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200"
                role="status"
            >
                <CloudOff class="size-5 shrink-0" />
                Sin conexión con el servidor. Las marcaciones se guardan en este
                dispositivo y se enviarán cuando vuelva la red.
            </div>

            <!-- Sesión -->
            <div class="flex flex-wrap items-center gap-1.5">
                <span
                    class="mr-1 text-xs font-black tracking-wider text-slate-700 uppercase dark:text-slate-300"
                    >Sesión:</span
                >
                <Button
                    v-for="n in course.total_sesiones"
                    :key="n"
                    size="sm"
                    :variant="n === session ? 'default' : 'outline'"
                    :class="
                        n === session
                            ? 'min-h-10 min-w-11 bg-[#3484a5] px-3 text-xs font-black text-white'
                            : 'min-h-10 min-w-11 px-3 text-xs font-bold'
                    "
                    @click="goToSession(n)"
                >
                    S{{ n }}
                </Button>
            </div>

            <!-- Modo de marca -->
            <div class="grid gap-3 sm:grid-cols-2">
                <button
                    type="button"
                    :aria-pressed="mode === 'entrada'"
                    :class="[
                        'flex min-h-14 cursor-pointer items-center justify-center gap-3 rounded-2xl border-2 p-4 text-base font-black transition-all sm:p-5 sm:text-lg',
                        mode === 'entrada'
                            ? 'border-emerald-600 bg-emerald-600 text-white shadow-lg'
                            : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-300 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300',
                    ]"
                    @click="setMode('entrada')"
                >
                    <LogIn class="size-6" />
                    ENTRADA
                </button>
                <button
                    type="button"
                    :aria-pressed="mode === 'salida'"
                    :class="[
                        'flex min-h-14 cursor-pointer items-center justify-center gap-3 rounded-2xl border-2 p-4 text-base font-black transition-all sm:p-5 sm:text-lg',
                        mode === 'salida'
                            ? 'border-[#153542] bg-[#3484a5] text-white shadow-lg'
                            : 'border-slate-200 bg-white text-slate-600 hover:border-[#3484a5]/60 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300',
                    ]"
                    @click="setMode('salida')"
                >
                    <LogOut class="size-6" />
                    SALIDA
                </button>
            </div>

            <!-- Lectura -->
            <form
                class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-950"
                @submit.prevent="submitMark"
            >
                <label
                    for="kiosk-dni"
                    class="flex items-center gap-2 text-sm font-black text-slate-800 dark:text-slate-200"
                >
                    <ScanBarcode
                        v-if="origin === 'dni_lector'"
                        class="size-5 text-[#3484a5]"
                    />
                    <Keyboard v-else class="size-5 text-[#3484a5]" />
                    {{
                        origin === 'dni_lector'
                            ? 'Pase el DNI por el lector'
                            : 'Modo alterno: digite el DNI y pulse Enter'
                    }}
                </label>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <Input
                        id="kiosk-dni"
                        ref="inputRef"
                        v-model="identifier"
                        type="text"
                        inputmode="numeric"
                        autocomplete="off"
                        :placeholder="
                            origin === 'dni_lector'
                                ? 'Esperando lectura del código de barras…'
                                : 'DNI de 8 dígitos'
                        "
                        :disabled="course.acta_cerrada"
                        class="h-14 min-h-14 w-full text-center font-mono text-lg font-black tracking-[0.16em] placeholder:font-sans placeholder:text-xs placeholder:font-medium placeholder:tracking-normal sm:flex-1 sm:text-2xl sm:tracking-[0.3em] sm:placeholder:text-base md:text-2xl"
                    />
                    <Button
                        type="submit"
                        class="h-14 cursor-pointer bg-[#3484a5] px-6 text-sm font-black text-white hover:bg-[#153542]"
                        :disabled="
                            isSubmitting ||
                            !identifier.trim() ||
                            course.acta_cerrada
                        "
                    >
                        <Loader2
                            v-if="isSubmitting"
                            class="mr-2 size-4 animate-spin"
                        />
                        Registrar {{ mode }}
                    </Button>
                </div>

                <div
                    class="flex flex-col gap-2 text-xs text-slate-600 lg:flex-row lg:items-center lg:justify-between dark:text-slate-400"
                >
                    <label
                        class="inline-flex min-h-9 cursor-pointer items-center gap-2"
                    >
                        <input
                            type="checkbox"
                            class="size-4 shrink-0 accent-[#3484a5]"
                            :checked="origin === 'manual'"
                            @change="
                                origin = ($event.target as HTMLInputElement)
                                    .checked
                                    ? 'manual'
                                    : 'dni_lector';
                                focusInput();
                            "
                        />
                        <span class="font-bold">
                            Modo alterno (lector averiado): DNI digitado
                        </span>
                    </label>
                    <span>
                        Fuera del auditorio: proyecte el
                        <Link
                            :href="`/cursos/${course.id}`"
                            class="font-bold text-[#3484a5] underline dark:text-[#88c0d7]"
                            >QR dinámico de la sesión</Link
                        >.
                    </span>
                </div>

                <div
                    v-if="pendingOffline > 0"
                    class="flex flex-wrap items-center gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-xs font-bold text-sky-900 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200"
                >
                    <CloudOff class="size-4 shrink-0" />
                    <span>
                        {{ pendingOffline }}
                        {{
                            pendingOffline === 1
                                ? 'marcación guardada'
                                : 'marcaciones guardadas'
                        }}
                        en este dispositivo, pendientes de enviar al servidor.
                    </span>
                    <span
                        v-if="isSyncing"
                        class="ml-auto inline-flex items-center gap-1"
                    >
                        <Loader2 class="size-3.5 animate-spin" />
                        Enviando…
                    </span>
                    <button
                        v-else
                        type="button"
                        class="ml-auto inline-flex min-h-9 items-center px-2 underline underline-offset-2 hover:text-sky-700 dark:hover:text-sky-300"
                        @click="syncNow"
                    >
                        Enviar ahora
                    </button>
                </div>

                <p
                    v-if="syncError"
                    class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-bold text-red-800 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200"
                    role="alert"
                >
                    No se pudieron enviar las marcaciones guardadas:
                    {{ syncError }}
                </p>
                <p
                    v-else-if="syncedCount > 0"
                    :class="[
                        'rounded-lg border px-3 py-2 text-xs font-bold',
                        syncRejectedCount > 0
                            ? 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200'
                            : 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200',
                    ]"
                    role="status"
                >
                    Se enviaron {{ syncedCount }}
                    {{
                        syncedCount === 1
                            ? 'marcación guardada'
                            : 'marcaciones guardadas'
                    }}
                    sin conexión.
                    <template v-if="syncRejectedCount > 0">
                        {{ syncRejectedCount }} no
                        {{
                            syncRejectedCount === 1
                                ? 'se registró'
                                : 'se registraron'
                        }}; revise la lista de abajo.
                    </template>
                </p>
            </form>

            <!-- Rechazadas al sincronizar (SC-56) -->
            <section
                v-if="rejectedMarks.length > 0"
                class="rounded-2xl border-2 border-amber-300 bg-amber-50 p-4 text-amber-950 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200"
                aria-labelledby="kiosk-rejected-title"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2
                        id="kiosk-rejected-title"
                        class="flex items-center gap-2 text-sm font-black"
                    >
                        <TriangleAlert class="size-4 shrink-0" />
                        Marcaciones sin conexión que no se registraron ({{
                            rejectedMarks.length
                        }})
                    </h2>
                    <button
                        type="button"
                        class="inline-flex min-h-9 items-center px-2 text-xs font-bold underline underline-offset-2 hover:text-amber-700 dark:hover:text-amber-300"
                        @click="dismissAllRejected"
                    >
                        Descartar todas
                    </button>
                </div>
                <p class="mt-1 text-xs">
                    Se guardaron en este dispositivo sin conexión, pero al
                    enviarlas el servidor no las aceptó. Revise cada caso y, si
                    corresponde, regístrelo en la pestaña Asistencia del curso.
                </p>
                <ul
                    class="mt-3 divide-y divide-amber-200 dark:divide-amber-900/60"
                >
                    <li
                        v-for="item in rejectedMarks"
                        :key="item.uuid_cliente"
                        class="flex items-start gap-3 py-2 text-xs"
                    >
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <p class="font-bold break-words">
                                <span class="font-mono break-all"
                                    >DNI
                                    {{ item.dni ?? item.identificador }}</span
                                >
                                ·
                                {{
                                    item.tipo === 'entrada'
                                        ? 'Ingreso'
                                        : 'Salida'
                                }}
                                · {{ formatearHoraLima(item.capturado_en) }}
                            </p>
                            <p class="break-words">
                                <span class="font-black"
                                    >{{
                                        REJECTED_REASON_LABELS[
                                            item.resultado
                                        ] ?? item.resultado
                                    }}:</span
                                >
                                {{ item.mensaje }}
                            </p>
                        </div>
                        <button
                            type="button"
                            class="inline-flex size-10 shrink-0 items-center justify-center rounded-md p-1 hover:bg-amber-100 dark:hover:bg-amber-900/50"
                            :aria-label="`Descartar la marcación del DNI ${item.dni ?? item.identificador}`"
                            @click="dismissRejected(item.uuid_cliente)"
                        >
                            <X class="size-4" />
                        </button>
                    </li>
                </ul>
            </section>

            <!-- Resultado de la última lectura -->
            <div
                v-if="lastResult"
                :class="[
                    'flex items-start gap-4 rounded-2xl border-2 p-5',
                    TONE_CLASSES[lastResult.tone],
                ]"
                role="status"
                aria-live="assertive"
            >
                <CheckCircle2
                    v-if="lastResult.tone === 'success'"
                    class="size-10 shrink-0"
                />
                <CloudOff
                    v-else-if="lastResult.tone === 'offline'"
                    class="size-10 shrink-0"
                />
                <TriangleAlert
                    v-else-if="
                        lastResult.tone === 'partial' ||
                        lastResult.tone === 'warning'
                    "
                    class="size-10 shrink-0"
                />
                <CircleX v-else class="size-10 shrink-0" />
                <div class="min-w-0 space-y-1">
                    <p
                        v-if="lastResult.participante"
                        class="text-lg font-black tracking-tight break-words sm:text-2xl"
                    >
                        {{ lastResult.participante.nombre_completo }}
                    </p>
                    <p class="text-sm font-bold break-words">
                        {{ lastResult.mensaje }}
                    </p>
                    <p
                        v-if="lastResult.participante || lastResult.marcado_en"
                        class="font-mono text-xs opacity-80"
                    >
                        <template v-if="lastResult.participante">
                            DNI {{ lastResult.participante.dni }}
                        </template>
                        <template v-if="lastResult.marcado_en">
                            · {{ formatearHoraLima(lastResult.marcado_en) }}
                        </template>
                    </p>
                </div>
            </div>

            <!-- Aviso de datos personales (Ley N.° 29733) -->
            <div
                :class="[
                    'flex items-start gap-3 rounded-xl border p-3 text-[11px] leading-relaxed transition-all',
                    showPrivacyNotice
                        ? 'border-sky-300 bg-sky-50 text-sky-950 shadow-md ring-2 ring-sky-200 dark:border-sky-800 dark:bg-sky-950/50 dark:text-sky-100 dark:ring-sky-900/60'
                        : 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400',
                ]"
            >
                <ShieldCheck class="mt-0.5 size-4 shrink-0" />
                <p>
                    <strong
                        >Aviso de tratamiento de datos personales (Ley N.°
                        29733).</strong
                    >
                    La entidad organizadora registra únicamente su DNI, la
                    sesión, el tipo de marca (ingreso o salida), el origen de la
                    marca y la hora, con la finalidad de acreditar las horas de
                    capacitación del PDP. No se guardan fotografías ni
                    geolocalización. Puede ejercer sus derechos ARCO ante el
                    área de Recursos Humanos.
                </p>
            </div>

            <!-- Resumen rápido -->
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
                <div
                    class="rounded-xl border border-sky-200 bg-sky-50 p-3 text-center dark:border-sky-900 dark:bg-sky-950/40"
                >
                    <div
                        class="text-2xl font-black text-sky-900 dark:text-sky-300"
                    >
                        {{ summary.en_sala }}
                    </div>
                    <div
                        class="text-[10px] font-bold text-sky-800 uppercase dark:text-sky-400"
                    >
                        En sala
                    </div>
                </div>
                <div
                    class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-center dark:border-emerald-900 dark:bg-emerald-950/40"
                >
                    <div
                        class="text-2xl font-black text-emerald-900 dark:text-emerald-300"
                    >
                        {{ summary.presentes }}
                    </div>
                    <div
                        class="text-[10px] font-bold text-emerald-800 uppercase dark:text-emerald-400"
                    >
                        Asistidas
                    </div>
                </div>
                <div
                    class="rounded-xl border border-orange-200 bg-orange-50 p-3 text-center dark:border-orange-900 dark:bg-orange-950/40"
                >
                    <div
                        class="text-2xl font-black text-orange-900 dark:text-orange-300"
                    >
                        {{ summary.parciales }}
                    </div>
                    <div
                        class="text-[10px] font-bold text-orange-800 uppercase dark:text-orange-400"
                    >
                        Parciales
                    </div>
                </div>
                <div
                    class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-center dark:border-rose-900 dark:bg-rose-950/40"
                >
                    <div
                        class="text-2xl font-black text-rose-900 dark:text-rose-300"
                    >
                        {{ summary.sin_salida }}
                    </div>
                    <div
                        class="text-[10px] font-bold text-rose-800 uppercase dark:text-rose-400"
                    >
                        Sin salida
                    </div>
                </div>
                <div
                    class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-center dark:border-slate-800 dark:bg-slate-900"
                >
                    <div
                        class="text-2xl font-black text-slate-800 dark:text-slate-200"
                    >
                        {{ summary.ausentes }}
                    </div>
                    <div
                        class="text-[10px] font-bold text-slate-600 uppercase dark:text-slate-400"
                    >
                        Ausentes
                    </div>
                </div>
                <div
                    class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-center dark:border-amber-900 dark:bg-amber-950/40"
                >
                    <div
                        class="text-2xl font-black text-amber-900 dark:text-amber-300"
                    >
                        {{ summary.no_inscritos }}
                    </div>
                    <div
                        class="text-[10px] font-bold text-amber-800 uppercase dark:text-amber-400"
                    >
                        No inscritos
                    </div>
                </div>
            </div>

            <PanelPadronSesion
                ref="rosterPanel"
                :course-id="course.id"
                :session="session"
                :initial-roster="padron"
                @updated="(r) => (summary = r.resumen)"
            />
        </div>
    </AppLayout>
</template>
