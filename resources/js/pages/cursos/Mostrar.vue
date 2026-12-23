<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';

import { Head, Link, router, useForm } from '@inertiajs/vue3';

import AppLayout from '@/layouts/AppLayout.vue';

import { Button } from '@/components/ui/button';

import { Badge } from '@/components/ui/badge';

import { Input } from '@/components/ui/input';

import { Label } from '@/components/ui/label';

import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

import ModalInscripcion from '@/components/ModalInscripcion.vue';

import PanelPadronSesion from '@/components/PanelPadronSesion.vue';

import { formatearFecha, formatearRangoFechas } from '@/lib/formateadores';

import {
    BOTONES_TEMA,
    INSIGNIAS_TEMA,
    obtenerInsigniaEstadoCurso,
    obtenerInsigniaEstadoInscripcion,
} from '@/lib/tema';

import { qrSesion } from '@/actions/App/Http/Controllers/ControladorAcademicoCurso';

import { usarModalCredencial } from '@/composables/usarModalCredencial';

import { notify } from '@/lib/notify';

import {
    Calendar,
    Clock,
    Users,
    ArrowLeft,
    Pencil,
    Trash2,
    CheckCircle2,
    QrCode,
    Award,
    UserCheck,
    Building2,
    Search,
    Plus,
    UserPlus,
    Phone,
    Mail,
    Filter,
    Sparkles,
    ExternalLink,
    AlertCircle,
    UserX,
    ShieldCheck,
    Loader2,
    Check,
    X,
    Maximize2,
    Wifi,
    WifiOff,
    RefreshCw,
    FileSpreadsheet,
    Barcode,
    DoorOpen,
    Video,
    Lock,
    Unlock,
    FileText,
    CheckCheck,
    Download,
    Copy,
    Eye,
    Printer,
    ScanBarcode,
    GraduationCap,
    LogOut,
    Bell,
} from '@lucide/vue';

import type { BreadcrumbItem } from '@/types';

import VistaPublicaCurso, {
    type MyEnrollmentInfo,
} from '@/components/VistaPublicaCurso.vue';

import type { ModuloTemarioCertificado } from '@/lib/plantillaCertificado';
import PestanaMaterialesCurso from '@/components/cursos/PestanaMaterialesCurso.vue';
import PestanaAvisosCurso from '@/components/cursos/PestanaAvisosCurso.vue';
import PestanaReportesCurso from '@/components/cursos/PestanaReportesCurso.vue';
import PestanaCertificadosCurso from '@/components/cursos/PestanaCertificadosCurso.vue';
import ModalProyectorQrCurso from '@/components/cursos/ModalProyectorQrCurso.vue';
import ModalCredencialCurso from '@/components/cursos/ModalCredencialCurso.vue';
import { usarColaAsistenciaOffline } from '@/composables/usarColaAsistenciaOffline';
import {
    type FiltroEstadoInscripcion,
    filtrarInscripciones,
    resumirInscripciones,
} from '@/lib/cursos/participantes';
import { postJson } from '@/lib/http';
import { urlHttpSegura } from '@/lib/sanitizar';
import type {
    ElementoRegistroAsistencia,
    ConfiguracionPlantillaCertificado,
    DetalleCurso,
    ElementoInscripcion,
} from '@/types/cursos';

const props = withDefaults(
    defineProps<{
        curso: DetalleCurso;
        es_personal_autorizado?: boolean;
        mi_inscripcion?: MyEnrollmentInfo | null;
        modulos?: ModuloTemarioCertificado[];
        unidades_municipales?: Array<{ valor: string; etiqueta: string }>;
        configuracion_certificado?: ConfiguracionPlantillaCertificado | null;
        configuracion_certificado_defecto?: ConfiguracionPlantillaCertificado | null;
        qr_ejemplo_svg?: string | null;
        permisos: {
            actualizar: boolean;
            eliminar: boolean;
            gestionar_inscripciones?: boolean;
            cerrar_acta?: boolean;
            emitir_certificados?: boolean;
            reabrir_acta?: boolean;
        };
    }>(),
    {
        es_personal_autorizado: false,
        mi_inscripcion: null,
        modulos: () => [],
    },
);
const course = computed(() => props.curso);
const isStaff = computed(() => props.es_personal_autorizado);
const myEnrollment = computed(() => props.mi_inscripcion);
const modules = computed(() => props.modulos);
const municipalUnits = computed(() =>
    props.unidades_municipales?.map((u) => ({
        value: u.valor,
        label: u.etiqueta,
    })),
);
const certificateConfig = computed(() => props.configuracion_certificado);
const certificateConfigDefaults = computed(
    () => props.configuracion_certificado_defecto,
);
const sampleQrSvg = computed(() => props.qr_ejemplo_svg);
const can = computed(() => ({
    update: props.permisos.actualizar,
    delete: props.permisos.eliminar,
    manage_enrollments: props.permisos.gestionar_inscripciones,
    close_acta: props.permisos.cerrar_acta,
    issue_certificates: props.permisos.emitir_certificados,
    reopen_acta: props.permisos.reabrir_acta,
}));

const staffViewMode = ref<'management' | 'public'>('management');

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel Principal', href: '/panel' },

    { title: 'Capacitaciones', href: '/cursos' },

    { title: props.curso.titulo, href: `/cursos/${props.curso.id}` },
];

type AcademicTab =
    | 'matriculados'
    | 'asistencia'
    | 'auditorio'
    | 'materiales'
    | 'avisos'
    | 'notas'
    | 'certificados'
    | 'reportes';

const activeTab = ref<AcademicTab>('matriculados');

// =========================================================================
// MÓDULO CONTROL DE PERMANENCIA AUDITORIO MDSJ (LECTOR DE CÓDIGOS DE BARRA)
// =========================================================================
const barcodeInputRef = ref<HTMLInputElement | null>(null);
const permanenceDni = ref('');
const permanenceSession = ref<number>(1);
const permanenceSessionModel = computed({
    get: () => String(permanenceSession.value),
    set: (val: string) => {
        const parsed = Number(val);
        if (Number.isFinite(parsed) && parsed > 0) {
            permanenceSession.value = parsed;
        }
    },
});
const permanenceAction = ref<'auto' | 'entrada' | 'salida'>('auto');
const isSubmittingPermanence = ref(false);
const lastPermanenceResult = ref<{
    success: boolean;
    accion_realizada?: 'entrada' | 'salida';
    message: string;
    participant?: {
        id: number;
        nombre_completo: string;
        dni: string;
        unidad_organica: string;
        cargo: string;
        hora_entrada?: string;
        hora_salida?: string;
        minutos_asistidos?: number;
    };
} | null>(null);

const doorLog = ref<
    Array<{
        id: number;
        nombre_completo: string;
        dni: string;
        unidad_organica: string;
        cargo: string;
        accion_realizada: 'entrada' | 'salida';
        time: string;
        minutos_asistidos?: number;
    }>
>([]);

function playAudioFeedback(type: 'success' | 'error') {
    try {
        const AudioContextClass =
            window.AudioContext || (window as any).webkitAudioContext;
        if (!AudioContextClass) return;
        const ctx = new AudioContextClass();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);

        if (type === 'success') {
            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, ctx.currentTime);
            osc.frequency.setValueAtTime(880.0, ctx.currentTime + 0.08);
            gain.gain.setValueAtTime(0.25, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(
                0.01,
                ctx.currentTime + 0.25,
            );
            osc.start();
            osc.stop(ctx.currentTime + 0.25);
        } else {
            osc.type = 'sawtooth';
            osc.frequency.setValueAtTime(220, ctx.currentTime);
            osc.frequency.setValueAtTime(160, ctx.currentTime + 0.1);
            gain.gain.setValueAtTime(0.3, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
            osc.start();
            osc.stop(ctx.currentTime + 0.3);
        }
    } catch {
        // Audio unavailable
    }
}

async function handleBarcodeScan() {
    const rawCode = permanenceDni.value.trim();
    if (!rawCode || isSubmittingPermanence.value) return;

    isSubmittingPermanence.value = true;
    try {
        const { ok, data } = await postJson<Record<string, any>>(
            `/cursos/${props.curso.id}/asistencia/permanencia`,
            {
                codigo: rawCode,
                numero_sesion: permanenceSession.value,
                accion: permanenceAction.value,
            },
        );

        if (ok && data && (data.exito ?? data.success)) {
            playAudioFeedback('success');
            const participante = data.participante || data.participant || {};
            lastPermanenceResult.value = {
                success: true,
                accion_realizada: data.accion_realizada,
                message: data.mensaje || data.message,
                participant: participante,
            };

            const nowStr = new Date().toLocaleTimeString('es-PE', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
            });
            doorLog.value.unshift({
                id: Date.now(),
                nombre_completo: participante.nombre_completo,
                dni: participante.dni,
                unidad_organica: participante.unidad_organica,
                cargo: participante.cargo,
                accion_realizada: data.accion_realizada,
                time: nowStr,
                minutos_asistidos: participante.minutos_asistidos,
            });

            notify.success(data.mensaje || data.message);
        } else {
            playAudioFeedback('error');
            const msg =
                data?.mensaje || data?.message || 'Código o DNI no reconocido.';
            lastPermanenceResult.value = {
                success: false,
                message: msg,
            };
            notify.error(msg);
        }
    } catch {
        playAudioFeedback('error');
        lastPermanenceResult.value = {
            success: false,
            message: 'Error de conexión con el servidor municipal.',
        };
        notify.error('Error de red al registrar marcación.');
    } finally {
        isSubmittingPermanence.value = false;
        permanenceDni.value = '';
        if (barcodeInputRef.value) {
            barcodeInputRef.value.focus();
        }
    }
}

function manualScanDni(code: string) {
    permanenceDni.value = code;
    handleBarcodeScan();
}

// =========================================================================
// MÓDULO MATERIALES Y GRABACIONES DE CAPACITACIÓN MDSJ
// =========================================================================
const isMaterialModalOpen = ref(false);
const materialForm = useForm({
    titulo: '',
    tipo: 'documento' as 'documento' | 'video' | 'diapositiva' | 'enlace',
    enlace: '',
    descripcion: '',
});

function submitMaterial() {
    materialForm.post(`/cursos/${props.curso.id}/materiales`, {
        preserveScroll: true,
        onSuccess: () => {
            isMaterialModalOpen.value = false;
            materialForm.reset();
            notify.success('Recurso o grabación adjuntada exitosamente.');
        },
        onError: () => {
            notify.error('Por favor revise los campos ingresados.');
        },
    });
}

function deleteMaterial(materialId: number) {
    if (
        confirm('¿Está seguro de eliminar este material didáctico del curso?')
    ) {
        router.delete(`/cursos/${props.curso.id}/materiales/${materialId}`, {
            preserveScroll: true,
            onSuccess: () => {
                notify.success('Material eliminado correctamente.');
            },
        });
    }
}

const selectedSession = ref<number>(1);

const totalSessions = computed(() => props.curso.total_sesiones || 4);

const isQrProjectorOpen = ref(false);

const currentTime = ref('');

let timeInterval: any = null;

function updateCuscoTime() {
    nowMs.value = Date.now();

    currentTime.value = new Intl.DateTimeFormat('es-PE', {
        timeZone: 'America/Lima',

        hour: '2-digit',

        minute: '2-digit',

        second: '2-digit',

        hour12: true,
    }).format(new Date());
}

const sessionQrSvg = ref('');

const isLoadingQr = ref(false);

const qrLoadError = ref<string | null>(null);

// SC-31: el QR expira; se renueva solo unos segundos antes para que el proyector nunca muestre uno vencido.

const QR_REFRESH_MARGIN_MS = 10_000;

const qrExpiresAt = ref<number | null>(null);

const nowMs = ref(Date.now());

let qrRefreshTimer: ReturnType<typeof setTimeout> | null = null;

const qrSecondsLeft = computed(() =>
    qrExpiresAt.value === null
        ? null
        : Math.max(0, Math.ceil((qrExpiresAt.value - nowMs.value) / 1000)),
);

function clearQrRefreshTimer() {
    if (qrRefreshTimer) clearTimeout(qrRefreshTimer);

    qrRefreshTimer = null;
}

function scheduleQrRefresh() {
    clearQrRefreshTimer();

    if (!isQrProjectorOpen.value || qrExpiresAt.value === null) return;

    const delay = Math.max(
        1_000,

        qrExpiresAt.value - Date.now() - QR_REFRESH_MARGIN_MS,
    );

    qrRefreshTimer = setTimeout(() => loadSessionQr(true), delay);
}

async function loadSessionQr(silent = false) {
    if (!isQrProjectorOpen.value) return;

    const requestedSession = selectedSession.value;

    isLoadingQr.value = !silent;

    qrLoadError.value = null;

    if (!silent) {
        sessionQrSvg.value = '';

        qrExpiresAt.value = null;
    }

    try {
        const response = await fetch(
            qrSesion.url({
                curso: props.curso.id,
                sesion: selectedSession.value,
            }),

            {
                headers: { Accept: 'application/json' },
            },
        );

        const data = await response.json();

        if (!response.ok || !data.svg) {
            throw new Error(
                data?.message ||
                    'No se pudo generar el código QR de la sesión.',
            );
        }

        // Ignorar respuestas tardías si se cambió de sesión o se cerró el proyector.

        if (
            !isQrProjectorOpen.value ||
            requestedSession !== selectedSession.value
        ) {
            return;
        }

        sessionQrSvg.value = data.svg;

        qrExpiresAt.value = data.expira_en
            ? new Date(data.expira_en).getTime()
            : null;

        scheduleQrRefresh();
    } catch (e) {
        qrLoadError.value =
            e instanceof Error
                ? e.message
                : 'No se pudo generar el código QR de la sesión.';

        // Reintentar pronto: un corte breve de red no debe dejar el proyector sin QR.

        clearQrRefreshTimer();

        qrRefreshTimer = setTimeout(() => loadSessionQr(true), 5_000);
    } finally {
        isLoadingQr.value = false;
    }
}
// Default true during SSR; Node defines `navigator` without `navigator.onLine`, which would render offline UI before hydration.
const isOnline = ref(true);

const {
    cola: offlineQueue,
    sincronizando: isSyncing,
    mensajeExitoSincronizacion: syncSuccessMessage,
    cargar: loadOfflineQueue,
    guardar: saveOfflineQueue,
    encolar: enqueueOfflineMark,
    limpiarSincronizadas: clearSyncedOfflineMarks,
} = usarColaAsistenciaOffline(() => props.curso.id);

const sessionRosterPanel = ref<InstanceType<typeof PanelPadronSesion> | null>(
    null,
);

const manualIdentifier = ref('');

const manualStatus = ref<'presente' | 'tardanza'>('presente');

const isSubmittingAttendance = ref(false);

const attendanceFeedback = ref<{
    type: 'success' | 'error' | 'warning';

    text: string;
} | null>(null);

function registerManualAttendance() {
    const id = manualIdentifier.value.trim();

    if (!id) return;

    if (!isOnline.value) {
        enqueueOfflineMark(id, selectedSession.value, manualStatus.value);

        manualIdentifier.value = '';

        attendanceFeedback.value = {
            type: 'warning',

            text: `[Sin Conexión] Asistencia guardada localmente para ${id}. Se enviará al sincronizar.`,
        };

        notify.warning(
            'Asistencia sin conexión',

            `Guardada localmente para ${id}. Se sincronizará al tener red.`,

            3000,
        );

        return;
    }

    isSubmittingAttendance.value = true;

    attendanceFeedback.value = null;

    router.post(
        `/cursos/${props.curso.id}/sesiones/${selectedSession.value}/asistencia`,

        {
            identificador: id,
            estado: manualStatus.value,
            metodo: 'manual',
        },

        {
            preserveScroll: true,

            onSuccess: (page) => {
                const flash = page.props.flash as
                    | Record<string, string | null>
                    | undefined;
                if (flash?.error) {
                    attendanceFeedback.value = {
                        type: 'error',
                        text: flash.error,
                    };
                    notify.error('No se pudo registrar', flash.error, 3000);
                    return;
                }
                if (flash?.warning) {
                    attendanceFeedback.value = {
                        type: 'warning',
                        text: flash.warning,
                    };
                    notify.warning('Atención', flash.warning, 3000);
                    return;
                }

                manualIdentifier.value = '';

                void sessionRosterPanel.value?.refresh(true);

                attendanceFeedback.value = {
                    type: 'success',

                    text:
                        flash?.success ||
                        `✓ Asistencia registrada para la sesión ${selectedSession.value}.`,
                };

                notify.success(
                    'Asistencia registrada',

                    flash?.success ||
                        `Sesión ${selectedSession.value} para ${id}`,

                    1800,
                );
            },

            onError: (errs) => {
                const msg =
                    Object.values(errs)[0] ||
                    'No se pudo registrar la asistencia.';

                attendanceFeedback.value = {
                    type: 'error',

                    text: msg as string,
                };

                notify.error('Error al registrar', msg as string, 3000);
            },

            onFinish: () => {
                isSubmittingAttendance.value = false;
            },
        },
    );
}

async function syncOfflineQueue() {
    if (offlineQueue.value.length === 0 || isSyncing.value) return;

    const snapshot = offlineQueue.value.slice();
    isSyncing.value = true;
    syncSuccessMessage.value = null;

    try {
        const { ok, data } = await postJson<{
            exito?: boolean;
            sincronizadas?: number;
            omitidas?: number;
            mensaje?: string;
            resultados?: Array<{
                identificador?: string;
                numero_sesion?: number;
                marca_tiempo?: string;
                registrado_en?: string;
                estado?: string;
                resultado?: string;
                removible?: boolean;
            }>;
        }>(`/cursos/${props.curso.id}/asistencia/sincronizar`, {
            elementos: snapshot,
        });

        if (!ok || !data?.exito) {
            notify.error(
                'Error de sincronización',
                data?.mensaje ||
                    'Ocurrió un problema durante la sincronización.',
                3500,
            );
            return;
        }

        const sincronizadas = data.sincronizadas ?? 0;
        const omitidas = data.omitidas ?? 0;

        if (Array.isArray(data.resultados) && data.resultados.length > 0) {
            const removableKeys = new Set<string>();
            const estadosRemovibles = new Set([
                'sincronizada',
                'duplicada',
                'registrada',
                'omitida_duplicada',
                'no_encontrada',
                'invalida',
                'rechazada',
            ]);

            data.resultados.forEach((res, idx) => {
                const status = String(res.estado ?? res.resultado ?? '');
                const shouldRemove =
                    res.removible === true ||
                    (res.removible !== false &&
                        (estadosRemovibles.has(status) ||
                            res.estado === undefined));
                if (!shouldRemove) {
                    return;
                }
                const fallbackItem = snapshot[idx];
                const keyId = res.identificador ?? fallbackItem?.identificador;
                const keySession =
                    res.numero_sesion ?? fallbackItem?.numero_sesion;
                const keyTime =
                    res.marca_tiempo ??
                    res.registrado_en ??
                    fallbackItem?.marca_tiempo;
                if (
                    keyId !== undefined &&
                    keySession !== undefined &&
                    keyTime !== undefined
                ) {
                    removableKeys.add(`${keyId}-${keySession}-${keyTime}`);
                } else if (fallbackItem) {
                    removableKeys.add(
                        `${fallbackItem.identificador}-${fallbackItem.numero_sesion}-${fallbackItem.marca_tiempo}`,
                    );
                }
            });

            if (removableKeys.size > 0) {
                offlineQueue.value = offlineQueue.value.filter(
                    (el) =>
                        !removableKeys.has(
                            `${el.identificador}-${el.numero_sesion}-${el.marca_tiempo}`,
                        ),
                );
                saveOfflineQueue();
            }

            if (omitidas === 0 && offlineQueue.value.length === 0) {
                syncSuccessMessage.value =
                    data.mensaje ||
                    `¡Sincronización completada! Se registraron ${sincronizadas} asistencias.`;
                notify.success(
                    'Sincronización completada',
                    `Se sincronizaron ${sincronizadas} registros guardados.`,
                    2500,
                );
            } else {
                syncSuccessMessage.value =
                    data.mensaje ||
                    `Sincronización procesada: ${sincronizadas} registradas y ${omitidas} omitidas.`;
                notify.warning(
                    'Sincronización procesada',
                    `${sincronizadas} registradas y ${omitidas} omitidas (duplicadas o no válidas depuradas).`,
                    4000,
                );
            }
        } else if (omitidas === 0) {
            const idsEnviados = new Set(
                snapshot.map(
                    (el) =>
                        `${el.identificador}-${el.numero_sesion}-${el.marca_tiempo}`,
                ),
            );
            offlineQueue.value = offlineQueue.value.filter(
                (el) =>
                    !idsEnviados.has(
                        `${el.identificador}-${el.numero_sesion}-${el.marca_tiempo}`,
                    ),
            );
            saveOfflineQueue();
            syncSuccessMessage.value =
                data.mensaje ||
                `¡Sincronización completada! Se registraron ${sincronizadas} asistencias.`;
            notify.success(
                'Sincronización completada',
                `Se sincronizaron ${sincronizadas} registros guardados.`,
                2500,
            );
        } else {
            notify.warning(
                'Sincronización parcial',
                `${sincronizadas} registradas y ${omitidas} omitidas. Revise la cola pendiente.`,
                4000,
            );
        }

        void sessionRosterPanel.value?.refresh(true);
    } catch {
        notify.error(
            'Error de red',
            'No se pudo comunicar con el servidor para sincronizar la cola.',
            3500,
        );
    } finally {
        isSyncing.value = false;
    }
}

const isCloseActaModalOpen = ref(false);

const isClosingActa = ref(false);

function confirmCloseActa() {
    isClosingActa.value = true;

    router.post(
        `/cursos/${props.curso.id}/acta/cerrar`,

        {},

        {
            preserveScroll: true,

            onSuccess: (page) => {
                const flash = page.props.flash as
                    | Record<string, string | null>
                    | undefined;
                if (flash?.error) {
                    notify.error(
                        'No se pudo cerrar el acta',
                        flash.error,
                        3500,
                    );
                    return;
                }
                if (flash?.warning) {
                    notify.warning('Atención', flash.warning, 3500);
                    return;
                }

                isCloseActaModalOpen.value = false;

                notify.success(
                    'Acta oficial cerrada',

                    flash?.success ||
                        'Calificaciones y asistencias selladas con valor legal.',

                    2500,
                );
            },

            onError: () => {
                notify.error(
                    'Error al cerrar acta',

                    'No se pudo cerrar el acta del curso.',

                    3000,
                );
            },

            onFinish: () => {
                isClosingActa.value = false;
            },
        },
    );
}

const isReopenActaModalOpen = ref(false);

const isReopeningActa = ref(false);

function confirmReopenActa() {
    isReopeningActa.value = true;

    router.post(
        `/cursos/${props.curso.id}/acta/reabrir`,

        {},

        {
            preserveScroll: true,

            onSuccess: (page) => {
                const flash = page.props.flash as
                    | Record<string, string | null>
                    | undefined;
                if (flash?.error) {
                    notify.error(
                        'No se pudo reabrir el acta',
                        flash.error,
                        3500,
                    );
                    return;
                }
                if (flash?.warning) {
                    notify.warning('Atención', flash.warning, 3500);
                    return;
                }

                isReopenActaModalOpen.value = false;

                notify.success(
                    'Acta oficial reactivada',

                    flash?.success ||
                        'El acta se encuentra en modo edición para realizar correcciones o modificaciones.',

                    3000,
                );
            },

            onError: () => {
                notify.error(
                    'Error al reabrir acta',

                    'No se pudo reactivar el acta del curso.',

                    3000,
                );
            },

            onFinish: () => {
                isReopeningActa.value = false;
            },
        },
    );
}

const isIssuingCertificates = ref(false);

function bulkIssueCertificates() {
    if (
        !confirm(
            '¿Emitir los certificados digitales oficiales para todos los participantes aprobados?',
        )
    ) {
        return;
    }

    isIssuingCertificates.value = true;

    router.post(
        `/cursos/${props.curso.id}/certificados/emitir-lote`,

        {},

        {
            preserveScroll: true,

            onSuccess: (page) => {
                const flash = page.props.flash as
                    | Record<string, string | null>
                    | undefined;
                if (flash?.error) {
                    notify.error(
                        'No se pudieron emitir certificados',
                        flash.error,
                        3500,
                    );
                    return;
                }
                if (flash?.warning) {
                    notify.warning('Atención', flash.warning, 3500);
                    return;
                }

                notify.success(
                    'Certificados emitidos',

                    flash?.success ||
                        'Certificados digitales oficiales generados para participantes aprobados.',

                    2500,
                );
            },

            onError: () => {
                notify.error(
                    'Error en emisión',

                    'No se pudieron emitir los certificados masivos.',

                    3000,
                );
            },

            onFinish: () => {
                isIssuingCertificates.value = false;
            },
        },
    );
}

const searchQuery = ref('');

const statusFilter = ref<FiltroEstadoInscripcion>('todos');

const enrollmentsList = computed(() => props.curso.inscripciones || []);

const enrollmentSummary = computed(() =>
    resumirInscripciones(enrollmentsList.value, props.curso.capacidad),
);

const totalEnrolled = computed(() => enrollmentSummary.value.totalInscritos);

const registeredStudents = computed(() =>
    enrollmentsList.value.filter((e) => e.estado === 'inscrito'),
);

const inProgressStudents = computed(() =>
    enrollmentsList.value.filter((e) => e.estado === 'en_curso'),
);

const approvedStudents = computed(() =>
    enrollmentsList.value.filter((e) => e.estado === 'aprobado'),
);

const failedStudents = computed(() =>
    enrollmentsList.value.filter((e) => e.estado === 'reprobado'),
);

const cancelledStudents = computed(() =>
    enrollmentsList.value.filter((e) => e.estado === 'cancelado'),
);

const availableSpots = computed(
    () => enrollmentSummary.value.vacantesDisponibles,
);

const averageAttendance = computed(
    () => enrollmentSummary.value.asistenciaPromedio,
);

const isActaClosed = computed(() => Boolean(props.curso.acta_cerrada_en));

// Filtro general por búsqueda (usado en matriz de asistencias y actas)

const filteredEnrollments = computed(() =>
    filtrarInscripciones(enrollmentsList.value, searchQuery.value),
);

// Filtro específico para el Padrón de Matriculados con Selector de Estado

const matriculadosFilteredEnrollments = computed(() =>
    filtrarInscripciones(
        enrollmentsList.value,
        searchQuery.value,
        statusFilter.value,
    ),
);

// Modal de Inscripción Rápida

const isEnrollModalOpen = ref(false);

// Modal y CRUD: Editar Matrícula

const isEditModalOpen = ref(false);

const editingEnrollment = ref<ElementoInscripcion | null>(null);

const editForm = ref({
    status: 'inscrito' as
        | 'inscrito'
        | 'en_curso'
        | 'aprobado'
        | 'reprobado'
        | 'cancelado',

    sesiones_asistidas: 0,

    nota_final: '' as string | number,

    codigo_certificado: '',

    email: '',

    phone: '',
});

const isSaving = ref(false);

const editError = ref<string | null>(null);

function openEditModal(enrollment: ElementoInscripcion) {
    editingEnrollment.value = enrollment;

    editForm.value = {
        status: enrollment.estado,

        sesiones_asistidas: enrollment.sesiones_asistidas,

        nota_final:
            enrollment.nota_final !== null &&
            enrollment.nota_final !== undefined
                ? enrollment.nota_final
                : '',

        codigo_certificado: enrollment.codigo_certificado || '',

        email: enrollment.correo || '',

        phone: enrollment.telefono || '',
    };

    editError.value = null;

    isEditModalOpen.value = true;
}

function saveEnrollment() {
    if (!editingEnrollment.value || isActaClosed.value) return;

    isSaving.value = true;

    editError.value = null;

    router.put(
        `/inscripciones/${editingEnrollment.value.id}`,

        {
            estado: editForm.value.status,
            nota_final:
                editForm.value.nota_final === ''
                    ? null
                    : Number(editForm.value.nota_final),
            correo: editForm.value.email.trim() || null,
            telefono: editForm.value.phone.trim() || null,
        },

        {
            preserveScroll: true,

            onSuccess: (page) => {
                const flash = page.props.flash as
                    | Record<string, string | null>
                    | undefined;
                if (flash?.error) {
                    editError.value = flash.error;
                    notify.error('No se pudo actualizar', flash.error, 3000);
                    return;
                }
                if (flash?.warning) {
                    notify.warning('Atención', flash.warning, 3000);
                    return;
                }

                isEditModalOpen.value = false;

                notify.success(
                    'Matrícula actualizada',

                    flash?.success ||
                        'Los datos del participante fueron guardados.',

                    1800,
                );
            },

            onError: (errs) => {
                editError.value =
                    (Object.values(errs)[0] as string) ||
                    'Error al actualizar la matrícula.';

                notify.error('Error al actualizar', editError.value, 3000);
            },

            onFinish: () => {
                isSaving.value = false;
            },
        },
    );
}

// Asistencia Rápida (+1 sesión)

const isRecordingQuickAttendance = ref<number | null>(null);

function quickRecordAttendance(enrollment: ElementoInscripcion) {
    isRecordingQuickAttendance.value = enrollment.id;

    router.post(
        `/inscripciones/${enrollment.id}/asistencia`,

        {},

        {
            preserveScroll: true,

            onSuccess: (page) => {
                const flash = page.props.flash as
                    | Record<string, string | null>
                    | undefined;
                if (flash?.error) {
                    notify.error(
                        'No se pudo registrar asistencia',
                        flash.error,
                        3000,
                    );
                    return;
                }
                if (flash?.warning) {
                    notify.warning('Atención', flash.warning, 3000);
                    return;
                }

                notify.success(
                    'Asistencia rápida (+1)',

                    flash?.success ||
                        `Registrada para ${enrollment.nombres} ${enrollment.paterno}`,

                    1500,
                );
            },

            onError: (errors) => {
                const msg =
                    Object.values(errors)[0] ||
                    'No se pudo registrar la asistencia rápida.';
                notify.error(
                    'Error al registrar asistencia',
                    String(msg),
                    3000,
                );
            },

            onFinish: () => {
                isRecordingQuickAttendance.value = null;
            },
        },
    );
}

// Emitir Certificado Individual para participante aprobado

const isIssuingSingleCert = ref<number | null>(null);

function issueSingleCertificate(enrollment: ElementoInscripcion) {
    if (
        !confirm(
            `¿Emitir certificado oficial con código único para ${enrollment.nombres} ${enrollment.paterno}?`,
        )
    )
        return;

    isIssuingSingleCert.value = enrollment.id;

    router.post(
        `/inscripciones/${enrollment.id}/certificado`,

        {},

        {
            preserveScroll: true,

            onSuccess: (page) => {
                const flash = page.props.flash as
                    | Record<string, string | null>
                    | undefined;
                if (flash?.error) {
                    notify.error(
                        'No se pudo emitir certificado',
                        flash.error,
                        3500,
                    );
                    return;
                }
                if (flash?.warning) {
                    notify.warning('Atención', flash.warning, 3500);
                    return;
                }

                notify.success(
                    'Certificado generado',

                    flash?.success ||
                        `Emitido para ${enrollment.nombres} ${enrollment.paterno}`,

                    2000,
                );
            },

            onError: (errors) => {
                const msg =
                    Object.values(errors)[0] ||
                    'No se pudo emitir el certificado.';
                notify.error('Error al emitir certificado', String(msg), 3000);
            },

            onFinish: () => {
                isIssuingSingleCert.value = null;
            },
        },
    );
}

// Modal y CRUD: Eliminar / Desmatricular Participante

const isDeleteModalOpen = ref(false);

const enrollmentToDelete = ref<ElementoInscripcion | null>(null);

const isDeletingEnrollment = ref(false);

function openDeleteModal(enrollment: ElementoInscripcion) {
    enrollmentToDelete.value = enrollment;

    isDeleteModalOpen.value = true;
}

function confirmDeleteEnrollment() {
    if (!enrollmentToDelete.value || isActaClosed.value) return;

    isDeletingEnrollment.value = true;

    router.delete(`/inscripciones/${enrollmentToDelete.value.id}`, {
        preserveScroll: true,

        onSuccess: (page) => {
            const flash = page.props.flash as
                | Record<string, string | null>
                | undefined;
            if (flash?.error) {
                notify.error('No se pudo desmatricular', flash.error, 3500);
                return;
            }
            if (flash?.warning) {
                notify.warning('Atención', flash.warning, 3500);
                return;
            }

            isDeleteModalOpen.value = false;

            enrollmentToDelete.value = null;

            notify.success(
                'Matrícula eliminada',

                flash?.success ||
                    'El participante fue desmatriculado con éxito.',

                2000,
            );
        },

        onError: () => {
            notify.error(
                'Error al desmatricular',

                'No se pudo eliminar la matrícula del participante.',

                3000,
            );
        },

        onFinish: () => {
            isDeletingEnrollment.value = false;
        },
    });
}

// Modal: Ver Credencial Digital con Código QR

const {
    modalCredencialAbierto,
    inscripcionCredencial,
    qrCredencialSvg,
    codigoQrCredencial,
    cargandoQrCredencial,
    abrirModalCredencial: viewCredential,
    copiarCodigoCredencial,
} = usarModalCredencial();

// Estilo de Badges de Estado

function getStatusBadge(status: string) {
    const badge = obtenerInsigniaEstadoInscripcion(status);

    return {
        label: badge.etiqueta,

        classes: badge.clase,
    };
}

const marcarEnLinea = () => {
    isOnline.value = true;
};
const marcarSinLinea = () => {
    isOnline.value = false;
};

onMounted(() => {
    updateCuscoTime();

    timeInterval = setInterval(updateCuscoTime, 1000);

    loadOfflineQueue();

    if (typeof window !== 'undefined') {
        isOnline.value = navigator.onLine ?? true;

        window.addEventListener('online', marcarEnLinea);

        window.addEventListener('offline', marcarSinLinea);
    }
});

watch([selectedSession, isQrProjectorOpen], () => {
    if (isQrProjectorOpen.value) {
        loadSessionQr();
    } else {
        clearQrRefreshTimer();

        qrExpiresAt.value = null;
    }
});

onUnmounted(() => {
    if (timeInterval) clearInterval(timeInterval);

    clearQrRefreshTimer();

    if (typeof window !== 'undefined') {
        window.removeEventListener('online', marcarEnLinea);
        window.removeEventListener('offline', marcarSinLinea);
    }
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`${course.titulo} - SIGC-MDSJ`" />

        <div
            class="mx-auto w-full max-w-7xl min-w-0 space-y-6 overflow-x-clip px-4 py-6 sm:px-6 sm:py-8 lg:px-8"
        >
            <!-- Barra de alternancia de vista exclusiva para Docentes y Administradores (Staff) -->

            <div
                v-if="isStaff"
                class="flex flex-col gap-3 rounded-2xl border border-slate-800 bg-slate-900 p-3.5 text-white shadow-sm lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex min-w-0 items-center gap-2.5">
                    <div
                        class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#3484a5] text-amber-300"
                    >
                        <ShieldCheck class="size-4" />
                    </div>

                    <div class="min-w-0">
                        <div class="text-xs font-black">
                            Personal Autorizado: Docente / Administrador
                        </div>

                        <div class="text-[11px] text-slate-300">
                            Alterna entre el panel de gestión académica
                            confidencial y la vista pública del curso.
                        </div>
                    </div>
                </div>

                <div
                    class="grid w-full grid-cols-1 gap-2 min-[420px]:grid-cols-2 sm:flex sm:w-auto sm:flex-wrap sm:items-center lg:shrink-0"
                >
                    <Button
                        type="button"
                        size="sm"
                        :variant="
                            staffViewMode === 'management'
                                ? 'default'
                                : 'secondary'
                        "
                        class="w-full cursor-pointer justify-center text-xs font-black sm:w-auto"
                        :class="
                            staffViewMode === 'management'
                                ? 'bg-[#3484a5] text-white shadow-xs hover:bg-[#153542]'
                                : 'bg-slate-800 text-slate-200'
                        "
                        @click="staffViewMode = 'management'"
                    >
                        <Users class="mr-1.5 size-3.5 shrink-0" />

                        Panel Académico (Staff)
                    </Button>

                    <Button
                        type="button"
                        size="sm"
                        :variant="
                            staffViewMode === 'public' ? 'default' : 'secondary'
                        "
                        class="w-full cursor-pointer justify-center text-xs font-black sm:w-auto"
                        :class="
                            staffViewMode === 'public'
                                ? 'bg-amber-600 text-slate-950 shadow-xs hover:bg-amber-500'
                                : 'bg-slate-800 text-slate-200'
                        "
                        @click="staffViewMode = 'public'"
                    >
                        <Eye class="mr-1.5 size-3.5 shrink-0" />

                        Vista Pública Informativa
                    </Button>
                </div>
            </div>

            <!-- 1. VISTA PÚBLICA INFORMATIVA (Público General, Visitantes, Alumnos, o Staff en modo preview) -->

            <div
                v-if="!isStaff || staffViewMode === 'public'"
                class="space-y-6"
            >
                <div
                    class="flex flex-wrap items-center justify-between gap-2 pb-1"
                >
                    <Button
                        as-child
                        variant="ghost"
                        size="sm"
                        class="-ml-2 text-xs text-slate-600 dark:text-slate-400"
                    >
                        <Link href="/cursos">
                            <ArrowLeft class="mr-1 size-3.5" />

                            Catálogo de Capacitaciones
                        </Link>
                    </Button>

                    <div v-if="can.update" class="flex items-center gap-2">
                        <Button
                            as-child
                            variant="outline"
                            size="sm"
                            class="text-xs font-bold"
                        >
                            <Link :href="`/cursos/${course.id}/editar`">
                                <Pencil class="mr-1.5 size-3.5" />

                                Editar Curso
                            </Link>
                        </Button>
                    </div>
                </div>

                <VistaPublicaCurso
                    :course="course"
                    :modules="modules || []"
                    :my-enrollment="myEnrollment"
                    @open-enrollment="isEnrollModalOpen = true"
                />
            </div>

            <!-- 2. PANEL PRIVADO DE GESTIÓN ACADÉMICA (Solo para Staff en modo management) -->

            <div
                v-else-if="isStaff && staffViewMode === 'management'"
                class="space-y-6"
            >
                <!-- Header Superior Oficial San Jerónimo -->

                <div
                    class="flex flex-col gap-4 border-b pb-5 md:flex-row md:items-center md:justify-between dark:border-slate-800"
                >
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <Button
                                as-child
                                variant="ghost"
                                size="sm"
                                class="-ml-2 text-xs text-slate-600 dark:text-slate-400"
                            >
                                <Link href="/cursos">
                                    <ArrowLeft class="mr-1 size-3.5" />

                                    Catálogo de Capacitaciones
                                </Link>
                            </Button>

                            <span
                                class="rounded border border-sky-300 bg-sky-100 px-2 py-0.5 font-mono text-xs font-black text-sky-950 dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200"
                            >
                                {{ course.codigo }}
                            </span>

                            <Badge
                                variant="outline"
                                class="text-xs font-bold"
                                :class="
                                    obtenerInsigniaEstadoCurso(course.estado)
                                        .clase
                                "
                            >
                                {{
                                    obtenerInsigniaEstadoCurso(course.estado)
                                        .etiqueta
                                }}
                            </Badge>

                            <template v-if="isActaClosed">
                                <Badge
                                    class="bg-emerald-700 text-xs font-bold text-white"
                                >
                                    <Lock class="mr-1 size-3" />

                                    Acta Cerrada Oficialmente
                                </Badge>

                                <Button
                                    v-if="can.reopen_acta"
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    class="h-6 cursor-pointer border-amber-600 bg-amber-50 px-2 text-[11px] font-bold text-amber-950 shadow-2xs hover:bg-amber-100 dark:border-amber-600 dark:bg-amber-950 dark:text-amber-200 dark:hover:bg-amber-900/60"
                                    title="Reabrir acta oficial para corregir calificaciones o asistencias"
                                    @click="isReopenActaModalOpen = true"
                                >
                                    <Unlock
                                        class="mr-1 size-3 text-amber-700"
                                    />

                                    Reabrir / Modificar Acta
                                </Button>
                            </template>

                            <Badge
                                v-else
                                variant="secondary"
                                class="text-xs font-bold"
                            >
                                <Unlock class="mr-1 size-3" />

                                Acta Abierta (En Edición)
                            </Badge>
                        </div>

                        <h1
                            class="text-2xl font-black tracking-tight break-words text-slate-950 sm:text-3xl dark:text-white"
                        >
                            {{ course.titulo }}
                        </h1>

                        <!-- Etiquetas de Informacion Academica Destacada (Organizador y Ponente) -->
                        <div class="flex flex-wrap items-center gap-2 pt-2">
                            <!-- Código PDP - SERVIR / MDSJ -->
                            <div
                                v-if="course.codigo_pdp"
                                class="flex max-w-full min-w-0 items-center gap-1.5 rounded-lg border border-indigo-200/90 bg-indigo-50/90 px-3 py-1.5 text-xs font-bold text-indigo-950 dark:border-indigo-900/60 dark:bg-indigo-950/40 dark:text-indigo-200"
                            >
                                <ShieldCheck
                                    class="size-4 shrink-0 text-indigo-600 dark:text-indigo-400"
                                />
                                <span class="min-w-0 break-words"
                                    ><span
                                        class="font-extrabold text-indigo-700 dark:text-indigo-400"
                                        >PDP SERVIR:</span
                                    >
                                    {{ course.codigo_pdp }}
                                    <span
                                        v-if="course.categoria_pdp"
                                        class="text-[11px] font-normal text-indigo-600 dark:text-indigo-300"
                                        >({{ course.categoria_pdp }})</span
                                    ></span
                                >
                            </div>

                            <!-- Modalidad de Capacitación -->
                            <div
                                v-if="course.modalidad"
                                class="flex max-w-full min-w-0 items-center gap-1.5 rounded-lg border border-emerald-200/90 bg-emerald-50/90 px-3 py-1.5 text-xs font-bold text-emerald-950 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-200"
                            >
                                <Users
                                    v-if="course.modalidad === 'presencial'"
                                    class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400"
                                />
                                <Video
                                    v-else-if="course.modalidad === 'virtual'"
                                    class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400"
                                />
                                <DoorOpen
                                    v-else
                                    class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400"
                                />
                                <span class="min-w-0 break-words capitalize"
                                    >Modalidad:
                                    <strong>{{
                                        course.modalidad
                                    }}</strong></span
                                >
                            </div>

                            <!-- Botón Sala Virtual (Si aplica) -->
                            <a
                                v-if="
                                    urlHttpSegura(course.enlace_reunion_virtual)
                                "
                                :href="
                                    urlHttpSegura(
                                        course.enlace_reunion_virtual,
                                    )!
                                "
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex max-w-full min-w-0 items-center gap-1.5 rounded-lg border border-purple-200 bg-purple-50 px-3 py-1.5 text-xs font-bold text-purple-700 transition-colors hover:bg-purple-100 dark:border-purple-800 dark:bg-purple-950/40 dark:text-purple-300 dark:hover:bg-purple-900/50"
                            >
                                <Video
                                    class="size-4 shrink-0 text-purple-600"
                                />
                                <span class="min-w-0 break-words"
                                    >Ingresar a Sala Virtual</span
                                >
                                <ExternalLink
                                    class="size-3 shrink-0 text-purple-400"
                                />
                            </a>

                            <!-- Entidad Organizadora (Azul Institucional MDSJ) -->
                            <div
                                class="flex max-w-full min-w-0 items-center gap-1.5 rounded-lg border border-[#1a6b8a]/20 bg-[#1a6b8a]/5 px-3 py-1.5 text-xs font-bold text-[#1a6b8a] dark:border-[#3484a5]/40 dark:bg-[#1a6b8a]/20 dark:text-[#88c0d7]"
                            >
                                <Building2
                                    class="size-4 shrink-0 text-[#1a6b8a] dark:text-[#3484a5]"
                                />
                                <span class="min-w-0 break-words"
                                    ><span
                                        class="font-extrabold text-[#1a6b8a] dark:text-[#88c0d7]"
                                        >Organiza:</span
                                    >
                                    {{
                                        course.institucion ||
                                        'Municipalidad de San Jerónimo'
                                    }}</span
                                >
                            </div>

                            <!-- Ponente / Docente a Cargo (Ambar Vivo) -->
                            <div
                                class="flex max-w-full min-w-0 items-center gap-1.5 rounded-lg border border-amber-200/90 bg-amber-50/90 px-3 py-1.5 text-xs font-bold text-amber-950 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200"
                            >
                                <GraduationCap
                                    class="size-4 shrink-0 text-amber-600 dark:text-amber-400"
                                />
                                <span class="min-w-0 break-words">
                                    <span
                                        class="font-extrabold text-amber-700 dark:text-amber-400"
                                        >Ponente / Docente:</span
                                    >
                                    {{
                                        course.docente
                                            ? `${course.docente.name} ${course.docente.paterno || ''}`
                                            : course.nombre_docente ||
                                              'Por asignar'
                                    }}
                                </span>
                            </div>

                            <!-- Duracion y Horas Academicas -->
                            <div
                                class="flex max-w-full min-w-0 items-center gap-1.5 rounded-lg border border-sky-200/80 bg-sky-50/70 px-3 py-1.5 text-xs font-semibold text-sky-950 dark:border-sky-900/60 dark:bg-sky-950/40 dark:text-sky-200"
                            >
                                <Award
                                    class="size-4 shrink-0 text-sky-600 dark:text-sky-400"
                                />
                                <span class="min-w-0 break-words"
                                    >Valor Oficial:
                                    <strong>{{ course.horas }} hrs.</strong> ({{
                                        course.total_sesiones
                                    }}
                                    sesiones)</span
                                >
                            </div>
                        </div>
                    </div>

                    <div
                        class="flex w-full flex-wrap items-center gap-2 sm:w-auto md:shrink-0"
                    >
                        <Button
                            v-if="
                                course.estado === 'abierto' ||
                                can.manage_enrollments
                            "
                            size="sm"
                            :class="[
                                BOTONES_TEMA.primario,

                                'flex-1 justify-center text-xs font-bold shadow-xs sm:flex-initial',
                            ]"
                            @click="isEnrollModalOpen = true"
                        >
                            <Plus class="mr-1.5 size-3.5 shrink-0" />

                            Inscribir Participante
                        </Button>

                        <Button
                            v-if="can.update"
                            as-child
                            variant="outline"
                            size="sm"
                            class="flex-1 justify-center text-xs font-bold sm:flex-initial"
                        >
                            <Link :href="`/cursos/${course.id}/editar`">
                                <Pencil class="mr-1.5 size-3.5 shrink-0" />

                                Editar Curso
                            </Link>
                        </Button>
                    </div>
                </div>

                <!-- Banner Alerta Modo Sin Conexión / Offline (SIGC-12) -->

                <div
                    v-if="!isOnline || offlineQueue.length > 0"
                    class="rounded-xl border p-4 transition-all"
                    :class="
                        !isOnline
                            ? 'border-amber-300 bg-amber-50 text-amber-950 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200'
                            : 'border-sky-300 bg-sky-50 text-sky-950 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-200'
                    "
                >
                    <div
                        class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-full"
                                :class="
                                    !isOnline
                                        ? 'bg-amber-200 text-amber-900 dark:bg-amber-900 dark:text-amber-200'
                                        : 'bg-sky-200 text-sky-900 dark:bg-sky-900 dark:text-sky-200'
                                "
                            >
                                <WifiOff v-if="!isOnline" class="size-5" />

                                <Wifi v-else class="size-5" />
                            </div>

                            <div class="min-w-0">
                                <div class="text-sm font-black">
                                    <span v-if="!isOnline"
                                        >Modo Sin Conexión Activo (Trabajo
                                        Offline)</span
                                    >

                                    <span v-else
                                        >Conexión Restablecida · Sincronización
                                        Pendiente</span
                                    >
                                </div>

                                <div class="mt-0.5 text-xs">
                                    Hay

                                    <strong>{{ offlineQueue.length }}</strong>

                                    asistencia(s) guardadas localmente en este
                                    equipo.
                                </div>
                            </div>
                        </div>

                        <Button
                            v-if="offlineQueue.length > 0"
                            size="sm"
                            :disabled="!isOnline || isSyncing"
                            class="w-full shrink-0 justify-center bg-amber-700 text-xs font-black text-white hover:bg-amber-800 sm:w-auto"
                            @click="syncOfflineQueue"
                        >
                            <RefreshCw
                                :class="[
                                    'mr-1.5 size-3.5',

                                    isSyncing ? 'animate-spin' : '',
                                ]"
                            />

                            {{
                                isSyncing
                                    ? 'Sincronizando...'
                                    : 'Sincronizar Ahora'
                            }}
                        </Button>
                    </div>

                    <div
                        v-if="syncSuccessMessage"
                        class="mt-2 text-xs font-bold text-emerald-800 dark:text-emerald-300"
                    >
                        {{ syncSuccessMessage }}
                    </div>
                </div>

                <!-- 4 TARJETAS DE MÉTRICAS GLOBALES DEL CURSO (POSICIÓN FIJA Y ESTABLE PARA TODAS LAS PESTAÑAS) -->

                <div
                    class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <!-- Total Matriculados -->

                    <Card
                        class="border-2 border-sky-300 bg-sky-50/50 shadow-xs dark:border-[#3484a5] dark:bg-[#153542]/20"
                    >
                        <CardHeader class="pb-2">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <CardDescription
                                    class="text-xs font-bold text-sky-950 dark:text-[#badbe9]"
                                >
                                    Total Inscritos
                                </CardDescription>

                                <div
                                    class="flex size-7 items-center justify-center rounded-lg bg-[#3484a5] text-white shadow-xs"
                                >
                                    <Users class="size-3.5" />
                                </div>
                            </div>

                            <CardTitle
                                class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 pt-1 text-2xl font-black text-slate-900 dark:text-white"
                            >
                                <span>{{ totalEnrolled }}</span>

                                <span
                                    class="text-xs font-semibold text-slate-500"
                                    >/ {{ course.capacidad }} vacantes</span
                                >
                            </CardTitle>
                        </CardHeader>

                        <CardContent
                            class="text-xs text-slate-600 dark:text-slate-400"
                        >
                            <div
                                class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800"
                            >
                                <div
                                    class="h-full rounded-full bg-[#3484a5] transition-all"
                                    :style="{
                                        width: `${Math.min(100, (totalEnrolled / (course.capacidad || 1)) * 100)}%`,
                                    }"
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <!-- En Curso -->

                    <Card
                        class="border-2 border-amber-300 bg-amber-50/50 shadow-xs dark:border-amber-900 dark:bg-amber-950/20"
                    >
                        <CardHeader class="pb-2">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <CardDescription
                                    class="text-xs font-bold text-amber-950 dark:text-amber-300"
                                >
                                    Alumnos En Curso
                                </CardDescription>

                                <div
                                    class="flex size-7 items-center justify-center rounded-lg bg-amber-600 text-white shadow-xs"
                                >
                                    <Calendar class="size-3.5" />
                                </div>
                            </div>

                            <CardTitle
                                class="pt-1 text-2xl font-black text-slate-900 dark:text-white"
                            >
                                {{ inProgressStudents.length }}
                            </CardTitle>
                        </CardHeader>

                        <CardContent
                            class="text-xs font-semibold text-amber-800 dark:text-amber-300"
                        >
                            Asistiendo regularmente a clases
                        </CardContent>
                    </Card>

                    <!-- Aprobados -->

                    <Card
                        class="border-2 border-emerald-300 bg-emerald-50/50 shadow-xs dark:border-emerald-900 dark:bg-emerald-950/20"
                    >
                        <CardHeader class="pb-2">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <CardDescription
                                    class="text-xs font-bold text-emerald-950 dark:text-emerald-300"
                                >
                                    Aprobados / Aptos
                                </CardDescription>

                                <div
                                    class="flex size-7 items-center justify-center rounded-lg bg-emerald-700 text-white shadow-xs"
                                >
                                    <Award class="size-3.5" />
                                </div>
                            </div>

                            <CardTitle
                                class="pt-1 text-2xl font-black text-slate-900 dark:text-white"
                            >
                                {{ approvedStudents.length }}
                            </CardTitle>
                        </CardHeader>

                        <CardContent
                            class="text-xs font-semibold text-emerald-800 dark:text-emerald-300"
                        >
                            Nota >= 11 y asistencia >=

                            {{ course.porcentaje_asistencia_minima }}%
                        </CardContent>
                    </Card>

                    <!-- Vacantes Disponibles -->

                    <Card
                        class="border-2 border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900"
                    >
                        <CardHeader class="pb-2">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <CardDescription
                                    class="text-xs font-bold text-slate-700 dark:text-slate-300"
                                >
                                    Vacantes Libres
                                </CardDescription>

                                <div
                                    class="flex size-7 items-center justify-center rounded-lg bg-slate-800 text-white shadow-xs"
                                >
                                    <CheckCircle2 class="size-3.5" />
                                </div>
                            </div>

                            <CardTitle
                                class="pt-1 text-2xl font-black text-[#3484a5] dark:text-[#88c0d7]"
                            >
                                {{ availableSpots }}
                            </CardTitle>
                        </CardHeader>

                        <CardContent
                            class="text-xs font-semibold text-slate-600 dark:text-slate-400"
                        >
                            Cupos disponibles para inscripción
                        </CardContent>
                    </Card>
                </div>

                <!-- NAVEGACIÓN POR 5 PESTAÑAS ACADÉMICAS (STICKY PERMANENTE EN SCROLL) -->

                <div
                    class="sticky top-16 z-30 -mx-4 border-b border-slate-200/90 bg-white/95 px-4 py-2.5 shadow-xs backdrop-blur-md sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8 dark:border-slate-800/90 dark:bg-slate-950/95"
                >
                    <nav
                        class="custom-scrollbar flex flex-nowrap items-center gap-1.5 overflow-x-auto pb-1 sm:gap-2"
                        aria-label="Tabs"
                    >
                        <button
                            type="button"
                            @click="activeTab = 'matriculados'"
                            :class="[
                                'flex shrink-0 cursor-pointer items-center gap-2 rounded-xl px-3.5 py-2.5 text-xs font-black whitespace-nowrap transition-all',

                                activeTab === 'matriculados'
                                    ? 'text-white shadow-sm ring-1 ring-black/10'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800',
                            ]"
                            :style="
                                activeTab === 'matriculados'
                                    ? {
                                          backgroundColor:
                                              'var(--institutional, #3484a5)',
                                      }
                                    : {}
                            "
                        >
                            <Users class="size-3.5" />

                            <span>Matriculados</span>

                            <span
                                :class="[
                                    'rounded-full px-1.5 py-0.5 text-[10px] font-bold',

                                    activeTab === 'matriculados'
                                        ? 'bg-white/20 text-white'
                                        : 'bg-sky-100 text-[#3484a5] dark:bg-[#153542] dark:text-sky-200',
                                ]"
                            >
                                {{ totalEnrolled }}
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'asistencia'"
                            :class="[
                                'flex shrink-0 cursor-pointer items-center gap-2 rounded-xl px-3.5 py-2.5 text-xs font-black whitespace-nowrap transition-all',

                                activeTab === 'asistencia'
                                    ? 'text-white shadow-sm ring-1 ring-black/10'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800',
                            ]"
                            :style="
                                activeTab === 'asistencia'
                                    ? {
                                          backgroundColor:
                                              'var(--institutional, #3484a5)',
                                      }
                                    : {}
                            "
                        >
                            <QrCode class="size-3.5" />

                            <span>Asistencias</span>
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'auditorio'"
                            :class="[
                                'flex shrink-0 cursor-pointer items-center gap-2 rounded-xl px-3.5 py-2.5 text-xs font-black whitespace-nowrap transition-all',
                                activeTab === 'auditorio'
                                    ? 'text-white shadow-sm ring-1 ring-black/10'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800',
                            ]"
                            :style="
                                activeTab === 'auditorio'
                                    ? {
                                          backgroundColor:
                                              'var(--institutional, #3484a5)',
                                      }
                                    : {}
                            "
                        >
                            <Barcode class="size-3.5" />
                            <span>Permanencia Auditorio</span>
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'notas'"
                            :class="[
                                'flex shrink-0 cursor-pointer items-center gap-2 rounded-xl px-3.5 py-2.5 text-xs font-black whitespace-nowrap transition-all',

                                activeTab === 'notas'
                                    ? 'text-white shadow-sm ring-1 ring-black/10'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800',
                            ]"
                            :style="
                                activeTab === 'notas'
                                    ? {
                                          backgroundColor:
                                              'var(--institutional, #3484a5)',
                                      }
                                    : {}
                            "
                        >
                            <FileText class="size-3.5" />

                            <span>Notas y Acta</span>

                            <span
                                v-if="isActaClosed"
                                class="size-2 rounded-full bg-emerald-400"
                            ></span>
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'certificados'"
                            :class="[
                                'flex shrink-0 cursor-pointer items-center gap-2 rounded-xl px-3.5 py-2.5 text-xs font-black whitespace-nowrap transition-all',

                                activeTab === 'certificados'
                                    ? 'text-white shadow-sm ring-1 ring-black/10'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800',
                            ]"
                            :style="
                                activeTab === 'certificados'
                                    ? {
                                          backgroundColor:
                                              'var(--institutional, #3484a5)',
                                      }
                                    : {}
                            "
                        >
                            <Award class="size-3.5" />

                            <span>Certificados</span>

                            <span
                                :class="[
                                    'rounded-full px-1.5 py-0.5 text-[10px] font-bold',

                                    activeTab === 'certificados'
                                        ? 'bg-white/20 text-white'
                                        : 'bg-sky-100 text-[#3484a5] dark:bg-[#153542] dark:text-sky-200',
                                ]"
                            >
                                {{ approvedStudents.length }}
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'materiales'"
                            :class="[
                                'flex shrink-0 cursor-pointer items-center gap-2 rounded-xl px-3.5 py-2.5 text-xs font-black whitespace-nowrap transition-all',
                                activeTab === 'materiales'
                                    ? 'text-white shadow-sm ring-1 ring-black/10'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800',
                            ]"
                            :style="
                                activeTab === 'materiales'
                                    ? {
                                          backgroundColor:
                                              'var(--institutional, #3484a5)',
                                      }
                                    : {}
                            "
                        >
                            <Video class="size-3.5" />
                            <span>Materiales y Grabaciones</span>
                            <span
                                :class="[
                                    'rounded-full px-1.5 py-0.5 text-[10px] font-bold',
                                    activeTab === 'materiales'
                                        ? 'bg-white/20 text-white'
                                        : 'bg-sky-100 text-[#3484a5] dark:bg-[#153542] dark:text-sky-200',
                                ]"
                            >
                                {{ course.materiales?.length || 0 }}
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'avisos'"
                            :class="[
                                'flex shrink-0 cursor-pointer items-center gap-2 rounded-xl px-3.5 py-2.5 text-xs font-black whitespace-nowrap transition-all',
                                activeTab === 'avisos'
                                    ? 'text-white shadow-sm ring-1 ring-black/10'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800',
                            ]"
                            :style="
                                activeTab === 'avisos'
                                    ? {
                                          backgroundColor:
                                              'var(--institutional, #3484a5)',
                                      }
                                    : {}
                            "
                        >
                            <Bell class="size-3.5" />
                            <span>Avisos y Recordatorios</span>
                            <span
                                :class="[
                                    'rounded-full px-1.5 py-0.5 text-[10px] font-bold',
                                    activeTab === 'avisos'
                                        ? 'bg-white/20 text-white'
                                        : 'bg-sky-100 text-[#3484a5] dark:bg-[#153542] dark:text-sky-200',
                                ]"
                            >
                                {{ course.avisos?.length || 0 }}
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="activeTab = 'reportes'"
                            :class="[
                                'flex shrink-0 cursor-pointer items-center gap-2 rounded-xl px-3.5 py-2.5 text-xs font-black whitespace-nowrap transition-all',

                                activeTab === 'reportes'
                                    ? 'text-white shadow-sm ring-1 ring-black/10'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800',
                            ]"
                            :style="
                                activeTab === 'reportes'
                                    ? {
                                          backgroundColor:
                                              'var(--institutional, #3484a5)',
                                      }
                                    : {}
                            "
                        >
                            <FileSpreadsheet class="size-3.5" />

                            <span>Reportes CSV</span>
                        </button>
                    </nav>
                </div>

                <!-- ============================================================ -->

                <!-- CONTENIDO DE LA PESTAÑA 1: PADRÓN DE MATRICULADOS (CRUD)     -->

                <!-- ============================================================ -->

                <div v-if="activeTab === 'matriculados'" class="space-y-6">
                    <!-- Card Principal: Tabla Padrón de Matriculados (Misma Dimensión y Borde) -->

                    <Card
                        class="overflow-hidden border-slate-200 shadow-sm dark:border-slate-800"
                    >
                        <CardHeader
                            class="flex flex-col gap-4 border-b bg-slate-50/80 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between dark:bg-slate-900/80"
                        >
                            <div class="min-w-0">
                                <CardTitle
                                    class="flex items-center gap-2 text-base font-black"
                                >
                                    <Users
                                        class="size-4 shrink-0 text-[#3484a5]"
                                    />

                                    Padrón de Participantes Inscritos (CRUD
                                    Oficial)
                                </CardTitle>

                                <CardDescription class="mt-0.5 text-xs">
                                    Lista nominal de personas matriculadas con
                                    control de asistencia, notas y acciones de
                                    gestión académica.
                                </CardDescription>
                            </div>

                            <!-- Botones de Acción de Cabecera -->

                            <div
                                class="flex w-full flex-wrap items-center gap-2 lg:w-auto lg:shrink-0"
                            >
                                <Button
                                    v-if="can.manage_enrollments"
                                    size="sm"
                                    :class="[
                                        BOTONES_TEMA.primario,

                                        'w-full justify-center text-xs font-black shadow-xs min-[420px]:w-auto',
                                    ]"
                                    @click="isEnrollModalOpen = true"
                                >
                                    <UserPlus
                                        class="mr-1.5 size-3.5 shrink-0"
                                    />

                                    + Inscribir Participante
                                </Button>

                                <Button
                                    as-child
                                    variant="outline"
                                    size="sm"
                                    class="w-full justify-center border-slate-300 text-xs font-bold hover:text-[#3484a5] min-[420px]:w-auto dark:border-slate-700 dark:text-slate-200 dark:hover:text-[#88c0d7]"
                                >
                                    <a
                                        :href="`/cursos/${course.id}/reportes/asistencia-csv`"
                                        target="_blank"
                                    >
                                        <FileSpreadsheet
                                            class="mr-1.5 size-3.5 shrink-0 text-emerald-700 dark:text-emerald-400"
                                        />

                                        Descargar CSV
                                    </a>
                                </Button>
                            </div>
                        </CardHeader>

                        <!-- Barra de Búsqueda y Filtros de Estado -->

                        <div
                            class="flex flex-col items-stretch justify-between gap-3 border-b border-slate-200 bg-white p-4 md:flex-row md:items-center dark:border-slate-800 dark:bg-slate-950"
                        >
                            <div
                                class="relative w-full min-w-0 md:max-w-xs md:flex-1"
                            >
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                />

                                <Input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Buscar por DNI, nombres, email o teléfono..."
                                    class="h-9 pl-9 text-xs font-medium"
                                />
                            </div>

                            <!-- Selector de Filtro de Estado -->

                            <div
                                class="flex w-full min-w-0 items-center gap-2 md:w-auto md:shrink-0"
                            >
                                <span
                                    class="flex shrink-0 items-center gap-1 text-xs font-bold whitespace-nowrap text-slate-600 dark:text-slate-400"
                                >
                                    <Filter class="size-3.5 shrink-0" />

                                    Estado:
                                </span>

                                <Select
                                    :model-value="statusFilter"
                                    @update:model-value="
                                        statusFilter = String(
                                            $event ?? 'todos',
                                        ) as FiltroEstadoInscripcion
                                    "
                                >
                                    <SelectTrigger
                                        class="min-w-0 flex-1 cursor-pointer overflow-hidden rounded-xl border-slate-300 bg-white text-xs font-bold text-slate-800 md:w-56 md:flex-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                                    >
                                        <SelectValue
                                            placeholder="Todos los Estados"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            value="todos"
                                            class="text-xs font-bold"
                                        >
                                            Todos los Estados ({{
                                                totalEnrolled
                                            }})
                                        </SelectItem>
                                        <SelectItem
                                            value="inscrito"
                                            class="text-xs font-bold"
                                        >
                                            Inscritos ({{
                                                registeredStudents.length
                                            }})
                                        </SelectItem>
                                        <SelectItem
                                            value="en_curso"
                                            class="text-xs font-bold"
                                        >
                                            En Curso ({{
                                                inProgressStudents.length
                                            }})
                                        </SelectItem>
                                        <SelectItem
                                            value="aprobado"
                                            class="text-xs font-bold"
                                        >
                                            Aprobados ({{
                                                approvedStudents.length
                                            }})
                                        </SelectItem>
                                        <SelectItem
                                            value="reprobado"
                                            class="text-xs font-bold"
                                        >
                                            Reprobados ({{
                                                failedStudents.length
                                            }})
                                        </SelectItem>
                                        <SelectItem
                                            value="cancelado"
                                            class="text-xs font-bold"
                                        >
                                            Cancelados ({{
                                                cancelledStudents.length
                                            }})
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <!-- Contenido de la Tabla Compacta (Con Scroll Horizontal Suave en Pantallas Estrechas) -->

                        <CardContent class="p-0">
                            <div class="hidden w-full overflow-x-auto md:block">
                                <table
                                    class="w-full border-collapse text-left text-xs"
                                >
                                    <thead>
                                        <tr
                                            class="border-b bg-slate-100/90 text-[11px] font-black tracking-wider text-slate-700 uppercase dark:bg-slate-900 dark:text-slate-300"
                                        >
                                            <th
                                                class="w-28 px-3 py-2.5 text-left"
                                            >
                                                DNI
                                            </th>

                                            <th class="px-3 py-2.5 text-left">
                                                Participante y Contacto
                                            </th>

                                            <th
                                                class="w-28 px-2 py-2.5 text-center"
                                            >
                                                Asistencia
                                            </th>

                                            <th
                                                class="w-16 px-2 py-2.5 text-center"
                                            >
                                                Nota
                                            </th>

                                            <th
                                                class="w-24 px-2 py-2.5 text-center"
                                            >
                                                Estado
                                            </th>

                                            <th
                                                v-if="can.manage_enrollments"
                                                class="w-28 px-3 py-2.5 text-right"
                                            >
                                                Acciones
                                            </th>
                                        </tr>
                                    </thead>

                                    <tbody
                                        class="divide-y divide-slate-200 bg-white dark:divide-slate-800 dark:bg-slate-950"
                                    >
                                        <tr
                                            v-for="enrollment in matriculadosFilteredEnrollments"
                                            :key="enrollment.id"
                                            class="transition-colors hover:bg-sky-50/40 dark:hover:bg-[#153542]/20"
                                        >
                                            <!-- DNI -->

                                            <td
                                                class="px-3 py-2.5 whitespace-nowrap"
                                            >
                                                <div
                                                    class="flex items-center gap-1.5"
                                                >
                                                    <span
                                                        class="rounded border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-black text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                                    >
                                                        {{ enrollment.dni }}
                                                    </span>

                                                    <button
                                                        type="button"
                                                        @click="
                                                            viewCredential(
                                                                enrollment,
                                                            )
                                                        "
                                                        title="Ver Credencial con QR"
                                                        aria-label="Ver Credencial con QR"
                                                        class="cursor-pointer rounded p-0.5 text-[#3484a5] hover:bg-sky-100 hover:text-[#22596f] dark:text-[#88c0d7] dark:hover:bg-[#153542]/60"
                                                    >
                                                        <QrCode
                                                            class="size-3.5"
                                                        />
                                                    </button>
                                                </div>
                                            </td>

                                            <!-- Participante y Contacto -->

                                            <td class="px-3 py-2.5">
                                                <div
                                                    class="leading-tight font-black text-slate-950 dark:text-white"
                                                >
                                                    {{ enrollment.paterno }}

                                                    {{
                                                        enrollment.materno ||
                                                        ''
                                                    }}, {{ enrollment.nombres }}
                                                </div>

                                                <div
                                                    class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 dark:text-slate-400"
                                                >
                                                    <a
                                                        :href="`mailto:${enrollment.correo}`"
                                                        class="max-w-[190px] truncate hover:text-[#3484a5] hover:underline"
                                                        :title="
                                                            enrollment.correo
                                                        "
                                                    >
                                                        {{ enrollment.correo }}
                                                    </a>

                                                    <span
                                                        v-if="
                                                            enrollment.telefono
                                                        "
                                                        class="font-mono font-bold text-emerald-700 dark:text-emerald-400"
                                                    >
                                                        ·
                                                        {{
                                                            enrollment.telefono
                                                        }}
                                                    </span>
                                                    <div
                                                        v-if="
                                                            enrollment.unidad_organica ||
                                                            enrollment.cargo
                                                        "
                                                        class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]"
                                                    >
                                                        <span
                                                            v-if="
                                                                enrollment.unidad_organica
                                                            "
                                                            class="inline-flex items-center gap-1 rounded bg-sky-100 px-1.5 py-0.5 text-[10px] font-bold text-sky-800 dark:bg-sky-950/60 dark:text-sky-300"
                                                        >
                                                            <Building2
                                                                class="size-3 shrink-0"
                                                            />
                                                            {{
                                                                enrollment.unidad_organica
                                                            }}
                                                        </span>
                                                        <span
                                                            v-if="
                                                                enrollment.cargo
                                                            "
                                                            class="text-[11px] font-medium text-slate-600 dark:text-slate-300"
                                                        >
                                                            {{
                                                                enrollment.cargo
                                                            }}
                                                        </span>
                                                        <span
                                                            v-if="
                                                                enrollment.regimen_laboral
                                                            "
                                                            class="text-[10px] text-slate-400 dark:text-slate-500"
                                                        >
                                                            ({{
                                                                enrollment.regimen_laboral
                                                            }})
                                                        </span>
                                                    </div>

                                                    <span
                                                        v-if="
                                                            enrollment.codigo_certificado
                                                        "
                                                        class="inline-flex items-center gap-1 font-mono font-bold text-amber-700 dark:text-amber-400"
                                                    >
                                                        ·
                                                        <Award
                                                            class="size-3 shrink-0"
                                                        />
                                                        {{
                                                            enrollment.codigo_certificado
                                                        }}
                                                    </span>
                                                </div>
                                            </td>

                                            <!-- Asistencia -->

                                            <td
                                                class="px-2 py-2.5 text-center whitespace-nowrap"
                                            >
                                                <span
                                                    class="text-xs font-black text-slate-900 dark:text-white"
                                                >
                                                    {{
                                                        enrollment.sesiones_asistidas
                                                    }}/{{ totalSessions }}
                                                </span>

                                                <span
                                                    class="ml-1 font-mono text-[10px] font-bold text-slate-500"
                                                >
                                                    ({{
                                                        enrollment.porcentaje_asistencia
                                                    }}%)
                                                </span>
                                            </td>

                                            <!-- Nota -->

                                            <td
                                                class="px-2 py-2.5 text-center whitespace-nowrap"
                                            >
                                                <span
                                                    v-if="
                                                        enrollment.nota_final !==
                                                            null &&
                                                        enrollment.nota_final !==
                                                            undefined
                                                    "
                                                    :class="[
                                                        'rounded border px-1.5 py-0.5 font-mono text-xs font-black',

                                                        Number(
                                                            enrollment.nota_final,
                                                        ) >= 11
                                                            ? 'border-sky-300 bg-sky-50 text-sky-950 dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200'
                                                            : 'border-red-300 bg-red-50 text-red-900 dark:border-red-800 dark:bg-red-950 dark:text-red-200',
                                                    ]"
                                                >
                                                    {{
                                                        Number(
                                                            enrollment.nota_final,
                                                        ).toFixed(1)
                                                    }}
                                                </span>

                                                <span
                                                    v-else
                                                    class="font-bold text-slate-400"
                                                    >-</span
                                                >
                                            </td>

                                            <!-- Estado -->

                                            <td
                                                class="px-2 py-2.5 text-center whitespace-nowrap"
                                            >
                                                <Badge
                                                    variant="outline"
                                                    :class="[
                                                        'px-2 py-0.5 text-[10px] font-black uppercase',

                                                        getStatusBadge(
                                                            enrollment.estado,
                                                        ).classes,
                                                    ]"
                                                >
                                                    {{
                                                        getStatusBadge(
                                                            enrollment.estado,
                                                        ).label
                                                    }}
                                                </Badge>
                                            </td>

                                            <!-- Acciones -->

                                            <td
                                                v-if="can.manage_enrollments"
                                                class="px-3 py-2.5 text-right whitespace-nowrap"
                                            >
                                                <div
                                                    class="flex items-center justify-end gap-1"
                                                >
                                                    <!-- Asistencia Rápida (+1) -->

                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        class="min-h-10 min-w-10 p-0 text-emerald-800 hover:bg-emerald-50 hover:text-emerald-950 sm:min-h-8 sm:min-w-8 dark:text-emerald-400"
                                                        title="Registrar +1 asistencia rápida"
                                                        aria-label="Registrar +1 asistencia rápida"
                                                        :disabled="
                                                            isRecordingQuickAttendance ===
                                                            enrollment.id
                                                        "
                                                        @click="
                                                            quickRecordAttendance(
                                                                enrollment,
                                                            )
                                                        "
                                                    >
                                                        <Loader2
                                                            v-if="
                                                                isRecordingQuickAttendance ===
                                                                enrollment.id
                                                            "
                                                            class="size-3.5 animate-spin"
                                                        />

                                                        <Plus
                                                            v-else
                                                            class="size-3.5"
                                                        />
                                                    </Button>

                                                    <!-- Emitir Certificado si califica y no lo tiene -->

                                                    <Button
                                                        v-if="
                                                            enrollment.estado ===
                                                                'aprobado' &&
                                                            !enrollment.codigo_certificado
                                                        "
                                                        size="sm"
                                                        variant="ghost"
                                                        class="min-h-10 min-w-10 p-0 text-amber-800 hover:bg-amber-50 hover:text-amber-950 sm:min-h-8 sm:min-w-8 dark:text-amber-300 dark:hover:bg-amber-950/50 dark:hover:text-amber-200"
                                                        title="Emitir certificado oficial"
                                                        aria-label="Emitir certificado oficial"
                                                        :disabled="
                                                            isIssuingSingleCert ===
                                                            enrollment.id
                                                        "
                                                        @click="
                                                            issueSingleCertificate(
                                                                enrollment,
                                                            )
                                                        "
                                                    >
                                                        <Loader2
                                                            v-if="
                                                                isIssuingSingleCert ===
                                                                enrollment.id
                                                            "
                                                            class="size-3.5 animate-spin"
                                                        />

                                                        <Award
                                                            v-else
                                                            class="size-3.5"
                                                        />
                                                    </Button>

                                                    <!-- Editar Matrícula -->

                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        class="min-h-10 min-w-10 p-0 text-slate-700 hover:bg-sky-50 hover:text-sky-950 sm:min-h-8 sm:min-w-8 dark:text-slate-300"
                                                        title="Editar matrícula"
                                                        :aria-label="`Editar matrícula de ${enrollment.nombres} ${enrollment.paterno}`"
                                                        @click="
                                                            openEditModal(
                                                                enrollment,
                                                            )
                                                        "
                                                    >
                                                        <Pencil
                                                            class="size-3.5"
                                                        />
                                                    </Button>

                                                    <!-- Eliminar Matrícula -->

                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        class="min-h-10 min-w-10 p-0 text-[#22596f] hover:bg-sky-100 hover:text-sky-950 sm:min-h-8 sm:min-w-8 dark:text-[#88c0d7]"
                                                        title="Desmatricular participante"
                                                        :aria-label="`Desmatricular a ${enrollment.nombres} ${enrollment.paterno}`"
                                                        :disabled="isActaClosed"
                                                        @click="
                                                            openDeleteModal(
                                                                enrollment,
                                                            )
                                                        "
                                                    >
                                                        <Trash2
                                                            class="size-3.5"
                                                        />
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Vista en Tarjetas para Móvil (Participantes) -->
                            <div
                                v-if="
                                    matriculadosFilteredEnrollments.length > 0
                                "
                                class="divide-y divide-slate-200 bg-white md:hidden dark:divide-slate-800 dark:bg-slate-950"
                            >
                                <div
                                    v-for="enrollment in matriculadosFilteredEnrollments"
                                    :key="`mobile-${enrollment.id}`"
                                    class="space-y-3 p-4"
                                >
                                    <div
                                        class="flex items-start justify-between gap-2"
                                    >
                                        <div class="min-w-0 space-y-1">
                                            <div
                                                class="flex flex-wrap items-center gap-1.5"
                                            >
                                                <span
                                                    class="rounded border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-black text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                                >
                                                    {{ enrollment.dni }}
                                                </span>
                                                <button
                                                    type="button"
                                                    @click="
                                                        viewCredential(
                                                            enrollment,
                                                        )
                                                    "
                                                    title="Ver Credencial con QR"
                                                    class="inline-flex min-h-9 min-w-9 cursor-pointer items-center justify-center rounded-md text-[#3484a5] hover:bg-sky-100 hover:text-[#22596f] dark:text-[#88c0d7] dark:hover:bg-[#153542]/60"
                                                >
                                                    <QrCode class="size-4" />
                                                </button>
                                            </div>
                                            <p
                                                class="text-sm font-black text-slate-950 dark:text-white"
                                            >
                                                {{ enrollment.paterno }}
                                                {{ enrollment.materno || '' }},
                                                {{ enrollment.nombres }}
                                            </p>
                                        </div>
                                        <Badge
                                            variant="outline"
                                            :class="[
                                                'shrink-0 px-2 py-0.5 text-[10px] font-black uppercase',
                                                getStatusBadge(
                                                    enrollment.estado,
                                                ).classes,
                                            ]"
                                        >
                                            {{
                                                getStatusBadge(
                                                    enrollment.estado,
                                                ).label
                                            }}
                                        </Badge>
                                    </div>

                                    <div
                                        class="space-y-1 text-xs text-slate-600 dark:text-slate-400"
                                    >
                                        <div
                                            class="flex flex-wrap items-center gap-x-2 gap-y-0.5"
                                        >
                                            <a
                                                :href="`mailto:${enrollment.correo}`"
                                                class="break-all hover:text-[#3484a5] hover:underline"
                                            >
                                                {{ enrollment.correo }}
                                            </a>
                                            <span
                                                v-if="enrollment.telefono"
                                                class="font-mono font-bold text-emerald-700 dark:text-emerald-400"
                                            >
                                                · {{ enrollment.telefono }}
                                            </span>
                                        </div>
                                        <div
                                            v-if="
                                                enrollment.unidad_organica ||
                                                enrollment.cargo
                                            "
                                            class="flex flex-wrap items-center gap-1.5 text-[11px]"
                                        >
                                            <span
                                                v-if="
                                                    enrollment.unidad_organica
                                                "
                                                class="inline-flex items-center gap-1 rounded bg-sky-100 px-1.5 py-0.5 text-[10px] font-bold text-sky-800 dark:bg-sky-950/60 dark:text-sky-300"
                                            >
                                                <Building2
                                                    class="size-3 shrink-0"
                                                />
                                                {{ enrollment.unidad_organica }}
                                            </span>
                                            <span
                                                v-if="enrollment.cargo"
                                                class="font-medium text-slate-600 dark:text-slate-300"
                                            >
                                                {{ enrollment.cargo }}
                                            </span>
                                        </div>
                                        <div
                                            v-if="enrollment.codigo_certificado"
                                            class="inline-flex max-w-full min-w-0 items-center gap-1 font-mono text-[11px] font-bold break-all text-amber-700 dark:text-amber-400"
                                        >
                                            <Award class="size-3 shrink-0" />
                                            {{ enrollment.codigo_certificado }}
                                        </div>
                                    </div>

                                    <div
                                        class="grid grid-cols-2 gap-2 rounded-lg border border-slate-200 bg-slate-50/80 p-2.5 text-center dark:border-slate-800 dark:bg-slate-900/60"
                                    >
                                        <div>
                                            <span
                                                class="block text-[10px] font-bold tracking-wider text-slate-500 uppercase"
                                                >Asistencia</span
                                            >
                                            <span
                                                class="text-xs font-black text-slate-900 dark:text-white"
                                            >
                                                {{
                                                    enrollment.sesiones_asistidas
                                                }}/{{ totalSessions }}
                                                <span
                                                    class="font-mono text-[10px] font-bold text-slate-500"
                                                >
                                                    ({{
                                                        enrollment.porcentaje_asistencia
                                                    }}%)
                                                </span>
                                            </span>
                                        </div>
                                        <div>
                                            <span
                                                class="block text-[10px] font-bold tracking-wider text-slate-500 uppercase"
                                                >Nota Final</span
                                            >
                                            <span
                                                v-if="
                                                    enrollment.nota_final !==
                                                        null &&
                                                    enrollment.nota_final !==
                                                        undefined
                                                "
                                                :class="[
                                                    'inline-block rounded border px-1.5 py-0.5 font-mono text-xs font-black',
                                                    Number(
                                                        enrollment.nota_final,
                                                    ) >= 11
                                                        ? 'border-sky-300 bg-sky-50 text-sky-950 dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200'
                                                        : 'border-red-300 bg-red-50 text-red-900 dark:border-red-800 dark:bg-red-950 dark:text-red-200',
                                                ]"
                                            >
                                                {{
                                                    Number(
                                                        enrollment.nota_final,
                                                    ).toFixed(1)
                                                }}
                                            </span>
                                            <span
                                                v-else
                                                class="text-xs font-bold text-slate-400"
                                                >-</span
                                            >
                                        </div>
                                    </div>

                                    <div
                                        v-if="can.manage_enrollments"
                                        class="grid grid-cols-2 gap-2 border-t border-slate-100 pt-2 min-[420px]:flex min-[420px]:flex-wrap min-[420px]:items-center min-[420px]:justify-end dark:border-slate-800"
                                    >
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            class="min-h-10 w-full justify-center text-xs font-bold text-emerald-800 min-[420px]:w-auto min-[420px]:flex-1 dark:text-emerald-400"
                                            :disabled="
                                                isRecordingQuickAttendance ===
                                                enrollment.id
                                            "
                                            @click="
                                                quickRecordAttendance(
                                                    enrollment,
                                                )
                                            "
                                        >
                                            <Loader2
                                                v-if="
                                                    isRecordingQuickAttendance ===
                                                    enrollment.id
                                                "
                                                class="mr-1.5 size-3.5 animate-spin"
                                            />
                                            <Plus
                                                v-else
                                                class="mr-1 size-3.5"
                                            />
                                            +1 Asist.
                                        </Button>
                                        <Button
                                            v-if="
                                                enrollment.estado ===
                                                    'aprobado' &&
                                                !enrollment.codigo_certificado
                                            "
                                            size="sm"
                                            variant="outline"
                                            class="min-h-10 w-full justify-center text-xs font-bold text-amber-800 min-[420px]:w-auto min-[420px]:flex-1 dark:border-amber-800/70 dark:text-amber-300 dark:hover:bg-amber-950/40"
                                            :disabled="
                                                isIssuingSingleCert ===
                                                enrollment.id
                                            "
                                            @click="
                                                issueSingleCertificate(
                                                    enrollment,
                                                )
                                            "
                                        >
                                            <Loader2
                                                v-if="
                                                    isIssuingSingleCert ===
                                                    enrollment.id
                                                "
                                                class="mr-1.5 size-3.5 animate-spin"
                                            />
                                            <Award
                                                v-else
                                                class="mr-1 size-3.5"
                                            />
                                            Certificar
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            class="min-h-10 w-full min-w-10 justify-center px-3 text-xs font-bold text-slate-700 min-[420px]:w-auto dark:text-slate-300"
                                            title="Editar matrícula"
                                            :aria-label="`Editar matrícula de ${enrollment.nombres} ${enrollment.paterno}`"
                                            @click="openEditModal(enrollment)"
                                        >
                                            <Pencil class="size-3.5" />
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            class="min-h-10 w-full min-w-10 justify-center px-3 text-xs font-bold text-[#22596f] min-[420px]:w-auto dark:text-[#88c0d7]"
                                            title="Desmatricular participante"
                                            :aria-label="`Desmatricular a ${enrollment.nombres} ${enrollment.paterno}`"
                                            :disabled="isActaClosed"
                                            @click="openDeleteModal(enrollment)"
                                        >
                                            <Trash2 class="size-3.5" />
                                        </Button>
                                    </div>
                                </div>
                            </div>

                            <!-- Estado Vacío Si no hay participantes filtrados -->

                            <div
                                v-if="
                                    matriculadosFilteredEnrollments.length === 0
                                "
                                class="space-y-3 bg-white px-4 py-8 text-center sm:p-10 dark:bg-slate-950"
                            >
                                <div
                                    class="mx-auto flex size-14 items-center justify-center rounded-full bg-sky-50 text-[#3484a5] dark:bg-[#153542] dark:text-[#badbe9]"
                                >
                                    <Users class="size-7" />
                                </div>

                                <h4
                                    class="text-sm font-black text-slate-900 dark:text-white"
                                >
                                    No se encontraron participantes inscritos
                                </h4>

                                <p
                                    class="mx-auto max-w-sm text-xs text-slate-600 dark:text-slate-400"
                                >
                                    <span
                                        v-if="
                                            searchQuery ||
                                            statusFilter !== 'todos'
                                        "
                                    >
                                        No hay participantes que coincidan con
                                        la búsqueda o el filtro seleccionado.
                                    </span>

                                    <span v-else>
                                        Aún no hay inscripciones registradas en
                                        esta capacitación. Puedes inscribir al
                                        primer alumno haciendo clic abajo.
                                    </span>
                                </p>

                                <div
                                    class="flex flex-wrap items-center justify-center gap-2 pt-2"
                                >
                                    <Button
                                        v-if="
                                            searchQuery ||
                                            statusFilter !== 'todos'
                                        "
                                        variant="outline"
                                        size="sm"
                                        class="text-xs font-bold"
                                        @click="
                                            searchQuery = '';

                                            statusFilter = 'todos';
                                        "
                                    >
                                        Limpiar Filtros
                                    </Button>

                                    <Button
                                        v-if="can.manage_enrollments"
                                        size="sm"
                                        :class="[
                                            BOTONES_TEMA.primario,

                                            'text-xs font-black',
                                        ]"
                                        @click="isEnrollModalOpen = true"
                                    >
                                        <UserPlus class="mr-1.5 size-3.5" />

                                        Inscribir Primer Alumno
                                    </Button>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- ============================================================ -->

                <!-- CONTENIDO DE LA PESTAÑA 2: ASISTENCIA DE SESIONES            -->

                <!-- ============================================================ -->

                <div v-if="activeTab === 'asistencia'" class="space-y-6">
                    <!-- Barra de Sesión Activa y Registro Manual Rápido -->

                    <div
                        class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-950"
                    >
                        <div
                            class="flex flex-col gap-3 border-b border-slate-100 pb-3 lg:flex-row lg:items-center lg:justify-between dark:border-slate-800"
                        >
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="text-xs font-black tracking-wider text-slate-800 uppercase dark:text-slate-200"
                                >
                                    Sesión de Control Activa:
                                </span>

                                <div
                                    class="flex flex-wrap items-center gap-1.5"
                                >
                                    <Button
                                        v-for="num in totalSessions"
                                        :key="num"
                                        size="sm"
                                        :variant="
                                            selectedSession === num
                                                ? 'default'
                                                : 'outline'
                                        "
                                        :class="
                                            selectedSession === num
                                                ? 'h-7 bg-[#3484a5] px-2.5 text-xs font-black text-white'
                                                : 'h-7 px-2.5 text-xs font-bold'
                                        "
                                        @click="selectedSession = num"
                                    >
                                        S{{ num }}
                                    </Button>
                                </div>
                            </div>

                            <div
                                class="flex w-full flex-col gap-2 min-[440px]:flex-row min-[440px]:flex-wrap lg:w-auto"
                            >
                                <Button
                                    as-child
                                    size="sm"
                                    variant="outline"
                                    class="min-h-10 w-full shrink-0 justify-center border-slate-300 text-xs font-bold hover:border-[#3484a5] hover:bg-sky-50 hover:text-[#153542] min-[440px]:w-auto sm:min-h-8 dark:border-slate-700 dark:text-slate-200 dark:hover:border-[#3484a5] dark:hover:bg-[#153542]/40 dark:hover:text-sky-200"
                                >
                                    <Link
                                        :href="`/cursos/${course.id}/kiosco/${selectedSession}?modo=entrada`"
                                    >
                                        <ScanBarcode
                                            class="mr-1.5 size-3.5 shrink-0"
                                        />

                                        Kiosco DNI (ingreso/salida)
                                    </Link>
                                </Button>

                                <Button
                                    size="sm"
                                    :class="[
                                        BOTONES_TEMA.primario,

                                        'min-h-10 w-full shrink-0 justify-center text-xs font-black shadow-xs min-[440px]:w-auto sm:min-h-8',
                                    ]"
                                    @click="isQrProjectorOpen = true"
                                >
                                    <Maximize2
                                        class="mr-1.5 size-3.5 shrink-0"
                                    />

                                    Proyectar QR (Sesión {{ selectedSession }})
                                </Button>
                            </div>
                        </div>

                        <!-- Formulario de Registro Manual Rápido -->

                        <form
                            @submit.prevent="registerManualAttendance"
                            class="flex flex-col gap-2 md:flex-row"
                        >
                            <div class="relative min-w-0 flex-1">
                                <Input
                                    v-model="manualIdentifier"
                                    type="text"
                                    placeholder="Ingresar DNI (8 dígitos) o código de credencial para registrar..."
                                    class="h-9 pl-3 text-xs font-bold"
                                    :disabled="isSubmittingAttendance"
                                />
                            </div>

                            <Select
                                :model-value="manualStatus"
                                @update:model-value="
                                    manualStatus =
                                        $event === 'tardanza'
                                            ? 'tardanza'
                                            : 'presente'
                                "
                            >
                                <SelectTrigger
                                    class="w-full cursor-pointer rounded-xl border-slate-300 bg-white text-xs font-bold text-slate-800 md:w-36 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        value="presente"
                                        class="text-xs font-bold"
                                    >
                                        Presente
                                    </SelectItem>
                                    <SelectItem
                                        value="tardanza"
                                        class="text-xs font-bold"
                                    >
                                        Tardanza
                                    </SelectItem>
                                </SelectContent>
                            </Select>

                            <Button
                                type="submit"
                                size="sm"
                                :disabled="
                                    !manualIdentifier.trim() ||
                                    isSubmittingAttendance
                                "
                                :class="[
                                    BOTONES_TEMA.primario,

                                    'min-h-10 w-full shrink-0 justify-center px-4 text-xs font-black md:h-9 md:min-h-9 md:w-auto',
                                ]"
                            >
                                <Loader2
                                    v-if="isSubmittingAttendance"
                                    class="mr-1.5 size-3.5 animate-spin"
                                />

                                <UserCheck v-else class="mr-1.5 size-3.5" />

                                Registrar en Sesión {{ selectedSession }}
                            </Button>
                        </form>

                        <div
                            v-if="attendanceFeedback"
                            :class="[
                                'flex items-center gap-2 rounded-lg p-2.5 text-xs font-bold',

                                attendanceFeedback.type === 'success'
                                    ? 'border border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800/80 dark:bg-emerald-950/40 dark:text-emerald-200'
                                    : attendanceFeedback.type === 'warning'
                                      ? 'border border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-800/80 dark:bg-amber-950/40 dark:text-amber-200'
                                      : 'border border-red-200 bg-red-50 text-red-800 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200',
                            ]"
                        >
                            <AlertCircle class="size-4 shrink-0" />

                            <span>{{ attendanceFeedback.text }}</span>
                        </div>
                    </div>

                    <!-- SC-33: lista en vivo de la sesión seleccionada (presentes, ausentes y hora) -->

                    <PanelPadronSesion
                        ref="sessionRosterPanel"
                        :course-id="course.id"
                        :session="selectedSession"
                    />

                    <!-- Card de la Matriz Integral de Asistencias (Misma Dimensión y Borde que las demás pestañas) -->

                    <Card
                        class="overflow-hidden border-slate-200 shadow-sm dark:border-slate-800"
                    >
                        <CardHeader
                            class="flex flex-col gap-4 border-b bg-slate-50/80 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between dark:bg-slate-900/80"
                        >
                            <div class="min-w-0">
                                <CardTitle
                                    class="flex items-center gap-2 text-base font-black"
                                >
                                    <QrCode
                                        class="size-4 shrink-0 text-[#3484a5]"
                                    />

                                    Matriz Integral de Asistencia por
                                    Participante
                                </CardTitle>

                                <CardDescription class="mt-0.5 text-xs">
                                    Registro histórico sesión por sesión (Mínimo
                                    exigido:

                                    {{ course.porcentaje_asistencia_minima }}%
                                    de asistencia).
                                </CardDescription>
                            </div>

                            <Button
                                as-child
                                variant="outline"
                                size="sm"
                                class="w-full justify-center border-slate-300 text-xs font-bold hover:text-[#3484a5] sm:w-auto sm:self-start lg:self-auto dark:border-slate-700 dark:text-slate-200 dark:hover:text-[#88c0d7]"
                            >
                                <a
                                    :href="`/cursos/${course.id}/reportes/asistencia-csv`"
                                    target="_blank"
                                >
                                    <FileSpreadsheet
                                        class="mr-1.5 size-3.5 shrink-0 text-emerald-700 dark:text-emerald-400"
                                    />

                                    Descargar Matriz CSV
                                </a>
                            </Button>
                        </CardHeader>

                        <!-- Barra de Búsqueda -->

                        <div
                            class="flex flex-col items-stretch justify-between gap-2.5 border-b border-slate-200 bg-white p-4 sm:flex-row sm:items-center dark:border-slate-800 dark:bg-slate-950"
                        >
                            <div
                                class="relative w-full min-w-0 sm:max-w-xs sm:flex-1"
                            >
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                />

                                <Input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Buscar por DNI o nombres..."
                                    class="h-9 pl-9 text-xs font-medium"
                                />
                            </div>

                            <span
                                class="text-xs font-bold whitespace-nowrap text-slate-500"
                            >
                                Total:

                                {{ filteredEnrollments.length }} registros
                            </span>
                        </div>

                        <!-- Tabla de Matriz de Asistencias -->

                        <CardContent class="p-0">
                            <div class="hidden w-full overflow-x-auto md:block">
                                <table
                                    class="w-full border-collapse text-left text-xs"
                                >
                                    <thead>
                                        <tr
                                            class="border-b bg-slate-100/90 text-[11px] font-black tracking-wider text-slate-700 uppercase dark:bg-slate-900 dark:text-slate-300"
                                        >
                                            <th
                                                class="w-28 px-3 py-2.5 text-left"
                                            >
                                                DNI
                                            </th>

                                            <th
                                                class="min-w-[180px] px-3 py-2.5 text-left"
                                            >
                                                Participante
                                            </th>

                                            <th
                                                v-for="s in totalSessions"
                                                :key="s"
                                                class="w-9 px-1.5 py-2.5 text-center"
                                            >
                                                S{{ s }}
                                            </th>

                                            <th
                                                class="w-20 px-2 py-2.5 text-center"
                                            >
                                                Asistidas
                                            </th>

                                            <th
                                                class="w-16 px-2 py-2.5 text-center"
                                            >
                                                % Asist.
                                            </th>

                                            <th
                                                class="w-24 px-3 py-2.5 text-right"
                                            >
                                                Condición
                                            </th>
                                        </tr>
                                    </thead>

                                    <tbody
                                        class="divide-y divide-slate-200 bg-white dark:divide-slate-800 dark:bg-slate-950"
                                    >
                                        <tr
                                            v-for="enrollment in filteredEnrollments"
                                            :key="enrollment.id"
                                            class="transition-colors hover:bg-sky-50/40 dark:hover:bg-[#153542]/20"
                                        >
                                            <td
                                                class="px-3 py-2.5 font-mono text-xs font-bold whitespace-nowrap"
                                            >
                                                {{ enrollment.dni }}
                                            </td>

                                            <td
                                                class="px-3 py-2.5 font-black text-slate-950 dark:text-white"
                                            >
                                                {{ enrollment.paterno }}

                                                {{ enrollment.materno || '' }},

                                                {{ enrollment.nombres }}
                                            </td>

                                            <td
                                                v-for="s in totalSessions"
                                                :key="s"
                                                class="px-1 py-2 text-center"
                                            >
                                                <span
                                                    v-if="
                                                        enrollment.registros_asistencia?.some(
                                                            (r) =>
                                                                r.numero_sesion ===
                                                                    s &&
                                                                r.estado ===
                                                                    'presente',
                                                        )
                                                    "
                                                    class="inline-flex size-5 items-center justify-center rounded-full bg-emerald-100 text-[11px] font-black text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300"
                                                    title="Presente"
                                                    >✓</span
                                                >

                                                <span
                                                    v-else-if="
                                                        enrollment.registros_asistencia?.some(
                                                            (r) =>
                                                                r.numero_sesion ===
                                                                    s &&
                                                                r.estado ===
                                                                    'tardanza',
                                                        )
                                                    "
                                                    class="inline-flex size-5 items-center justify-center rounded-full bg-amber-100 text-[11px] font-black text-amber-800 dark:bg-amber-950/70 dark:text-amber-300"
                                                    title="Tardanza"
                                                    >T</span
                                                >

                                                <span
                                                    v-else-if="
                                                        enrollment.registros_asistencia?.some(
                                                            (r) =>
                                                                r.numero_sesion ===
                                                                    s &&
                                                                r.estado ===
                                                                    'parcial',
                                                        )
                                                    "
                                                    class="inline-flex size-5 items-center justify-center rounded-full bg-orange-100 text-[11px] font-black text-orange-800 dark:bg-orange-950/70 dark:text-orange-300"
                                                    title="Asistencia parcial (no suma)"
                                                    >P</span
                                                >

                                                <span
                                                    v-else-if="
                                                        enrollment.registros_asistencia?.some(
                                                            (r) =>
                                                                r.numero_sesion ===
                                                                    s &&
                                                                r.estado ===
                                                                    'sin_salida',
                                                        )
                                                    "
                                                    class="inline-flex size-5 items-center justify-center rounded-full bg-rose-100 text-[10px] font-black text-rose-800 dark:bg-rose-950/70 dark:text-rose-300"
                                                    title="Sin salida (no suma)"
                                                    >S</span
                                                >

                                                <span
                                                    v-else
                                                    class="inline-flex size-5 items-center justify-center rounded-full bg-slate-100 text-[10px] text-slate-400 dark:bg-slate-800 dark:text-slate-500"
                                                    >·</span
                                                >
                                            </td>

                                            <td
                                                class="px-2 py-2.5 text-center text-xs font-bold"
                                            >
                                                {{
                                                    enrollment.sesiones_asistidas
                                                }}/{{ totalSessions }}
                                            </td>

                                            <td
                                                class="px-2 py-2.5 text-center font-mono text-xs font-black"
                                            >
                                                {{
                                                    enrollment.porcentaje_asistencia
                                                }}%
                                            </td>

                                            <td
                                                class="px-3 py-2.5 text-right whitespace-nowrap"
                                            >
                                                <Badge
                                                    v-if="
                                                        (enrollment.porcentaje_asistencia ||
                                                            0) >=
                                                        (course.porcentaje_asistencia_minima ||
                                                            75)
                                                    "
                                                    class="bg-emerald-600 text-[10px] font-black text-white"
                                                >
                                                    CUMPLE
                                                </Badge>

                                                <Badge
                                                    v-else
                                                    variant="outline"
                                                    class="border-sky-300 text-[10px] font-bold text-[#3484a5] dark:border-sky-800 dark:text-sky-300"
                                                >
                                                    FALTA
                                                </Badge>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Vista Móvil: Tarjetas de Matriz Integral de Asistencias -->
                            <div
                                v-if="filteredEnrollments.length > 0"
                                class="divide-y divide-slate-200 bg-white md:hidden dark:divide-slate-800 dark:bg-slate-950"
                            >
                                <div
                                    v-for="enrollment in filteredEnrollments"
                                    :key="`matrix-mobile-${enrollment.id}`"
                                    class="space-y-2.5 p-4"
                                >
                                    <div
                                        class="flex items-start justify-between gap-2"
                                    >
                                        <div class="min-w-0 space-y-1">
                                            <div
                                                class="flex flex-wrap items-center gap-1.5"
                                            >
                                                <span
                                                    class="rounded border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-black text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                                >
                                                    {{ enrollment.dni }}
                                                </span>
                                                <span
                                                    class="font-mono text-xs font-black text-slate-700 dark:text-slate-300"
                                                >
                                                    {{
                                                        enrollment.sesiones_asistidas
                                                    }}/{{ totalSessions }} ·
                                                    {{
                                                        enrollment.porcentaje_asistencia
                                                    }}%
                                                </span>
                                            </div>
                                            <p
                                                class="text-sm font-black break-words text-slate-950 dark:text-white"
                                            >
                                                {{ enrollment.paterno }}
                                                {{ enrollment.materno || '' }},
                                                {{ enrollment.nombres }}
                                            </p>
                                        </div>

                                        <Badge
                                            v-if="
                                                (enrollment.porcentaje_asistencia ||
                                                    0) >=
                                                (course.porcentaje_asistencia_minima ||
                                                    75)
                                            "
                                            class="shrink-0 bg-emerald-600 text-[10px] font-black text-white"
                                        >
                                            CUMPLE
                                        </Badge>

                                        <Badge
                                            v-else
                                            variant="outline"
                                            class="shrink-0 border-sky-300 text-[10px] font-bold text-[#3484a5] dark:border-sky-800 dark:text-sky-300"
                                        >
                                            FALTA
                                        </Badge>
                                    </div>

                                    <div class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="s in totalSessions"
                                            :key="s"
                                            class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[10px] font-black"
                                            :class="
                                                enrollment.registros_asistencia?.some(
                                                    (r) =>
                                                        r.numero_sesion === s &&
                                                        r.estado === 'presente',
                                                )
                                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/70 dark:text-emerald-300'
                                                    : enrollment.registros_asistencia?.some(
                                                            (r) =>
                                                                r.numero_sesion ===
                                                                    s &&
                                                                r.estado ===
                                                                    'tardanza',
                                                        )
                                                      ? 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/70 dark:text-amber-300'
                                                      : enrollment.registros_asistencia?.some(
                                                              (r) =>
                                                                  r.numero_sesion ===
                                                                      s &&
                                                                  r.estado ===
                                                                      'parcial',
                                                          )
                                                        ? 'border-orange-200 bg-orange-50 text-orange-800 dark:border-orange-900 dark:bg-orange-950/70 dark:text-orange-300'
                                                        : enrollment.registros_asistencia?.some(
                                                                (r) =>
                                                                    r.numero_sesion ===
                                                                        s &&
                                                                    r.estado ===
                                                                        'sin_salida',
                                                            )
                                                          ? 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-900 dark:bg-rose-950/70 dark:text-rose-300'
                                                          : 'border-slate-200 bg-slate-50 text-slate-400 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-500'
                                            "
                                        >
                                            <span>S{{ s }}:</span>
                                            <span
                                                v-if="
                                                    enrollment.registros_asistencia?.some(
                                                        (r) =>
                                                            r.numero_sesion ===
                                                                s &&
                                                            r.estado ===
                                                                'presente',
                                                    )
                                                "
                                                >✓</span
                                            >
                                            <span
                                                v-else-if="
                                                    enrollment.registros_asistencia?.some(
                                                        (r) =>
                                                            r.numero_sesion ===
                                                                s &&
                                                            r.estado ===
                                                                'tardanza',
                                                    )
                                                "
                                                >T</span
                                            >
                                            <span
                                                v-else-if="
                                                    enrollment.registros_asistencia?.some(
                                                        (r) =>
                                                            r.numero_sesion ===
                                                                s &&
                                                            r.estado ===
                                                                'parcial',
                                                    )
                                                "
                                                >P</span
                                            >
                                            <span
                                                v-else-if="
                                                    enrollment.registros_asistencia?.some(
                                                        (r) =>
                                                            r.numero_sesion ===
                                                                s &&
                                                            r.estado ===
                                                                'sin_salida',
                                                    )
                                                "
                                                >S</span
                                            >
                                            <span v-else>·</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div
                                v-else
                                class="p-8 text-center text-xs text-slate-500 md:hidden"
                            >
                                No se encontraron registros de asistencia.
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- ============================================================ -->
                <!-- CONTENIDO: PERMANENCIA EN AUDITORIO CON PISTOLA LECTORA DNI  -->
                <!-- ============================================================ -->
                <div v-if="activeTab === 'auditorio'" class="space-y-6">
                    <Card
                        class="overflow-hidden border-slate-200 shadow-sm dark:border-slate-800"
                    >
                        <CardHeader
                            class="border-b border-slate-200 bg-slate-50/70 p-4 sm:p-5 dark:border-slate-800 dark:bg-slate-900/40"
                        >
                            <div
                                class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between"
                            >
                                <div class="min-w-0">
                                    <CardTitle
                                        class="flex items-center gap-2 text-base font-black text-slate-950 sm:text-lg dark:text-white"
                                    >
                                        <Barcode
                                            class="size-5 shrink-0 text-[#3484a5]"
                                        />
                                        Control de Permanencia en Auditorio /
                                        Sala
                                    </CardTitle>
                                    <CardDescription
                                        class="text-xs text-slate-500"
                                    >
                                        Escanee el código de barras del DNI o
                                        credencial del servidor municipal al
                                        ingresar y al salir del auditorio.
                                    </CardDescription>
                                </div>

                                <div
                                    class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap sm:items-center"
                                >
                                    <!-- Selector de Sesión -->
                                    <div
                                        class="flex items-center justify-between gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs sm:justify-start dark:border-slate-700 dark:bg-slate-800"
                                    >
                                        <span
                                            class="font-bold text-slate-600 dark:text-slate-300"
                                            >Sesión:</span
                                        >
                                        <Select
                                            v-model="permanenceSessionModel"
                                        >
                                            <SelectTrigger
                                                size="sm"
                                                class="min-w-32 cursor-pointer border-0 bg-transparent px-1.5 text-xs font-bold text-[#3484a5] shadow-none focus-visible:ring-0"
                                            >
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem
                                                    v-for="s in totalSessions"
                                                    :key="s"
                                                    :value="String(s)"
                                                    class="text-xs font-bold"
                                                >
                                                    Sesión {{ s }} de
                                                    {{ totalSessions }}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>

                                    <!-- Modo de Marcación -->
                                    <div
                                        class="grid w-full grid-cols-3 gap-1 rounded-lg border border-slate-200 bg-white p-1 text-xs sm:flex sm:w-auto dark:border-slate-700 dark:bg-slate-800"
                                    >
                                        <button
                                            type="button"
                                            @click="permanenceAction = 'auto'"
                                            class="inline-flex min-h-10 min-w-0 cursor-pointer items-center justify-center gap-1 rounded-md px-2 py-1.5 font-bold transition-colors sm:min-h-8 sm:gap-1.5 sm:px-3"
                                            :class="
                                                permanenceAction === 'auto'
                                                    ? 'bg-[#3484a5] text-white shadow-xs'
                                                    : 'text-slate-600 hover:text-slate-900 dark:text-slate-300'
                                            "
                                        >
                                            <RefreshCw
                                                class="size-3.5 shrink-0"
                                            />
                                            <span class="truncate"
                                                >Auto
                                                <span
                                                    class="hidden min-[380px]:inline"
                                                    >(Alternar)</span
                                                ></span
                                            >
                                        </button>
                                        <button
                                            type="button"
                                            @click="
                                                permanenceAction = 'entrada'
                                            "
                                            class="inline-flex min-h-10 min-w-0 cursor-pointer items-center justify-center gap-1 rounded-md px-2 py-1.5 font-bold transition-colors sm:min-h-8 sm:gap-1.5 sm:px-3"
                                            :class="
                                                permanenceAction === 'entrada'
                                                    ? 'bg-emerald-600 text-white shadow-xs'
                                                    : 'text-slate-600 hover:text-slate-900 dark:text-slate-300'
                                            "
                                        >
                                            <DoorOpen
                                                class="size-3.5 shrink-0"
                                            />
                                            <span class="truncate"
                                                >Entrada</span
                                            >
                                        </button>
                                        <button
                                            type="button"
                                            @click="permanenceAction = 'salida'"
                                            class="inline-flex min-h-10 min-w-0 cursor-pointer items-center justify-center gap-1 rounded-md px-2 py-1.5 font-bold transition-colors sm:min-h-8 sm:gap-1.5 sm:px-3"
                                            :class="
                                                permanenceAction === 'salida'
                                                    ? 'bg-[#296d88] text-white shadow-xs'
                                                    : 'text-slate-600 hover:text-slate-900 dark:text-slate-300'
                                            "
                                        >
                                            <LogOut class="size-3.5 shrink-0" />
                                            <span class="truncate">Salida</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </CardHeader>

                        <CardContent class="space-y-6 p-4 sm:p-6">
                            <!-- Input para la Pistola Lectora de Códigos de Barras -->
                            <div
                                class="rounded-2xl border-2 border-dashed border-[#3484a5]/40 bg-[#3484a5]/5 p-3.5 sm:p-5 dark:border-[#3484a5]/30 dark:bg-[#3484a5]/10"
                            >
                                <form
                                    @submit.prevent="handleBarcodeScan"
                                    class="flex flex-col gap-3 sm:flex-row sm:items-center"
                                >
                                    <div class="relative min-w-0 flex-1">
                                        <Barcode
                                            class="absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-[#3484a5]"
                                        />
                                        <input
                                            ref="barcodeInputRef"
                                            v-model="permanenceDni"
                                            type="text"
                                            autocomplete="off"
                                            autofocus
                                            placeholder="Pase el lector de código de barras por el DNI o escriba el número..."
                                            class="w-full rounded-xl border border-slate-300 bg-white py-3 pr-4 pl-11 font-mono text-sm font-bold text-slate-900 shadow-xs placeholder:font-sans placeholder:font-normal placeholder:text-slate-400 focus:border-[#3484a5] focus:ring-2 focus:ring-[#3484a5]/20 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                            :disabled="isSubmittingPermanence"
                                        />
                                    </div>

                                    <Button
                                        type="submit"
                                        :disabled="
                                            isSubmittingPermanence ||
                                            !permanenceDni.trim()
                                        "
                                        class="h-auto w-full shrink-0 justify-center bg-[#3484a5] px-6 py-3 font-bold text-white hover:bg-[#286a85] sm:w-auto"
                                    >
                                        <Loader2
                                            v-if="isSubmittingPermanence"
                                            class="mr-2 size-4 animate-spin"
                                        />
                                        <CheckCircle2
                                            v-else
                                            class="mr-2 size-4"
                                        />
                                        Registrar Marcación
                                    </Button>
                                </form>
                                <p
                                    class="mt-2 text-center text-[11px] text-slate-500 sm:text-left dark:text-slate-400"
                                >
                                    💡 <strong>Modo Lector Activo:</strong> El
                                    campo procesa lecturas automáticamente al
                                    presionar Enter con el escáner USB.
                                </p>
                            </div>

                            <!-- Tarjeta de Última Marcación Realizada -->
                            <div
                                v-if="lastPermanenceResult"
                                class="rounded-xl border p-3.5 transition-all sm:p-5"
                                :class="[
                                    lastPermanenceResult.success
                                        ? lastPermanenceResult.accion_realizada ===
                                          'entrada'
                                            ? 'border-emerald-300 bg-emerald-50/80 text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-200'
                                            : 'border-sky-300 bg-sky-50/80 text-sky-950 dark:border-sky-900 dark:bg-sky-950/30 dark:text-sky-200'
                                        : 'border-rose-300 bg-rose-50/80 text-rose-950 dark:border-rose-900 dark:bg-rose-950/30 dark:text-rose-200',
                                ]"
                            >
                                <div
                                    class="flex min-w-0 items-start justify-between"
                                >
                                    <div
                                        class="flex min-w-0 items-start gap-3 sm:items-center"
                                    >
                                        <div
                                            class="flex size-12 shrink-0 items-center justify-center rounded-xl text-xl font-black shadow-xs"
                                            :class="[
                                                lastPermanenceResult.success
                                                    ? lastPermanenceResult.accion_realizada ===
                                                      'entrada'
                                                        ? 'bg-emerald-600 text-white'
                                                        : 'bg-sky-600 text-white'
                                                    : 'bg-rose-600 text-white',
                                            ]"
                                        >
                                            <DoorOpen
                                                v-if="
                                                    lastPermanenceResult.success
                                                "
                                                class="size-6"
                                            />
                                            <AlertCircle
                                                v-else
                                                class="size-6"
                                            />
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <div
                                                class="flex flex-wrap items-center gap-2"
                                            >
                                                <span
                                                    v-if="
                                                        lastPermanenceResult.success
                                                    "
                                                    class="rounded-md px-2 py-0.5 text-xs font-black tracking-wider uppercase"
                                                    :class="
                                                        lastPermanenceResult.accion_realizada ===
                                                        'entrada'
                                                            ? 'bg-emerald-200 text-emerald-900'
                                                            : 'bg-sky-200 text-sky-900'
                                                    "
                                                >
                                                    {{
                                                        lastPermanenceResult.accion_realizada ===
                                                        'entrada'
                                                            ? 'ENTRADA REGISTRADA'
                                                            : 'SALIDA REGISTRADA'
                                                    }}
                                                </span>
                                                <span
                                                    v-else
                                                    class="rounded-md bg-rose-200 px-2 py-0.5 text-xs font-black text-rose-900 uppercase"
                                                >
                                                    ⚠️ ERROR DE MARCACIÓN
                                                </span>
                                            </div>

                                            <div
                                                v-if="
                                                    lastPermanenceResult.participant
                                                "
                                                class="mt-1 min-w-0"
                                            >
                                                <h4
                                                    class="text-base font-black break-words text-slate-950 uppercase dark:text-white"
                                                >
                                                    {{
                                                        lastPermanenceResult
                                                            .participant
                                                            .nombre_completo
                                                    }}
                                                </h4>
                                                <div
                                                    class="mt-0.5 flex flex-wrap items-center gap-2 text-xs break-words text-slate-600 dark:text-slate-300"
                                                >
                                                    <span
                                                        >DNI:
                                                        <strong
                                                            class="font-mono"
                                                            >{{
                                                                lastPermanenceResult
                                                                    .participant
                                                                    .dni
                                                            }}</strong
                                                        ></span
                                                    >
                                                    <span>·</span>
                                                    <span
                                                        >Unidad:
                                                        <strong>{{
                                                            lastPermanenceResult
                                                                .participant
                                                                .unidad_organica
                                                        }}</strong></span
                                                    >
                                                    <span>·</span>
                                                    <span
                                                        >Cargo:
                                                        <strong>{{
                                                            lastPermanenceResult
                                                                .participant
                                                                .cargo
                                                        }}</strong></span
                                                    >
                                                    <span
                                                        v-if="
                                                            lastPermanenceResult
                                                                .participant
                                                                .minutos_asistidos
                                                        "
                                                    >
                                                        · ⏱️
                                                        <strong
                                                            >{{
                                                                lastPermanenceResult
                                                                    .participant
                                                                    .minutos_asistidos
                                                            }}
                                                            min de
                                                            permanencia</strong
                                                        >
                                                    </span>
                                                </div>
                                            </div>
                                            <p
                                                v-else
                                                class="mt-1 text-sm font-semibold break-words"
                                            >
                                                {{
                                                    lastPermanenceResult.message
                                                }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Historial en Vivo de Puerta (Auditorio) -->
                            <div class="space-y-3">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <h3
                                        class="flex items-center gap-2 text-sm font-black text-slate-950 dark:text-white"
                                    >
                                        <Clock
                                            class="size-4 shrink-0 text-[#3484a5]"
                                        />
                                        Historial de Marcaciones de Puerta
                                        (Sesión Actual)
                                    </h3>
                                    <span
                                        class="text-xs font-bold text-slate-500"
                                    >
                                        {{ doorLog.length }} marcaciones
                                        registradas
                                    </span>
                                </div>

                                <div
                                    v-if="doorLog.length === 0"
                                    class="rounded-xl border border-slate-200 p-8 text-center text-xs text-slate-400 dark:border-slate-800"
                                >
                                    No hay marcaciones registradas en esta
                                    sesión. Use el escáner de código de barras
                                    para comenzar.
                                </div>

                                <template v-else>
                                    <div
                                        class="hidden overflow-x-auto rounded-xl border border-slate-200 md:block dark:border-slate-800"
                                    >
                                        <table class="w-full text-left text-xs">
                                            <thead
                                                class="border-b border-slate-200 bg-slate-50 text-[10px] font-bold text-slate-600 uppercase dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-400"
                                            >
                                                <tr>
                                                    <th
                                                        class="px-3 py-2.5 whitespace-nowrap"
                                                    >
                                                        Hora
                                                    </th>
                                                    <th
                                                        class="px-3 py-2.5 whitespace-nowrap"
                                                    >
                                                        Tipo
                                                    </th>
                                                    <th
                                                        class="px-3 py-2.5 whitespace-nowrap"
                                                    >
                                                        DNI
                                                    </th>
                                                    <th
                                                        class="min-w-[160px] px-3 py-2.5"
                                                    >
                                                        Servidor Municipal
                                                    </th>
                                                    <th
                                                        class="min-w-[160px] px-3 py-2.5"
                                                    >
                                                        Unidad Orgánica
                                                    </th>
                                                    <th
                                                        class="px-3 py-2.5 text-right whitespace-nowrap"
                                                    >
                                                        Permanencia
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody
                                                class="divide-y divide-slate-100 dark:divide-slate-800"
                                            >
                                                <tr
                                                    v-for="item in doorLog"
                                                    :key="item.id"
                                                    class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                                                >
                                                    <td
                                                        class="px-3 py-2 font-mono font-bold whitespace-nowrap text-slate-600 dark:text-slate-300"
                                                    >
                                                        {{ item.time }}
                                                    </td>
                                                    <td
                                                        class="px-3 py-2 whitespace-nowrap"
                                                    >
                                                        <span
                                                            class="rounded px-1.5 py-0.5 text-[10px] font-black uppercase"
                                                            :class="
                                                                item.accion_realizada ===
                                                                'entrada'
                                                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300'
                                                                    : 'bg-sky-100 text-sky-800 dark:bg-sky-950/70 dark:text-sky-300'
                                                            "
                                                        >
                                                            {{
                                                                item.accion_realizada ===
                                                                'entrada'
                                                                    ? 'Entrada'
                                                                    : 'Salida'
                                                            }}
                                                        </span>
                                                    </td>
                                                    <td
                                                        class="px-3 py-2 font-mono font-bold whitespace-nowrap text-slate-900 dark:text-white"
                                                    >
                                                        {{ item.dni }}
                                                    </td>
                                                    <td
                                                        class="min-w-[160px] px-3 py-2 font-bold text-slate-900 dark:text-white"
                                                    >
                                                        {{
                                                            item.nombre_completo
                                                        }}
                                                    </td>
                                                    <td
                                                        class="min-w-[160px] px-3 py-2 text-slate-600 dark:text-slate-300"
                                                    >
                                                        {{
                                                            item.unidad_organica
                                                        }}
                                                    </td>
                                                    <td
                                                        class="px-3 py-2 text-right font-mono font-bold whitespace-nowrap text-slate-800 dark:text-slate-200"
                                                    >
                                                        {{
                                                            item.minutos_asistidos
                                                                ? `${item.minutos_asistidos} min`
                                                                : '-'
                                                        }}
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <!-- Vista Móvil Compacta de Historial de Puerta -->
                                    <div
                                        class="divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200 bg-white md:hidden dark:divide-slate-800 dark:border-slate-800 dark:bg-slate-950"
                                    >
                                        <div
                                            v-for="item in doorLog"
                                            :key="`door-mobile-${item.id}`"
                                            class="space-y-1.5 p-3.5 text-xs"
                                        >
                                            <div
                                                class="flex flex-wrap items-center justify-between gap-2"
                                            >
                                                <div
                                                    class="flex items-center gap-1.5"
                                                >
                                                    <span
                                                        class="rounded px-1.5 py-0.5 text-[10px] font-black uppercase"
                                                        :class="
                                                            item.accion_realizada ===
                                                            'entrada'
                                                                ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300'
                                                                : 'bg-sky-100 text-sky-800 dark:bg-sky-950/70 dark:text-sky-300'
                                                        "
                                                    >
                                                        {{
                                                            item.accion_realizada ===
                                                            'entrada'
                                                                ? 'Entrada'
                                                                : 'Salida'
                                                        }}
                                                    </span>
                                                    <span
                                                        class="font-mono font-bold text-slate-900 dark:text-white"
                                                    >
                                                        {{ item.dni }}
                                                    </span>
                                                </div>
                                                <div
                                                    class="flex items-center gap-2 font-mono text-[11px] font-bold text-slate-600 dark:text-slate-300"
                                                >
                                                    <span>{{ item.time }}</span>
                                                    <span
                                                        v-if="
                                                            item.minutos_asistidos
                                                        "
                                                        class="text-slate-900 dark:text-white"
                                                    >
                                                        ·
                                                        {{
                                                            item.minutos_asistidos
                                                        }}
                                                        min
                                                    </span>
                                                </div>
                                            </div>
                                            <div
                                                class="font-bold break-words text-slate-950 dark:text-white"
                                            >
                                                {{ item.nombre_completo }}
                                            </div>
                                            <div
                                                v-if="item.unidad_organica"
                                                class="text-[11px] break-words text-slate-500 dark:text-slate-400"
                                            >
                                                {{ item.unidad_organica }}
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- ============================================================ -->
                <!-- CONTENIDO: MATERIALES Y GRABACIONES DE CAPACITACIÓN MDSJ     -->
                <!-- ============================================================ -->
                <PestanaMaterialesCurso
                    v-if="activeTab === 'materiales'"
                    :materials="course.materiales ?? []"
                    :can-manage="Boolean(can.manage_enrollments)"
                    @add="isMaterialModalOpen = true"
                    @delete="deleteMaterial"
                />

                <!-- ============================================================ -->

                <!-- CONTENIDO DE LA PESTAÑA 3: NOTAS Y ACTA OFICIAL              -->

                <!-- ============================================================ -->

                <div v-if="activeTab === 'notas'" class="space-y-6">
                    <!-- Card Principal con Misma Dimensión y Borde -->

                    <Card
                        class="overflow-hidden border-slate-200 shadow-sm dark:border-slate-800"
                    >
                        <CardHeader
                            class="flex flex-col gap-4 border-b bg-slate-50/80 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between dark:bg-slate-900/80"
                        >
                            <div class="min-w-0">
                                <CardTitle
                                    class="flex items-center gap-2 text-base font-black"
                                >
                                    <FileText
                                        class="size-4 shrink-0 text-[#3484a5]"
                                    />

                                    Nómina Oficial de Calificaciones Vigesimales
                                    (0 - 20)
                                </CardTitle>

                                <CardDescription class="mt-0.5 text-xs">
                                    Reglamento MDSJ: Aprobación con Nota
                                    vigesimal ≥ 11.00 y Asistencia ≥

                                    {{ course.porcentaje_asistencia_minima }}%.
                                </CardDescription>
                            </div>

                            <div
                                class="flex w-full flex-wrap items-center gap-2 lg:w-auto"
                            >
                                <Button
                                    v-if="
                                        can.manage_enrollments && !isActaClosed
                                    "
                                    size="sm"
                                    :class="[
                                        BOTONES_TEMA.primario,

                                        'w-full justify-center text-xs font-black shadow-xs min-[440px]:w-auto',
                                    ]"
                                    @click="isCloseActaModalOpen = true"
                                >
                                    <Lock class="mr-1.5 size-3.5 shrink-0" />

                                    Cerrar Acta Oficial del Curso
                                </Button>

                                <template v-else-if="isActaClosed">
                                    <Badge
                                        class="bg-emerald-700 px-2.5 py-1 text-xs font-bold text-white"
                                    >
                                        <Lock class="mr-1 size-3 shrink-0" />

                                        Acta Cerrada Oficialmente
                                    </Badge>

                                    <Button
                                        v-if="can.reopen_acta"
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        class="w-full cursor-pointer justify-center border-amber-600 bg-amber-50 text-xs font-bold text-amber-950 shadow-xs hover:bg-amber-100 min-[440px]:w-auto dark:border-amber-600 dark:bg-amber-950 dark:text-amber-200 dark:hover:bg-amber-900/60"
                                        title="Reabrir acta oficial para corregir o modificar notas y calificaciones"
                                        @click="isReopenActaModalOpen = true"
                                    >
                                        <Unlock
                                            class="mr-1.5 size-3.5 shrink-0 text-amber-700"
                                        />

                                        Reabrir / Modificar Acta
                                    </Button>
                                </template>

                                <Button
                                    as-child
                                    variant="outline"
                                    size="sm"
                                    class="w-full justify-center border-slate-300 text-xs font-bold hover:text-[#3484a5] min-[440px]:w-auto dark:border-slate-700 dark:text-slate-200 dark:hover:text-[#88c0d7]"
                                >
                                    <a
                                        :href="`/cursos/${course.id}/reportes/acta-csv`"
                                        target="_blank"
                                    >
                                        <FileSpreadsheet
                                            class="mr-1.5 size-3.5 shrink-0 text-emerald-700 dark:text-emerald-400"
                                        />

                                        Descargar Acta CSV
                                    </a>
                                </Button>

                                <Button
                                    as-child
                                    size="sm"
                                    class="w-full cursor-pointer justify-center bg-[#3484a5] text-xs font-bold text-white shadow-xs hover:bg-[#256883] min-[440px]:w-auto"
                                >
                                    <a
                                        :href="`/cursos/${course.id}/reportes/acta`"
                                        target="_blank"
                                    >
                                        <Printer
                                            class="mr-1.5 size-3.5 shrink-0"
                                        />

                                        Imprimir / Ver Acta (PDF)
                                    </a>
                                </Button>
                            </div>
                        </CardHeader>

                        <!-- Barra de Búsqueda y Filtros -->

                        <div
                            class="flex flex-col items-stretch justify-between gap-3 border-b border-slate-200 bg-white p-4 sm:flex-row sm:items-center dark:border-slate-800 dark:bg-slate-950"
                        >
                            <div
                                class="relative w-full min-w-0 sm:max-w-xs sm:flex-1"
                            >
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                />

                                <Input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Buscar por DNI o nombres..."
                                    class="h-9 pl-9 text-xs font-medium"
                                />
                            </div>

                            <div
                                class="flex flex-wrap items-center gap-2 text-xs font-bold"
                            >
                                <span
                                    class="text-emerald-700 dark:text-emerald-400"
                                    >Aprobados:

                                    {{ approvedStudents.length }}</span
                                >

                                <span class="text-slate-300 dark:text-slate-700"
                                    >|</span
                                >

                                <span class="text-rose-700 dark:text-rose-400"
                                    >Reprobados:

                                    {{ failedStudents.length }}</span
                                >
                            </div>
                        </div>

                        <!-- Tabla de Notas -->

                        <CardContent class="p-0">
                            <div class="hidden w-full overflow-x-auto md:block">
                                <table
                                    class="w-full border-collapse text-left text-xs"
                                >
                                    <thead>
                                        <tr
                                            class="border-b bg-slate-100/90 text-[11px] font-black tracking-wider text-slate-700 uppercase dark:bg-slate-900 dark:text-slate-300"
                                        >
                                            <th
                                                class="w-28 px-3 py-2.5 text-left"
                                            >
                                                DNI
                                            </th>

                                            <th
                                                class="min-w-[170px] px-3 py-2.5 text-left"
                                            >
                                                Participante
                                            </th>

                                            <th
                                                class="w-24 px-2 py-2.5 text-center"
                                            >
                                                Asistencia %
                                            </th>

                                            <th
                                                class="w-24 px-2 py-2.5 text-center"
                                            >
                                                Nota (0-20)
                                            </th>

                                            <th
                                                class="w-28 px-2 py-2.5 text-center"
                                            >
                                                Condición
                                            </th>

                                            <th
                                                v-if="can.manage_enrollments"
                                                class="w-20 px-3 py-2.5 text-right"
                                            >
                                                Acción
                                            </th>
                                        </tr>
                                    </thead>

                                    <tbody
                                        class="divide-y divide-slate-200 bg-white dark:divide-slate-800 dark:bg-slate-950"
                                    >
                                        <tr
                                            v-for="enrollment in filteredEnrollments"
                                            :key="enrollment.id"
                                            class="transition-colors hover:bg-sky-50/40 dark:hover:bg-[#153542]/20"
                                        >
                                            <td
                                                class="px-3 py-2.5 font-mono text-xs font-bold whitespace-nowrap"
                                            >
                                                {{ enrollment.dni }}
                                            </td>

                                            <td
                                                class="px-3 py-2.5 font-black text-slate-950 dark:text-white"
                                            >
                                                {{ enrollment.paterno }}

                                                {{ enrollment.materno || '' }},

                                                {{ enrollment.nombres }}
                                            </td>

                                            <td
                                                class="px-2 py-2.5 text-center font-mono text-xs font-bold"
                                            >
                                                {{
                                                    enrollment.porcentaje_asistencia
                                                }}%
                                            </td>

                                            <td
                                                class="px-2 py-2.5 text-center whitespace-nowrap"
                                            >
                                                <span
                                                    v-if="
                                                        enrollment.nota_final !==
                                                            null &&
                                                        enrollment.nota_final !==
                                                            undefined
                                                    "
                                                    :class="[
                                                        'rounded border px-2 py-0.5 font-mono text-xs font-black',

                                                        Number(
                                                            enrollment.nota_final,
                                                        ) >= 11
                                                            ? 'border-sky-300 bg-sky-50 text-sky-950 dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200'
                                                            : 'border-red-300 bg-red-50 text-red-900 dark:border-red-800 dark:bg-red-950 dark:text-red-200',
                                                    ]"
                                                >
                                                    {{
                                                        Number(
                                                            enrollment.nota_final,
                                                        ).toFixed(1)
                                                    }}
                                                </span>

                                                <span
                                                    v-else
                                                    class="font-bold text-slate-400"
                                                    >-</span
                                                >
                                            </td>

                                            <td
                                                class="px-2 py-2.5 text-center whitespace-nowrap"
                                            >
                                                <Badge
                                                    v-if="
                                                        enrollment.estado ===
                                                        'aprobado'
                                                    "
                                                    class="bg-emerald-600 text-[10px] font-black text-white"
                                                >
                                                    APROBADO
                                                </Badge>

                                                <Badge
                                                    v-else-if="
                                                        enrollment.estado ===
                                                        'reprobado'
                                                    "
                                                    variant="destructive"
                                                    class="text-[10px] font-black"
                                                >
                                                    REPROBADO
                                                </Badge>

                                                <Badge
                                                    v-else
                                                    variant="outline"
                                                    class="text-[10px] font-bold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                                                >
                                                    {{
                                                        (
                                                            enrollment.estado ||
                                                            'EN CURSO'
                                                        ).toUpperCase()
                                                    }}
                                                </Badge>
                                            </td>

                                            <td
                                                v-if="can.manage_enrollments"
                                                class="px-3 py-2.5 text-right whitespace-nowrap"
                                            >
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    class="min-h-10 min-w-10 cursor-pointer p-0 text-slate-700 hover:bg-sky-50 hover:text-sky-950 sm:min-h-8 sm:min-w-8 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-[#88c0d7]"
                                                    :title="
                                                        isActaClosed
                                                            ? 'Acta cerrada: un administrador debe reabrirla para modificar'
                                                            : 'Editar calificación'
                                                    "
                                                    :aria-label="`Editar calificación de ${enrollment.nombres} ${enrollment.paterno}`"
                                                    @click="
                                                        openEditModal(
                                                            enrollment,
                                                        )
                                                    "
                                                >
                                                    <Pencil class="size-3.5" />
                                                </Button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Vista Móvil: Tarjetas de Calificaciones y Acta -->
                            <div
                                v-if="filteredEnrollments.length > 0"
                                class="divide-y divide-slate-200 bg-white md:hidden dark:divide-slate-800 dark:bg-slate-950"
                            >
                                <div
                                    v-for="enrollment in filteredEnrollments"
                                    :key="`grade-mobile-${enrollment.id}`"
                                    class="space-y-2.5 p-4"
                                >
                                    <div
                                        class="flex items-start justify-between gap-2"
                                    >
                                        <div class="min-w-0 space-y-1">
                                            <span
                                                class="inline-block rounded border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-xs font-black text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                            >
                                                {{ enrollment.dni }}
                                            </span>
                                            <p
                                                class="text-sm font-black break-words text-slate-950 dark:text-white"
                                            >
                                                {{ enrollment.paterno }}
                                                {{ enrollment.materno || '' }},
                                                {{ enrollment.nombres }}
                                            </p>
                                        </div>

                                        <Badge
                                            v-if="
                                                enrollment.estado === 'aprobado'
                                            "
                                            class="shrink-0 bg-emerald-600 text-[10px] font-black text-white"
                                        >
                                            APROBADO
                                        </Badge>

                                        <Badge
                                            v-else-if="
                                                enrollment.estado ===
                                                'reprobado'
                                            "
                                            variant="destructive"
                                            class="shrink-0 text-[10px] font-black"
                                        >
                                            REPROBADO
                                        </Badge>

                                        <Badge
                                            v-else
                                            variant="outline"
                                            class="shrink-0 text-[10px] font-bold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                                        >
                                            {{
                                                (
                                                    enrollment.estado ||
                                                    'EN CURSO'
                                                ).toUpperCase()
                                            }}
                                        </Badge>
                                    </div>

                                    <div
                                        class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-2 text-xs dark:border-slate-800 dark:bg-slate-900/60"
                                    >
                                        <div class="flex items-center gap-3">
                                            <span>
                                                <span
                                                    class="text-[10px] font-bold text-slate-500 uppercase"
                                                    >Asist.:</span
                                                >
                                                <strong
                                                    class="ml-1 font-mono text-slate-900 dark:text-white"
                                                    >{{
                                                        enrollment.porcentaje_asistencia
                                                    }}%</strong
                                                >
                                            </span>
                                            <span>
                                                <span
                                                    class="text-[10px] font-bold text-slate-500 uppercase"
                                                    >Nota:</span
                                                >
                                                <span
                                                    v-if="
                                                        enrollment.nota_final !==
                                                            null &&
                                                        enrollment.nota_final !==
                                                            undefined
                                                    "
                                                    :class="[
                                                        'ml-1 inline-block rounded border px-1.5 py-0.5 font-mono text-xs font-black',
                                                        Number(
                                                            enrollment.nota_final,
                                                        ) >= 11
                                                            ? 'border-sky-300 bg-sky-50 text-sky-950 dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200'
                                                            : 'border-red-300 bg-red-50 text-red-900 dark:border-red-800 dark:bg-red-950 dark:text-red-200',
                                                    ]"
                                                >
                                                    {{
                                                        Number(
                                                            enrollment.nota_final,
                                                        ).toFixed(1)
                                                    }}
                                                </span>
                                                <span
                                                    v-else
                                                    class="ml-1 font-bold text-slate-400"
                                                    >-</span
                                                >
                                            </span>
                                        </div>

                                        <Button
                                            v-if="can.manage_enrollments"
                                            size="sm"
                                            variant="outline"
                                            class="min-h-9 cursor-pointer text-xs font-bold"
                                            :aria-label="`Editar calificación de ${enrollment.nombres} ${enrollment.paterno}`"
                                            @click="openEditModal(enrollment)"
                                        >
                                            <Pencil
                                                class="mr-1.5 size-3.5 shrink-0"
                                            />
                                            Editar Nota
                                        </Button>
                                    </div>
                                </div>
                            </div>

                            <div
                                v-else
                                class="p-8 text-center text-xs text-slate-500 md:hidden"
                            >
                                No se encontraron registros de calificaciones.
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- ============================================================ -->

                <!-- CONTENIDO DE LA PESTAÑA 4: CERTIFICADOS DIGITALES OFICIALES  -->

                <!-- ============================================================ -->

                <PestanaCertificadosCurso
                    v-if="activeTab === 'certificados'"
                    :course="course"
                    :approved-students="approvedStudents"
                    v-model:search-query="searchQuery"
                    :is-acta-closed="isActaClosed"
                    :can-manage-enrollments="Boolean(can.manage_enrollments)"
                    :is-issuing-certificates="isIssuingCertificates"
                    :certificate-config="certificateConfig"
                    :certificate-config-defaults="certificateConfigDefaults"
                    :sample-qr-svg="sampleQrSvg"
                    @bulk-issue="bulkIssueCertificates"
                    @go-to-notas="activeTab = 'notas'"
                />

                <!-- ============================================================ -->

                <!-- CONTENIDO DE LA PESTAÑA 5: REPORTES CSV Y ESTADÍSTICAS       -->

                <!-- ============================================================ -->

                <PestanaReportesCurso
                    v-if="activeTab === 'reportes'"
                    :course-id="course.id"
                    :total-enrolled="totalEnrolled"
                    :total-sessions="totalSessions"
                />

                <PestanaAvisosCurso
                    v-if="activeTab === 'avisos'"
                    :course-id="course.id"
                    :course-code="course.codigo"
                    :course-title="course.titulo"
                    :start-date="course.fecha_inicio"
                    :end-date="course.fecha_fin"
                    :modality="course.modalidad"
                    :total-enrolled="totalEnrolled"
                    :announcements="course.avisos ?? []"
                    :can-manage="!!can?.manage_enrollments"
                />
            </div>
        </div>

        <!-- MODAL DE PROYECCIÓN QR EN PANTALLA GIGANTE (SIGC-4) -->
        <ModalProyectorQrCurso
            v-model:open="isQrProjectorOpen"
            :course-title="course.titulo"
            :course-code="course.codigo"
            :selected-session="selectedSession"
            :current-time="currentTime"
            :is-loading-qr="isLoadingQr"
            :qr-load-error="qrLoadError"
            :session-qr-svg="sessionQrSvg"
            :qr-seconds-left="qrSecondsLeft"
        />

        <!-- MODAL CONFIRMACIÓN CIERRE DE ACTA (SIGC-5) -->

        <Dialog
            :open="isCloseActaModalOpen"
            @update:open="isCloseActaModalOpen = $event"
        >
            <DialogContent
                class="w-[94vw] space-y-4 rounded-2xl bg-white p-6 sm:max-w-md dark:bg-slate-950"
            >
                <DialogHeader class="space-y-2">
                    <div
                        class="mx-auto flex size-11 items-center justify-center rounded-full bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400"
                    >
                        <Lock class="size-6" />
                    </div>

                    <DialogTitle
                        class="text-center text-lg font-black text-slate-950 dark:text-white"
                    >
                        ¿Cerrar Oficialmente el Acta del Curso?
                    </DialogTitle>

                    <DialogDescription
                        class="text-center text-xs leading-relaxed text-slate-600 dark:text-slate-400"
                    >
                        Se calcularán automáticamente las condiciones de los
                        participantes (Aprobado si Asistencia >=

                        {{ course.porcentaje_asistencia_minima }}% y Nota >=
                        11), se bloquearán futuras modificaciones y se
                        habilitará la emisión de certificados. Solo un
                        <strong>Administrador</strong> podrá reabrir el acta
                        posteriormente, y reabrirla invalidará los certificados
                        ya emitidos.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter class="gap-2 pt-2">
                    <Button
                        variant="outline"
                        size="sm"
                        class="w-full justify-center text-xs font-bold sm:w-auto"
                        @click="isCloseActaModalOpen = false"
                    >
                        Cancelar
                    </Button>

                    <Button
                        size="sm"
                        :disabled="isClosingActa"
                        :class="[
                            BOTONES_TEMA.primario,

                            'w-full justify-center text-xs font-black shadow-xs sm:w-auto',
                        ]"
                        @click="confirmCloseActa"
                    >
                        <Loader2
                            v-if="isClosingActa"
                            class="mr-1.5 size-3.5 animate-spin"
                        />

                        <Lock v-else class="mr-1.5 size-3.5" />

                        Sí, Cerrar Acta Oficialmente
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- MODAL CONFIRMACIÓN REAPERTURA / ACTIVACIÓN DE ACTA -->

        <Dialog
            :open="isReopenActaModalOpen"
            @update:open="isReopenActaModalOpen = $event"
        >
            <DialogContent
                class="w-[94vw] space-y-4 rounded-2xl bg-white p-6 sm:max-w-md dark:bg-slate-950"
            >
                <DialogHeader class="space-y-2">
                    <div
                        class="mx-auto flex size-11 items-center justify-center rounded-full bg-amber-100 text-amber-900 dark:bg-amber-950/60"
                    >
                        <Unlock
                            class="size-6 text-amber-700 dark:text-amber-400"
                        />
                    </div>

                    <DialogTitle
                        class="text-center text-lg font-black text-slate-950 dark:text-white"
                    >
                        ¿Reabrir o Activar el Acta del Curso?
                    </DialogTitle>

                    <DialogDescription
                        class="text-center text-xs leading-relaxed text-slate-600 dark:text-slate-400"
                    >
                        Esta acción devolverá el acta al estado

                        <strong>En Edición</strong>. Podrás corregir o modificar
                        notas, registrar asistencias pendientes y actualizar los
                        participantes. Una vez concluidas las correcciones,
                        podrás volver a cerrar el acta oficialmente.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter class="gap-2 pt-2">
                    <Button
                        variant="outline"
                        size="sm"
                        class="w-full justify-center text-xs font-bold sm:w-auto"
                        @click="isReopenActaModalOpen = false"
                    >
                        Cancelar
                    </Button>

                    <Button
                        size="sm"
                        :disabled="isReopeningActa"
                        class="w-full cursor-pointer justify-center bg-amber-600 text-xs font-black text-white shadow-xs hover:bg-amber-700 sm:w-auto"
                        @click="confirmReopenActa"
                    >
                        <Loader2
                            v-if="isReopeningActa"
                            class="mr-1.5 size-3.5 animate-spin"
                        />

                        <Unlock v-else class="mr-1.5 size-3.5" />

                        Sí, Reabrir y Activar Edición
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- MODAL CRUD EDITAR MATRÍCULA -->

        <Dialog :open="isEditModalOpen" @update:open="isEditModalOpen = $event">
            <DialogContent
                class="max-h-[90dvh] w-[94vw] overflow-y-auto rounded-2xl border bg-white p-0 shadow-2xl sm:max-w-lg dark:bg-slate-950"
            >
                <div
                    class="border-b bg-slate-50 p-4 pr-12 sm:p-5 sm:pr-12 dark:bg-slate-900"
                >
                    <DialogHeader class="space-y-1 text-left">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded bg-sky-100 px-2 py-0.5 font-mono text-xs font-black text-sky-950 dark:bg-[#153542] dark:text-sky-200"
                            >
                                DNI: {{ editingEnrollment?.dni }}
                            </span>

                            <span
                                v-if="editingEnrollment?.codigo_credencial"
                                class="font-mono text-xs font-bold break-all text-slate-500"
                            >
                                {{ editingEnrollment.codigo_credencial }}
                            </span>
                        </div>

                        <DialogTitle
                            class="pt-1 text-base font-black break-words text-slate-950 dark:text-white"
                        >
                            Editar Matrícula: {{ editingEnrollment?.nombres }}

                            {{ editingEnrollment?.paterno }}
                        </DialogTitle>
                    </DialogHeader>
                </div>

                <form
                    @submit.prevent="saveEnrollment"
                    class="space-y-4 p-4 text-xs sm:p-5"
                >
                    <div
                        v-if="editError"
                        class="rounded-xl border border-red-200 bg-red-50 p-3 font-bold text-red-700 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300"
                    >
                        {{ editError }}
                    </div>

                    <div
                        v-if="isActaClosed"
                        class="flex flex-col items-start justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50 p-2.5 text-[11px] text-amber-900 min-[400px]:flex-row min-[400px]:items-center dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                    >
                        <div class="flex min-w-0 items-center gap-1.5">
                            <Lock
                                class="size-3.5 shrink-0 text-amber-700 dark:text-amber-400"
                            />

                            <span
                                >Acta cerrada: un administrador debe reabrir el
                                acta para editar calificaciones o eliminar
                                matrículas.</span
                            >
                        </div>

                        <Button
                            v-if="can.reopen_acta"
                            type="button"
                            size="sm"
                            variant="ghost"
                            class="h-6 shrink-0 cursor-pointer px-1.5 text-[10px] font-black text-amber-900 underline hover:bg-amber-100 dark:text-amber-300 dark:hover:bg-amber-900/60"
                            @click="
                                isEditModalOpen = false;

                                isReopenActaModalOpen = true;
                            "
                        >
                            Reabrir acta
                        </Button>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="edit-status" class="font-bold"
                            >Estado</Label
                        >

                        <Select
                            :disabled="isActaClosed"
                            :model-value="editForm.status"
                            @update:model-value="
                                editForm.status = String(
                                    $event ?? 'inscrito',
                                ) as typeof editForm.status
                            "
                        >
                            <SelectTrigger
                                id="edit-status"
                                class="w-full cursor-pointer rounded-xl border-slate-300 bg-white text-xs font-bold text-slate-800 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    value="inscrito"
                                    class="text-xs font-bold"
                                >
                                    Inscrito
                                </SelectItem>
                                <SelectItem
                                    value="en_curso"
                                    class="text-xs font-bold"
                                >
                                    En Curso
                                </SelectItem>
                                <SelectItem
                                    value="aprobado"
                                    class="text-xs font-bold"
                                >
                                    Aprobado
                                </SelectItem>
                                <SelectItem
                                    value="reprobado"
                                    class="text-xs font-bold"
                                >
                                    Reprobado
                                </SelectItem>
                                <SelectItem
                                    value="cancelado"
                                    class="text-xs font-bold"
                                >
                                    Cancelado
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="edit-email" class="font-bold"
                                >Correo Electrónico</Label
                            >

                            <Input
                                id="edit-email"
                                v-model="editForm.email"
                                type="email"
                                :disabled="isActaClosed"
                                placeholder="correo@ejemplo.com"
                                class="h-9 text-xs font-medium"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="edit-phone" class="font-bold"
                                >Teléfono / WhatsApp</Label
                            >

                            <Input
                                id="edit-phone"
                                v-model="editForm.phone"
                                type="tel"
                                :disabled="isActaClosed"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                maxlength="9"
                                placeholder="9XXXXXXXX (9 dígitos)"
                                class="h-9 font-mono text-xs font-medium"
                                @keypress="
                                    (e: KeyboardEvent) => {
                                        if (
                                            !/[0-9]/.test(e.key) &&
                                            ![
                                                'Backspace',

                                                'Delete',

                                                'ArrowLeft',

                                                'ArrowRight',

                                                'Tab',
                                            ].includes(e.key)
                                        )
                                            e.preventDefault();
                                    }
                                "
                                @input="
                                    (e: Event) => {
                                        editForm.phone = (
                                            (e.target as HTMLInputElement)
                                                .value || ''
                                        )

                                            .replace(/\D/g, '')

                                            .slice(0, 9);
                                    }
                                "
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="edit-sessions" class="font-bold"
                                >Sesiones Asistidas</Label
                            >

                            <Input
                                id="edit-sessions"
                                :model-value="editForm.sesiones_asistidas"
                                type="text"
                                readonly
                                tabindex="-1"
                                class="h-9 cursor-not-allowed bg-slate-100 font-mono text-xs font-bold text-slate-700 dark:bg-slate-900 dark:text-slate-300"
                            />
                            <p
                                class="text-[10px] leading-snug text-slate-500 dark:text-slate-400"
                            >
                                Solo lectura: la asistencia se registra en
                                Asistencias o Kiosco.
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="edit-grade" class="font-bold"
                                >Nota Final (0 - 20)</Label
                            >

                            <Input
                                id="edit-grade"
                                v-model="editForm.nota_final"
                                type="number"
                                step="0.1"
                                min="0"
                                max="20"
                                :disabled="isActaClosed"
                                placeholder="Ej: 16.5"
                                class="h-9 text-xs font-bold"
                            />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="edit-cert" class="font-bold"
                            >Código de Certificado</Label
                        >

                        <Input
                            id="edit-cert"
                            :model-value="
                                editForm.codigo_certificado || 'Sin emitir'
                            "
                            type="text"
                            readonly
                            tabindex="-1"
                            class="h-9 cursor-not-allowed bg-slate-100 font-mono text-xs font-bold text-slate-700 dark:bg-slate-900 dark:text-slate-300"
                        />
                        <p
                            class="text-[10px] leading-snug text-slate-500 dark:text-slate-400"
                        >
                            Solo lectura: los códigos se generan desde la
                            pestaña Certificados.
                        </p>
                    </div>

                    <DialogFooter class="gap-2 border-t pt-3">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="w-full justify-center text-xs font-bold sm:w-auto"
                            @click="isEditModalOpen = false"
                            >Cancelar</Button
                        >

                        <Button
                            type="submit"
                            size="sm"
                            :disabled="isSaving || isActaClosed"
                            :class="[
                                BOTONES_TEMA.primario,

                                'w-full justify-center text-xs font-black disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto',
                            ]"
                        >
                            <Loader2
                                v-if="isSaving"
                                class="mr-1.5 size-3.5 animate-spin"
                            />

                            <Check v-else class="mr-1.5 size-3.5" />

                            Guardar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- MODAL CRUD ELIMINAR / DESMATRICULAR PARTICIPANTE -->

        <Dialog
            :open="isDeleteModalOpen"
            @update:open="isDeleteModalOpen = $event"
        >
            <DialogContent
                class="w-[94vw] rounded-2xl border bg-white p-6 shadow-2xl sm:max-w-md dark:bg-slate-950"
            >
                <DialogHeader class="space-y-2 text-left">
                    <div
                        class="mx-auto flex size-12 items-center justify-center rounded-full bg-red-100 text-red-600 shadow-xs dark:bg-red-950/60 dark:text-red-400"
                    >
                        <Trash2 class="size-6" />
                    </div>

                    <DialogTitle
                        class="text-center text-lg font-black text-slate-950 dark:text-white"
                    >
                        ¿Desmatricular Participante?
                    </DialogTitle>

                    <DialogDescription
                        class="text-center text-xs leading-relaxed text-slate-600 dark:text-slate-400"
                    >
                        Se dará de baja la matrícula de

                        <strong class="text-slate-950 dark:text-white"
                            >{{ enrollmentToDelete?.nombres }}

                            {{ enrollmentToDelete?.paterno }}</strong
                        >

                        (DNI: {{ enrollmentToDelete?.dni }}). Esta acción
                        liberará una vacante en el aforo oficial.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter class="gap-2 pt-4">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="w-full justify-center text-xs font-bold sm:w-auto"
                        @click="isDeleteModalOpen = false"
                        :disabled="isDeletingEnrollment"
                    >
                        Cancelar
                    </Button>

                    <Button
                        type="button"
                        variant="destructive"
                        size="sm"
                        class="w-full justify-center text-xs font-black text-white shadow-md sm:w-auto"
                        :disabled="isDeletingEnrollment || isActaClosed"
                        @click="confirmDeleteEnrollment"
                    >
                        <Loader2
                            v-if="isDeletingEnrollment"
                            class="mr-1.5 size-3.5 animate-spin"
                        />

                        <Trash2 v-else class="mr-1.5 size-3.5" />

                        Sí, Desmatricular
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- MODAL VER CREDENCIAL DIGITAL / QR DEL PARTICIPANTE -->
        <ModalCredencialCurso
            v-model:open="modalCredencialAbierto"
            :course-title="course.titulo"
            :enrollment="inscripcionCredencial"
            :is-loading="cargandoQrCredencial"
            :qr-svg="qrCredencialSvg"
            :qr-code="codigoQrCredencial"
            @copy-code="copiarCodigoCredencial"
        />

        <!-- MODAL DE INSCRIPCIÓN OFICIAL -->

        <ModalInscripcion
            :course="course"
            :municipal-units="municipalUnits"
            :open="isEnrollModalOpen"
            @update:open="isEnrollModalOpen = $event"
            @enrolled="router.reload()"
        />

        <!-- Modal para Agregar Material o Grabación Didáctica -->
        <Dialog v-model:open="isMaterialModalOpen">
            <DialogContent class="w-[94vw] rounded-2xl p-5 sm:max-w-md sm:p-6">
                <DialogHeader>
                    <DialogTitle
                        class="flex items-center gap-2 pr-8 text-base font-black text-slate-950 dark:text-white"
                    >
                        <Video class="size-5 shrink-0 text-[#3484a5]" />
                        Agregar Material o Grabación
                    </DialogTitle>
                    <DialogDescription class="text-xs text-slate-500">
                        Adjunte enlaces de Google Drive, OneDrive, YouTube o
                        repositorios normativos.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitMaterial" class="space-y-4 py-2">
                    <div class="space-y-1.5">
                        <Label for="material-titulo" class="text-xs font-bold"
                            >Título del Recurso *</Label
                        >
                        <Input
                            id="material-titulo"
                            v-model="materialForm.titulo"
                            placeholder="Ej: Diapositivas Sesión 1 - Gestión Pública"
                            required
                        />
                        <p
                            v-if="materialForm.errors.titulo"
                            class="text-xs font-semibold text-red-600 dark:text-red-400"
                        >
                            {{ materialForm.errors.titulo }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="material-tipo" class="text-xs font-bold"
                            >Tipo de Recurso *</Label
                        >
                        <Select
                            :model-value="materialForm.tipo"
                            @update:model-value="
                                materialForm.tipo = String(
                                    $event ?? 'documento',
                                ) as
                                    | 'documento'
                                    | 'diapositiva'
                                    | 'video'
                                    | 'enlace'
                            "
                        >
                            <SelectTrigger
                                id="material-tipo"
                                class="w-full cursor-pointer rounded-md border-slate-300 bg-white text-xs font-semibold text-slate-800 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    value="documento"
                                    class="text-xs font-semibold"
                                >
                                    Documento (PDF, Word, Guía)
                                </SelectItem>
                                <SelectItem
                                    value="diapositiva"
                                    class="text-xs font-semibold"
                                >
                                    Presentación / Diapositivas
                                </SelectItem>
                                <SelectItem
                                    value="video"
                                    class="text-xs font-semibold"
                                >
                                    Grabación de Video / Sesión
                                </SelectItem>
                                <SelectItem
                                    value="enlace"
                                    class="text-xs font-semibold"
                                >
                                    Enlace Externo
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p
                            v-if="materialForm.errors.tipo"
                            class="text-xs font-semibold text-red-600 dark:text-red-400"
                        >
                            {{ materialForm.errors.tipo }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="material-enlace" class="text-xs font-bold"
                            >Enlace o URL del Recurso *</Label
                        >
                        <Input
                            id="material-enlace"
                            v-model="materialForm.enlace"
                            type="url"
                            placeholder="https://drive.google.com/... o https://youtube.com/..."
                            required
                        />
                        <p
                            v-if="materialForm.errors.enlace"
                            class="text-xs font-semibold text-red-600 dark:text-red-400"
                        >
                            {{ materialForm.errors.enlace }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label
                            for="material-descripcion"
                            class="text-xs font-bold"
                            >Descripción / Observación (Opcional)</Label
                        >
                        <textarea
                            id="material-descripcion"
                            v-model="materialForm.descripcion"
                            rows="2"
                            placeholder="Breve detalle del contenido..."
                            class="w-full rounded-md border border-slate-300 bg-white p-2.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                        ></textarea>
                        <p
                            v-if="materialForm.errors.descripcion"
                            class="text-xs font-semibold text-red-600 dark:text-red-400"
                        >
                            {{ materialForm.errors.descripcion }}
                        </p>
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="w-full justify-center sm:w-auto"
                            @click="isMaterialModalOpen = false"
                        >
                            Cancelar
                        </Button>
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="materialForm.processing"
                            class="w-full justify-center bg-[#3484a5] font-bold text-white hover:bg-[#286a85] sm:w-auto"
                        >
                            <Loader2
                                v-if="materialForm.processing"
                                class="mr-1.5 size-3.5 animate-spin"
                            />
                            Guardar Recurso
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
