<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import ModalCredencialCurso from '@/components/cursos/ModalCredencialCurso.vue';
import ModalInscripcion from '@/components/ModalInscripcion.vue';
import { usarModalCredencial } from '@/composables/usarModalCredencial';
import { qrCurso } from '@/actions/App/Http/Controllers/ControladorCurso';
import {
    formatearFecha,
    formatearRangoFechas,
    formatearHoras,
    formatearNombrePersona,
} from '@/lib/formateadores';
import {
    obtenerInsigniaEstadoCurso,
    obtenerInsigniaEstadoInscripcion,
    obtenerInsigniaRolUsuario,
} from '@/lib/tema';
import {
    GraduationCap,
    Users,
    QrCode,
    Award,
    ArrowRight,
    Plus,
    CheckCircle2,
    Calendar,
    ShieldCheck,
    Clock,
    BookOpen,
    Camera,
    Sparkles,
    Download,
    ExternalLink,
    Building2,
    TrendingUp,
    DollarSign,
} from '@lucide/vue';
import type { BreadcrumbItem } from '@/types';
import { useBranding } from '@/composables/useBranding';

import type {
    ResumenCurso as CourseItem,
    ElementoInscripcionPanel,
} from '@/types/cursos';

const currentYear = new Date().getFullYear();

const { systemName, institutionName, primaryColor } = useBranding();

const props = defineProps<{
    metricas: {
        total_cursos: number;
        cursos_abiertos: number;
        cantidad_dictados: number;
        cantidad_inscritos_propios: number;
    };
    metricas_pdp?: {
        pdp_total: number;
        pdp_concluidos: number;
        tasa_ejecucion_pdp: number;
        presupuesto_asignado: number;
        presupuesto_ejecutado: number;
        horas_totales_formacion: number;
        desglose_unidades: Array<{ unidad_organica: string; total: number }>;
        desglose_modalidad: Array<{ modalidad: string; total: number }>;
    } | null;
    metricas_reporte?: {
        total_participantes: number;
        participantes_unicos: number;
        cantidad_aprobados: number;
        cantidad_reprobados: number;
        cantidad_en_progreso: number;
        tasa_aprobacion: number;
        certificados_emitidos: number;
        asistencias_contabilizadas: number;
        tasa_asistencia_promedio: number;
        cursos_por_estado: {
            abierto: number;
            en_curso: number;
            concluido: number;
            cancelado: number;
        };
    } | null;
    cursos_dictados: CourseItem[];
    inscripciones_participante: ElementoInscripcionPanel[];
    cursos_abiertos: CourseItem[];
}>();
const metrics = computed(() => ({
    totalCourses: props.metricas.total_cursos,
    openCourses: props.metricas.cursos_abiertos,
    taughtCount: props.metricas.cantidad_dictados,
    enrolledCount: props.metricas.cantidad_inscritos_propios,
}));
const pdpMetrics = computed(() =>
    props.metricas_pdp
        ? {
              pdpTotal: props.metricas_pdp.pdp_total,
              pdpCompleted: props.metricas_pdp.pdp_concluidos,
              pdpExecutionRate: props.metricas_pdp.tasa_ejecucion_pdp,
              budgetAllocated: props.metricas_pdp.presupuesto_asignado,
              budgetExecuted: props.metricas_pdp.presupuesto_ejecutado,
              totalTrainingHours: props.metricas_pdp.horas_totales_formacion,
              unitBreakdown: props.metricas_pdp.desglose_unidades,
              modalityBreakdown: props.metricas_pdp.desglose_modalidad.map(
                  (m) => ({
                      modality: m.modalidad,
                      total: m.total,
                  }),
              ),
          }
        : undefined,
);
const reportMetrics = computed(() =>
    props.metricas_reporte
        ? {
              totalParticipants: props.metricas_reporte.total_participantes,
              uniqueParticipants: props.metricas_reporte.participantes_unicos,
              approvedCount: props.metricas_reporte.cantidad_aprobados,
              reprobadoCount: props.metricas_reporte.cantidad_reprobados,
              inProgressCount: props.metricas_reporte.cantidad_en_progreso,
              approvalRate: props.metricas_reporte.tasa_aprobacion,
              certificatesIssued: props.metricas_reporte.certificados_emitidos,
              countedAttendances:
                  props.metricas_reporte.asistencias_contabilizadas,
              averageAttendanceRate:
                  props.metricas_reporte.tasa_asistencia_promedio,
              coursesByStatus: props.metricas_reporte.cursos_por_estado,
          }
        : undefined,
);
const taughtCourses = computed(() => props.cursos_dictados);
const studentEnrollments = computed(() => props.inscripciones_participante);
const openCourses = computed(() => props.cursos_abiertos);

const page = usePage();
const user = computed(() => page.props.auth?.user);

const isOrganizerOrTeacher = computed(() => {
    return user.value?.rol === 'admin' || user.value?.rol === 'docente';
});

const isStudentOrParticipant = computed(() => {
    return (
        user.value?.rol === 'participante' ||
        user.value?.rol === 'admin' ||
        (studentEnrollments.value && studentEnrollments.value.length > 0)
    );
});

const canToggleDashboardView = computed(() => {
    return (
        user.value?.rol === 'admin' ||
        (isOrganizerOrTeacher.value && studentEnrollments.value.length > 0)
    );
});

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Panel Principal',
        href: '/panel',
    },
];

// Active view toggle when admin has both views or enrolled docente has student enrollments
function resolveInitialDashboardTab(): 'organizador' | 'participante' {
    if (user.value?.rol === 'participante') {
        return 'participante';
    }
    if (typeof window !== 'undefined' && canToggleDashboardView.value) {
        const params = new URLSearchParams(window.location.search);
        if (
            params.get('tab') === 'participante' ||
            window.location.hash === '#mis-cursos'
        ) {
            return 'participante';
        }
    }
    return 'organizador';
}

const activeDashboardTab = ref<'organizador' | 'participante'>(
    resolveInitialDashboardTab(),
);

// Modals
const selectedCourseToEnroll = ref<CourseItem | null>(null);
const isEnrollModalOpen = ref(false);

const isQrModalOpen = ref(false);
const activeQrCourse = ref<CourseItem | null>(null);
const activeQrSvg = ref('');
const isQrLoading = ref(false);
const {
    modalCredencialAbierto,
    inscripcionCredencial,
    qrCredencialSvg,
    codigoQrCredencial,
    cargandoQrCredencial,
    abrirModalCredencial,
} = usarModalCredencial();

const activeCredentialCourseTitle = computed(() => {
    const target = studentEnrollments.value?.find(
        (e) => e.id === inscripcionCredencial.value?.id,
    );
    return target?.curso?.titulo || '';
});

let secuenciaQrCurso = 0;

async function openQrProjection(course: CourseItem) {
    const solicitudActual = ++secuenciaQrCurso;
    activeQrCourse.value = course;
    isQrModalOpen.value = true;
    activeQrSvg.value = '';
    isQrLoading.value = true;

    try {
        const response = await fetch(qrCurso.url(course.id), {
            headers: { Accept: 'application/json' },
        });
        if (solicitudActual !== secuenciaQrCurso) return;

        if (!response.ok) {
            throw new Error('No se pudo generar el QR de la capacitación.');
        }
        const data = await response.json();
        if (solicitudActual !== secuenciaQrCurso) return;

        activeQrSvg.value = data.svg || '';
    } catch {
        if (solicitudActual !== secuenciaQrCurso) return;

        activeQrSvg.value = '';
    } finally {
        if (solicitudActual === secuenciaQrCurso) {
            isQrLoading.value = false;
        }
    }
}

function openEnroll(course: CourseItem) {
    selectedCourseToEnroll.value = course;
    isEnrollModalOpen.value = true;
}

function roleBadgeData(role?: string) {
    return obtenerInsigniaRolUsuario(role);
}

function enrollmentStatusBadge(status: string) {
    return obtenerInsigniaEstadoInscripcion(status);
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Panel de Control - SIGC-MDSJ" />

        <div
            class="mx-auto w-full max-w-7xl min-w-0 space-y-8 overflow-x-clip px-4 py-6 sm:px-6 sm:py-8 lg:px-8"
        >
            <!-- BANNER PRINCIPAL INSTITUCIONAL -->
            <div
                class="relative overflow-hidden rounded-2xl border border-slate-700/60 bg-[#121e27] p-6 text-white shadow-xl sm:p-8 dark:bg-[#0b1319]"
                :style="{
                    borderLeft: `6px solid ${primaryColor || 'var(--institutional, #3484a5)'}`,
                }"
            >
                <div
                    class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between"
                >
                    <div class="min-w-0 space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="max-w-full rounded-2xl border border-white/20 bg-white/10 px-3 py-1 text-[11px] font-black tracking-wider break-words text-white uppercase sm:rounded-full"
                            >
                                {{ systemName }} • {{ institutionName }}
                            </span>
                            <span
                                class="rounded-full px-3 py-1 text-[11px] tracking-wider uppercase"
                                :class="roleBadgeData(user?.rol).claseInsignia"
                            >
                                {{ roleBadgeData(user?.rol).etiqueta }}
                            </span>
                        </div>

                        <h1
                            class="text-2xl font-black tracking-tight break-words text-white drop-shadow-xs sm:text-4xl"
                        >
                            ¡Bienvenido, {{ user?.name }}!
                        </h1>

                        <p
                            class="max-w-2xl text-xs leading-relaxed font-medium text-sky-100 sm:text-sm"
                        >
                            {{ roleBadgeData(user?.rol).descripcion }}
                        </p>
                    </div>

                    <!-- Botones de Acción Primarios Azul y Dorado -->
                    <div class="flex flex-wrap items-center gap-3">
                        <Button
                            v-if="
                                user?.rol === 'admin' || user?.rol === 'docente'
                            "
                            as-child
                            size="default"
                            class="min-h-10 bg-amber-600 text-xs font-black text-white shadow-md hover:bg-amber-700 sm:min-h-9"
                        >
                            <Link
                                href="/cursos/crear"
                                class="flex items-center gap-1.5"
                            >
                                <Plus class="size-4 stroke-[2.5] text-white" />
                                <span>Agregar Curso</span>
                            </Link>
                        </Button>
                        <Button
                            as-child
                            size="default"
                            variant="secondary"
                            class="min-h-10 bg-white text-xs font-bold text-slate-900 shadow-md hover:bg-slate-100 sm:min-h-9"
                        >
                            <Link href="/cursos">
                                <GraduationCap
                                    class="mr-1.5 size-4 text-[#3484a5]"
                                />
                                Catálogo Completo
                            </Link>
                        </Button>
                    </div>
                </div>

                <!-- Selector de Vista para Administradores y Docentes con matrículas -->
                <div
                    v-if="canToggleDashboardView"
                    class="relative z-10 mt-6 flex flex-wrap items-center gap-2 border-t border-white/20 pt-4"
                >
                    <span class="mr-2 text-xs font-bold text-sky-200"
                        >Modo de visualización:</span
                    >
                    <button
                        type="button"
                        @click="activeDashboardTab = 'organizador'"
                        class="min-h-10 cursor-pointer rounded-lg px-3.5 py-2 text-xs font-black transition-all sm:min-h-8 sm:py-1.5"
                        :class="
                            activeDashboardTab === 'organizador'
                                ? 'bg-white text-sky-950 shadow-md ring-2 ring-amber-400'
                                : 'bg-white/10 text-white hover:bg-white/20'
                        "
                    >
                        Vista Organizador / Docente
                    </button>
                    <button
                        type="button"
                        @click="activeDashboardTab = 'participante'"
                        class="min-h-10 cursor-pointer rounded-lg px-3.5 py-2 text-xs font-black transition-all sm:min-h-8 sm:py-1.5"
                        :class="
                            activeDashboardTab === 'participante'
                                ? 'bg-white text-sky-950 shadow-md ring-2 ring-amber-400'
                                : 'bg-white/10 text-white hover:bg-white/20'
                        "
                    >
                        Vista Participante / Alumno
                    </button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- 1. VISTA: ORGANIZADOR / DOCENTE / INSTRUCTOR                 -->
            <!-- ============================================================ -->
            <div
                v-if="
                    isOrganizerOrTeacher &&
                    (!canToggleDashboardView ||
                        activeDashboardTab === 'organizador')
                "
                class="space-y-8"
            >
                <!-- Grilla de Métricas: Azul San Jerónimo, Dorado y Alto Contraste -->
                <div
                    class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <!-- Métrica 1: Cursos Asignados (Verde Esmeralda) -->
                    <Card
                        class="border border-slate-200 bg-white shadow-sm transition-all hover:border-emerald-500 hover:shadow-md dark:border-slate-800 dark:bg-card"
                    >
                        <CardHeader class="pb-2">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <CardDescription
                                    class="min-w-0 text-xs font-bold text-slate-700 dark:text-slate-300"
                                >
                                    Cursos a mi Cargo
                                </CardDescription>
                                <div
                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white shadow-xs"
                                >
                                    <BookOpen class="size-4" />
                                </div>
                            </div>
                            <CardTitle
                                class="pt-1 text-3xl font-black text-slate-900 dark:text-white"
                            >
                                {{ metrics.taughtCount }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent
                            class="text-xs font-bold text-slate-700 dark:text-slate-300"
                        >
                            Capacitaciones asignadas activas
                        </CardContent>
                    </Card>

                    <!-- Métrica 2: Inscripciones Abiertas (Dorado Cusco) -->
                    <Card
                        class="border-2 border-amber-300 bg-amber-50/40 shadow-sm transition-all hover:shadow-md dark:border-amber-900 dark:bg-amber-950/20"
                    >
                        <CardHeader class="pb-2">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <CardDescription
                                    class="min-w-0 text-xs font-bold text-amber-950 dark:text-amber-300"
                                >
                                    Inscripciones Abiertas
                                </CardDescription>
                                <div
                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-amber-600 text-white shadow-xs"
                                >
                                    <GraduationCap class="size-4" />
                                </div>
                            </div>
                            <CardTitle
                                class="pt-1 text-3xl font-black text-slate-900 dark:text-white"
                            >
                                {{ metrics.openCourses }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent
                            class="text-xs font-bold text-slate-700 dark:text-slate-300"
                        >
                            Recibiendo nuevos participantes
                        </CardContent>
                    </Card>

                    <!-- Métrica 3: Total Registrados -->
                    <Card
                        class="border-2 border-indigo-300 bg-indigo-50/40 shadow-sm transition-all hover:shadow-md dark:border-indigo-900 dark:bg-indigo-950/20"
                    >
                        <CardHeader class="pb-2">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <CardDescription
                                    class="min-w-0 text-xs font-bold text-indigo-950 dark:text-indigo-300"
                                >
                                    Total Capacitaciones
                                </CardDescription>
                                <div
                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-indigo-700 text-white shadow-xs"
                                >
                                    <Award class="size-4" />
                                </div>
                            </div>
                            <CardTitle
                                class="pt-1 text-3xl font-black text-slate-900 dark:text-white"
                            >
                                {{ metrics.totalCourses }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent
                            class="text-xs font-bold text-slate-700 dark:text-slate-300"
                        >
                            Registradas en SIGC-MDSJ
                        </CardContent>
                    </Card>

                    <!-- Métrica 4: Asistencia QR Dinámica -->
                    <Card
                        class="border-2 border-sky-400 bg-sky-100/50 shadow-sm transition-all hover:shadow-md dark:border-[#296d88] dark:bg-[#153542]/30"
                    >
                        <CardHeader class="pb-2">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <CardDescription
                                    class="min-w-0 text-xs font-bold text-sky-950 dark:text-sky-200"
                                >
                                    Asistencia QR en Vivo
                                </CardDescription>
                                <div
                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#153542] text-white shadow-xs"
                                >
                                    <QrCode class="size-4" />
                                </div>
                            </div>
                            <CardTitle
                                class="pt-2 text-base font-black text-sky-950 dark:text-sky-200"
                            >
                                Proyección en Aula
                            </CardTitle>
                        </CardHeader>
                        <CardContent
                            class="text-xs font-bold text-slate-700 dark:text-slate-300"
                        >
                            Genera códigos QR dinámicos para tus clases
                        </CardContent>
                    </Card>
                </div>

                <!-- Reporte Estadístico Integral: Capacitaciones, Participantes, Asistencia y Resultados -->
                <div
                    v-if="reportMetrics"
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900/90"
                >
                    <div
                        class="flex flex-col gap-2 border-b border-slate-200 pb-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800"
                    >
                        <div class="min-w-0">
                            <h3
                                class="flex items-start gap-2 text-base font-black text-slate-950 sm:items-center sm:text-lg dark:text-white"
                            >
                                <TrendingUp
                                    class="size-5 shrink-0 text-[#3484a5]"
                                />
                                Estadísticas de Capacitaciones, Participantes,
                                Asistencia y Certificación
                            </h3>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Indicadores consolidados para toma de
                                decisiones, seguimiento del aprendizaje y
                                evaluación de resultados.
                            </p>
                        </div>
                        <div
                            class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold"
                        >
                            <span
                                class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"
                            >
                                Abiertos:
                                {{ reportMetrics.coursesByStatus.abierto }}
                            </span>
                            <span
                                class="rounded-full bg-blue-100 px-2.5 py-0.5 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300"
                            >
                                En curso:
                                {{ reportMetrics.coursesByStatus.en_curso }}
                            </span>
                            <span
                                class="rounded-full bg-purple-100 px-2.5 py-0.5 text-purple-800 dark:bg-purple-950/60 dark:text-purple-300"
                            >
                                Concluidos:
                                {{ reportMetrics.coursesByStatus.concluido }}
                            </span>
                            <span
                                v-if="
                                    reportMetrics.coursesByStatus.cancelado > 0
                                "
                                class="rounded-full bg-rose-100 px-2.5 py-0.5 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300"
                            >
                                Cancelados:
                                {{ reportMetrics.coursesByStatus.cancelado }}
                            </span>
                        </div>
                    </div>

                    <div
                        class="grid grid-cols-1 gap-4 pt-4 sm:grid-cols-2 lg:grid-cols-4"
                    >
                        <div
                            class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-950/60"
                        >
                            <span
                                class="text-[11px] font-bold tracking-wider text-slate-500 uppercase"
                            >
                                Participantes Inscritos
                            </span>
                            <div
                                class="mt-1 flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1"
                            >
                                <span
                                    class="text-2xl font-black text-slate-950 dark:text-white"
                                >
                                    {{ reportMetrics.totalParticipants }}
                                </span>
                                <span
                                    class="text-xs font-bold text-[#3484a5] dark:text-sky-300"
                                >
                                    {{ reportMetrics.uniqueParticipants }}
                                    únicos
                                </span>
                            </div>
                            <p class="mt-1.5 text-[11px] text-slate-500">
                                {{ reportMetrics.inProgressCount }} en formación
                                activa
                            </p>
                        </div>

                        <div
                            class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-950/60"
                        >
                            <span
                                class="text-[11px] font-bold tracking-wider text-slate-500 uppercase"
                            >
                                Asistencia Promedio
                            </span>
                            <div
                                class="mt-1 flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1"
                            >
                                <span
                                    class="text-2xl font-black text-[#3484a5] dark:text-sky-300"
                                >
                                    {{ reportMetrics.averageAttendanceRate }}%
                                </span>
                                <span
                                    class="text-xs font-bold text-slate-600 dark:text-slate-400"
                                >
                                    {{ reportMetrics.countedAttendances }}
                                    marcas
                                </span>
                            </div>
                            <div
                                class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800"
                            >
                                <div
                                    class="h-full rounded-full bg-[#3484a5]"
                                    :style="{
                                        width: `${Math.min(100, reportMetrics.averageAttendanceRate)}%`,
                                    }"
                                />
                            </div>
                        </div>

                        <div
                            class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-950/60"
                        >
                            <span
                                class="text-[11px] font-bold tracking-wider text-slate-500 uppercase"
                            >
                                Tasa de Aprobación
                            </span>
                            <div
                                class="mt-1 flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1"
                            >
                                <span
                                    class="text-2xl font-black text-emerald-700 dark:text-emerald-400"
                                >
                                    {{ reportMetrics.approvalRate }}%
                                </span>
                                <span
                                    class="text-xs font-bold text-slate-600 dark:text-slate-400"
                                >
                                    {{ reportMetrics.approvedCount }} aprob. /
                                    {{ reportMetrics.reprobadoCount }} reprob.
                                </span>
                            </div>
                            <div
                                class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800"
                            >
                                <div
                                    class="h-full rounded-full bg-emerald-600"
                                    :style="{
                                        width: `${Math.min(100, reportMetrics.approvalRate)}%`,
                                    }"
                                />
                            </div>
                        </div>

                        <div
                            class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-950/60"
                        >
                            <span
                                class="text-[11px] font-bold tracking-wider text-slate-500 uppercase"
                            >
                                Certificados Digitales
                            </span>
                            <div
                                class="mt-1 flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1"
                            >
                                <span
                                    class="text-2xl font-black text-amber-600 dark:text-amber-400"
                                >
                                    {{ reportMetrics.certificatesIssued }}
                                </span>
                                <span
                                    class="text-xs font-bold text-slate-600 dark:text-slate-400"
                                >
                                    HMAC-SHA256
                                </span>
                            </div>
                            <p class="mt-1.5 text-[11px] text-slate-500">
                                Verificables públicamente con QR permanente
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Panel Municipal: Tablero de Control del Plan de Desarrollo de Personas (PDP • SERVIR • MDSJ) -->
                <div
                    v-if="pdpMetrics"
                    class="rounded-2xl border border-sky-300/80 bg-linear-to-br from-sky-50/90 via-white to-sky-100/50 p-5 shadow-sm dark:border-sky-900/60 dark:from-[#112833] dark:via-slate-900 dark:to-[#0f242e]"
                >
                    <div
                        class="flex flex-col gap-2 border-b border-sky-200/80 pb-4 lg:flex-row lg:items-center lg:justify-between dark:border-sky-800/60"
                    >
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="shrink-0 rounded-md bg-[#3484a5] px-2 py-0.5 font-mono text-[10px] font-black tracking-wider text-white uppercase"
                                >
                                    SERVIR • MDSJ
                                </span>
                                <h3
                                    class="flex items-center gap-2 text-lg font-black text-slate-950 dark:text-white"
                                >
                                    <TrendingUp
                                        class="size-5 shrink-0 text-[#3484a5]"
                                    />
                                    Tablero de Control del Plan de Desarrollo de
                                    Personas (PDP {{ currentYear }})
                                </h3>
                            </div>
                            <p
                                class="mt-1 text-xs font-medium text-slate-600 dark:text-slate-400"
                            >
                                Supervisión de ejecución de capacitaciones
                                institucionales, presupuesto y participación por
                                área municipal.
                            </p>
                        </div>
                        <Badge
                            class="max-w-full self-start truncate rounded-full border-sky-300 bg-sky-100 px-3 py-1 text-xs font-extrabold text-[#3484a5] lg:self-auto dark:bg-[#153542] dark:text-sky-200"
                        >
                            Municipalidad Distrital de San Jerónimo
                        </Badge>
                    </div>

                    <!-- 3 Métricas Estratégicas del PDP -->
                    <div class="grid grid-cols-1 gap-4 pt-5 md:grid-cols-3">
                        <!-- KPI 1: Avance de Metas PDP -->
                        <div
                            class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs dark:border-slate-800 dark:bg-slate-950/70"
                        >
                            <span
                                class="text-[11px] font-bold tracking-wider text-slate-500 uppercase"
                                >Avance del PDP Anual</span
                            >
                            <div
                                class="mt-2 flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1"
                            >
                                <span
                                    class="text-2xl font-black text-[#3484a5] dark:text-sky-300"
                                >
                                    {{ pdpMetrics.pdpExecutionRate }}%
                                </span>
                                <span
                                    class="text-xs font-bold text-slate-600 dark:text-slate-400"
                                >
                                    {{ pdpMetrics.pdpCompleted }} de
                                    {{ pdpMetrics.pdpTotal }} concluidos
                                </span>
                            </div>
                            <!-- Barra de Progreso -->
                            <div
                                class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                            >
                                <div
                                    class="h-full rounded-full bg-[#3484a5] transition-all duration-500"
                                    :style="{
                                        width: `${Math.min(100, pdpMetrics.pdpExecutionRate)}%`,
                                    }"
                                />
                            </div>
                        </div>

                        <!-- KPI 2: Presupuesto Municipal Ejecutado -->
                        <div
                            class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs dark:border-slate-800 dark:bg-slate-950/70"
                        >
                            <span
                                class="text-[11px] font-bold tracking-wider text-slate-500 uppercase"
                                >Presupuesto Municipal</span
                            >
                            <div
                                class="mt-2 flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1"
                            >
                                <span
                                    class="text-xl font-black text-emerald-700 dark:text-emerald-400"
                                >
                                    S/
                                    {{
                                        pdpMetrics.budgetExecuted.toLocaleString(
                                            'es-PE',
                                            { minimumFractionDigits: 2 },
                                        )
                                    }}
                                </span>
                                <span
                                    class="text-[11px] font-medium text-slate-500"
                                >
                                    de S/
                                    {{
                                        pdpMetrics.budgetAllocated.toLocaleString(
                                            'es-PE',
                                            { minimumFractionDigits: 2 },
                                        )
                                    }}
                                </span>
                            </div>
                            <div
                                class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                            >
                                <div
                                    class="h-full rounded-full bg-emerald-600 transition-all duration-500"
                                    :style="{
                                        width: `${pdpMetrics.budgetAllocated > 0 ? Math.min(100, Math.round((pdpMetrics.budgetExecuted / pdpMetrics.budgetAllocated) * 100)) : 0}%`,
                                    }"
                                />
                            </div>
                        </div>

                        <!-- KPI 3: Horas de Formación Acreditables -->
                        <div
                            class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs dark:border-slate-800 dark:bg-slate-950/70"
                        >
                            <span
                                class="text-[11px] font-bold tracking-wider text-slate-500 uppercase"
                                >Carga Horaria Acreditable</span
                            >
                            <div
                                class="mt-2 flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1"
                            >
                                <span
                                    class="text-2xl font-black text-amber-600 dark:text-amber-400"
                                >
                                    {{ pdpMetrics.totalTrainingHours }} hrs.
                                </span>
                                <span
                                    class="text-xs font-bold text-slate-600 dark:text-slate-400"
                                >
                                    Oferta SERVIR
                                </span>
                            </div>
                            <p
                                class="mt-3 text-[11px] font-medium text-slate-500"
                            >
                                Horas acumulables para el legajo digital Cero
                                Papel.
                            </p>
                        </div>
                    </div>

                    <!-- Desglose por Unidades Orgánicas (Áreas Municipales) -->
                    <div
                        class="mt-5 border-t border-sky-200/60 pt-4 dark:border-sky-800/40"
                    >
                        <h4
                            class="mb-3 flex items-center gap-1.5 text-xs font-black tracking-wider text-slate-900 uppercase dark:text-white"
                        >
                            <Building2
                                class="size-3.5 shrink-0 text-[#3484a5]"
                            />
                            Servidores Capacitados por Unidad Orgánica (MDSJ)
                        </h4>

                        <div
                            v-if="pdpMetrics.unitBreakdown.length > 0"
                            class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6"
                        >
                            <div
                                v-for="unit in pdpMetrics.unitBreakdown"
                                :key="unit.unidad_organica"
                                class="min-w-0 rounded-xl border border-slate-200 bg-white p-2.5 text-center shadow-2xs dark:border-slate-800 dark:bg-slate-950/80"
                            >
                                <span
                                    class="block truncate text-xs font-black text-[#3484a5] dark:text-sky-300"
                                    :title="unit.unidad_organica"
                                >
                                    {{ unit.unidad_organica }}
                                </span>
                                <span
                                    class="mt-0.5 block text-lg font-black text-slate-900 dark:text-white"
                                >
                                    {{ unit.total }}
                                </span>
                                <span
                                    class="block text-[10px] font-bold text-slate-500"
                                >
                                    inscritos
                                </span>
                            </div>
                        </div>

                        <div
                            v-else
                            class="py-2 text-xs font-medium text-slate-500 italic"
                        >
                            Aún no se registran matrículas con área organizativa
                            en el año en curso.
                        </div>
                    </div>
                </div>

                <!-- Sección: Mis Cursos Asignados -->
                <div class="space-y-4">
                    <div
                        class="flex flex-col gap-3 border-b border-slate-200 pb-3 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800"
                    >
                        <div>
                            <h2
                                class="flex items-center gap-2 text-xl font-black tracking-tight text-slate-950 dark:text-white"
                            >
                                <BookOpen class="size-5 text-[#296d88]" />
                                Mis Capacitaciones Asignadas
                            </h2>
                            <p
                                class="text-xs font-semibold text-slate-700 dark:text-slate-300"
                            >
                                Cursos donde figuras como docente responsable o
                                administrador.
                            </p>
                        </div>
                        <Button
                            as-child
                            variant="outline"
                            size="sm"
                            class="border-slate-300 text-xs font-bold text-slate-800 hover:text-[#3484a5] dark:border-slate-700 dark:text-slate-200 dark:hover:text-[#88c0d7]"
                        >
                            <Link href="/cursos">Ver Catálogo General →</Link>
                        </Button>
                    </div>

                    <!-- Estado Vacío -->
                    <div
                        v-if="taughtCourses.length === 0"
                        class="space-y-3 rounded-2xl border-2 border-dashed border-slate-300 bg-white p-10 text-center dark:border-slate-700 dark:bg-slate-900"
                    >
                        <div
                            class="mx-auto flex size-16 items-center justify-center rounded-full bg-sky-100 text-[#296d88] dark:bg-[#153542] dark:text-sky-300"
                        >
                            <BookOpen class="size-8" />
                        </div>
                        <h3
                            class="text-base font-bold text-slate-900 dark:text-white"
                        >
                            No tienes cursos asignados actualmente
                        </h3>
                        <p
                            class="mx-auto max-w-md text-xs font-medium text-slate-600 dark:text-slate-400"
                        >
                            Cuando seas asignado a un curso o registres uno
                            nuevo como administrador o docente, aparecerá en
                            este panel.
                        </p>
                        <Button
                            v-if="
                                user?.rol === 'admin' || user?.rol === 'docente'
                            "
                            as-child
                            size="sm"
                            class="mt-2 bg-[#3484a5] text-xs font-bold text-white hover:bg-[#153542]"
                        >
                            <Link
                                href="/cursos/crear"
                                class="flex items-center gap-1.5"
                            >
                                <Plus
                                    class="size-3.5 stroke-[2.5] text-amber-300"
                                />
                                <span>Agregar Curso</span>
                            </Link>
                        </Button>
                    </div>

                    <!-- Lista de Cursos Asignados -->
                    <div
                        v-else
                        class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3"
                    >
                        <Card
                            v-for="course in taughtCourses"
                            :key="course.id"
                            class="flex max-w-full min-w-0 flex-col justify-between overflow-hidden rounded-xl border-2 border-slate-200 bg-white shadow-sm transition-all hover:border-[#296d88] hover:shadow-lg dark:border-slate-800 dark:bg-slate-950"
                        >
                            <CardHeader
                                class="max-w-full min-w-0 space-y-2 p-4 pb-3 sm:p-5"
                            >
                                <div
                                    class="flex w-full min-w-0 items-center justify-between gap-1.5 text-xs"
                                >
                                    <span
                                        class="shrink-0 rounded border border-sky-200 bg-sky-100 px-2.5 py-1 font-mono font-bold text-sky-950 dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200"
                                    >
                                        {{ course.codigo }}
                                    </span>
                                    <Badge
                                        class="max-w-[62%] shrink-0 truncate px-2.5 py-0.5 text-[10px] font-extrabold sm:text-[11px]"
                                        :class="
                                            obtenerInsigniaEstadoCurso(
                                                course.estado,
                                            ).clase
                                        "
                                    >
                                        {{
                                            obtenerInsigniaEstadoCurso(
                                                course.estado,
                                            ).etiqueta
                                        }}
                                    </Badge>
                                </div>
                                <CardTitle
                                    class="line-clamp-2 min-w-0 text-base leading-snug font-black break-words text-slate-950 dark:text-white"
                                >
                                    {{ course.titulo }}
                                </CardTitle>
                                <div
                                    v-if="course.institucion"
                                    class="w-full max-w-full min-w-0 truncate overflow-hidden text-xs font-bold text-[#296d88] dark:text-[#88c0d7]"
                                >
                                    {{ course.institucion }}
                                </div>
                                <CardDescription
                                    class="flex min-w-0 items-center gap-1.5 pt-1 text-xs font-bold text-slate-700 dark:text-slate-300"
                                >
                                    <Calendar
                                        class="size-3.5 shrink-0 text-[#296d88]"
                                    />
                                    <span class="truncate"
                                        >Inicio:
                                        <strong>{{
                                            formatearFecha(
                                                course.fecha_inicio,
                                                'compacto',
                                            )
                                        }}</strong></span
                                    >
                                    <span>•</span>
                                    <Clock
                                        class="size-3.5 shrink-0 text-amber-600"
                                    />
                                    <span class="truncate">{{
                                        formatearHoras(course.horas)
                                    }}</span>
                                </CardDescription>
                            </CardHeader>

                            <CardContent class="space-y-2.5 text-xs">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-1 text-xs font-bold"
                                >
                                    <span
                                        class="text-slate-700 dark:text-slate-300"
                                        >Inscritos / Aforo:</span
                                    >
                                    <span
                                        class="font-extrabold text-[#3484a5] dark:text-[#88c0d7]"
                                    >
                                        {{ course.inscripciones_count || 0 }} de
                                        {{ course.capacidad }} vacantes
                                    </span>
                                </div>
                                <div
                                    class="h-2.5 w-full overflow-hidden rounded-full border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <div
                                        class="h-full rounded-full bg-[#3484a5] transition-all"
                                        :style="{
                                            width: `${Math.min(100, ((course.inscripciones_count || 0) / course.capacidad) * 100)}%`,
                                        }"
                                    />
                                </div>
                            </CardContent>

                            <div
                                class="flex flex-wrap items-center justify-between gap-2 rounded-b-xl border-t border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-900"
                            >
                                <Button
                                    size="sm"
                                    variant="outline"
                                    class="min-h-10 flex-auto border-[#3484a5] text-xs font-bold text-[#3484a5] hover:bg-slate-100 sm:min-h-9 dark:border-[#3484a5] dark:text-[#88c0d7] dark:hover:bg-slate-800"
                                    @click="openQrProjection(course)"
                                >
                                    <QrCode
                                        class="size-4 text-[#3484a5] dark:text-[#88c0d7]"
                                    />
                                    Proyectar QR
                                </Button>
                                <Button
                                    as-child
                                    size="sm"
                                    class="min-h-10 flex-auto bg-emerald-600 text-xs font-bold text-white shadow-xs hover:bg-emerald-700 sm:min-h-9"
                                >
                                    <Link :href="`/cursos/${course.id}`">
                                        Ver Alumnos →
                                    </Link>
                                </Button>
                            </div>
                        </Card>
                    </div>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- 2. VISTA: PARTICIPANTE / ALUMNO / ESTUDIANTE                 -->
            <!-- ============================================================ -->
            <div
                v-if="
                    isStudentOrParticipant &&
                    (user?.rol === 'participante' ||
                        activeDashboardTab === 'participante')
                "
                class="space-y-8"
                id="mis-cursos"
            >
                <!-- Métricas del Participante -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <Card
                        class="border border-slate-200 bg-white shadow-sm transition-all hover:border-emerald-500 hover:shadow-md dark:border-slate-800 dark:bg-card"
                    >
                        <CardHeader class="pb-2">
                            <CardDescription
                                class="flex items-center justify-between gap-2 text-xs font-bold text-slate-700 dark:text-slate-300"
                            >
                                <span class="min-w-0"
                                    >Mis Cursos Matriculados</span
                                >
                                <div
                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white shadow-xs"
                                >
                                    <GraduationCap class="size-4" />
                                </div>
                            </CardDescription>
                            <CardTitle
                                class="pt-1 text-3xl font-black text-slate-900 dark:text-white"
                            >
                                {{ metrics.enrolledCount }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent
                            class="text-xs font-bold text-slate-700 dark:text-slate-300"
                        >
                            Capacitaciones activas en tu cuenta
                        </CardContent>
                    </Card>

                    <Card
                        class="border-2 border-amber-300 bg-amber-50/40 shadow-sm dark:border-amber-900 dark:bg-amber-950/20"
                    >
                        <CardHeader class="pb-2">
                            <CardDescription
                                class="flex items-center justify-between gap-2 text-xs font-bold text-amber-950 dark:text-amber-300"
                            >
                                <span class="min-w-0"
                                    >Asistencias Marcadas</span
                                >
                                <div
                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-amber-600 text-white shadow-xs"
                                >
                                    <QrCode class="size-4" />
                                </div>
                            </CardDescription>
                            <CardTitle
                                class="pt-1 text-3xl font-black text-slate-900 dark:text-white"
                            >
                                {{
                                    studentEnrollments.reduce(
                                        (acc, curr) =>
                                            acc +
                                            (curr.sesiones_asistidas || 0),
                                        0,
                                    )
                                }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent
                            class="text-xs font-bold text-slate-700 dark:text-slate-300"
                        >
                            Sesiones validadas con código QR
                        </CardContent>
                    </Card>

                    <Card
                        class="border-2 border-indigo-300 bg-indigo-50/40 shadow-sm dark:border-indigo-900 dark:bg-indigo-950/20"
                    >
                        <CardHeader class="pb-2">
                            <CardDescription
                                class="flex items-center justify-between gap-2 text-xs font-bold text-indigo-950 dark:text-indigo-300"
                            >
                                <span class="min-w-0"
                                    >Certificados Obtenidos</span
                                >
                                <div
                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-indigo-700 text-white shadow-xs"
                                >
                                    <Award class="size-4" />
                                </div>
                            </CardDescription>
                            <CardTitle
                                class="pt-1 text-3xl font-black text-slate-900 dark:text-white"
                            >
                                {{
                                    studentEnrollments.filter(
                                        (e) =>
                                            e.estado === 'aprobado' ||
                                            e.codigo_certificado,
                                    ).length
                                }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent
                            class="text-xs font-bold text-slate-700 dark:text-slate-300"
                        >
                            Diplomas oficiales con validez web
                        </CardContent>
                    </Card>
                </div>

                <!-- Sección: Mis Capacitaciones Inscritas -->
                <div class="space-y-4">
                    <div
                        class="flex flex-col gap-3 border-b border-slate-200 pb-3 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800"
                    >
                        <div>
                            <h2
                                class="flex items-center gap-2 text-xl font-black tracking-tight text-slate-950 dark:text-white"
                            >
                                <GraduationCap class="size-5 text-[#296d88]" />
                                Mis Capacitaciones Inscritas
                            </h2>
                            <p
                                class="text-xs font-semibold text-slate-700 dark:text-slate-300"
                            >
                                Cursos en los que estás formalmente matriculado.
                            </p>
                        </div>
                    </div>

                    <!-- Estado Vacío -->
                    <div
                        v-if="studentEnrollments.length === 0"
                        class="space-y-3 rounded-2xl border-2 border-dashed border-slate-300 bg-white p-10 text-center dark:border-slate-700 dark:bg-slate-900"
                    >
                        <div
                            class="mx-auto flex size-16 items-center justify-center rounded-full bg-sky-100 text-[#296d88] dark:bg-[#153542] dark:text-sky-300"
                        >
                            <GraduationCap class="size-8" />
                        </div>
                        <h3
                            class="text-base font-bold text-slate-900 dark:text-white"
                        >
                            Aún no estás matriculado en ninguna capacitación
                        </h3>
                        <p
                            class="mx-auto max-w-sm text-xs font-medium text-slate-600 dark:text-slate-400"
                        >
                            Explora los cursos abiertos disponibles en la parte
                            inferior e inscríbete con un solo clic.
                        </p>
                        <Button
                            as-child
                            size="default"
                            class="bg-[#3484a5] text-xs font-bold text-white hover:bg-[#153542]"
                        >
                            <a href="#cursos-abiertos">Ver Cursos Abiertos</a>
                        </Button>
                    </div>

                    <!-- Tarjetas de Cursos Matriculados -->
                    <div v-else class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <Card
                            v-for="item in studentEnrollments"
                            :key="item.id"
                            class="flex flex-col justify-between overflow-hidden rounded-xl border-2 border-slate-200 bg-white shadow-sm transition-all hover:border-[#296d88] hover:shadow-lg dark:border-slate-800 dark:bg-slate-950"
                        >
                            <CardHeader class="space-y-2 px-4 pb-3 sm:px-6">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <span
                                        class="rounded border border-sky-200 bg-sky-100 px-2.5 py-1 font-mono text-xs font-bold text-sky-950 dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200"
                                    >
                                        {{ item.curso?.codigo }}
                                    </span>
                                    <Badge
                                        class="px-2.5 py-0.5 text-xs font-extrabold capitalize"
                                        :class="
                                            enrollmentStatusBadge(item.estado)
                                                .clase
                                        "
                                    >
                                        {{
                                            enrollmentStatusBadge(item.estado)
                                                .etiqueta
                                        }}
                                    </Badge>
                                </div>
                                <CardTitle
                                    class="line-clamp-2 text-base leading-snug font-black text-slate-950 dark:text-white"
                                >
                                    {{ item.curso?.titulo }}
                                </CardTitle>

                                <!-- Entidad Organizadora Destacada (Azul Institucional MDSJ) -->
                                <div
                                    class="flex w-full max-w-full min-w-0 items-center gap-1.5 overflow-hidden rounded-lg border border-[#1a6b8a]/20 bg-[#1a6b8a]/5 px-2.5 py-1 text-xs font-bold text-[#1a6b8a] dark:border-[#3484a5]/40 dark:bg-[#1a6b8a]/20 dark:text-[#88c0d7]"
                                >
                                    <Building2
                                        class="size-3.5 shrink-0 text-[#1a6b8a] dark:text-[#3484a5]"
                                    />
                                    <span class="block min-w-0 flex-1 truncate">
                                        <span
                                            class="font-extrabold text-[#1a6b8a] dark:text-[#88c0d7]"
                                            >Organiza:</span
                                        >
                                        {{
                                            item.curso?.institucion ||
                                            institutionName ||
                                            'Municipalidad de San Jerónimo'
                                        }}
                                    </span>
                                </div>

                                <!-- Ponente / Docente a Cargo (Ámbar Vivo) -->
                                <div
                                    class="flex max-w-full min-w-0 items-center gap-2 rounded-lg border border-amber-200/90 bg-amber-50/90 px-2.5 py-1.5 text-xs font-bold text-amber-950 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200"
                                >
                                    <GraduationCap
                                        class="size-4 shrink-0 text-amber-600 dark:text-amber-400"
                                    />
                                    <span class="min-w-0 flex-1 truncate">
                                        <span
                                            class="font-extrabold text-amber-700 dark:text-amber-400"
                                            >Ponente / Docente:</span
                                        >
                                        {{
                                            item.curso?.docente
                                                ? formatearNombrePersona(
                                                      item.curso.docente,
                                                      'Por asignar',
                                                  )
                                                : item.curso?.nombre_docente ||
                                                  'Por asignar'
                                        }}
                                    </span>
                                </div>
                            </CardHeader>

                            <CardContent class="space-y-3 px-4 text-xs sm:px-6">
                                <div
                                    class="grid grid-cols-1 gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2.5 font-bold text-slate-800 min-[400px]:grid-cols-2 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200"
                                >
                                    <div
                                        class="flex min-w-0 items-center gap-1.5"
                                    >
                                        <Calendar
                                            class="size-3.5 shrink-0 text-[#296d88]"
                                        />
                                        <span class="min-w-0 truncate"
                                            >Inicio:
                                            <strong>{{
                                                formatearFecha(
                                                    item.curso?.fecha_inicio,
                                                    'compacto',
                                                )
                                            }}</strong></span
                                        >
                                    </div>
                                    <div
                                        class="flex min-w-0 items-center gap-1.5"
                                    >
                                        <Clock
                                            class="size-3.5 shrink-0 text-amber-600"
                                        />
                                        <span class="min-w-0 truncate">{{
                                            formatearHoras(item.curso?.horas)
                                        }}</span>
                                    </div>
                                </div>
                                <!-- Barra de Asistencia Oficial -->
                                <div
                                    class="space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-900"
                                >
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-xs font-bold"
                                    >
                                        <span
                                            class="text-slate-700 dark:text-slate-300"
                                            >Asistencia:</span
                                        >
                                        <span
                                            class="font-black text-[#3484a5] dark:text-[#badbe9]"
                                        >
                                            {{ item.sesiones_asistidas }} de
                                            {{
                                                item.curso?.total_sesiones || 4
                                            }}
                                            sesiones ({{
                                                item.porcentaje_asistencia || 0
                                            }}%)
                                        </span>
                                    </div>
                                    <div
                                        class="h-2 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800"
                                    >
                                        <div
                                            class="h-2 rounded-full bg-[#296d88] transition-all duration-500"
                                            :style="{
                                                width: `${Math.min(100, item.porcentaje_asistencia ?? 0)}%`,
                                            }"
                                        />
                                    </div>
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-[11px] text-slate-500"
                                    >
                                        <span
                                            >Meta para certificar:
                                            <strong
                                                >{{
                                                    item.curso
                                                        ?.porcentaje_asistencia_minima ??
                                                    75
                                                }}%</strong
                                            ></span
                                        >
                                        <span
                                            v-if="
                                                (item.porcentaje_asistencia ||
                                                    0) >=
                                                (item.curso
                                                    ?.porcentaje_asistencia_minima ??
                                                    75)
                                            "
                                            class="font-bold text-emerald-700 dark:text-emerald-400"
                                            >✓ Cumple requisito</span
                                        >
                                        <span
                                            v-else
                                            class="font-bold text-amber-700 dark:text-amber-400"
                                            >Faltan sesiones</span
                                        >
                                    </div>
                                </div>

                                <!-- Calificación y Estado de Certificado -->
                                <div
                                    class="grid grid-cols-2 gap-2 text-[11px] font-bold"
                                >
                                    <div
                                        class="rounded-lg border border-slate-200 bg-white p-2 dark:border-slate-800 dark:bg-slate-950"
                                    >
                                        <span
                                            class="block text-[10px] text-slate-500"
                                            >Nota Final:</span
                                        >
                                        <span
                                            v-if="
                                                item.nota_final !== null &&
                                                item.nota_final !== undefined
                                            "
                                            class="font-mono text-sm font-black text-slate-950 dark:text-white"
                                        >
                                            {{
                                                Number(item.nota_final).toFixed(
                                                    2,
                                                )
                                            }}
                                            / 20
                                        </span>
                                        <span v-else class="text-slate-400"
                                            >Aún sin nota</span
                                        >
                                    </div>
                                    <div
                                        class="rounded-lg border border-slate-200 bg-white p-2 dark:border-slate-800 dark:bg-slate-950"
                                    >
                                        <span
                                            class="block text-[10px] text-slate-500"
                                            >Certificado:</span
                                        >
                                        <span
                                            v-if="
                                                item.estado === 'aprobado' ||
                                                item.codigo_certificado
                                            "
                                            class="font-bold text-emerald-700 dark:text-emerald-400"
                                        >
                                            Disponible
                                        </span>
                                        <span v-else class="text-slate-400"
                                            >Al cerrar acta</span
                                        >
                                    </div>
                                </div>
                            </CardContent>

                            <div
                                class="flex flex-wrap items-center gap-2 rounded-b-xl border-t border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-900"
                            >
                                <Button
                                    size="sm"
                                    variant="outline"
                                    class="min-h-10 flex-auto cursor-pointer border-[#3484a5] text-xs font-bold text-[#3484a5] hover:bg-slate-100 sm:min-h-9 dark:border-[#3484a5] dark:text-[#88c0d7] dark:hover:bg-slate-800"
                                    @click="abrirModalCredencial(item)"
                                >
                                    <QrCode
                                        class="size-4 text-[#3484a5] dark:text-[#88c0d7]"
                                    />
                                    Mi Credencial QR
                                </Button>
                                <Button
                                    as-child
                                    variant="outline"
                                    size="sm"
                                    class="min-h-10 flex-auto border-slate-300 text-xs font-bold text-slate-800 hover:text-[#3484a5] sm:min-h-9 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-200 dark:hover:text-white"
                                >
                                    <Link :href="`/cursos/${item.curso_id}`">
                                        <BookOpen
                                            class="size-4 text-slate-700 dark:text-slate-300"
                                        />
                                        Ver Curso
                                    </Link>
                                </Button>
                                <Button
                                    v-if="
                                        (item.estado === 'aprobado' ||
                                            item.codigo_certificado) &&
                                        item.codigo_certificado
                                    "
                                    as-child
                                    size="sm"
                                    variant="outline"
                                    class="min-h-10 flex-auto border-amber-500 bg-amber-50 text-xs font-black text-amber-950 hover:bg-amber-100 sm:min-h-9 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200 dark:hover:bg-amber-900/60"
                                >
                                    <a
                                        :href="`/certificados?codigo=${encodeURIComponent(item.codigo_certificado)}`"
                                        target="_blank"
                                    >
                                        <Award class="size-4 text-amber-700" />
                                        Certificado
                                    </a>
                                </Button>
                            </div>
                        </Card>
                    </div>
                </div>

                <!-- Sección: Convocatorias Abiertas -->
                <div
                    id="cursos-abiertos"
                    class="space-y-4 border-t border-slate-200 pt-6 dark:border-slate-800"
                >
                    <div
                        class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <h2
                                class="flex items-center gap-2 text-xl font-black tracking-tight text-slate-950 dark:text-white"
                            >
                                <Sparkles class="size-5 text-amber-600" />
                                Convocatorias Abiertas para Inscripción
                            </h2>
                            <p
                                class="text-xs font-semibold text-slate-700 dark:text-slate-300"
                            >
                                Puedes inscribirte directamente completando tu
                                ficha oficial en línea.
                            </p>
                        </div>
                        <Button
                            as-child
                            variant="outline"
                            size="sm"
                            class="border-slate-300 text-xs font-bold text-slate-800 hover:text-[#3484a5] dark:border-slate-700 dark:text-slate-200 dark:hover:text-[#88c0d7]"
                        >
                            <Link href="/cursos">Ver Catálogo Completo →</Link>
                        </Button>
                    </div>

                    <div
                        class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3"
                    >
                        <Card
                            v-for="course in openCourses"
                            :key="course.id"
                            class="flex max-w-full min-w-0 flex-col justify-between overflow-hidden rounded-xl border-2 border-slate-200 bg-white shadow-sm transition-all hover:border-[#296d88] hover:shadow-lg dark:border-slate-800 dark:bg-slate-950"
                        >
                            <CardHeader
                                class="max-w-full min-w-0 space-y-1.5 p-4 pb-3 sm:p-5"
                            >
                                <div
                                    class="flex w-full min-w-0 items-center justify-between gap-1.5 text-xs"
                                >
                                    <span
                                        class="shrink-0 rounded border border-sky-200 bg-sky-100 px-2.5 py-0.5 font-mono font-bold text-sky-950 dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200"
                                    >
                                        {{ course.codigo }}
                                    </span>
                                    <Badge
                                        class="max-w-[62%] shrink-0 truncate border border-amber-300 bg-amber-100 text-[10px] font-bold text-amber-950 dark:border-amber-700 dark:bg-amber-950/80 dark:text-amber-200"
                                    >
                                        Inscripción Abierta
                                    </Badge>
                                </div>
                                <CardTitle
                                    class="line-clamp-2 min-w-0 text-sm leading-snug font-extrabold break-words text-slate-950 sm:text-base dark:text-white"
                                >
                                    {{ course.titulo }}
                                </CardTitle>

                                <!-- Entidad Organizadora (Azul Institucional MDSJ) -->
                                <div
                                    class="flex w-full max-w-full min-w-0 items-center gap-1.5 overflow-hidden rounded-lg border border-[#1a6b8a]/20 bg-[#1a6b8a]/5 px-2.5 py-1 text-xs font-bold text-[#1a6b8a] dark:border-[#3484a5]/40 dark:bg-[#1a6b8a]/20 dark:text-[#88c0d7]"
                                >
                                    <Building2
                                        class="size-3.5 shrink-0 text-[#1a6b8a] dark:text-[#3484a5]"
                                    />
                                    <span class="block min-w-0 flex-1 truncate">
                                        <span
                                            class="font-extrabold text-[#1a6b8a] dark:text-[#88c0d7]"
                                            >Organiza:</span
                                        >
                                        {{
                                            course.institucion ||
                                            institutionName ||
                                            'Municipalidad de San Jerónimo'
                                        }}
                                    </span>
                                </div>

                                <!-- Ponente / Docente a Cargo (Ámbar Vivo) -->
                                <div
                                    class="flex max-w-full min-w-0 items-center gap-2 rounded-lg border border-amber-200/90 bg-amber-50/90 px-2.5 py-1 text-xs font-bold text-amber-950 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200"
                                >
                                    <GraduationCap
                                        class="size-3.5 shrink-0 text-amber-600 dark:text-amber-400"
                                    />
                                    <span class="min-w-0 flex-1 truncate">
                                        <span
                                            class="font-extrabold text-amber-700 dark:text-amber-400"
                                            >Ponente:</span
                                        >
                                        {{
                                            course.docente
                                                ? `${course.docente.name} ${course.docente.paterno || ''}`
                                                : 'Docente asignado'
                                        }}
                                    </span>
                                </div>
                                <CardDescription
                                    class="flex min-w-0 items-center gap-1.5 pt-1 text-xs font-bold text-slate-700 dark:text-slate-300"
                                >
                                    <Calendar
                                        class="size-3.5 shrink-0 text-[#296d88]"
                                    />
                                    <span class="truncate"
                                        >Inicio:
                                        <strong>{{
                                            formatearFecha(
                                                course.fecha_inicio,
                                                'compacto',
                                            )
                                        }}</strong></span
                                    >
                                    <span>•</span>
                                    <Clock
                                        class="size-3.5 shrink-0 text-amber-600"
                                    />
                                    <span class="truncate">{{
                                        formatearHoras(course.horas)
                                    }}</span>
                                </CardDescription>
                            </CardHeader>

                            <CardContent class="text-xs">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-1 rounded-lg border border-slate-200 bg-slate-50 p-2.5 text-xs font-bold text-slate-800 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200"
                                >
                                    <span>Vacantes disponibles:</span>
                                    <strong
                                        class="text-sm font-black text-[#3484a5] dark:text-[#88c0d7]"
                                    >
                                        {{
                                            Math.max(
                                                0,
                                                course.capacidad -
                                                    (course.inscripciones_count ||
                                                        0),
                                            )
                                        }}
                                        cupos
                                    </strong>
                                </div>
                            </CardContent>

                            <div
                                class="flex flex-wrap items-center justify-between gap-2 rounded-b-xl border-t border-slate-200 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-900"
                            >
                                <Button
                                    as-child
                                    variant="outline"
                                    size="sm"
                                    class="min-h-10 flex-auto border-slate-300 text-xs font-bold text-slate-800 hover:text-slate-900 sm:min-h-9 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-200 dark:hover:text-white"
                                >
                                    <Link :href="`/cursos/${course.id}`"
                                        >Temario</Link
                                    >
                                </Button>
                                <Button
                                    size="sm"
                                    class="min-h-10 flex-auto bg-[#3484a5] px-4 text-xs font-black text-white shadow-sm hover:bg-[#153542] sm:min-h-9"
                                    @click="openEnroll(course)"
                                >
                                    <CheckCircle2 class="size-4" />
                                    Inscribirme
                                </Button>
                            </div>
                        </Card>
                    </div>
                </div>
            </div>

            <!-- MODAL: PROYECCIÓN QR (PARA DOCENTE) -->
            <Dialog :open="isQrModalOpen" @update:open="isQrModalOpen = $event">
                <DialogContent
                    class="flex max-h-[92vh] w-[96vw] flex-col overflow-hidden rounded-2xl border-4 border-[#3484a5] bg-white p-0 text-center shadow-2xl sm:max-w-2xl md:max-w-3xl dark:bg-slate-900"
                >
                    <div
                        class="shrink-0 border-b border-slate-200 p-6 pr-12 pb-4 dark:border-slate-800"
                    >
                        <DialogHeader class="space-y-2">
                            <div
                                class="mx-auto inline-flex items-center gap-2 rounded-full bg-sky-100 px-3 py-1 text-xs font-black tracking-wider text-sky-950 uppercase dark:bg-[#153542] dark:text-sky-200"
                            >
                                <QrCode class="size-4 text-[#296d88]" />
                                <span>Control de Asistencia Digital</span>
                            </div>
                            <DialogTitle
                                class="text-xl font-black break-words text-slate-950 sm:text-2xl dark:text-white"
                            >
                                {{ activeQrCourse?.titulo }}
                            </DialogTitle>
                            <DialogDescription
                                class="mx-auto max-w-lg text-xs font-medium text-slate-700 sm:text-sm dark:text-slate-300"
                            >
                                Proyecta esta pantalla en el aula para que los
                                alumnos escaneen el código desde sus teléfonos
                                celulares.
                            </DialogDescription>
                        </DialogHeader>
                    </div>

                    <!-- QR Visualization Gigante Real y Escaneable -->
                    <div
                        class="custom-scrollbar flex-1 space-y-5 overflow-y-auto overscroll-contain p-6"
                    >
                        <div
                            v-if="isQrLoading"
                            class="mx-auto flex aspect-square w-full max-w-[260px] items-center justify-center rounded-3xl border-4 border-slate-200 bg-white p-6 text-xs font-bold text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300"
                        >
                            Generando QR...
                        </div>
                        <div
                            v-else-if="activeQrSvg"
                            class="mx-auto flex aspect-square w-full max-w-[260px] items-center justify-center rounded-3xl border-4 border-[#3484a5] bg-white p-4 shadow-xl [&>svg]:h-auto [&>svg]:w-full"
                            v-html="activeQrSvg"
                        ></div>
                        <div
                            v-else
                            class="rounded-3xl border border-slate-200 bg-slate-50 p-6 text-xs font-bold text-slate-700 dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-300"
                        >
                            No se pudo generar el QR. Intenta nuevamente.
                        </div>
                        <div class="space-y-2">
                            <div
                                class="inline-block max-w-full rounded-2xl border-2 border-emerald-500/40 bg-emerald-50 px-3.5 py-2 font-mono text-xs font-black tracking-wider break-words text-emerald-900 shadow-sm sm:rounded-full sm:px-5 sm:text-base sm:tracking-widest dark:border-emerald-600/40 dark:bg-emerald-950/40 dark:text-emerald-200"
                            >
                                CAPACITACIÓN: {{ activeQrCourse?.codigo }}
                            </div>
                            <p
                                class="text-xs font-bold text-slate-700 dark:text-slate-300"
                            >
                                Escanea el código para abrir la página pública
                                de la capacitación. Para asistencia, utiliza el
                                QR de la sesión desde el módulo académico.
                            </p>
                        </div>

                        <div class="pt-2">
                            <Button
                                @click="isQrModalOpen = false"
                                class="h-11 w-full cursor-pointer bg-emerald-600 text-sm font-bold text-white shadow-md hover:bg-emerald-700"
                            >
                                Finalizar y Cerrar Proyección
                            </Button>
                        </div>
                    </div>
                </DialogContent>
            </Dialog>

            <!-- ENROLLMENT MODAL (REUTILIZABLE Y AMPLIO) -->
            <ModalInscripcion
                :course="selectedCourseToEnroll"
                v-model:open="isEnrollModalOpen"
                @enrolled="isEnrollModalOpen = false"
            />
        </div>

        <!-- MODAL CREDENCIAL QR DEL PARTICIPANTE (SIGC-6) -->
        <ModalCredencialCurso
            v-model:open="modalCredencialAbierto"
            :course-title="activeCredentialCourseTitle"
            :enrollment="inscripcionCredencial"
            :is-loading="cargandoQrCredencial"
            :qr-svg="qrCredencialSvg"
            :qr-code="codigoQrCredencial"
        />
    </AppLayout>
</template>
