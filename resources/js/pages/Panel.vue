<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Award,
    BookOpen,
    Building2,
    Calendar,
    CheckCircle2,
    Clock,
    ExternalLink,
    FileText,
    GraduationCap,
    LayoutDashboard,
    Lock,
    Plus,
    QrCode,
    RotateCcw,
    Search,
    ShieldCheck,
    Sparkles,
    TrendingUp,
    UserCheck,
    Users,
    Wallet,
    X,
} from '@lucide/vue';
import { computed, defineAsyncComponent, nextTick, ref, watch } from 'vue';
import { qrCurso } from '@/actions/App/Http/Controllers/ControladorCurso';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useBranding } from '@/composables/useBranding';
import { usarModalCredencial } from '@/composables/usarModalCredencial';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    formatearFecha,
    formatearHoras,
    formatearNombrePersona,
    formatearRangoFechas,
} from '@/lib/formateadores';
import {
    obtenerInsigniaEstadoCurso,
    obtenerInsigniaEstadoInscripcion,
    obtenerInsigniaRolUsuario,
} from '@/lib/tema';
import type { BreadcrumbItem } from '@/types';
import type {
    ElementoInscripcionPanel,
    ResumenCurso as CourseItem,
} from '@/types/cursos';

const cargarModalInscripcion = () =>
    import('@/components/ModalInscripcion.vue');
const ModalInscripcion = defineAsyncComponent(cargarModalInscripcion);
const ModalCredencialCurso = defineAsyncComponent(
    () => import('@/components/cursos/ModalCredencialCurso.vue'),
);

interface CursoTablaEjecutiva {
    id: number;
    codigo: string;
    codigo_pdp: string | null;
    categoria_pdp: string | null;
    titulo: string;
    docente: string;
    estado: string;
    modalidad: string;
    tipo_curso: string;
    horas: number;
    total_sesiones: number;
    capacidad: number;
    inscritos_activos: number;
    vacantes_disponibles: number;
    tasa_ocupacion: number;
    aprobados: number;
    certificados: number;
    presupuesto_asignado: number;
    presupuesto_ejecutado: number;
    saldo_presupuestal: number;
    porcentaje_ejecucion: number;
    costo_por_inscrito: number;
    fecha_inicio: string | null;
    fecha_fin: string | null;
    acta_cerrada: boolean;
}

interface ElementoDistribucionEjecutiva {
    clave: string;
    etiqueta: string;
    total: number;
    secundario: number;
    porcentaje: number;
}

interface EventoActividadEjecutiva {
    id: number;
    tipo_evento: 'inscripcion' | 'certificado';
    participante: string;
    dni: string;
    unidad_organica: string | null;
    regimen_laboral: string | null;
    estado: string;
    nota_final: number | null;
    codigo_certificado: string | null;
    curso_id: number;
    curso_codigo: string;
    curso_titulo: string;
    fecha_evento: string | null;
}

interface AnaliticaEjecutivaPanel {
    finanzas: {
        presupuesto_asignado: number;
        presupuesto_ejecutado: number;
        saldo_disponible: number;
        tasa_ejecucion_presupuestal: number;
        costo_promedio_participante: number;
        costo_promedio_certificado: number;
        costo_promedio_hora: number;
        cursos_tabla: CursoTablaEjecutiva[];
    };
    embudo: {
        vacantes_ofertadas: number;
        inscritos_activos: number;
        con_asistencia_efectiva: number;
        evaluados: number;
        aprobados: number;
        certificados_emitidos: number;
        cancelados: number;
    };
    calidad_academica: {
        promedio_nota_final: number;
        actas_cerradas: number;
        actas_pendientes: number;
        horas_permanencia_efectiva: number;
        total_avisos: number;
        total_destinatarios_avisos: number;
        total_materiales: number;
        asistencia_por_estado: {
            presente: number;
            tardanza: number;
            justificado: number;
            parcial: number;
            falta: number;
            sin_salida: number;
        };
    };
    distribuciones: {
        unidades_organicas: ElementoDistribucionEjecutiva[];
        regimenes_laborales: ElementoDistribucionEjecutiva[];
        modalidades: ElementoDistribucionEjecutiva[];
        tipos_curso: ElementoDistribucionEjecutiva[];
        categorias_pdp: ElementoDistribucionEjecutiva[];
    };
    actividad_reciente: {
        inscripciones_recientes: EventoActividadEjecutiva[];
        certificados_recientes: EventoActividadEjecutiva[];
    };
}

interface SolicitudRolPendientePanel {
    id: number;
    usuario_id: number;
    solicitante_nombre: string;
    solicitante_dni: string | null;
    solicitante_correo: string;
    solicitante_unidad: string | null;
    rol_actual: string;
    rol_solicitado: string;
    motivo: string;
    referencia: string | null;
    created_at: string | null;
}

interface GobernanzaSistemaPanel {
    es_superadmin: boolean;
    usuarios: {
        total: number;
        verificados: number;
        sin_verificar: number;
        tasa_verificacion: number;
        con_2fa_o_passkey: number;
        por_rol: {
            superadmin: number;
            admin: number;
            docente: number;
            participante: number;
        };
    };
    solicitudes_rol: {
        pendientes: number;
        aprobadas: number;
        rechazadas: number;
        recientes_pendientes: SolicitudRolPendientePanel[];
    } | null;
}

const currentYear = new Date().getFullYear();
const { systemName, institutionName } = useBranding();

const penCurrencyFormatter = new Intl.NumberFormat('es-PE', {
    style: 'currency',
    currency: 'PEN',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

const integerFormatter = new Intl.NumberFormat('es-PE', {
    maximumFractionDigits: 0,
});

const oneDecimalFormatter = new Intl.NumberFormat('es-PE', {
    minimumFractionDigits: 1,
    maximumFractionDigits: 1,
});

function formatCurrencyPen(value?: number | null): string {
    const numeric = Number(value ?? 0);
    return penCurrencyFormatter.format(Number.isFinite(numeric) ? numeric : 0);
}

function formatInteger(value?: number | null): string {
    const numeric = Number(value ?? 0);
    return integerFormatter.format(Number.isFinite(numeric) ? numeric : 0);
}

function formatPercent(value?: number | null): string {
    const numeric = Number(value ?? 0);
    if (!Number.isFinite(numeric)) {
        return '0%';
    }
    return Number.isInteger(numeric)
        ? `${numeric}%`
        : `${oneDecimalFormatter.format(numeric)}%`;
}

function clampPercent(value?: number | null): number {
    const numeric = Number(value ?? 0);
    if (!Number.isFinite(numeric) || numeric <= 0) {
        return 0;
    }
    return Math.min(100, numeric);
}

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
    analitica_ejecutiva?: AnaliticaEjecutivaPanel | null;
    gobernanza_sistema?: GobernanzaSistemaPanel | null;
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

const executiveAnalytics = computed(() => props.analitica_ejecutiva ?? null);
const systemGovernance = computed(() => props.gobernanza_sistema ?? null);

const taughtCourses = computed(() => props.cursos_dictados ?? []);
const studentEnrollments = computed(
    () => props.inscripciones_participante ?? [],
);
const openCourses = computed(() => props.cursos_abiertos ?? []);

const page = usePage();
const user = computed(() => page.props.auth?.user);

const isSuperAdmin = computed(() => user.value?.rol === 'superadmin');
const isAdminRole = computed(
    () => isSuperAdmin.value || user.value?.rol === 'admin',
);
const isOrganizerOrTeacher = computed(
    () => isAdminRole.value || user.value?.rol === 'docente',
);
const isStudentOrParticipant = computed(
    () =>
        user.value?.rol === 'participante' ||
        isAdminRole.value ||
        studentEnrollments.value.length > 0,
);
const canToggleDashboardView = computed(
    () =>
        isAdminRole.value ||
        (user.value?.rol === 'docente' && studentEnrollments.value.length > 0),
);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Panel Principal',
        href: '/panel',
    },
];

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

// Consolidación financiera (ejecutiva con respaldo PDP)
const financialSummary = computed(() => {
    const fin = executiveAnalytics.value?.finanzas;
    const pdp = pdpMetrics.value;

    const asignado = fin?.presupuesto_asignado ?? pdp?.budgetAllocated ?? 0;
    const ejecutado = fin?.presupuesto_ejecutado ?? pdp?.budgetExecuted ?? 0;
    const saldo = fin?.saldo_disponible ?? asignado - ejecutado;
    const tasaEjecucion =
        fin?.tasa_ejecucion_presupuestal ??
        (asignado > 0 ? Math.round((ejecutado / asignado) * 1000) / 10 : 0);
    const disponibilidadPct =
        asignado > 0
            ? Math.max(0, Math.round((saldo / asignado) * 1000) / 10)
            : 0;

    const inscritosBase =
        reportMetrics.value?.totalParticipants ??
        executiveAnalytics.value?.embudo.inscritos_activos ??
        0;
    const certificadosBase =
        reportMetrics.value?.certificatesIssued ??
        executiveAnalytics.value?.embudo.certificados_emitidos ??
        0;
    const horasBase = pdp?.totalTrainingHours ?? 0;

    const costoParticipante =
        fin?.costo_promedio_participante ??
        (inscritosBase > 0 ? ejecutado / inscritosBase : 0);
    const costoCertificado =
        fin?.costo_promedio_certificado ??
        (certificadosBase > 0 ? ejecutado / certificadosBase : 0);
    const costoHora =
        fin?.costo_promedio_hora ?? (horasBase > 0 ? ejecutado / horasBase : 0);

    let barraColor = 'bg-emerald-600';
    let estadoTexto = 'Ejecución saludable';
    let estadoClase = 'text-emerald-700 dark:text-emerald-400';

    if (tasaEjecucion > 100) {
        barraColor = 'bg-rose-600';
        estadoTexto = 'Sobreejecución presupuestal';
        estadoClase = 'text-rose-700 dark:text-rose-400';
    } else if (tasaEjecucion >= 85) {
        barraColor = 'bg-amber-500';
        estadoTexto = 'Tramo alto del techo anual';
        estadoClase = 'text-amber-700 dark:text-amber-400';
    }

    return {
        asignado,
        ejecutado,
        saldo,
        tasaEjecucion,
        disponibilidadPct,
        costoParticipante,
        costoCertificado,
        costoHora,
        horasTotales: horasBase,
        pdpTotal: pdp?.pdpTotal ?? 0,
        pdpConcluidos: pdp?.pdpCompleted ?? 0,
        pdpTasa: pdp?.pdpExecutionRate ?? 0,
        barraColor,
        estadoTexto,
        estadoClase,
    };
});

// Métricas en vivo para la cinta ejecutiva del Hero
const showHeroExecutiveStrip = computed(
    () =>
        isOrganizerOrTeacher.value &&
        Boolean(
            reportMetrics.value || pdpMetrics.value || executiveAnalytics.value,
        ),
);

const heroStats = computed(() => ({
    totalCursos: isAdminRole.value
        ? metrics.value.totalCourses
        : metrics.value.taughtCount,
    cursosAbiertos:
        reportMetrics.value?.coursesByStatus.abierto ??
        metrics.value.openCourses,
    cursosEnCurso: reportMetrics.value?.coursesByStatus.en_curso ?? 0,
    matriculasActivas:
        reportMetrics.value?.totalParticipants ??
        executiveAnalytics.value?.embudo.inscritos_activos ??
        0,
    personasUnicas: reportMetrics.value?.uniqueParticipants ?? 0,
    certificados:
        reportMetrics.value?.certificatesIssued ??
        executiveAnalytics.value?.embudo.certificados_emitidos ??
        0,
    actasCerradas:
        executiveAnalytics.value?.calidad_academica.actas_cerradas ??
        pdpMetrics.value?.pdpCompleted ??
        0,
}));

const pendingRoleRequestsCount = computed(
    () => systemGovernance.value?.solicitudes_rol?.pendientes ?? 0,
);

// Gobernanza: distribución estructurada por rol
const governanceRoleRows = computed(() => {
    const gov = systemGovernance.value;
    if (!gov) {
        return [];
    }
    const total = Math.max(1, gov.usuarios.total);
    const items: Array<{
        clave: 'superadmin' | 'admin' | 'docente' | 'participante';
        etiqueta: string;
        cantidad: number;
        porcentaje: number;
        colorBarra: string;
        colorPunto: string;
    }> = [
        {
            clave: 'superadmin',
            etiqueta: 'Super Administrador',
            cantidad: gov.usuarios.por_rol.superadmin,
            porcentaje:
                Math.round((gov.usuarios.por_rol.superadmin / total) * 1000) /
                10,
            colorBarra: 'bg-indigo-600',
            colorPunto: 'bg-indigo-600',
        },
        {
            clave: 'admin',
            etiqueta: 'Administrador',
            cantidad: gov.usuarios.por_rol.admin,
            porcentaje:
                Math.round((gov.usuarios.por_rol.admin / total) * 1000) / 10,
            colorBarra: 'bg-[#3484a5]',
            colorPunto: 'bg-[#3484a5]',
        },
        {
            clave: 'docente',
            etiqueta: 'Docente / Instructor',
            cantidad: gov.usuarios.por_rol.docente,
            porcentaje:
                Math.round((gov.usuarios.por_rol.docente / total) * 1000) / 10,
            colorBarra: 'bg-amber-500',
            colorPunto: 'bg-amber-500',
        },
        {
            clave: 'participante',
            etiqueta: 'Participante',
            cantidad: gov.usuarios.por_rol.participante,
            porcentaje:
                Math.round((gov.usuarios.por_rol.participante / total) * 1000) /
                10,
            colorBarra: 'bg-emerald-600',
            colorPunto: 'bg-emerald-600',
        },
    ];
    return items;
});

const governanceSecurityRate = computed(() => {
    const gov = systemGovernance.value;
    if (!gov || gov.usuarios.total <= 0) {
        return 0;
    }
    return (
        Math.round(
            (gov.usuarios.con_2fa_o_passkey / gov.usuarios.total) * 1000,
        ) / 10
    );
});

// Embudo académico
const academicFunnelRows = computed(() => {
    const emb = executiveAnalytics.value?.embudo;
    if (!emb) {
        return [];
    }
    const techo = Math.max(1, emb.vacantes_ofertadas, emb.inscritos_activos);
    const inscritosBase = Math.max(1, emb.inscritos_activos);

    return [
        {
            clave: 'vacantes',
            etiqueta: 'Vacantes Ofertadas',
            cantidad: emb.vacantes_ofertadas,
            anchoPct: clampPercent((emb.vacantes_ofertadas / techo) * 100),
            conversionTexto: 'Capacidad programada',
            colorBarra: 'bg-slate-400 dark:bg-slate-500',
        },
        {
            clave: 'inscritos',
            etiqueta: 'Inscritos Activos',
            cantidad: emb.inscritos_activos,
            anchoPct: clampPercent((emb.inscritos_activos / techo) * 100),
            conversionTexto:
                emb.vacantes_ofertadas > 0
                    ? `${formatPercent(Math.round((emb.inscritos_activos / emb.vacantes_ofertadas) * 1000) / 10)} de ocupación`
                    : 'Base activa',
            colorBarra: 'bg-[#3484a5]',
        },
        {
            clave: 'asistencia',
            etiqueta: 'Con Asistencia Efectiva',
            cantidad: emb.con_asistencia_efectiva,
            anchoPct: clampPercent((emb.con_asistencia_efectiva / techo) * 100),
            conversionTexto:
                emb.inscritos_activos > 0
                    ? `${formatPercent(Math.round((emb.con_asistencia_efectiva / inscritosBase) * 1000) / 10)} de inscritos`
                    : '0% de inscritos',
            colorBarra: 'bg-sky-600',
        },
        {
            clave: 'evaluados',
            etiqueta: 'Evaluados',
            cantidad: emb.evaluados,
            anchoPct: clampPercent((emb.evaluados / techo) * 100),
            conversionTexto:
                emb.inscritos_activos > 0
                    ? `${formatPercent(Math.round((emb.evaluados / inscritosBase) * 1000) / 10)} calificados`
                    : '0% calificados',
            colorBarra: 'bg-indigo-600',
        },
        {
            clave: 'aprobados',
            etiqueta: 'Aprobados',
            cantidad: emb.aprobados,
            anchoPct: clampPercent((emb.aprobados / techo) * 100),
            conversionTexto:
                emb.inscritos_activos > 0
                    ? `${formatPercent(Math.round((emb.aprobados / inscritosBase) * 1000) / 10)} de inscritos`
                    : '0% de inscritos',
            colorBarra: 'bg-emerald-600',
        },
        {
            clave: 'certificados',
            etiqueta: 'Certificados Emitidos',
            cantidad: emb.certificados_emitidos,
            anchoPct: clampPercent((emb.certificados_emitidos / techo) * 100),
            conversionTexto:
                emb.aprobados > 0
                    ? `${formatPercent(Math.round((emb.certificados_emitidos / emb.aprobados) * 1000) / 10)} de aprobados`
                    : '0% de aprobados',
            colorBarra: 'bg-amber-500',
        },
    ];
});

// Estados de capacitación
const courseStatusDistribution = computed(() => {
    const states = reportMetrics.value?.coursesByStatus;
    if (!states) {
        return [];
    }
    const total = Math.max(
        1,
        states.abierto + states.en_curso + states.concluido + states.cancelado,
    );
    const hasAny =
        states.abierto + states.en_curso + states.concluido + states.cancelado >
        0;

    return [
        {
            clave: 'abierto',
            etiqueta: 'Abierto (Convocatoria)',
            cantidad: states.abierto,
            porcentaje: hasAny
                ? Math.round((states.abierto / total) * 1000) / 10
                : 0,
            colorBarra: 'bg-emerald-600',
            colorPunto: 'bg-emerald-600',
        },
        {
            clave: 'en_curso',
            etiqueta: 'En Curso (Lectivo)',
            cantidad: states.en_curso,
            porcentaje: hasAny
                ? Math.round((states.en_curso / total) * 1000) / 10
                : 0,
            colorBarra: 'bg-[#3484a5]',
            colorPunto: 'bg-[#3484a5]',
        },
        {
            clave: 'concluido',
            etiqueta: 'Concluido',
            cantidad: states.concluido,
            porcentaje: hasAny
                ? Math.round((states.concluido / total) * 1000) / 10
                : 0,
            colorBarra: 'bg-slate-600 dark:bg-slate-400',
            colorPunto: 'bg-slate-600 dark:bg-slate-400',
        },
        {
            clave: 'cancelado',
            etiqueta: 'Cancelado',
            cantidad: states.cancelado,
            porcentaje: hasAny
                ? Math.round((states.cancelado / total) * 1000) / 10
                : 0,
            colorBarra: 'bg-rose-600',
            colorPunto: 'bg-rose-600',
        },
    ];
});

// Frecuencia de estados de asistencia
const attendanceStatusBreakdown = computed(() => {
    const raw =
        executiveAnalytics.value?.calidad_academica.asistencia_por_estado;
    if (!raw) {
        return { totalMarcas: 0, filas: [] };
    }
    const parcialAgrupado = (raw.parcial || 0) + (raw.sin_salida || 0);
    const totalMarcas =
        (raw.presente || 0) +
        (raw.tardanza || 0) +
        (raw.justificado || 0) +
        parcialAgrupado +
        (raw.falta || 0);
    const divisor = Math.max(1, totalMarcas);

    const filas = [
        {
            clave: 'presente',
            etiqueta: 'Presente',
            detalle: 'Puntual y validado',
            cantidad: raw.presente || 0,
            porcentaje:
                totalMarcas > 0
                    ? Math.round(((raw.presente || 0) / divisor) * 1000) / 10
                    : 0,
            colorBarra: 'bg-emerald-600',
            colorPunto: 'bg-emerald-600',
        },
        {
            clave: 'tardanza',
            etiqueta: 'Tardanza',
            detalle: 'Ingreso fuera de tolerancia',
            cantidad: raw.tardanza || 0,
            porcentaje:
                totalMarcas > 0
                    ? Math.round(((raw.tardanza || 0) / divisor) * 1000) / 10
                    : 0,
            colorBarra: 'bg-amber-500',
            colorPunto: 'bg-amber-500',
        },
        {
            clave: 'justificado',
            etiqueta: 'Justificado',
            detalle: 'Con dispensa registrada',
            cantidad: raw.justificado || 0,
            porcentaje:
                totalMarcas > 0
                    ? Math.round(((raw.justificado || 0) / divisor) * 1000) / 10
                    : 0,
            colorBarra: 'bg-[#3484a5]',
            colorPunto: 'bg-[#3484a5]',
        },
        {
            clave: 'parcial',
            etiqueta: 'Parcial / Sin salida',
            detalle:
                raw.sin_salida > 0
                    ? `${formatInteger(raw.parcial)} parcial • ${formatInteger(raw.sin_salida)} sin salida`
                    : 'Permanencia incompleta',
            cantidad: parcialAgrupado,
            porcentaje:
                totalMarcas > 0
                    ? Math.round((parcialAgrupado / divisor) * 1000) / 10
                    : 0,
            colorBarra: 'bg-indigo-500',
            colorPunto: 'bg-indigo-500',
        },
        {
            clave: 'falta',
            etiqueta: 'Falta',
            detalle: 'Inasistencia a sesión',
            cantidad: raw.falta || 0,
            porcentaje:
                totalMarcas > 0
                    ? Math.round(((raw.falta || 0) / divisor) * 1000) / 10
                    : 0,
            colorBarra: 'bg-rose-600',
            colorPunto: 'bg-rose-600',
        },
    ];

    return { totalMarcas, filas };
});

// Tabla Maestra interactiva (búsqueda, filtros y ordenamiento)
const tableSearchQuery = ref('');
const tableStatusFilter = ref<string>('todos');
const tableModalityFilter = ref<string>('todas');
const tableSortBy = ref<string>('recientes');

const hasActiveTableFilters = computed(
    () =>
        tableSearchQuery.value.trim().length > 0 ||
        tableStatusFilter.value !== 'todos' ||
        tableModalityFilter.value !== 'todas' ||
        tableSortBy.value !== 'recientes',
);

function resetTableFilters(): void {
    tableSearchQuery.value = '';
    tableStatusFilter.value = 'todos';
    tableModalityFilter.value = 'todas';
    tableSortBy.value = 'recientes';
}

function formatModalityLabel(modality?: string | null): string {
    switch ((modality || '').toLowerCase()) {
        case 'presencial':
            return 'Presencial';
        case 'virtual':
            return 'Virtual';
        case 'hibrido':
        case 'híbrido':
            return 'Híbrido';
        default:
            return modality || 'Presencial';
    }
}

function formatCourseTypeLabel(courseType?: string | null): string {
    switch ((courseType || '').toLowerCase()) {
        case 'externo':
            return 'Externo';
        case 'interno':
            return 'Interno';
        default:
            return courseType || 'Interno';
    }
}

const filteredMasterCourses = computed<CursoTablaEjecutiva[]>(() => {
    const source = executiveAnalytics.value?.finanzas.cursos_tabla ?? [];
    const term = tableSearchQuery.value.trim().toLowerCase();
    const status = tableStatusFilter.value;
    const modality = tableModalityFilter.value;

    const filtered = source.filter((item) => {
        if (status !== 'todos' && item.estado !== status) {
            return false;
        }
        if (
            modality !== 'todas' &&
            (item.modalidad || '').toLowerCase() !== modality
        ) {
            return false;
        }
        if (term.length > 0) {
            const haystack = [
                item.codigo,
                item.codigo_pdp ?? '',
                item.categoria_pdp ?? '',
                item.titulo,
                item.docente,
            ]
                .join(' ')
                .toLowerCase();
            if (!haystack.includes(term)) {
                return false;
            }
        }
        return true;
    });

    const sorted = [...filtered];
    switch (tableSortBy.value) {
        case 'presupuesto':
            sorted.sort(
                (a, b) =>
                    b.presupuesto_ejecutado - a.presupuesto_ejecutado ||
                    b.presupuesto_asignado - a.presupuesto_asignado,
            );
            break;
        case 'ocupacion':
            sorted.sort(
                (a, b) =>
                    b.tasa_ocupacion - a.tasa_ocupacion ||
                    b.inscritos_activos - a.inscritos_activos,
            );
            break;
        case 'certificados':
            sorted.sort(
                (a, b) =>
                    b.certificados - a.certificados ||
                    b.aprobados - a.aprobados,
            );
            break;
        default:
            sorted.sort((a, b) => b.id - a.id);
            break;
    }

    return sorted;
});

const filteredTableTotals = computed(() => {
    const rows = filteredMasterCourses.value;
    let capacidad = 0;
    let inscritos = 0;
    let aprobados = 0;
    let certificados = 0;
    let asignado = 0;
    let ejecutado = 0;
    let saldo = 0;

    for (const row of rows) {
        capacidad += row.capacidad;
        inscritos += row.inscritos_activos;
        aprobados += row.aprobados;
        certificados += row.certificados;
        asignado += row.presupuesto_asignado;
        ejecutado += row.presupuesto_ejecutado;
        saldo += row.saldo_presupuestal;
    }

    const ocupacionPct =
        capacidad > 0 ? Math.round((inscritos / capacidad) * 1000) / 10 : 0;
    const ejecucionPct =
        asignado > 0 ? Math.round((ejecutado / asignado) * 1000) / 10 : 0;

    return {
        capacidad,
        inscritos,
        aprobados,
        certificados,
        asignado,
        ejecutado,
        saldo,
        ocupacionPct,
        ejecucionPct,
    };
});

// Modales (carga diferida bajo demanda)
const selectedCourseToEnroll = ref<CourseItem | null>(null);
const isEnrollModalOpen = ref(false);
const hasOpenedEnrollModal = ref(false);

interface DestinoProyeccionQr {
    id: number;
    codigo: string;
    titulo: string;
}

const isQrModalOpen = ref(false);
const activeQrCourse = ref<DestinoProyeccionQr | null>(null);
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

const hasOpenedCredentialModal = ref(false);
watch(modalCredencialAbierto, (abierto) => {
    if (abierto) {
        hasOpenedCredentialModal.value = true;
    }
});

const activeCredentialCourseTitle = computed(() => {
    const target = studentEnrollments.value?.find(
        (e) => e.id === inscripcionCredencial.value?.id,
    );
    return target?.curso?.titulo || '';
});

let secuenciaQrCurso = 0;

async function openQrProjection(course: DestinoProyeccionQr): Promise<void> {
    const solicitudActual = ++secuenciaQrCurso;
    activeQrCourse.value = course;
    isQrModalOpen.value = true;
    activeQrSvg.value = '';
    isQrLoading.value = true;

    try {
        const response = await fetch(qrCurso.url(course.id), {
            headers: { Accept: 'application/json' },
        });
        if (solicitudActual !== secuenciaQrCurso) {
            return;
        }

        if (!response.ok) {
            throw new Error('No se pudo generar el QR de la capacitación.');
        }
        const data = await response.json();
        if (solicitudActual !== secuenciaQrCurso) {
            return;
        }

        activeQrSvg.value = data.svg || '';
    } catch {
        if (solicitudActual !== secuenciaQrCurso) {
            return;
        }

        activeQrSvg.value = '';
    } finally {
        if (solicitudActual === secuenciaQrCurso) {
            isQrLoading.value = false;
        }
    }
}

async function openEnroll(course: CourseItem): Promise<void> {
    selectedCourseToEnroll.value = course;
    if (!hasOpenedEnrollModal.value) {
        hasOpenedEnrollModal.value = true;
        await cargarModalInscripcion();
        await nextTick();
    }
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
        <Head title="Centro de Mando Institucional - SIGC-MDSJ" />

        <div
            class="mx-auto w-full max-w-7xl min-w-0 space-y-8 overflow-x-clip px-4 py-5 selection:bg-[#3484a5]/20 sm:px-6 sm:py-7 lg:px-8"
        >
            <!-- ============================================================ -->
            <!-- HERO: CENTRO DE MANDO INSTITUCIONAL                          -->
            <!-- ============================================================ -->
            <section
                class="rounded-2xl border border-slate-700/80 bg-[#12232e] p-5 text-white sm:p-7 dark:border-slate-800 dark:bg-[#0e1c25]"
                data-test="panel-hero-command-center"
            >
                <div
                    class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between"
                >
                    <div class="min-w-0 space-y-2.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="max-w-full rounded-full border border-sky-300/25 bg-[#153542] px-3 py-1 text-xs font-semibold break-words text-sky-100"
                            >
                                {{ systemName }} • {{ institutionName }}
                            </span>
                            <span
                                class="rounded-full px-3 py-1 text-xs"
                                :class="roleBadgeData(user?.rol).claseInsignia"
                            >
                                {{ roleBadgeData(user?.rol).etiqueta }}
                            </span>
                        </div>

                        <h1
                            class="text-2xl font-extrabold tracking-tight text-balance break-words text-white sm:text-3xl"
                        >
                            ¡Bienvenido, {{ user?.name }}!
                        </h1>

                        <p
                            class="max-w-2xl text-xs leading-relaxed text-sky-100/90 sm:text-sm"
                        >
                            {{ roleBadgeData(user?.rol).descripcion }}
                        </p>
                    </div>

                    <!-- Botones Rápidos de Comando -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <Button
                            v-if="isOrganizerOrTeacher"
                            as-child
                            size="default"
                            class="min-h-10 bg-amber-500 text-xs font-bold text-slate-950 hover:bg-amber-400 sm:min-h-9"
                        >
                            <Link
                                href="/cursos/crear"
                                class="inline-flex items-center gap-1.5"
                            >
                                <Plus class="size-4 stroke-[2.25]" />
                                <span>Nueva Capacitación</span>
                            </Link>
                        </Button>

                        <Button
                            v-if="isAdminRole"
                            as-child
                            size="default"
                            variant="secondary"
                            class="min-h-10 border border-sky-300/25 bg-[#153542] text-xs font-semibold text-white hover:bg-[#1c4454] sm:min-h-9"
                        >
                            <Link
                                href="/usuarios"
                                class="inline-flex items-center gap-1.5"
                            >
                                <Users class="size-4 text-sky-300" />
                                <span>Usuarios y Roles</span>
                            </Link>
                        </Button>

                        <Button
                            v-if="isSuperAdmin"
                            as-child
                            size="default"
                            variant="secondary"
                            class="min-h-10 border border-amber-300/30 bg-[#153542] text-xs font-semibold text-amber-100 hover:bg-[#1c4454] sm:min-h-9"
                        >
                            <Link
                                href="/usuarios?tab=solicitudes"
                                class="inline-flex items-center gap-1.5"
                            >
                                <ShieldCheck class="size-4 text-amber-300" />
                                <span>Solicitudes de Rol</span>
                                <span
                                    v-if="pendingRoleRequestsCount > 0"
                                    class="ml-0.5 inline-flex min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[11px] leading-none font-extrabold text-slate-950 tabular-nums"
                                >
                                    {{
                                        formatInteger(pendingRoleRequestsCount)
                                    }}
                                </span>
                            </Link>
                        </Button>

                        <Button
                            as-child
                            size="default"
                            variant="secondary"
                            class="min-h-10 border border-white/15 bg-white/10 text-xs font-semibold text-white hover:bg-white/15 sm:min-h-9"
                        >
                            <Link
                                href="/horarios"
                                class="inline-flex items-center gap-1.5"
                            >
                                <Calendar class="size-4 text-sky-200" />
                                <span>Horarios</span>
                            </Link>
                        </Button>

                        <Button
                            as-child
                            size="default"
                            variant="secondary"
                            class="min-h-10 bg-white text-xs font-bold text-slate-950 hover:bg-slate-100 sm:min-h-9"
                        >
                            <Link
                                href="/cursos"
                                class="inline-flex items-center gap-1.5"
                            >
                                <GraduationCap class="size-4 text-[#153542]" />
                                <span>Catálogo</span>
                            </Link>
                        </Button>
                    </div>
                </div>

                <!-- Cinta Ejecutiva de 4 Métricas en Vivo -->
                <div
                    v-if="showHeroExecutiveStrip"
                    class="mt-6 grid grid-cols-1 gap-3 border-t border-white/15 pt-5 min-[380px]:grid-cols-2 lg:grid-cols-4"
                >
                    <div
                        class="min-w-0 rounded-xl border border-white/10 bg-[#153542]/80 p-3.5"
                    >
                        <div
                            class="flex items-center justify-between gap-2 text-xs font-medium text-sky-200"
                        >
                            <span class="truncate">Capacitaciones</span>
                            <BookOpen class="size-4 shrink-0 text-sky-300" />
                        </div>
                        <div
                            class="mt-1.5 text-2xl font-extrabold text-white tabular-nums"
                        >
                            {{ formatInteger(heroStats.totalCursos) }}
                        </div>
                        <p
                            class="mt-1 truncate text-xs text-sky-100/80 tabular-nums"
                        >
                            {{ formatInteger(heroStats.cursosAbiertos) }}
                            abiertas •
                            {{ formatInteger(heroStats.cursosEnCurso) }} en
                            curso
                        </p>
                    </div>

                    <div
                        class="min-w-0 rounded-xl border border-white/10 bg-[#153542]/80 p-3.5"
                    >
                        <div
                            class="flex items-center justify-between gap-2 text-xs font-medium text-sky-200"
                        >
                            <span class="truncate">Padrón Activo</span>
                            <Users class="size-4 shrink-0 text-emerald-300" />
                        </div>
                        <div
                            class="mt-1.5 text-2xl font-extrabold text-white tabular-nums"
                        >
                            {{ formatInteger(heroStats.matriculasActivas) }}
                        </div>
                        <p
                            class="mt-1 truncate text-xs text-sky-100/80 tabular-nums"
                        >
                            matrículas •
                            {{ formatInteger(heroStats.personasUnicas) }}
                            personas únicas
                        </p>
                    </div>

                    <div
                        class="min-w-0 rounded-xl border border-white/10 bg-[#153542]/80 p-3.5"
                    >
                        <div
                            class="flex items-center justify-between gap-2 text-xs font-medium text-sky-200"
                        >
                            <span class="truncate">Presupuesto Ejecutado</span>
                            <Wallet class="size-4 shrink-0 text-amber-300" />
                        </div>
                        <div
                            class="mt-1.5 truncate text-xl font-extrabold text-white tabular-nums sm:text-2xl"
                        >
                            {{ formatCurrencyPen(financialSummary.ejecutado) }}
                        </div>
                        <p
                            class="mt-1 truncate text-xs text-sky-100/80 tabular-nums"
                        >
                            de
                            {{ formatCurrencyPen(financialSummary.asignado) }} •
                            {{ formatPercent(financialSummary.tasaEjecucion) }}
                        </p>
                    </div>

                    <div
                        class="min-w-0 rounded-xl border border-white/10 bg-[#153542]/80 p-3.5"
                    >
                        <div
                            class="flex items-center justify-between gap-2 text-xs font-medium text-sky-200"
                        >
                            <span class="truncate">Certificados y Actas</span>
                            <Award class="size-4 shrink-0 text-amber-300" />
                        </div>
                        <div
                            class="mt-1.5 text-2xl font-extrabold text-white tabular-nums"
                        >
                            {{ formatInteger(heroStats.certificados) }}
                        </div>
                        <p
                            class="mt-1 truncate text-xs text-sky-100/80 tabular-nums"
                        >
                            diplomas •
                            {{ formatInteger(heroStats.actasCerradas) }} actas
                            cerradas
                        </p>
                    </div>
                </div>

                <!-- Conmutador de Vista Operativa -->
                <div
                    v-if="canToggleDashboardView"
                    class="mt-5 flex flex-wrap items-center gap-2 border-t border-white/15 pt-4"
                >
                    <span class="mr-1 text-xs font-semibold text-sky-200">
                        Modo de trabajo:
                    </span>
                    <button
                        type="button"
                        data-test="toggle-vista-organizador"
                        @click="activeDashboardTab = 'organizador'"
                        class="inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition-colors focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:outline-hidden sm:min-h-8 sm:py-1.5"
                        :class="
                            activeDashboardTab === 'organizador'
                                ? 'bg-white text-slate-950'
                                : 'bg-white/10 text-sky-100 hover:bg-white/20'
                        "
                    >
                        <LayoutDashboard class="size-3.5" />
                        <span>Centro de Mando</span>
                    </button>
                    <button
                        type="button"
                        data-test="toggle-vista-participante"
                        @click="activeDashboardTab = 'participante'"
                        class="inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold transition-colors focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:outline-hidden sm:min-h-8 sm:py-1.5"
                        :class="
                            activeDashboardTab === 'participante'
                                ? 'bg-white text-slate-950'
                                : 'bg-white/10 text-sky-100 hover:bg-white/20'
                        "
                    >
                        <GraduationCap class="size-3.5" />
                        <span>Mi Vista Participante</span>
                        <span
                            v-if="metrics.enrolledCount > 0"
                            class="rounded-full bg-[#3484a5]/25 px-1.5 py-0.5 text-[11px] leading-none font-extrabold tabular-nums"
                        >
                            {{ formatInteger(metrics.enrolledCount) }}
                        </span>
                    </button>
                </div>
            </section>

            <!-- ============================================================ -->
            <!-- 1. CENTRO DE MANDO EJECUTIVO / ORGANIZADOR / DOCENTE         -->
            <!-- ============================================================ -->
            <div
                v-if="
                    isOrganizerOrTeacher &&
                    (!canToggleDashboardView ||
                        activeDashboardTab === 'organizador')
                "
                class="space-y-9"
                data-test="panel-vista-organizador"
            >
                <!-- ======================================================== -->
                <!-- SECCIÓN 2: GOBERNANZA DE CUENTAS, SEGURIDAD Y SOLICITUDES -->
                <!-- ======================================================== -->
                <section
                    v-if="systemGovernance"
                    class="space-y-4"
                    data-test="panel-seccion-gobernanza"
                >
                    <div
                        class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between"
                    >
                        <div>
                            <h2
                                class="text-lg font-extrabold tracking-tight text-slate-950 sm:text-xl dark:text-white"
                            >
                                Gobernanza de Cuentas, Seguridad y Permisos
                            </h2>
                            <p
                                class="mt-0.5 text-xs text-slate-600 sm:text-sm dark:text-slate-400"
                            >
                                Control del padrón de usuarios, verificación de
                                identidad digital, protección multifactor y
                                solicitudes de ascenso de rol.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                        <!-- Distribución de Cuentas por Rol y Seguridad -->
                        <div
                            class="min-w-0 rounded-2xl border border-slate-200/90 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                            :class="
                                systemGovernance.solicitudes_rol
                                    ? 'lg:col-span-5'
                                    : 'lg:col-span-12'
                            "
                        >
                            <div
                                class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200/80 pb-3.5 dark:border-slate-800"
                            >
                                <div>
                                    <h3
                                        class="text-base font-bold text-slate-950 dark:text-white"
                                    >
                                        Distribución de Cuentas y Seguridad
                                    </h3>
                                    <p
                                        class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                                    >
                                        Estado de verificación y privilegios
                                        RBAC activos.
                                    </p>
                                </div>
                                <Link
                                    href="/usuarios"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-[#296d88] underline-offset-4 hover:underline dark:text-sky-300"
                                >
                                    <span>Directorio</span>
                                    <span>→</span>
                                </Link>
                            </div>

                            <div
                                :class="
                                    systemGovernance.solicitudes_rol
                                        ? 'space-y-4 pt-4'
                                        : 'grid grid-cols-1 gap-6 pt-4 lg:grid-cols-12 lg:items-start'
                                "
                            >
                                <div
                                    :class="
                                        systemGovernance.solicitudes_rol
                                            ? 'space-y-4'
                                            : 'space-y-4 lg:col-span-5'
                                    "
                                >
                                    <!-- 3 Indicadores de Identidad y Seguridad -->
                                    <div
                                        class="grid grid-cols-1 gap-2.5 min-[420px]:grid-cols-3"
                                    >
                                        <div
                                            class="rounded-xl border border-slate-200/90 bg-slate-50/80 p-3 dark:border-slate-800 dark:bg-slate-950/60"
                                        >
                                            <div
                                                class="text-xs font-medium text-slate-500 dark:text-slate-400"
                                            >
                                                Total cuentas
                                            </div>
                                            <div
                                                class="mt-1 text-xl font-extrabold text-slate-950 tabular-nums dark:text-white"
                                            >
                                                {{
                                                    formatInteger(
                                                        systemGovernance
                                                            .usuarios.total,
                                                    )
                                                }}
                                            </div>
                                            <div
                                                class="mt-0.5 text-[11px] text-slate-500 tabular-nums"
                                            >
                                                Registradas
                                            </div>
                                        </div>

                                        <div
                                            class="rounded-xl border border-slate-200/90 bg-slate-50/80 p-3 dark:border-slate-800 dark:bg-slate-950/60"
                                        >
                                            <div
                                                class="flex items-center justify-between gap-1 text-xs font-medium text-slate-500 dark:text-slate-400"
                                            >
                                                <span>Verificadas</span>
                                                <UserCheck
                                                    class="size-3.5 text-emerald-600"
                                                />
                                            </div>
                                            <div
                                                class="mt-1 text-xl font-extrabold text-emerald-700 tabular-nums dark:text-emerald-400"
                                            >
                                                {{
                                                    formatPercent(
                                                        systemGovernance
                                                            .usuarios
                                                            .tasa_verificacion,
                                                    )
                                                }}
                                            </div>
                                            <div
                                                class="mt-0.5 text-[11px] text-slate-500 tabular-nums"
                                            >
                                                {{
                                                    formatInteger(
                                                        systemGovernance
                                                            .usuarios
                                                            .verificados,
                                                    )
                                                }}
                                                activas •
                                                {{
                                                    formatInteger(
                                                        systemGovernance
                                                            .usuarios
                                                            .sin_verificar,
                                                    )
                                                }}
                                                pend.
                                            </div>
                                        </div>

                                        <div
                                            class="rounded-xl border border-slate-200/90 bg-slate-50/80 p-3 dark:border-slate-800 dark:bg-slate-950/60"
                                        >
                                            <div
                                                class="flex items-center justify-between gap-1 text-xs font-medium text-slate-500 dark:text-slate-400"
                                            >
                                                <span>2FA / Passkey</span>
                                                <Lock
                                                    class="size-3.5 text-[#3484a5]"
                                                />
                                            </div>
                                            <div
                                                class="mt-1 text-xl font-extrabold text-slate-950 tabular-nums dark:text-white"
                                            >
                                                {{
                                                    formatInteger(
                                                        systemGovernance
                                                            .usuarios
                                                            .con_2fa_o_passkey,
                                                    )
                                                }}
                                            </div>
                                            <div
                                                class="mt-0.5 text-[11px] text-slate-500 tabular-nums"
                                            >
                                                {{
                                                    formatPercent(
                                                        governanceSecurityRate,
                                                    )
                                                }}
                                                protegidas
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Barra Segmentada por Rol -->
                                    <div class="space-y-1.5">
                                        <div
                                            class="flex h-2.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                                        >
                                            <div
                                                v-for="roleRow in governanceRoleRows"
                                                :key="roleRow.clave"
                                                class="h-full transition-all duration-200"
                                                :class="roleRow.colorBarra"
                                                :style="{
                                                    width: `${roleRow.porcentaje}%`,
                                                }"
                                                :title="`${roleRow.etiqueta}: ${roleRow.cantidad} (${roleRow.porcentaje}%)`"
                                            />
                                        </div>
                                    </div>

                                    <!-- Accesos rápidos de gobernanza para Admin regular -->
                                    <div
                                        v-if="!systemGovernance.solicitudes_rol"
                                        class="flex flex-wrap items-center gap-2 pt-1"
                                    >
                                        <Button
                                            as-child
                                            size="sm"
                                            variant="outline"
                                            class="min-h-9 border-slate-200 text-xs font-semibold text-slate-800 dark:border-slate-700 dark:text-slate-200"
                                        >
                                            <Link href="/usuarios?tab=matriz">
                                                <ShieldCheck
                                                    class="mr-1.5 size-3.5 text-[#3484a5]"
                                                />
                                                Matriz RBAC
                                            </Link>
                                        </Button>
                                        <Button
                                            as-child
                                            size="sm"
                                            variant="outline"
                                            class="min-h-9 border-slate-200 text-xs font-semibold text-slate-800 dark:border-slate-700 dark:text-slate-200"
                                        >
                                            <Link href="/settings/security">
                                                <Lock
                                                    class="mr-1.5 size-3.5 text-emerald-600"
                                                />
                                                Seguridad y Passkeys
                                            </Link>
                                        </Button>
                                    </div>
                                </div>

                                <!-- Tabla Estructurada de Roles -->
                                <div
                                    class="overflow-x-auto rounded-xl border border-slate-200/90 dark:border-slate-800"
                                    :class="
                                        systemGovernance.solicitudes_rol
                                            ? ''
                                            : 'lg:col-span-7'
                                    "
                                >
                                    <table class="w-full text-left text-xs">
                                        <thead
                                            class="border-b border-slate-200/90 bg-slate-50/90 text-slate-600 dark:border-slate-800 dark:bg-slate-950/60 dark:text-slate-400"
                                        >
                                            <tr>
                                                <th
                                                    class="px-2 py-2 font-semibold sm:px-3"
                                                >
                                                    Rol institucional
                                                </th>
                                                <th
                                                    class="px-2 py-2 text-right font-semibold sm:px-3"
                                                >
                                                    Cuentas
                                                </th>
                                                <th
                                                    class="px-2 py-2 text-right font-semibold sm:px-3"
                                                >
                                                    %
                                                </th>
                                                <th
                                                    class="px-2 py-2 text-right font-semibold sm:px-3"
                                                >
                                                    Filtro
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody
                                            class="divide-y divide-slate-200/80 dark:divide-slate-800"
                                        >
                                            <tr
                                                v-for="roleRow in governanceRoleRows"
                                                :key="roleRow.clave"
                                                class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                                            >
                                                <td
                                                    class="px-2 py-2.5 font-semibold text-slate-900 sm:px-3 dark:text-slate-100"
                                                >
                                                    <span
                                                        class="inline-flex items-center gap-1.5 sm:gap-2"
                                                    >
                                                        <span
                                                            class="size-2 shrink-0 rounded-full"
                                                            :class="
                                                                roleRow.colorPunto
                                                            "
                                                        />
                                                        <span>{{
                                                            roleRow.etiqueta
                                                        }}</span>
                                                    </span>
                                                </td>
                                                <td
                                                    class="px-2 py-2.5 text-right font-bold text-slate-900 tabular-nums sm:px-3 dark:text-white"
                                                >
                                                    {{
                                                        formatInteger(
                                                            roleRow.cantidad,
                                                        )
                                                    }}
                                                </td>
                                                <td
                                                    class="px-2 py-2.5 text-right text-slate-600 tabular-nums sm:px-3 dark:text-slate-400"
                                                >
                                                    {{
                                                        formatPercent(
                                                            roleRow.porcentaje,
                                                        )
                                                    }}
                                                </td>
                                                <td
                                                    class="px-2 py-2.5 text-right whitespace-nowrap sm:px-3"
                                                >
                                                    <Link
                                                        :href="`/usuarios?rol=${roleRow.clave}`"
                                                        class="font-bold text-[#296d88] underline-offset-4 hover:underline dark:text-sky-300"
                                                    >
                                                        Ver →
                                                    </Link>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Bandeja de Solicitudes de Ascenso de Rol (Super Admin) -->
                        <div
                            v-if="systemGovernance.solicitudes_rol"
                            class="flex min-w-0 flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 lg:col-span-7 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div class="space-y-4">
                                <div
                                    class="flex flex-col gap-3 border-b border-slate-200/80 pb-3.5 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800"
                                >
                                    <div>
                                        <h3
                                            class="text-base font-bold text-slate-950 dark:text-white"
                                        >
                                            Bandeja de Solicitudes de Ascenso de
                                            Rol
                                        </h3>
                                        <p
                                            class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                                        >
                                            Revisión exclusiva de elevación de
                                            permisos institucionales.
                                        </p>
                                    </div>

                                    <div
                                        class="flex flex-wrap items-center gap-1.5 text-xs"
                                    >
                                        <span
                                            class="rounded-full border border-amber-300/80 bg-amber-50 px-2.5 py-0.5 font-bold text-amber-950 tabular-nums dark:border-amber-700/60 dark:bg-amber-950/60 dark:text-amber-200"
                                        >
                                            Pendientes:
                                            {{
                                                formatInteger(
                                                    systemGovernance
                                                        .solicitudes_rol
                                                        .pendientes,
                                                )
                                            }}
                                        </span>
                                        <span
                                            class="rounded-full border border-emerald-300/80 bg-emerald-50 px-2.5 py-0.5 font-semibold text-emerald-900 tabular-nums dark:border-emerald-700/60 dark:bg-emerald-950/60 dark:text-emerald-200"
                                        >
                                            Aprobadas:
                                            {{
                                                formatInteger(
                                                    systemGovernance
                                                        .solicitudes_rol
                                                        .aprobadas,
                                                )
                                            }}
                                        </span>
                                        <span
                                            class="rounded-full border border-rose-300/80 bg-rose-50 px-2.5 py-0.5 font-semibold text-rose-900 tabular-nums dark:border-rose-800/60 dark:bg-rose-950/60 dark:text-rose-200"
                                        >
                                            Rechazadas:
                                            {{
                                                formatInteger(
                                                    systemGovernance
                                                        .solicitudes_rol
                                                        .rechazadas,
                                                )
                                            }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Lista de solicitudes pendientes -->
                                <div
                                    v-if="
                                        systemGovernance.solicitudes_rol
                                            .pendientes > 0 &&
                                        systemGovernance.solicitudes_rol
                                            .recientes_pendientes.length > 0
                                    "
                                    class="divide-y divide-slate-200/80 rounded-xl border border-slate-200/90 dark:divide-slate-800 dark:border-slate-800"
                                >
                                    <div
                                        v-for="req in systemGovernance
                                            .solicitudes_rol
                                            .recientes_pendientes"
                                        :key="req.id"
                                        class="flex flex-col gap-2.5 p-3.5 transition-colors hover:bg-slate-50/70 sm:flex-row sm:items-center sm:justify-between dark:hover:bg-slate-800/40"
                                    >
                                        <div class="min-w-0 flex-1 space-y-1">
                                            <div
                                                class="flex flex-wrap items-center gap-2"
                                            >
                                                <span
                                                    class="truncate text-sm font-bold text-slate-950 dark:text-white"
                                                >
                                                    {{ req.solicitante_nombre }}
                                                </span>
                                                <span
                                                    v-if="req.solicitante_dni"
                                                    class="rounded border border-slate-200 bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-700 tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                                >
                                                    DNI
                                                    {{ req.solicitante_dni }}
                                                </span>
                                                <span
                                                    v-if="
                                                        req.solicitante_unidad
                                                    "
                                                    class="truncate rounded bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-[#296d88] dark:bg-[#153542] dark:text-sky-200"
                                                >
                                                    {{ req.solicitante_unidad }}
                                                </span>
                                            </div>

                                            <div
                                                class="flex flex-wrap items-center gap-1.5 text-xs text-slate-600 dark:text-slate-400"
                                            >
                                                <span class="truncate">{{
                                                    req.solicitante_correo
                                                }}</span>
                                                <span>•</span>
                                                <span
                                                    class="rounded px-1.5 py-0.5 text-[11px]"
                                                    :class="
                                                        roleBadgeData(
                                                            req.rol_actual,
                                                        ).claseInsignia
                                                    "
                                                >
                                                    {{
                                                        roleBadgeData(
                                                            req.rol_actual,
                                                        ).etiquetaCorta
                                                    }}
                                                </span>
                                                <span class="font-bold">→</span>
                                                <span
                                                    class="rounded px-1.5 py-0.5 text-[11px]"
                                                    :class="
                                                        roleBadgeData(
                                                            req.rol_solicitado,
                                                        ).claseInsignia
                                                    "
                                                >
                                                    {{
                                                        roleBadgeData(
                                                            req.rol_solicitado,
                                                        ).etiquetaCorta
                                                    }}
                                                </span>
                                            </div>

                                            <p
                                                class="line-clamp-2 text-xs text-slate-700 dark:text-slate-300"
                                            >
                                                {{ req.motivo }}
                                                <span
                                                    v-if="req.referencia"
                                                    class="font-semibold text-slate-500 dark:text-slate-400"
                                                >
                                                    (Ref.: {{ req.referencia }})
                                                </span>
                                            </p>
                                        </div>

                                        <div
                                            class="flex shrink-0 items-center justify-between gap-3 sm:flex-col sm:items-end sm:gap-1.5"
                                        >
                                            <span
                                                class="text-[11px] font-medium text-slate-500 tabular-nums dark:text-slate-400"
                                            >
                                                {{
                                                    formatearFecha(
                                                        req.created_at,
                                                        'medio',
                                                    )
                                                }}
                                            </span>
                                            <Button
                                                as-child
                                                size="sm"
                                                variant="outline"
                                                class="min-h-8 border-[#3484a5]/40 text-xs font-bold text-[#296d88] hover:bg-sky-50 dark:border-[#3484a5]/50 dark:text-sky-300 dark:hover:bg-[#153542]"
                                            >
                                                <Link
                                                    href="/usuarios?tab=solicitudes"
                                                >
                                                    Revisar →
                                                </Link>
                                            </Button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Estado cero pendientes -->
                                <div
                                    v-else
                                    class="flex flex-col items-center justify-center gap-2 rounded-xl border border-emerald-200/90 bg-emerald-50/50 px-4 py-8 text-center dark:border-emerald-900/60 dark:bg-emerald-950/20"
                                >
                                    <div
                                        class="flex size-10 items-center justify-center rounded-full bg-emerald-600/15 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300"
                                    >
                                        <CheckCircle2 class="size-5" />
                                    </div>
                                    <div
                                        class="text-sm font-bold text-slate-900 dark:text-white"
                                    >
                                        Bandeja de solicitudes al día
                                    </div>
                                    <p
                                        class="max-w-md text-xs text-slate-600 dark:text-slate-400"
                                    >
                                        No hay solicitudes pendientes de ascenso
                                        de rol en este momento. Puedes auditar
                                        el historial completo o la matriz de
                                        permisos en el directorio.
                                    </p>
                                </div>
                            </div>

                            <div
                                class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/80 pt-3 text-xs dark:border-slate-800"
                            >
                                <Link
                                    href="/usuarios?tab=matriz"
                                    class="font-semibold text-slate-600 underline-offset-4 hover:text-slate-900 hover:underline dark:text-slate-400 dark:hover:text-white"
                                >
                                    Ver Matriz RBAC
                                </Link>
                                <Link
                                    href="/usuarios?tab=solicitudes"
                                    class="font-bold text-[#296d88] underline-offset-4 hover:underline dark:text-sky-300"
                                >
                                    Gestionar en Directorio →
                                </Link>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ======================================================== -->
                <!-- SECCIÓN 3: EJECUCIÓN FINANCIERA Y PRESUPUESTO PDP (S/)    -->
                <!-- ======================================================== -->
                <section
                    v-if="executiveAnalytics || pdpMetrics"
                    class="space-y-5"
                    data-test="panel-seccion-finanzas"
                >
                    <div>
                        <h2
                            class="text-lg font-extrabold tracking-tight text-slate-950 sm:text-xl dark:text-white"
                        >
                            Ejecución Financiera, Costos Unitarios y Presupuesto
                            PDP ({{ currentYear }})
                        </h2>
                        <p
                            class="mt-0.5 text-xs text-slate-600 sm:text-sm dark:text-slate-400"
                        >
                            Seguimiento presupuestal en soles (S/), saldo
                            disponible, eficiencia unitaria e inversión por
                            categoría SERVIR y modalidad.
                        </p>
                    </div>

                    <!-- 4 Indicadores Financieros -->
                    <div
                        class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
                    >
                        <!-- Tile 1: Presupuesto Asignado -->
                        <div
                            class="min-w-0 rounded-2xl border border-slate-200/90 bg-white p-4.5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="flex items-center justify-between gap-2 text-xs font-semibold text-slate-600 dark:text-slate-400"
                            >
                                <span>Presupuesto Asignado (Techo PDP)</span>
                                <Wallet
                                    class="size-4 shrink-0 text-[#3484a5]"
                                />
                            </div>
                            <div
                                class="mt-2 truncate text-2xl font-extrabold text-slate-950 tabular-nums dark:text-white"
                            >
                                {{
                                    formatCurrencyPen(financialSummary.asignado)
                                }}
                            </div>
                            <div
                                class="mt-2 flex flex-wrap items-center justify-between gap-1 border-t border-slate-100 pt-2 text-xs text-slate-600 tabular-nums dark:border-slate-800 dark:text-slate-400"
                            >
                                <span>
                                    <strong
                                        class="text-slate-900 dark:text-slate-200"
                                    >
                                        {{
                                            formatInteger(
                                                financialSummary.pdpTotal,
                                            )
                                        }}
                                    </strong>
                                    cursos PDP
                                </span>
                                <span>
                                    {{
                                        formatInteger(
                                            financialSummary.pdpConcluidos,
                                        )
                                    }}
                                    concluidos ({{
                                        formatPercent(financialSummary.pdpTasa)
                                    }})
                                </span>
                            </div>
                        </div>

                        <!-- Tile 2: Presupuesto Ejecutado -->
                        <div
                            class="min-w-0 rounded-2xl border border-slate-200/90 bg-white p-4.5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="flex items-center justify-between gap-2 text-xs font-semibold text-slate-600 dark:text-slate-400"
                            >
                                <span>Presupuesto Ejecutado</span>
                                <span
                                    class="font-bold tabular-nums"
                                    :class="financialSummary.estadoClase"
                                >
                                    {{
                                        formatPercent(
                                            financialSummary.tasaEjecucion,
                                        )
                                    }}
                                </span>
                            </div>
                            <div
                                class="mt-2 truncate text-2xl font-extrabold text-slate-950 tabular-nums dark:text-white"
                            >
                                {{
                                    formatCurrencyPen(
                                        financialSummary.ejecutado,
                                    )
                                }}
                            </div>
                            <div class="mt-2.5 space-y-1.5">
                                <div
                                    class="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                                >
                                    <div
                                        class="h-full rounded-full transition-all duration-200"
                                        :class="financialSummary.barraColor"
                                        :style="{
                                            width: `${clampPercent(financialSummary.tasaEjecucion)}%`,
                                        }"
                                    />
                                </div>
                                <p
                                    class="text-[11px] font-semibold"
                                    :class="financialSummary.estadoClase"
                                >
                                    {{ financialSummary.estadoTexto }}
                                </p>
                            </div>
                        </div>

                        <!-- Tile 3: Saldo Presupuestal Disponible -->
                        <div
                            class="min-w-0 rounded-2xl border border-slate-200/90 bg-white p-4.5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="flex items-center justify-between gap-2 text-xs font-semibold text-slate-600 dark:text-slate-400"
                            >
                                <span>Saldo Presupuestal Disponible</span>
                                <TrendingUp
                                    class="size-4 shrink-0 text-emerald-600"
                                />
                            </div>
                            <div
                                class="mt-2 truncate text-2xl font-extrabold tabular-nums"
                                :class="
                                    financialSummary.saldo < 0
                                        ? 'text-rose-700 dark:text-rose-400'
                                        : 'text-emerald-700 dark:text-emerald-400'
                                "
                            >
                                {{ formatCurrencyPen(financialSummary.saldo) }}
                            </div>
                            <div
                                class="mt-2 flex flex-wrap items-center justify-between gap-1 border-t border-slate-100 pt-2 text-xs text-slate-600 tabular-nums dark:border-slate-800 dark:text-slate-400"
                            >
                                <span v-if="financialSummary.saldo >= 0">
                                    Disponibilidad:
                                    <strong
                                        class="text-slate-900 dark:text-slate-200"
                                    >
                                        {{
                                            formatPercent(
                                                financialSummary.disponibilidadPct,
                                            )
                                        }}
                                    </strong>
                                </span>
                                <span
                                    v-else
                                    class="font-semibold text-rose-700 dark:text-rose-400"
                                >
                                    Exceso sobre techo asignado
                                </span>
                            </div>
                        </div>

                        <!-- Tile 4: Costos Unitarios e Inversión -->
                        <div
                            class="min-w-0 rounded-2xl border border-slate-200/90 bg-white p-4.5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="flex items-center justify-between gap-2 text-xs font-semibold text-slate-600 dark:text-slate-400"
                            >
                                <span>Costos Unitarios e Inversión</span>
                                <Clock class="size-4 shrink-0 text-amber-600" />
                            </div>
                            <dl class="mt-2 space-y-1.5 text-xs tabular-nums">
                                <div
                                    class="flex items-baseline justify-between gap-2"
                                >
                                    <dt
                                        class="text-slate-600 dark:text-slate-400"
                                    >
                                        Por inscrito:
                                    </dt>
                                    <dd
                                        class="font-bold text-slate-950 dark:text-white"
                                    >
                                        {{
                                            formatCurrencyPen(
                                                financialSummary.costoParticipante,
                                            )
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-baseline justify-between gap-2"
                                >
                                    <dt
                                        class="text-slate-600 dark:text-slate-400"
                                    >
                                        Por certificado:
                                    </dt>
                                    <dd
                                        class="font-bold text-slate-950 dark:text-white"
                                    >
                                        {{
                                            formatCurrencyPen(
                                                financialSummary.costoCertificado,
                                            )
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-baseline justify-between gap-2 border-t border-slate-100 pt-1.5 dark:border-slate-800"
                                >
                                    <dt
                                        class="text-slate-600 dark:text-slate-400"
                                    >
                                        Por hora ({{
                                            formatInteger(
                                                financialSummary.horasTotales,
                                            )
                                        }}
                                        hrs):
                                    </dt>
                                    <dd
                                        class="font-bold text-[#296d88] dark:text-sky-300"
                                    >
                                        {{
                                            formatCurrencyPen(
                                                financialSummary.costoHora,
                                            )
                                        }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <!-- Desglose Financiero de 2 Columnas -->
                    <div
                        v-if="executiveAnalytics"
                        class="grid grid-cols-1 gap-5 lg:grid-cols-2"
                    >
                        <!-- Columna A: Inversión y Frecuencia por Categoría PDP -->
                        <div
                            class="min-w-0 rounded-2xl border border-slate-200/90 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="border-b border-slate-200/80 pb-3 dark:border-slate-800"
                            >
                                <h3
                                    class="text-base font-bold text-slate-950 dark:text-white"
                                >
                                    Inversión y Frecuencia por Categoría PDP
                                </h3>
                                <p
                                    class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                                >
                                    Distribución de capacitaciones y gasto
                                    ejecutado según clasificación SERVIR.
                                </p>
                            </div>

                            <div
                                v-if="
                                    executiveAnalytics.distribuciones
                                        .categorias_pdp.length > 0
                                "
                                class="mt-4 space-y-3"
                            >
                                <div
                                    v-for="cat in executiveAnalytics
                                        .distribuciones.categorias_pdp"
                                    :key="cat.clave"
                                    class="space-y-1.5"
                                >
                                    <div
                                        class="flex flex-wrap items-baseline justify-between gap-2 text-xs"
                                    >
                                        <span
                                            class="min-w-0 flex-1 truncate font-semibold text-slate-900 dark:text-slate-100"
                                            :title="cat.etiqueta"
                                        >
                                            {{ cat.etiqueta }}
                                        </span>
                                        <span
                                            class="shrink-0 text-slate-600 tabular-nums dark:text-slate-400"
                                        >
                                            {{ formatInteger(cat.total) }}
                                            cursos •
                                            <strong
                                                class="text-slate-950 dark:text-white"
                                            >
                                                {{
                                                    formatCurrencyPen(
                                                        cat.secundario,
                                                    )
                                                }}
                                            </strong>
                                            ({{
                                                formatPercent(cat.porcentaje)
                                            }})
                                        </span>
                                    </div>
                                    <div
                                        class="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                                    >
                                        <div
                                            class="h-full rounded-full bg-[#3484a5]"
                                            :style="{
                                                width: `${clampPercent(cat.porcentaje)}%`,
                                            }"
                                        />
                                    </div>
                                </div>
                            </div>

                            <div
                                v-else
                                class="mt-4 rounded-xl border border-slate-200/80 bg-slate-50/70 p-5 text-center text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-950/50 dark:text-slate-400"
                            >
                                Aún no se registran capacitaciones con categoría
                                PDP asignada.
                            </div>
                        </div>

                        <!-- Columna B: Frecuencia por Modalidad y Tipo de Capacitación -->
                        <div
                            class="min-w-0 space-y-5 rounded-2xl border border-slate-200/90 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="border-b border-slate-200/80 pb-3 dark:border-slate-800"
                            >
                                <h3
                                    class="text-base font-bold text-slate-950 dark:text-white"
                                >
                                    Frecuencia por Modalidad y Tipo de
                                    Capacitación
                                </h3>
                                <p
                                    class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                                >
                                    Carga lectiva por formato de dictado y
                                    ejecución interna o externa.
                                </p>
                            </div>

                            <!-- Modalidades -->
                            <div class="space-y-2.5">
                                <div
                                    class="text-xs font-bold text-slate-700 dark:text-slate-300"
                                >
                                    Modalidad de dictado
                                </div>
                                <div
                                    v-if="
                                        executiveAnalytics.distribuciones
                                            .modalidades.length > 0
                                    "
                                    class="space-y-2.5"
                                >
                                    <div
                                        v-for="mod in executiveAnalytics
                                            .distribuciones.modalidades"
                                        :key="mod.clave"
                                        class="space-y-1"
                                    >
                                        <div
                                            class="flex flex-wrap items-baseline justify-between gap-2 text-xs"
                                        >
                                            <span
                                                class="font-semibold text-slate-900 dark:text-slate-100"
                                            >
                                                {{ mod.etiqueta }}
                                            </span>
                                            <span
                                                class="text-slate-600 tabular-nums dark:text-slate-400"
                                            >
                                                <strong
                                                    class="text-slate-950 dark:text-white"
                                                >
                                                    {{
                                                        formatInteger(mod.total)
                                                    }}
                                                </strong>
                                                cursos •
                                                {{
                                                    formatInteger(
                                                        mod.secundario,
                                                    )
                                                }}
                                                hrs ({{
                                                    formatPercent(
                                                        mod.porcentaje,
                                                    )
                                                }})
                                            </span>
                                        </div>
                                        <div
                                            class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                                        >
                                            <div
                                                class="h-full rounded-full bg-emerald-600"
                                                :style="{
                                                    width: `${clampPercent(mod.porcentaje)}%`,
                                                }"
                                            />
                                        </div>
                                    </div>
                                </div>
                                <p
                                    v-else
                                    class="text-xs text-slate-500 dark:text-slate-400"
                                >
                                    Sin registros de modalidad disponibles.
                                </p>
                            </div>

                            <!-- Tipos de Curso (Interno / Externo) -->
                            <div
                                class="space-y-2.5 border-t border-slate-200/80 pt-3.5 dark:border-slate-800"
                            >
                                <div
                                    class="text-xs font-bold text-slate-700 dark:text-slate-300"
                                >
                                    Tipo de gestión académica
                                </div>
                                <div
                                    v-if="
                                        executiveAnalytics.distribuciones
                                            .tipos_curso.length > 0
                                    "
                                    class="grid grid-cols-1 gap-2.5 sm:grid-cols-2"
                                >
                                    <div
                                        v-for="tipo in executiveAnalytics
                                            .distribuciones.tipos_curso"
                                        :key="tipo.clave"
                                        class="rounded-xl border border-slate-200/90 bg-slate-50/80 p-3 dark:border-slate-800 dark:bg-slate-950/60"
                                    >
                                        <div
                                            class="flex items-center justify-between gap-2 text-xs"
                                        >
                                            <span
                                                class="font-bold text-slate-900 dark:text-white"
                                            >
                                                {{ tipo.etiqueta }}
                                            </span>
                                            <span
                                                class="font-semibold text-[#296d88] tabular-nums dark:text-sky-300"
                                            >
                                                {{
                                                    formatPercent(
                                                        tipo.porcentaje,
                                                    )
                                                }}
                                            </span>
                                        </div>
                                        <div
                                            class="mt-1 flex flex-wrap items-baseline justify-between gap-1 text-xs text-slate-600 tabular-nums dark:text-slate-400"
                                        >
                                            <span>
                                                <strong
                                                    class="text-slate-950 dark:text-white"
                                                >
                                                    {{
                                                        formatInteger(
                                                            tipo.total,
                                                        )
                                                    }}
                                                </strong>
                                                cursos
                                            </span>
                                            <span class="font-semibold">
                                                {{
                                                    formatCurrencyPen(
                                                        tipo.secundario,
                                                    )
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <p
                                    v-else
                                    class="text-xs text-slate-500 dark:text-slate-400"
                                >
                                    Sin clasificación por tipo registrada.
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ======================================================== -->
                <!-- SECCIÓN 4: ESTADOS, ASISTENCIA Y EMBUDO ACADÉMICO (2x2)  -->
                <!-- ======================================================== -->
                <section
                    v-if="executiveAnalytics && reportMetrics"
                    class="space-y-5"
                    data-test="panel-seccion-analitica-academica"
                >
                    <div>
                        <h2
                            class="text-lg font-extrabold tracking-tight text-slate-950 sm:text-xl dark:text-white"
                        >
                            Estados, Frecuencias de Asistencia y Embudo
                            Académico
                        </h2>
                        <p
                            class="mt-0.5 text-xs text-slate-600 sm:text-sm dark:text-slate-400"
                        >
                            Conversión desde la oferta de vacantes hasta la
                            certificación digital, control de actas, marcas de
                            asistencia y cobertura laboral.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                        <!-- 4.1 Embudo de Rendimiento Académico -->
                        <div
                            class="flex min-w-0 flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div>
                                <div
                                    class="border-b border-slate-200/80 pb-3 dark:border-slate-800"
                                >
                                    <h3
                                        class="text-base font-bold text-slate-950 dark:text-white"
                                    >
                                        Embudo de Rendimiento Académico
                                    </h3>
                                    <p
                                        class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                                    >
                                        Progresión de participantes hasta la
                                        emisión del certificado verificable.
                                    </p>
                                </div>

                                <div class="mt-4 space-y-3">
                                    <div
                                        v-for="stage in academicFunnelRows"
                                        :key="stage.clave"
                                        class="space-y-1"
                                    >
                                        <div
                                            class="flex flex-wrap items-baseline justify-between gap-2 text-xs"
                                        >
                                            <span
                                                class="font-semibold text-slate-900 dark:text-slate-100"
                                            >
                                                {{ stage.etiqueta }}
                                            </span>
                                            <span
                                                class="text-slate-600 tabular-nums dark:text-slate-400"
                                            >
                                                <strong
                                                    class="text-sm font-extrabold text-slate-950 dark:text-white"
                                                >
                                                    {{
                                                        formatInteger(
                                                            stage.cantidad,
                                                        )
                                                    }}
                                                </strong>
                                                <span
                                                    class="ml-1.5 text-[11px]"
                                                >
                                                    ({{
                                                        stage.conversionTexto
                                                    }})
                                                </span>
                                            </span>
                                        </div>
                                        <div
                                            class="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                                        >
                                            <div
                                                class="h-full rounded-full transition-all duration-200"
                                                :class="stage.colorBarra"
                                                :style="{
                                                    width: `${stage.anchoPct}%`,
                                                }"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="mt-5 grid grid-cols-3 gap-2.5 border-t border-slate-200/80 pt-3.5 text-xs tabular-nums dark:border-slate-800"
                            >
                                <div
                                    class="rounded-xl bg-slate-50/90 p-2.5 dark:bg-slate-950/60"
                                >
                                    <div
                                        class="text-[11px] text-slate-500 dark:text-slate-400"
                                    >
                                        Promedio vigesimal
                                    </div>
                                    <div
                                        class="mt-0.5 text-base font-extrabold text-slate-950 dark:text-white"
                                    >
                                        {{
                                            Number(
                                                executiveAnalytics
                                                    .calidad_academica
                                                    .promedio_nota_final || 0,
                                            ).toFixed(2)
                                        }}
                                        <span
                                            class="text-xs font-normal text-slate-500"
                                            >/ 20</span
                                        >
                                    </div>
                                </div>
                                <div
                                    class="rounded-xl bg-slate-50/90 p-2.5 dark:bg-slate-950/60"
                                >
                                    <div
                                        class="text-[11px] text-slate-500 dark:text-slate-400"
                                    >
                                        Tasa de aprobación
                                    </div>
                                    <div
                                        class="mt-0.5 text-base font-extrabold text-emerald-700 dark:text-emerald-400"
                                    >
                                        {{
                                            formatPercent(
                                                reportMetrics.approvalRate,
                                            )
                                        }}
                                    </div>
                                </div>
                                <div
                                    class="rounded-xl bg-slate-50/90 p-2.5 dark:bg-slate-950/60"
                                >
                                    <div
                                        class="text-[11px] text-slate-500 dark:text-slate-400"
                                    >
                                        Bajas / cancelados
                                    </div>
                                    <div
                                        class="mt-0.5 text-base font-extrabold text-slate-900 dark:text-white"
                                    >
                                        {{
                                            formatInteger(
                                                executiveAnalytics.embudo
                                                    .cancelados,
                                            )
                                        }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4.2 Estados de Capacitación y Control de Actas -->
                        <div
                            class="flex min-w-0 flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div>
                                <div
                                    class="border-b border-slate-200/80 pb-3 dark:border-slate-800"
                                >
                                    <h3
                                        class="text-base font-bold text-slate-950 dark:text-white"
                                    >
                                        Estados de Capacitación y Control de
                                        Actas
                                    </h3>
                                    <p
                                        class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                                    >
                                        Ciclo operativo de cursos, cierre formal
                                        de actas, recursos y comunicaciones.
                                    </p>
                                </div>

                                <!-- Barra segmentada de estados -->
                                <div class="mt-4 space-y-3">
                                    <div
                                        class="flex h-2.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                                    >
                                        <div
                                            v-for="st in courseStatusDistribution"
                                            :key="st.clave"
                                            class="h-full transition-all duration-200"
                                            :class="st.colorBarra"
                                            :style="{
                                                width: `${st.porcentaje}%`,
                                            }"
                                            :title="`${st.etiqueta}: ${st.cantidad} (${st.porcentaje}%)`"
                                        />
                                    </div>

                                    <div
                                        class="divide-y divide-slate-200/80 rounded-xl border border-slate-200/90 dark:divide-slate-800 dark:border-slate-800"
                                    >
                                        <div
                                            v-for="st in courseStatusDistribution"
                                            :key="st.clave"
                                            class="flex items-center justify-between gap-2 px-3.5 py-2.5 text-xs"
                                        >
                                            <span
                                                class="inline-flex items-center gap-2 font-semibold text-slate-900 dark:text-slate-100"
                                            >
                                                <span
                                                    class="size-2 shrink-0 rounded-full"
                                                    :class="st.colorPunto"
                                                />
                                                <span>{{ st.etiqueta }}</span>
                                            </span>
                                            <span
                                                class="text-slate-600 tabular-nums dark:text-slate-400"
                                            >
                                                <strong
                                                    class="font-extrabold text-slate-950 dark:text-white"
                                                >
                                                    {{
                                                        formatInteger(
                                                            st.cantidad,
                                                        )
                                                    }}
                                                </strong>
                                                ({{
                                                    formatPercent(
                                                        st.porcentaje,
                                                    )
                                                }})
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Indicadores de Control Académico -->
                            <div
                                class="mt-5 grid grid-cols-2 gap-2.5 border-t border-slate-200/80 pt-3.5 text-xs tabular-nums sm:grid-cols-4 dark:border-slate-800"
                            >
                                <div
                                    class="rounded-xl bg-slate-50/90 p-2.5 dark:bg-slate-950/60"
                                >
                                    <div
                                        class="text-[11px] text-slate-500 dark:text-slate-400"
                                    >
                                        Actas cerradas
                                    </div>
                                    <div
                                        class="mt-0.5 text-base font-extrabold text-emerald-700 dark:text-emerald-400"
                                    >
                                        {{
                                            formatInteger(
                                                executiveAnalytics
                                                    .calidad_academica
                                                    .actas_cerradas,
                                            )
                                        }}
                                    </div>
                                </div>
                                <div
                                    class="rounded-xl bg-slate-50/90 p-2.5 dark:bg-slate-950/60"
                                >
                                    <div
                                        class="text-[11px] text-slate-500 dark:text-slate-400"
                                    >
                                        Actas abiertas
                                    </div>
                                    <div
                                        class="mt-0.5 text-base font-extrabold text-amber-700 dark:text-amber-400"
                                    >
                                        {{
                                            formatInteger(
                                                executiveAnalytics
                                                    .calidad_academica
                                                    .actas_pendientes,
                                            )
                                        }}
                                    </div>
                                </div>
                                <div
                                    class="rounded-xl bg-slate-50/90 p-2.5 dark:bg-slate-950/60"
                                >
                                    <div
                                        class="text-[11px] text-slate-500 dark:text-slate-400"
                                    >
                                        Materiales
                                    </div>
                                    <div
                                        class="mt-0.5 text-base font-extrabold text-slate-950 dark:text-white"
                                    >
                                        {{
                                            formatInteger(
                                                executiveAnalytics
                                                    .calidad_academica
                                                    .total_materiales,
                                            )
                                        }}
                                    </div>
                                </div>
                                <div
                                    class="rounded-xl bg-slate-50/90 p-2.5 dark:bg-slate-950/60"
                                >
                                    <div
                                        class="text-[11px] text-slate-500 dark:text-slate-400"
                                    >
                                        Avisos enviados
                                    </div>
                                    <div
                                        class="mt-0.5 text-base font-extrabold text-slate-950 dark:text-white"
                                    >
                                        {{
                                            formatInteger(
                                                executiveAnalytics
                                                    .calidad_academica
                                                    .total_avisos,
                                            )
                                        }}
                                    </div>
                                    <div
                                        class="truncate text-[10px] text-slate-500"
                                    >
                                        {{
                                            formatInteger(
                                                executiveAnalytics
                                                    .calidad_academica
                                                    .total_destinatarios_avisos,
                                            )
                                        }}
                                        envíos
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4.3 Frecuencia de Estados de Asistencia -->
                        <div
                            class="flex min-w-0 flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div>
                                <div
                                    class="border-b border-slate-200/80 pb-3 dark:border-slate-800"
                                >
                                    <h3
                                        class="text-base font-bold text-slate-950 dark:text-white"
                                    >
                                        Frecuencia de Estados de Asistencia
                                    </h3>
                                    <p
                                        class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                                    >
                                        Desglose de marcas registradas por
                                        sesión (QR, credencial y kiosco DNI).
                                    </p>
                                </div>

                                <div class="mt-4 space-y-3">
                                    <div
                                        class="flex h-2.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                                    >
                                        <div
                                            v-for="att in attendanceStatusBreakdown.filas"
                                            :key="att.clave"
                                            class="h-full transition-all duration-200"
                                            :class="att.colorBarra"
                                            :style="{
                                                width: `${att.porcentaje}%`,
                                            }"
                                            :title="`${att.etiqueta}: ${att.cantidad} (${att.porcentaje}%)`"
                                        />
                                    </div>

                                    <div
                                        class="overflow-hidden rounded-xl border border-slate-200/90 dark:border-slate-800"
                                    >
                                        <table class="w-full text-left text-xs">
                                            <thead
                                                class="border-b border-slate-200/90 bg-slate-50/90 text-slate-600 dark:border-slate-800 dark:bg-slate-950/60 dark:text-slate-400"
                                            >
                                                <tr>
                                                    <th
                                                        class="px-3 py-2 font-semibold"
                                                    >
                                                        Estado de marca
                                                    </th>
                                                    <th
                                                        class="px-3 py-2 text-right font-semibold"
                                                    >
                                                        Registros
                                                    </th>
                                                    <th
                                                        class="px-3 py-2 text-right font-semibold"
                                                    >
                                                        Frecuencia
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody
                                                class="divide-y divide-slate-200/80 dark:divide-slate-800"
                                            >
                                                <tr
                                                    v-for="att in attendanceStatusBreakdown.filas"
                                                    :key="att.clave"
                                                >
                                                    <td class="px-3 py-2">
                                                        <div
                                                            class="flex items-center gap-2 font-semibold text-slate-900 dark:text-slate-100"
                                                        >
                                                            <span
                                                                class="size-2 shrink-0 rounded-full"
                                                                :class="
                                                                    att.colorPunto
                                                                "
                                                            />
                                                            <span>{{
                                                                att.etiqueta
                                                            }}</span>
                                                        </div>
                                                        <div
                                                            class="pl-4 text-[11px] text-slate-500 tabular-nums dark:text-slate-400"
                                                        >
                                                            {{ att.detalle }}
                                                        </div>
                                                    </td>
                                                    <td
                                                        class="px-3 py-2 text-right font-bold text-slate-950 tabular-nums dark:text-white"
                                                    >
                                                        {{
                                                            formatInteger(
                                                                att.cantidad,
                                                            )
                                                        }}
                                                    </td>
                                                    <td
                                                        class="px-3 py-2 text-right text-slate-600 tabular-nums dark:text-slate-400"
                                                    >
                                                        {{
                                                            formatPercent(
                                                                att.porcentaje,
                                                            )
                                                        }}
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="mt-5 grid grid-cols-2 gap-2.5 border-t border-slate-200/80 pt-3.5 text-xs tabular-nums dark:border-slate-800"
                            >
                                <div
                                    class="rounded-xl bg-slate-50/90 p-2.5 dark:bg-slate-950/60"
                                >
                                    <div
                                        class="text-[11px] text-slate-500 dark:text-slate-400"
                                    >
                                        Asistencia promedio global
                                    </div>
                                    <div
                                        class="mt-0.5 text-base font-extrabold text-[#296d88] dark:text-sky-300"
                                    >
                                        {{
                                            formatPercent(
                                                reportMetrics.averageAttendanceRate,
                                            )
                                        }}
                                    </div>
                                </div>
                                <div
                                    class="rounded-xl bg-slate-50/90 p-2.5 dark:bg-slate-950/60"
                                >
                                    <div
                                        class="text-[11px] text-slate-500 dark:text-slate-400"
                                    >
                                        Permanencia efectiva
                                    </div>
                                    <div
                                        class="mt-0.5 text-base font-extrabold text-slate-950 dark:text-white"
                                    >
                                        {{
                                            Number(
                                                executiveAnalytics
                                                    .calidad_academica
                                                    .horas_permanencia_efectiva ||
                                                    0,
                                            ).toLocaleString('es-PE', {
                                                maximumFractionDigits: 1,
                                            })
                                        }}
                                        hrs
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4.4 Frecuencia por Unidad Orgánica y Régimen Laboral -->
                        <div
                            class="min-w-0 space-y-4 rounded-2xl border border-slate-200/90 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="border-b border-slate-200/80 pb-3 dark:border-slate-800"
                            >
                                <h3
                                    class="text-base font-bold text-slate-950 dark:text-white"
                                >
                                    Frecuencia por Unidad Orgánica y Régimen
                                    Laboral
                                </h3>
                                <p
                                    class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                                >
                                    Participación municipal y alcance de
                                    certificación por área y vínculo laboral.
                                </p>
                            </div>

                            <!-- Top Unidades Orgánicas -->
                            <div class="space-y-2.5">
                                <div
                                    class="text-xs font-bold text-slate-700 dark:text-slate-300"
                                >
                                    Principales unidades orgánicas
                                </div>
                                <div
                                    v-if="
                                        executiveAnalytics.distribuciones
                                            .unidades_organicas.length > 0
                                    "
                                    class="space-y-2.5"
                                >
                                    <div
                                        v-for="unit in executiveAnalytics
                                            .distribuciones.unidades_organicas"
                                        :key="unit.clave"
                                        class="space-y-1"
                                    >
                                        <div
                                            class="flex flex-wrap items-baseline justify-between gap-2 text-xs"
                                        >
                                            <span
                                                class="min-w-0 flex-1 truncate font-semibold text-slate-900 dark:text-slate-100"
                                                :title="unit.etiqueta"
                                            >
                                                {{ unit.etiqueta }}
                                            </span>
                                            <span
                                                class="shrink-0 text-slate-600 tabular-nums dark:text-slate-400"
                                            >
                                                <strong
                                                    class="text-slate-950 dark:text-white"
                                                >
                                                    {{
                                                        formatInteger(
                                                            unit.total,
                                                        )
                                                    }}
                                                </strong>
                                                inscr. •
                                                {{
                                                    formatInteger(
                                                        unit.secundario,
                                                    )
                                                }}
                                                cert. ({{
                                                    formatPercent(
                                                        unit.porcentaje,
                                                    )
                                                }})
                                            </span>
                                        </div>
                                        <div
                                            class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                                        >
                                            <div
                                                class="h-full rounded-full bg-[#3484a5]"
                                                :style="{
                                                    width: `${clampPercent(unit.porcentaje)}%`,
                                                }"
                                            />
                                        </div>
                                    </div>
                                </div>
                                <p
                                    v-else
                                    class="text-xs text-slate-500 dark:text-slate-400"
                                >
                                    Sin inscripciones agrupadas por unidad
                                    orgánica.
                                </p>
                            </div>

                            <!-- Régimen Laboral -->
                            <div
                                class="space-y-2.5 border-t border-slate-200/80 pt-3.5 dark:border-slate-800"
                            >
                                <div
                                    class="text-xs font-bold text-slate-700 dark:text-slate-300"
                                >
                                    Distribución por régimen laboral
                                </div>
                                <div
                                    v-if="
                                        executiveAnalytics.distribuciones
                                            .regimenes_laborales.length > 0
                                    "
                                    class="overflow-x-auto rounded-xl border border-slate-200/90 dark:border-slate-800"
                                >
                                    <table class="w-full text-left text-xs">
                                        <thead
                                            class="border-b border-slate-200/90 bg-slate-50/90 text-slate-600 dark:border-slate-800 dark:bg-slate-950/60 dark:text-slate-400"
                                        >
                                            <tr>
                                                <th
                                                    class="px-3 py-1.5 font-semibold"
                                                >
                                                    Régimen
                                                </th>
                                                <th
                                                    class="px-3 py-1.5 text-right font-semibold"
                                                >
                                                    Inscritos
                                                </th>
                                                <th
                                                    class="px-3 py-1.5 text-right font-semibold"
                                                >
                                                    Cert.
                                                </th>
                                                <th
                                                    class="px-3 py-1.5 text-right font-semibold"
                                                >
                                                    %
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody
                                            class="divide-y divide-slate-200/80 dark:divide-slate-800"
                                        >
                                            <tr
                                                v-for="reg in executiveAnalytics
                                                    .distribuciones
                                                    .regimenes_laborales"
                                                :key="reg.clave"
                                            >
                                                <td
                                                    class="px-3 py-2 font-semibold text-slate-900 dark:text-slate-100"
                                                >
                                                    {{ reg.etiqueta }}
                                                </td>
                                                <td
                                                    class="px-3 py-2 text-right font-bold text-slate-950 tabular-nums dark:text-white"
                                                >
                                                    {{
                                                        formatInteger(reg.total)
                                                    }}
                                                </td>
                                                <td
                                                    class="px-3 py-2 text-right text-emerald-700 tabular-nums dark:text-emerald-400"
                                                >
                                                    {{
                                                        formatInteger(
                                                            reg.secundario,
                                                        )
                                                    }}
                                                </td>
                                                <td
                                                    class="px-3 py-2 text-right text-slate-600 tabular-nums dark:text-slate-400"
                                                >
                                                    {{
                                                        formatPercent(
                                                            reg.porcentaje,
                                                        )
                                                    }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <p
                                    v-else
                                    class="text-xs text-slate-500 dark:text-slate-400"
                                >
                                    Sin datos de régimen laboral registrados.
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Respaldo compacto si reportMetrics llega sin analitica_ejecutiva -->
                <section
                    v-else-if="reportMetrics"
                    class="rounded-2xl border border-slate-200/90 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                >
                    <div
                        class="border-b border-slate-200/80 pb-3 dark:border-slate-800"
                    >
                        <h2
                            class="text-base font-bold text-slate-950 sm:text-lg dark:text-white"
                        >
                            Indicadores Académicos y de Certificación
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Resumen consolidado de matrículas, asistencia,
                            aprobación y certificados digitales.
                        </p>
                    </div>
                    <div
                        class="grid grid-cols-1 gap-4 pt-4 sm:grid-cols-2 lg:grid-cols-4"
                    >
                        <div
                            class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 tabular-nums dark:border-slate-800 dark:bg-slate-950/60"
                        >
                            <div class="text-xs font-medium text-slate-500">
                                Participantes inscritos
                            </div>
                            <div
                                class="mt-1 text-2xl font-extrabold text-slate-950 dark:text-white"
                            >
                                {{
                                    formatInteger(
                                        reportMetrics.totalParticipants,
                                    )
                                }}
                            </div>
                            <div class="mt-0.5 text-xs text-slate-500">
                                {{
                                    formatInteger(
                                        reportMetrics.uniqueParticipants,
                                    )
                                }}
                                personas únicas
                            </div>
                        </div>
                        <div
                            class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 tabular-nums dark:border-slate-800 dark:bg-slate-950/60"
                        >
                            <div class="text-xs font-medium text-slate-500">
                                Asistencia promedio
                            </div>
                            <div
                                class="mt-1 text-2xl font-extrabold text-[#3484a5] dark:text-sky-300"
                            >
                                {{
                                    formatPercent(
                                        reportMetrics.averageAttendanceRate,
                                    )
                                }}
                            </div>
                            <div class="mt-0.5 text-xs text-slate-500">
                                {{
                                    formatInteger(
                                        reportMetrics.countedAttendances,
                                    )
                                }}
                                marcas válidas
                            </div>
                        </div>
                        <div
                            class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 tabular-nums dark:border-slate-800 dark:bg-slate-950/60"
                        >
                            <div class="text-xs font-medium text-slate-500">
                                Tasa de aprobación
                            </div>
                            <div
                                class="mt-1 text-2xl font-extrabold text-emerald-700 dark:text-emerald-400"
                            >
                                {{ formatPercent(reportMetrics.approvalRate) }}
                            </div>
                            <div class="mt-0.5 text-xs text-slate-500">
                                {{ formatInteger(reportMetrics.approvedCount) }}
                                aprob. /
                                {{
                                    formatInteger(reportMetrics.reprobadoCount)
                                }}
                                reprob.
                            </div>
                        </div>
                        <div
                            class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 tabular-nums dark:border-slate-800 dark:bg-slate-950/60"
                        >
                            <div class="text-xs font-medium text-slate-500">
                                Certificados emitidos
                            </div>
                            <div
                                class="mt-1 text-2xl font-extrabold text-amber-600 dark:text-amber-400"
                            >
                                {{
                                    formatInteger(
                                        reportMetrics.certificatesIssued,
                                    )
                                }}
                            </div>
                            <div class="mt-0.5 text-xs text-slate-500">
                                Verificables con QR
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ======================================================== -->
                <!-- SECCIÓN 5: TABLA MAESTRA DE CAPACITACIONES Y PRESUPUESTO -->
                <!-- ======================================================== -->
                <section
                    v-if="executiveAnalytics"
                    class="space-y-4"
                    data-test="panel-tabla-maestra-cursos"
                >
                    <div
                        class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between"
                    >
                        <div>
                            <h2
                                class="text-lg font-extrabold tracking-tight text-slate-950 sm:text-xl dark:text-white"
                            >
                                Tabla Maestra de Capacitaciones, Ocupación y
                                Presupuesto
                            </h2>
                            <p
                                class="mt-0.5 text-xs text-slate-600 sm:text-sm dark:text-slate-400"
                            >
                                Control operativo de aforo, certificación,
                                ejecución presupuestal (S/) y acceso directo al
                                aula, QR y acta oficial.
                            </p>
                        </div>
                        <div
                            class="text-xs font-semibold text-slate-600 tabular-nums dark:text-slate-400"
                        >
                            Mostrando
                            <strong class="text-slate-950 dark:text-white">
                                {{
                                    formatInteger(filteredMasterCourses.length)
                                }}
                            </strong>
                            de
                            {{
                                formatInteger(
                                    executiveAnalytics.finanzas.cursos_tabla
                                        .length,
                                )
                            }}
                            capacitaciones
                        </div>
                    </div>

                    <div
                        class="rounded-2xl border border-slate-200/90 bg-white dark:border-slate-800 dark:bg-slate-900"
                    >
                        <!-- Barra de herramientas interactiva -->
                        <div
                            class="flex flex-col gap-3 border-b border-slate-200/90 bg-slate-50/70 p-4 sm:flex-row sm:flex-wrap lg:items-center dark:border-slate-800 dark:bg-slate-950/50"
                        >
                            <div class="relative min-w-0 flex-1 sm:min-w-64">
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                                />
                                <Input
                                    v-model="tableSearchQuery"
                                    type="search"
                                    aria-label="Buscar por código, PDP, título o docente"
                                    placeholder="Código, PDP, título o docente..."
                                    class="h-9 rounded-xl border-slate-200 bg-white pr-8 pl-9 text-xs sm:text-sm dark:border-slate-700 dark:bg-slate-900"
                                />
                                <button
                                    v-if="tableSearchQuery.length > 0"
                                    type="button"
                                    aria-label="Limpiar búsqueda"
                                    @click="tableSearchQuery = ''"
                                    class="absolute top-1/2 right-2.5 -translate-y-1/2 cursor-pointer rounded p-0.5 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200"
                                >
                                    <X class="size-3.5" />
                                </button>
                            </div>

                            <div
                                class="grid grid-cols-1 gap-2.5 min-[460px]:grid-cols-3 sm:flex sm:flex-wrap sm:items-center"
                            >
                                <Select v-model="tableStatusFilter">
                                    <SelectTrigger
                                        aria-label="Filtrar por estado"
                                        class="w-full bg-white text-xs sm:w-40 dark:bg-slate-900"
                                    >
                                        <SelectValue
                                            placeholder="Estado: Todos"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="todos">
                                            Estado: Todos
                                        </SelectItem>
                                        <SelectItem value="abierto">
                                            Abierto
                                        </SelectItem>
                                        <SelectItem value="en_curso">
                                            En Curso
                                        </SelectItem>
                                        <SelectItem value="concluido">
                                            Concluido
                                        </SelectItem>
                                        <SelectItem value="cancelado">
                                            Cancelado
                                        </SelectItem>
                                    </SelectContent>
                                </Select>

                                <Select v-model="tableModalityFilter">
                                    <SelectTrigger
                                        aria-label="Filtrar por modalidad"
                                        class="w-full bg-white text-xs sm:w-42 dark:bg-slate-900"
                                    >
                                        <SelectValue
                                            placeholder="Modalidad: Todas"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="todas">
                                            Modalidad: Todas
                                        </SelectItem>
                                        <SelectItem value="presencial">
                                            Presencial
                                        </SelectItem>
                                        <SelectItem value="virtual">
                                            Virtual
                                        </SelectItem>
                                        <SelectItem value="hibrido">
                                            Híbrido
                                        </SelectItem>
                                    </SelectContent>
                                </Select>

                                <Select v-model="tableSortBy">
                                    <SelectTrigger
                                        aria-label="Ordenar capacitaciones"
                                        class="w-full bg-white text-xs sm:w-48 dark:bg-slate-900"
                                    >
                                        <SelectValue
                                            placeholder="Orden: Recientes"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="recientes">
                                            Orden: Recientes
                                        </SelectItem>
                                        <SelectItem value="presupuesto">
                                            Mayor Presupuesto
                                        </SelectItem>
                                        <SelectItem value="ocupacion">
                                            Mayor Ocupación
                                        </SelectItem>
                                        <SelectItem value="certificados">
                                            Más Certificados
                                        </SelectItem>
                                    </SelectContent>
                                </Select>

                                <Button
                                    v-if="hasActiveTableFilters"
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="resetTableFilters"
                                    class="h-9 cursor-pointer text-xs font-semibold text-slate-600 hover:text-slate-950 dark:text-slate-300 dark:hover:text-white"
                                >
                                    <RotateCcw class="mr-1 size-3.5" />
                                    Restablecer
                                </Button>
                            </div>
                        </div>

                        <!-- Estado vacío cuando aún no hay capacitaciones -->
                        <div
                            v-if="
                                executiveAnalytics.finanzas.cursos_tabla
                                    .length === 0
                            "
                            class="space-y-3 p-10 text-center"
                        >
                            <div
                                class="mx-auto flex size-12 items-center justify-center rounded-full bg-sky-100 text-[#296d88] dark:bg-[#153542] dark:text-sky-300"
                            >
                                <BookOpen class="size-6" />
                            </div>
                            <h3
                                class="text-sm font-bold text-slate-950 dark:text-white"
                            >
                                Aún no se han registrado capacitaciones en tu
                                alcance
                            </h3>
                            <p
                                class="mx-auto max-w-md text-xs text-slate-600 dark:text-slate-400"
                            >
                                Registra una nueva capacitación vinculada al
                                Plan de Desarrollo de Personas para supervisar
                                vacantes, asistencia QR, actas y presupuesto.
                            </p>
                            <Button
                                as-child
                                size="sm"
                                class="mt-1 bg-[#3484a5] text-xs font-bold text-white hover:bg-[#153542]"
                            >
                                <Link href="/cursos/crear">
                                    <Plus class="mr-1.5 size-3.5" />
                                    Crear Primera Capacitación
                                </Link>
                            </Button>
                        </div>

                        <!-- Estado vacío por filtros activos -->
                        <div
                            v-else-if="filteredMasterCourses.length === 0"
                            class="space-y-2.5 p-10 text-center"
                        >
                            <h3
                                class="text-sm font-bold text-slate-950 dark:text-white"
                            >
                                Ninguna capacitación coincide con los filtros
                                aplicados
                            </h3>
                            <p
                                class="mx-auto max-w-md text-xs text-slate-600 dark:text-slate-400"
                            >
                                Ajusta el término de búsqueda o restablece los
                                selectores de estado y modalidad para ver todo
                                el padrón.
                            </p>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="resetTableFilters"
                                class="mt-1 cursor-pointer text-xs font-bold"
                            >
                                <RotateCcw class="mr-1.5 size-3.5" />
                                Mostrar todas las capacitaciones
                            </Button>
                        </div>

                        <template v-else>
                            <!-- TABLA ESCRITORIO -->
                            <div class="hidden overflow-x-auto xl:block">
                                <table class="w-full text-left text-xs">
                                    <thead
                                        class="border-b border-slate-200/90 bg-slate-50/90 text-slate-600 dark:border-slate-800 dark:bg-slate-950/60 dark:text-slate-400"
                                    >
                                        <tr>
                                            <th
                                                class="px-3 py-3 font-semibold whitespace-nowrap"
                                            >
                                                Código / PDP
                                            </th>
                                            <th class="px-3 py-3 font-semibold">
                                                Capacitación y Docente
                                            </th>
                                            <th
                                                class="px-3 py-3 font-semibold whitespace-nowrap"
                                            >
                                                Estado / Modalidad
                                            </th>
                                            <th
                                                class="px-3 py-3 font-semibold whitespace-nowrap"
                                            >
                                                Aforo y Ocupación
                                            </th>
                                            <th
                                                class="px-3 py-3 text-right font-semibold whitespace-nowrap"
                                            >
                                                Aprob. / Cert.
                                            </th>
                                            <th
                                                class="px-3 py-3 text-right font-semibold whitespace-nowrap"
                                            >
                                                Presupuesto (Ejec. / Asig.)
                                            </th>
                                            <th
                                                class="px-3 py-3 text-right font-semibold whitespace-nowrap"
                                            >
                                                Acciones
                                            </th>
                                        </tr>
                                    </thead>

                                    <tbody
                                        class="divide-y divide-slate-200/80 dark:divide-slate-800"
                                    >
                                        <tr
                                            v-for="row in filteredMasterCourses"
                                            :key="row.id"
                                            class="align-top transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                                        >
                                            <!-- Código / PDP -->
                                            <td
                                                class="px-3 py-3.5 whitespace-nowrap tabular-nums"
                                            >
                                                <div class="space-y-1">
                                                    <span
                                                        class="inline-block rounded border border-sky-200 bg-sky-50 px-2 py-0.5 font-mono text-[11px] font-bold text-sky-950 dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200"
                                                    >
                                                        {{ row.codigo }}
                                                    </span>
                                                    <div
                                                        v-if="row.codigo_pdp"
                                                        class="font-mono text-[11px] font-semibold text-slate-600 dark:text-slate-400"
                                                    >
                                                        PDP:
                                                        {{ row.codigo_pdp }}
                                                    </div>
                                                    <div
                                                        v-if="row.categoria_pdp"
                                                        class="max-w-32 truncate text-[11px] text-slate-500"
                                                        :title="
                                                            row.categoria_pdp
                                                        "
                                                    >
                                                        {{ row.categoria_pdp }}
                                                    </div>
                                                </div>
                                            </td>

                                            <!-- Capacitación y Docente -->
                                            <td
                                                class="max-w-60 min-w-44 px-3 py-3.5"
                                            >
                                                <Link
                                                    :href="`/cursos/${row.id}`"
                                                    class="line-clamp-2 font-bold text-slate-950 underline-offset-4 hover:text-[#296d88] hover:underline dark:text-white dark:hover:text-sky-300"
                                                >
                                                    {{ row.titulo }}
                                                </Link>
                                                <div
                                                    class="mt-1 truncate text-[11px] font-medium text-slate-600 dark:text-slate-400"
                                                >
                                                    Docente: {{ row.docente }}
                                                </div>
                                                <div
                                                    class="mt-0.5 text-[11px] text-slate-500 tabular-nums"
                                                >
                                                    {{
                                                        formatearRangoFechas(
                                                            row.fecha_inicio,
                                                            row.fecha_fin,
                                                            'compacto',
                                                        )
                                                    }}
                                                </div>
                                            </td>

                                            <!-- Estado / Modalidad -->
                                            <td
                                                class="px-3 py-3.5 whitespace-nowrap tabular-nums"
                                            >
                                                <div class="space-y-1">
                                                    <Badge
                                                        class="px-2 py-0.5 text-[10px]"
                                                        :class="
                                                            obtenerInsigniaEstadoCurso(
                                                                row.estado,
                                                            ).clase
                                                        "
                                                    >
                                                        {{
                                                            obtenerInsigniaEstadoCurso(
                                                                row.estado,
                                                            ).etiqueta
                                                        }}
                                                    </Badge>
                                                    <div
                                                        class="text-[11px] font-medium text-slate-700 dark:text-slate-300"
                                                    >
                                                        {{
                                                            formatModalityLabel(
                                                                row.modalidad,
                                                            )
                                                        }}
                                                        •
                                                        {{
                                                            formatCourseTypeLabel(
                                                                row.tipo_curso,
                                                            )
                                                        }}
                                                    </div>
                                                    <div
                                                        class="flex items-center gap-1.5 text-[11px] text-slate-500"
                                                    >
                                                        <span
                                                            >{{
                                                                formatInteger(
                                                                    row.horas,
                                                                )
                                                            }}
                                                            hrs •
                                                            {{
                                                                formatInteger(
                                                                    row.total_sesiones,
                                                                )
                                                            }}
                                                            ses.</span
                                                        >
                                                        <span
                                                            v-if="
                                                                row.acta_cerrada
                                                            "
                                                            class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300"
                                                        >
                                                            Acta cerrada
                                                        </span>
                                                    </div>
                                                </div>
                                            </td>

                                            <!-- Aforo y Ocupación -->
                                            <td
                                                class="min-w-28 px-3 py-3.5 whitespace-nowrap tabular-nums"
                                            >
                                                <div
                                                    class="flex items-baseline justify-between gap-2"
                                                >
                                                    <span
                                                        class="font-bold text-slate-950 dark:text-white"
                                                    >
                                                        {{
                                                            formatInteger(
                                                                row.inscritos_activos,
                                                            )
                                                        }}
                                                        /
                                                        {{
                                                            formatInteger(
                                                                row.capacidad,
                                                            )
                                                        }}
                                                    </span>
                                                    <span
                                                        class="text-[11px] font-semibold text-[#296d88] dark:text-sky-300"
                                                    >
                                                        {{
                                                            formatPercent(
                                                                row.tasa_ocupacion,
                                                            )
                                                        }}
                                                    </span>
                                                </div>
                                                <div
                                                    class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                                                >
                                                    <div
                                                        class="h-full rounded-full bg-[#3484a5]"
                                                        :style="{
                                                            width: `${clampPercent(row.tasa_ocupacion)}%`,
                                                        }"
                                                    />
                                                </div>
                                                <div
                                                    class="mt-1 text-[11px] text-slate-500"
                                                >
                                                    {{
                                                        formatInteger(
                                                            row.vacantes_disponibles,
                                                        )
                                                    }}
                                                    libres
                                                </div>
                                            </td>

                                            <!-- Aprobados / Certificados -->
                                            <td
                                                class="px-3 py-3.5 text-right whitespace-nowrap tabular-nums"
                                            >
                                                <div
                                                    class="font-bold text-slate-950 dark:text-white"
                                                >
                                                    {{
                                                        formatInteger(
                                                            row.aprobados,
                                                        )
                                                    }}
                                                    aprob.
                                                </div>
                                                <div
                                                    class="mt-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400"
                                                >
                                                    {{
                                                        formatInteger(
                                                            row.certificados,
                                                        )
                                                    }}
                                                    cert.
                                                </div>
                                            </td>

                                            <!-- Presupuesto -->
                                            <td
                                                class="px-3 py-3.5 text-right whitespace-nowrap tabular-nums"
                                            >
                                                <div
                                                    class="font-bold text-slate-950 dark:text-white"
                                                >
                                                    {{
                                                        formatCurrencyPen(
                                                            row.presupuesto_ejecutado,
                                                        )
                                                    }}
                                                </div>
                                                <div
                                                    class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400"
                                                >
                                                    de
                                                    {{
                                                        formatCurrencyPen(
                                                            row.presupuesto_asignado,
                                                        )
                                                    }}
                                                    ({{
                                                        formatPercent(
                                                            row.porcentaje_ejecucion,
                                                        )
                                                    }})
                                                </div>
                                                <div
                                                    class="mt-0.5 text-[11px] font-medium text-[#296d88] dark:text-sky-300"
                                                >
                                                    {{
                                                        formatCurrencyPen(
                                                            row.costo_por_inscrito,
                                                        )
                                                    }}
                                                    / inscr.
                                                </div>
                                            </td>

                                            <!-- Acciones -->
                                            <td
                                                class="px-3 py-3.5 text-right whitespace-nowrap"
                                            >
                                                <div
                                                    class="inline-flex items-center justify-end gap-1"
                                                >
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        title="Proyectar código QR"
                                                        class="h-8 cursor-pointer border-slate-200 px-2 text-xs font-semibold text-slate-800 hover:border-[#3484a5] hover:text-[#296d88] dark:border-slate-700 dark:text-slate-200"
                                                        @click="
                                                            openQrProjection(
                                                                row,
                                                            )
                                                        "
                                                    >
                                                        <QrCode
                                                            class="mr-1 size-3.5 text-[#3484a5]"
                                                        />
                                                        QR
                                                    </Button>
                                                    <Button
                                                        as-child
                                                        size="sm"
                                                        class="h-8 bg-[#3484a5] px-2.5 text-xs font-bold text-white hover:bg-[#153542]"
                                                    >
                                                        <Link
                                                            :href="`/cursos/${row.id}`"
                                                        >
                                                            Aula
                                                        </Link>
                                                    </Button>
                                                    <Button
                                                        v-if="
                                                            row.acta_cerrada ||
                                                            row.estado ===
                                                                'concluido'
                                                        "
                                                        as-child
                                                        size="sm"
                                                        variant="outline"
                                                        class="h-8 border-emerald-300 bg-emerald-50/70 px-2 text-xs font-bold text-emerald-900 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                                                    >
                                                        <Link
                                                            :href="`/cursos/${row.id}/reportes/acta`"
                                                        >
                                                            <FileText
                                                                class="mr-1 size-3.5"
                                                            />
                                                            Acta
                                                        </Link>
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>

                                    <!-- Pie de totales filtrados -->
                                    <tfoot
                                        class="border-t border-slate-300 bg-slate-50 font-bold text-slate-950 tabular-nums dark:border-slate-700 dark:bg-slate-950/80 dark:text-white"
                                    >
                                        <tr>
                                            <td
                                                colspan="3"
                                                class="px-3 py-3 text-xs"
                                            >
                                                Totales filtrados ({{
                                                    formatInteger(
                                                        filteredMasterCourses.length,
                                                    )
                                                }}
                                                capacitaciones)
                                            </td>
                                            <td
                                                class="px-3 py-3 whitespace-nowrap"
                                            >
                                                <div>
                                                    {{
                                                        formatInteger(
                                                            filteredTableTotals.inscritos,
                                                        )
                                                    }}
                                                    /
                                                    {{
                                                        formatInteger(
                                                            filteredTableTotals.capacidad,
                                                        )
                                                    }}
                                                    ({{
                                                        formatPercent(
                                                            filteredTableTotals.ocupacionPct,
                                                        )
                                                    }})
                                                </div>
                                            </td>
                                            <td
                                                class="px-3 py-3 text-right whitespace-nowrap"
                                            >
                                                <div>
                                                    {{
                                                        formatInteger(
                                                            filteredTableTotals.aprobados,
                                                        )
                                                    }}
                                                    aprob.
                                                </div>
                                                <div
                                                    class="text-[11px] text-emerald-700 dark:text-emerald-400"
                                                >
                                                    {{
                                                        formatInteger(
                                                            filteredTableTotals.certificados,
                                                        )
                                                    }}
                                                    cert.
                                                </div>
                                            </td>
                                            <td
                                                class="px-3 py-3 text-right whitespace-nowrap"
                                            >
                                                <div>
                                                    Ejec.:
                                                    {{
                                                        formatCurrencyPen(
                                                            filteredTableTotals.ejecutado,
                                                        )
                                                    }}
                                                </div>
                                                <div
                                                    class="text-[11px] font-semibold text-slate-600 dark:text-slate-400"
                                                >
                                                    Asig.:
                                                    {{
                                                        formatCurrencyPen(
                                                            filteredTableTotals.asignado,
                                                        )
                                                    }}
                                                </div>
                                                <div
                                                    class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400"
                                                >
                                                    Saldo:
                                                    {{
                                                        formatCurrencyPen(
                                                            filteredTableTotals.saldo,
                                                        )
                                                    }}
                                                </div>
                                            </td>
                                            <td class="px-3 py-3" />
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <!-- TARJETAS MÓVIL Y TABLET -->
                            <div class="space-y-4 p-4 xl:hidden">
                                <div
                                    class="grid grid-cols-1 gap-3.5 md:grid-cols-2"
                                >
                                    <div
                                        v-for="row in filteredMasterCourses"
                                        :key="row.id"
                                        class="flex min-w-0 flex-col justify-between rounded-xl border border-slate-200/90 bg-white p-4 dark:border-slate-800 dark:bg-slate-950"
                                    >
                                        <div class="min-w-0 space-y-2.5">
                                            <div
                                                class="flex flex-wrap items-center justify-between gap-1.5"
                                            >
                                                <div
                                                    class="flex min-w-0 flex-wrap items-center gap-1.5"
                                                >
                                                    <span
                                                        class="rounded border border-sky-200 bg-sky-50 px-2 py-0.5 font-mono text-[11px] font-bold text-sky-950 tabular-nums dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200"
                                                    >
                                                        {{ row.codigo }}
                                                    </span>
                                                    <span
                                                        v-if="row.codigo_pdp"
                                                        class="rounded border border-slate-200 bg-slate-100 px-2 py-0.5 font-mono text-[10px] font-semibold text-slate-700 tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                                    >
                                                        {{ row.codigo_pdp }}
                                                    </span>
                                                </div>
                                                <Badge
                                                    class="max-w-[55%] truncate px-2 py-0.5 text-[10px]"
                                                    :class="
                                                        obtenerInsigniaEstadoCurso(
                                                            row.estado,
                                                        ).clase
                                                    "
                                                >
                                                    {{
                                                        obtenerInsigniaEstadoCurso(
                                                            row.estado,
                                                        ).etiqueta
                                                    }}
                                                </Badge>
                                            </div>

                                            <Link
                                                :href="`/cursos/${row.id}`"
                                                class="line-clamp-2 block text-sm leading-snug font-bold break-words text-slate-950 hover:text-[#296d88] dark:text-white dark:hover:text-sky-300"
                                            >
                                                {{ row.titulo }}
                                            </Link>

                                            <div
                                                class="space-y-0.5 text-xs text-slate-600 dark:text-slate-400"
                                            >
                                                <div class="truncate">
                                                    Docente:
                                                    <strong
                                                        class="text-slate-800 dark:text-slate-200"
                                                        >{{
                                                            row.docente
                                                        }}</strong
                                                    >
                                                </div>
                                                <div
                                                    class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] tabular-nums"
                                                >
                                                    <span>{{
                                                        formatModalityLabel(
                                                            row.modalidad,
                                                        )
                                                    }}</span>
                                                    <span>•</span>
                                                    <span
                                                        >{{
                                                            formatInteger(
                                                                row.horas,
                                                            )
                                                        }}
                                                        hrs</span
                                                    >
                                                    <span>•</span>
                                                    <span>{{
                                                        formatearFecha(
                                                            row.fecha_inicio,
                                                            'compacto',
                                                        )
                                                    }}</span>
                                                </div>
                                            </div>

                                            <!-- Cuadrícula 2x2 de métricas -->
                                            <div
                                                class="grid grid-cols-2 gap-2 pt-1 text-xs tabular-nums"
                                            >
                                                <div
                                                    class="min-w-0 rounded-lg border border-slate-200/80 bg-slate-50/80 p-2 dark:border-slate-800 dark:bg-slate-900"
                                                >
                                                    <div
                                                        class="text-[10px] text-slate-500"
                                                    >
                                                        Ocupación
                                                    </div>
                                                    <div
                                                        class="truncate font-bold text-slate-950 dark:text-white"
                                                    >
                                                        {{
                                                            formatInteger(
                                                                row.inscritos_activos,
                                                            )
                                                        }}/{{
                                                            formatInteger(
                                                                row.capacidad,
                                                            )
                                                        }}
                                                        ({{
                                                            formatPercent(
                                                                row.tasa_ocupacion,
                                                            )
                                                        }})
                                                    </div>
                                                </div>
                                                <div
                                                    class="min-w-0 rounded-lg border border-slate-200/80 bg-slate-50/80 p-2 dark:border-slate-800 dark:bg-slate-900"
                                                >
                                                    <div
                                                        class="text-[10px] text-slate-500"
                                                    >
                                                        Certificados
                                                    </div>
                                                    <div
                                                        class="truncate font-bold text-emerald-700 dark:text-emerald-400"
                                                    >
                                                        {{
                                                            formatInteger(
                                                                row.certificados,
                                                            )
                                                        }}
                                                        ({{
                                                            formatInteger(
                                                                row.aprobados,
                                                            )
                                                        }}
                                                        aprob.)
                                                    </div>
                                                </div>
                                                <div
                                                    class="min-w-0 rounded-lg border border-slate-200/80 bg-slate-50/80 p-2 dark:border-slate-800 dark:bg-slate-900"
                                                >
                                                    <div
                                                        class="text-[10px] text-slate-500"
                                                    >
                                                        Ejecutado
                                                    </div>
                                                    <div
                                                        class="truncate font-bold text-slate-950 dark:text-white"
                                                    >
                                                        {{
                                                            formatCurrencyPen(
                                                                row.presupuesto_ejecutado,
                                                            )
                                                        }}
                                                    </div>
                                                </div>
                                                <div
                                                    class="min-w-0 rounded-lg border border-slate-200/80 bg-slate-50/80 p-2 dark:border-slate-800 dark:bg-slate-900"
                                                >
                                                    <div
                                                        class="text-[10px] text-slate-500"
                                                    >
                                                        Asignado
                                                    </div>
                                                    <div
                                                        class="truncate font-bold text-slate-700 dark:text-slate-300"
                                                    >
                                                        {{
                                                            formatCurrencyPen(
                                                                row.presupuesto_asignado,
                                                            )
                                                        }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Botones táctiles min-h-10 -->
                                        <div
                                            class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-3 dark:border-slate-800"
                                        >
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                class="min-h-10 flex-1 cursor-pointer border-slate-200 text-xs font-bold text-slate-800 dark:border-slate-700 dark:text-slate-200"
                                                @click="openQrProjection(row)"
                                            >
                                                <QrCode
                                                    class="mr-1 size-4 text-[#3484a5]"
                                                />
                                                QR
                                            </Button>
                                            <Button
                                                as-child
                                                size="sm"
                                                class="min-h-10 flex-1 bg-[#3484a5] text-xs font-bold text-white hover:bg-[#153542]"
                                            >
                                                <Link
                                                    :href="`/cursos/${row.id}`"
                                                >
                                                    Gestionar Aula
                                                </Link>
                                            </Button>
                                            <Button
                                                v-if="
                                                    row.acta_cerrada ||
                                                    row.estado === 'concluido'
                                                "
                                                as-child
                                                size="sm"
                                                variant="outline"
                                                class="min-h-10 flex-1 border-emerald-300 bg-emerald-50/70 text-xs font-bold text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                                            >
                                                <Link
                                                    :href="`/cursos/${row.id}/reportes/acta`"
                                                >
                                                    <FileText
                                                        class="mr-1 size-3.5"
                                                    />
                                                    Acta
                                                </Link>
                                            </Button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Resumen de totales móvil/tablet -->
                                <div
                                    class="grid grid-cols-2 gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs tabular-nums sm:grid-cols-4 dark:border-slate-800 dark:bg-slate-950/80"
                                >
                                    <div>
                                        <div class="text-[11px] text-slate-500">
                                            Inscritos / Aforo
                                        </div>
                                        <div
                                            class="font-bold text-slate-950 dark:text-white"
                                        >
                                            {{
                                                formatInteger(
                                                    filteredTableTotals.inscritos,
                                                )
                                            }}
                                            /
                                            {{
                                                formatInteger(
                                                    filteredTableTotals.capacidad,
                                                )
                                            }}
                                        </div>
                                    </div>
                                    <div>
                                        <div class="text-[11px] text-slate-500">
                                            Certificados
                                        </div>
                                        <div
                                            class="font-bold text-emerald-700 dark:text-emerald-400"
                                        >
                                            {{
                                                formatInteger(
                                                    filteredTableTotals.certificados,
                                                )
                                            }}
                                        </div>
                                    </div>
                                    <div>
                                        <div class="text-[11px] text-slate-500">
                                            Ejecutado total
                                        </div>
                                        <div
                                            class="truncate font-bold text-slate-950 dark:text-white"
                                        >
                                            {{
                                                formatCurrencyPen(
                                                    filteredTableTotals.ejecutado,
                                                )
                                            }}
                                        </div>
                                    </div>
                                    <div>
                                        <div class="text-[11px] text-slate-500">
                                            Saldo disponible
                                        </div>
                                        <div
                                            class="truncate font-bold text-slate-950 dark:text-white"
                                        >
                                            {{
                                                formatCurrencyPen(
                                                    filteredTableTotals.saldo,
                                                )
                                            }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>

                <!-- Respaldo de tarjetas dictadas si analitica_ejecutiva no está presente -->
                <section v-else class="space-y-4">
                    <div
                        class="flex flex-col gap-3 border-b border-slate-200 pb-3 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800"
                    >
                        <div>
                            <h2
                                class="text-lg font-extrabold tracking-tight text-slate-950 sm:text-xl dark:text-white"
                            >
                                Mis Capacitaciones Asignadas
                            </h2>
                            <p
                                class="mt-0.5 text-xs text-slate-600 dark:text-slate-400"
                            >
                                Cursos donde figuras como docente responsable o
                                administrador.
                            </p>
                        </div>
                        <Button
                            as-child
                            variant="outline"
                            size="sm"
                            class="border-slate-300 text-xs font-bold text-slate-800 hover:text-[#3484a5] dark:border-slate-700 dark:text-slate-200"
                        >
                            <Link href="/cursos">Ver Catálogo General →</Link>
                        </Button>
                    </div>

                    <div
                        v-if="taughtCourses.length === 0"
                        class="space-y-3 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center dark:border-slate-700 dark:bg-slate-900"
                    >
                        <div
                            class="mx-auto flex size-14 items-center justify-center rounded-full bg-sky-100 text-[#296d88] dark:bg-[#153542] dark:text-sky-300"
                        >
                            <BookOpen class="size-7" />
                        </div>
                        <h3
                            class="text-sm font-bold text-slate-900 dark:text-white"
                        >
                            No tienes cursos asignados actualmente
                        </h3>
                        <p
                            class="mx-auto max-w-md text-xs text-slate-600 dark:text-slate-400"
                        >
                            Cuando seas asignado a un curso o registres uno
                            nuevo, aparecerá en este panel operativo.
                        </p>
                        <Button
                            v-if="isOrganizerOrTeacher"
                            as-child
                            size="sm"
                            class="mt-1 bg-[#3484a5] text-xs font-bold text-white hover:bg-[#153542]"
                        >
                            <Link href="/cursos/crear">
                                <Plus class="mr-1.5 size-3.5" />
                                Nueva Capacitación
                            </Link>
                        </Button>
                    </div>

                    <div
                        v-else
                        class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3"
                    >
                        <Card
                            v-for="course in taughtCourses"
                            :key="course.id"
                            class="flex max-w-full min-w-0 flex-col justify-between overflow-hidden rounded-xl border border-slate-200/90 bg-white transition-colors hover:border-[#296d88] dark:border-slate-800 dark:bg-slate-950"
                        >
                            <CardHeader
                                class="max-w-full min-w-0 space-y-2 p-4 pb-3 sm:p-5"
                            >
                                <div
                                    class="flex w-full min-w-0 items-center justify-between gap-1.5 text-xs"
                                >
                                    <span
                                        class="shrink-0 rounded border border-sky-200 bg-sky-50 px-2.5 py-0.5 font-mono font-bold text-sky-950 tabular-nums dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200"
                                    >
                                        {{ course.codigo }}
                                    </span>
                                    <Badge
                                        class="max-w-[62%] shrink-0 truncate px-2.5 py-0.5 text-[10px]"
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
                                    class="line-clamp-2 min-w-0 text-base leading-snug font-bold break-words text-slate-950 dark:text-white"
                                >
                                    {{ course.titulo }}
                                </CardTitle>
                                <CardDescription
                                    class="flex min-w-0 items-center gap-1.5 pt-1 text-xs font-medium text-slate-600 tabular-nums dark:text-slate-400"
                                >
                                    <Calendar
                                        class="size-3.5 shrink-0 text-[#296d88]"
                                    />
                                    <span class="truncate">
                                        Inicio:
                                        <strong>{{
                                            formatearFecha(
                                                course.fecha_inicio,
                                                'compacto',
                                            )
                                        }}</strong>
                                    </span>
                                    <span>•</span>
                                    <span class="truncate">{{
                                        formatearHoras(course.horas)
                                    }}</span>
                                </CardDescription>
                            </CardHeader>

                            <CardContent class="space-y-2 text-xs tabular-nums">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-1 font-semibold"
                                >
                                    <span
                                        class="text-slate-600 dark:text-slate-400"
                                        >Inscritos / Aforo:</span
                                    >
                                    <span
                                        class="font-bold text-[#296d88] dark:text-sky-300"
                                    >
                                        {{
                                            formatInteger(
                                                course.inscripciones_count || 0,
                                            )
                                        }}
                                        de {{ formatInteger(course.capacidad) }}
                                    </span>
                                </div>
                                <div
                                    class="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                                >
                                    <div
                                        class="h-full rounded-full bg-[#3484a5]"
                                        :style="{
                                            width: `${clampPercent(((course.inscripciones_count || 0) / Math.max(1, course.capacidad)) * 100)}%`,
                                        }"
                                    />
                                </div>
                            </CardContent>

                            <div
                                class="flex flex-wrap items-center justify-between gap-2 rounded-b-xl border-t border-slate-200/80 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-900"
                            >
                                <Button
                                    size="sm"
                                    variant="outline"
                                    class="min-h-10 flex-auto cursor-pointer border-[#3484a5]/50 text-xs font-bold text-[#296d88] sm:min-h-9 dark:text-sky-300"
                                    @click="openQrProjection(course)"
                                >
                                    <QrCode class="size-4" />
                                    Proyectar QR
                                </Button>
                                <Button
                                    as-child
                                    size="sm"
                                    class="min-h-10 flex-auto bg-emerald-600 text-xs font-bold text-white hover:bg-emerald-700 sm:min-h-9"
                                >
                                    <Link :href="`/cursos/${course.id}`">
                                        Gestionar Aula →
                                    </Link>
                                </Button>
                            </div>
                        </Card>
                    </div>
                </section>

                <!-- ======================================================== -->
                <!-- SECCIÓN 6: ACTIVIDAD INSTITUCIONAL RECIENTE              -->
                <!-- ======================================================== -->
                <section
                    v-if="executiveAnalytics"
                    class="space-y-4"
                    data-test="panel-actividad-reciente"
                >
                    <div>
                        <h2
                            class="text-lg font-extrabold tracking-tight text-slate-950 sm:text-xl dark:text-white"
                        >
                            Actividad Institucional Reciente
                        </h2>
                        <p
                            class="mt-0.5 text-xs text-slate-600 sm:text-sm dark:text-slate-400"
                        >
                            Flujo en tiempo real de las últimas matrículas
                            registradas y certificados oficiales emitidos.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                        <!-- Últimas Inscripciones -->
                        <div
                            class="min-w-0 rounded-2xl border border-slate-200/90 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="flex items-center justify-between gap-2 border-b border-slate-200/80 pb-3 dark:border-slate-800"
                            >
                                <div>
                                    <h3
                                        class="text-base font-bold text-slate-950 dark:text-white"
                                    >
                                        Últimas Inscripciones
                                    </h3>
                                    <p
                                        class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                                    >
                                        Matrículas más recientes en
                                        convocatorias activas.
                                    </p>
                                </div>
                                <Users class="size-4 shrink-0 text-[#3484a5]" />
                            </div>

                            <div
                                v-if="
                                    executiveAnalytics.actividad_reciente
                                        .inscripciones_recientes.length > 0
                                "
                                class="mt-3 divide-y divide-slate-200/80 dark:divide-slate-800"
                            >
                                <div
                                    v-for="ev in executiveAnalytics
                                        .actividad_reciente
                                        .inscripciones_recientes"
                                    :key="`ins-${ev.id}`"
                                    class="flex flex-col gap-2 py-3 first:pt-1 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div
                                            class="flex flex-wrap items-center gap-1.5"
                                        >
                                            <span
                                                class="truncate text-xs font-bold text-slate-950 sm:text-sm dark:text-white"
                                            >
                                                {{ ev.participante }}
                                            </span>
                                            <span
                                                class="rounded border border-slate-200 bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-700 tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                            >
                                                DNI {{ ev.dni }}
                                            </span>
                                            <span
                                                v-if="ev.unidad_organica"
                                                class="max-w-44 truncate rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-[#296d88] dark:bg-[#153542] dark:text-sky-200"
                                            >
                                                {{ ev.unidad_organica }}
                                            </span>
                                            <span
                                                v-if="ev.regimen_laboral"
                                                class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                                            >
                                                {{ ev.regimen_laboral }}
                                            </span>
                                        </div>

                                        <div
                                            class="flex min-w-0 items-center gap-1.5 text-xs text-slate-600 dark:text-slate-400"
                                        >
                                            <Link
                                                :href="`/cursos/${ev.curso_id}`"
                                                class="shrink-0 font-mono font-bold text-[#296d88] underline-offset-4 hover:underline dark:text-sky-300"
                                            >
                                                {{ ev.curso_codigo }}
                                            </Link>
                                            <span>•</span>
                                            <span class="truncate">{{
                                                ev.curso_titulo
                                            }}</span>
                                        </div>
                                    </div>

                                    <div
                                        class="flex shrink-0 items-center justify-between gap-2 sm:flex-col sm:items-end sm:gap-1"
                                    >
                                        <Badge
                                            class="px-2 py-0.5 text-[10px]"
                                            :class="
                                                enrollmentStatusBadge(ev.estado)
                                                    .clase
                                            "
                                        >
                                            {{
                                                enrollmentStatusBadge(ev.estado)
                                                    .etiqueta
                                            }}
                                        </Badge>
                                        <span
                                            class="text-[11px] text-slate-500 tabular-nums dark:text-slate-400"
                                        >
                                            {{
                                                formatearFecha(
                                                    ev.fecha_evento,
                                                    'medio',
                                                )
                                            }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div
                                v-else
                                class="mt-4 rounded-xl border border-slate-200/80 bg-slate-50/70 p-6 text-center text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-950/50 dark:text-slate-400"
                            >
                                Aún no se registran inscripciones recientes en
                                el periodo actual.
                            </div>
                        </div>

                        <!-- Últimos Certificados Emitidos -->
                        <div
                            class="min-w-0 rounded-2xl border border-slate-200/90 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="flex items-center justify-between gap-2 border-b border-slate-200/80 pb-3 dark:border-slate-800"
                            >
                                <div>
                                    <h3
                                        class="text-base font-bold text-slate-950 dark:text-white"
                                    >
                                        Últimos Certificados Emitidos
                                    </h3>
                                    <p
                                        class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                                    >
                                        Diplomas oficiales con firma QR y
                                        verificación pública.
                                    </p>
                                </div>
                                <Award class="size-4 shrink-0 text-amber-600" />
                            </div>

                            <div
                                v-if="
                                    executiveAnalytics.actividad_reciente
                                        .certificados_recientes.length > 0
                                "
                                class="mt-3 divide-y divide-slate-200/80 dark:divide-slate-800"
                            >
                                <div
                                    v-for="ev in executiveAnalytics
                                        .actividad_reciente
                                        .certificados_recientes"
                                    :key="`cert-${ev.id}`"
                                    class="flex flex-col gap-2 py-3 first:pt-1 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div
                                            class="flex flex-wrap items-center gap-1.5"
                                        >
                                            <span
                                                class="truncate text-xs font-bold text-slate-950 sm:text-sm dark:text-white"
                                            >
                                                {{ ev.participante }}
                                            </span>
                                            <span
                                                class="rounded border border-slate-200 bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-700 tabular-nums dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                            >
                                                DNI {{ ev.dni }}
                                            </span>
                                            <span
                                                v-if="ev.unidad_organica"
                                                class="max-w-44 truncate rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-[#296d88] dark:bg-[#153542] dark:text-sky-200"
                                            >
                                                {{ ev.unidad_organica }}
                                            </span>
                                            <span
                                                v-if="ev.nota_final !== null"
                                                class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800 tabular-nums dark:bg-emerald-950/60 dark:text-emerald-300"
                                            >
                                                Nota
                                                {{
                                                    Number(
                                                        ev.nota_final,
                                                    ).toFixed(1)
                                                }}
                                            </span>
                                        </div>

                                        <div
                                            class="flex min-w-0 items-center gap-1.5 text-xs text-slate-600 dark:text-slate-400"
                                        >
                                            <Link
                                                :href="`/cursos/${ev.curso_id}`"
                                                class="shrink-0 font-mono font-bold text-[#296d88] underline-offset-4 hover:underline dark:text-sky-300"
                                            >
                                                {{ ev.curso_codigo }}
                                            </Link>
                                            <span>•</span>
                                            <span class="truncate">{{
                                                ev.curso_titulo
                                            }}</span>
                                        </div>
                                    </div>

                                    <div
                                        class="flex shrink-0 items-center justify-between gap-2 sm:flex-col sm:items-end sm:gap-1"
                                    >
                                        <a
                                            v-if="ev.codigo_certificado"
                                            :href="`/certificados?codigo=${encodeURIComponent(ev.codigo_certificado)}`"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 rounded border border-amber-300 bg-amber-50 px-2 py-0.5 font-mono text-[10px] font-bold text-amber-950 tabular-nums hover:bg-amber-100 dark:border-amber-700/70 dark:bg-amber-950/60 dark:text-amber-200"
                                        >
                                            <span>{{
                                                ev.codigo_certificado
                                            }}</span>
                                            <ExternalLink class="size-2.5" />
                                        </a>
                                        <span
                                            class="text-[11px] text-slate-500 tabular-nums dark:text-slate-400"
                                        >
                                            {{
                                                formatearFecha(
                                                    ev.fecha_evento,
                                                    'medio',
                                                )
                                            }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div
                                v-else
                                class="mt-4 rounded-xl border border-slate-200/80 bg-slate-50/70 p-6 text-center text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-950/50 dark:text-slate-400"
                            >
                                Aún no se han emitido certificados en las
                                capacitaciones registradas.
                            </div>
                        </div>
                    </div>
                </section>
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
                id="mis-cursos"
                class="space-y-8"
                data-test="panel-vista-participante"
            >
                <!-- Métricas del Participante -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <Card
                        class="border border-slate-200/90 bg-white transition-colors hover:border-emerald-500 dark:border-slate-800 dark:bg-slate-900"
                    >
                        <CardHeader class="pb-2">
                            <CardDescription
                                class="flex items-center justify-between gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300"
                            >
                                <span class="min-w-0"
                                    >Mis Cursos Matriculados</span
                                >
                                <div
                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white"
                                >
                                    <GraduationCap class="size-4" />
                                </div>
                            </CardDescription>
                            <CardTitle
                                class="pt-1 text-3xl font-extrabold text-slate-950 tabular-nums dark:text-white"
                            >
                                {{ formatInteger(metrics.enrolledCount) }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent
                            class="text-xs font-medium text-slate-600 dark:text-slate-400"
                        >
                            Capacitaciones activas en tu cuenta
                        </CardContent>
                    </Card>

                    <Card
                        class="border border-amber-300/80 bg-amber-50/40 dark:border-amber-900/70 dark:bg-amber-950/20"
                    >
                        <CardHeader class="pb-2">
                            <CardDescription
                                class="flex items-center justify-between gap-2 text-xs font-semibold text-amber-950 dark:text-amber-300"
                            >
                                <span class="min-w-0"
                                    >Asistencias Marcadas</span
                                >
                                <div
                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-amber-600 text-white"
                                >
                                    <QrCode class="size-4" />
                                </div>
                            </CardDescription>
                            <CardTitle
                                class="pt-1 text-3xl font-extrabold text-slate-950 tabular-nums dark:text-white"
                            >
                                {{
                                    formatInteger(
                                        studentEnrollments.reduce(
                                            (acc, curr) =>
                                                acc +
                                                (curr.sesiones_asistidas || 0),
                                            0,
                                        ),
                                    )
                                }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent
                            class="text-xs font-medium text-slate-600 dark:text-slate-400"
                        >
                            Sesiones validadas con código QR
                        </CardContent>
                    </Card>

                    <Card
                        class="border border-indigo-300/80 bg-indigo-50/40 dark:border-indigo-900/70 dark:bg-indigo-950/20"
                    >
                        <CardHeader class="pb-2">
                            <CardDescription
                                class="flex items-center justify-between gap-2 text-xs font-semibold text-indigo-950 dark:text-indigo-300"
                            >
                                <span class="min-w-0"
                                    >Certificados Obtenidos</span
                                >
                                <div
                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-indigo-700 text-white"
                                >
                                    <Award class="size-4" />
                                </div>
                            </CardDescription>
                            <CardTitle
                                class="pt-1 text-3xl font-extrabold text-slate-950 tabular-nums dark:text-white"
                            >
                                {{
                                    formatInteger(
                                        studentEnrollments.filter(
                                            (e) =>
                                                e.estado === 'aprobado' ||
                                                e.codigo_certificado,
                                        ).length,
                                    )
                                }}
                            </CardTitle>
                        </CardHeader>
                        <CardContent
                            class="text-xs font-medium text-slate-600 dark:text-slate-400"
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
                                class="flex items-center gap-2 text-xl font-extrabold tracking-tight text-slate-950 dark:text-white"
                            >
                                <GraduationCap class="size-5 text-[#296d88]" />
                                Mis Capacitaciones Inscritas
                            </h2>
                            <p
                                class="mt-0.5 text-xs font-medium text-slate-600 dark:text-slate-400"
                            >
                                Cursos en los que estás formalmente matriculado.
                            </p>
                        </div>
                    </div>

                    <!-- Estado Vacío -->
                    <div
                        v-if="studentEnrollments.length === 0"
                        class="space-y-3 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center dark:border-slate-700 dark:bg-slate-900"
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
                            class="flex min-w-0 flex-col justify-between overflow-hidden rounded-xl border border-slate-200/90 bg-white transition-colors hover:border-[#296d88] dark:border-slate-800 dark:bg-slate-950"
                        >
                            <CardHeader
                                class="min-w-0 space-y-2 px-4 pb-3 sm:px-6"
                            >
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <span
                                        class="rounded border border-sky-200 bg-sky-100 px-2.5 py-1 font-mono text-xs font-bold text-sky-950 tabular-nums dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200"
                                    >
                                        {{ item.curso?.codigo }}
                                    </span>
                                    <Badge
                                        class="px-2.5 py-0.5 text-xs font-bold capitalize"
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
                                    class="line-clamp-2 text-base leading-snug font-bold text-slate-950 dark:text-white"
                                >
                                    {{ item.curso?.titulo }}
                                </CardTitle>

                                <!-- Entidad Organizadora -->
                                <div
                                    class="flex w-full max-w-full min-w-0 items-center gap-1.5 overflow-hidden rounded-lg border border-[#1a6b8a]/20 bg-[#1a6b8a]/5 px-2.5 py-1 text-xs font-semibold text-[#1a6b8a] dark:border-[#3484a5]/40 dark:bg-[#1a6b8a]/20 dark:text-[#88c0d7]"
                                >
                                    <Building2
                                        class="size-3.5 shrink-0 text-[#1a6b8a] dark:text-[#3484a5]"
                                    />
                                    <span class="block min-w-0 flex-1 truncate">
                                        <span class="font-bold">Organiza:</span>
                                        {{
                                            item.curso?.institucion ||
                                            institutionName ||
                                            'Municipalidad de San Jerónimo'
                                        }}
                                    </span>
                                </div>

                                <!-- Ponente / Docente a Cargo -->
                                <div
                                    class="flex max-w-full min-w-0 items-center gap-2 rounded-lg border border-amber-200/90 bg-amber-50/80 px-2.5 py-1.5 text-xs font-semibold text-amber-950 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200"
                                >
                                    <GraduationCap
                                        class="size-4 shrink-0 text-amber-600 dark:text-amber-400"
                                    />
                                    <span class="min-w-0 flex-1 truncate">
                                        <span
                                            class="font-bold text-amber-700 dark:text-amber-400"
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

                            <CardContent
                                class="space-y-3 px-4 text-xs tabular-nums sm:px-6"
                            >
                                <div
                                    class="grid grid-cols-1 gap-2 rounded-lg border border-slate-200/90 bg-slate-50 p-2.5 font-semibold text-slate-800 min-[400px]:grid-cols-2 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200"
                                >
                                    <div
                                        class="flex min-w-0 items-center gap-1.5"
                                    >
                                        <Calendar
                                            class="size-3.5 shrink-0 text-[#296d88]"
                                        />
                                        <span class="min-w-0 truncate">
                                            Inicio:
                                            <strong>{{
                                                formatearFecha(
                                                    item.curso?.fecha_inicio,
                                                    'compacto',
                                                )
                                            }}</strong>
                                        </span>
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
                                    class="space-y-2 rounded-xl border border-slate-200/90 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-900"
                                >
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-xs font-semibold"
                                    >
                                        <span
                                            class="text-slate-700 dark:text-slate-300"
                                            >Asistencia:</span
                                        >
                                        <span
                                            class="font-bold text-[#296d88] dark:text-[#badbe9]"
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
                                            class="h-2 rounded-full bg-[#296d88] transition-all duration-200"
                                            :style="{
                                                width: `${clampPercent(item.porcentaje_asistencia ?? 0)}%`,
                                            }"
                                        />
                                    </div>
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-[11px] text-slate-500"
                                    >
                                        <span>
                                            Meta para certificar:
                                            <strong
                                                >{{
                                                    item.curso
                                                        ?.porcentaje_asistencia_minima ??
                                                    75
                                                }}%</strong
                                            >
                                        </span>
                                        <span
                                            v-if="
                                                (item.porcentaje_asistencia ||
                                                    0) >=
                                                (item.curso
                                                    ?.porcentaje_asistencia_minima ??
                                                    75)
                                            "
                                            class="font-bold text-emerald-700 dark:text-emerald-400"
                                        >
                                            Cumple requisito
                                        </span>
                                        <span
                                            v-else
                                            class="font-bold text-amber-700 dark:text-amber-400"
                                        >
                                            Faltan sesiones
                                        </span>
                                    </div>
                                </div>

                                <!-- Calificación y Estado de Certificado -->
                                <div
                                    class="grid grid-cols-2 gap-2 text-[11px] font-semibold"
                                >
                                    <div
                                        class="rounded-lg border border-slate-200/90 bg-white p-2 dark:border-slate-800 dark:bg-slate-950"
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
                                            class="font-mono text-sm font-bold text-slate-950 dark:text-white"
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
                                        class="rounded-lg border border-slate-200/90 bg-white p-2 dark:border-slate-800 dark:bg-slate-950"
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
                                class="flex flex-wrap items-center gap-2 rounded-b-xl border-t border-slate-200/90 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-900"
                            >
                                <Button
                                    size="sm"
                                    variant="outline"
                                    class="min-h-10 flex-auto cursor-pointer border-[#3484a5] text-xs font-bold text-[#296d88] hover:bg-slate-100 sm:min-h-9 dark:border-[#3484a5] dark:text-[#88c0d7] dark:hover:bg-slate-800"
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
                                    class="min-h-10 flex-auto border-amber-500 bg-amber-50 text-xs font-bold text-amber-950 hover:bg-amber-100 sm:min-h-9 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200 dark:hover:bg-amber-900/60"
                                >
                                    <a
                                        :href="`/certificados?codigo=${encodeURIComponent(item.codigo_certificado)}`"
                                        target="_blank"
                                        rel="noopener noreferrer"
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
                                class="flex items-center gap-2 text-xl font-extrabold tracking-tight text-slate-950 dark:text-white"
                            >
                                <Sparkles class="size-5 text-amber-600" />
                                Convocatorias Abiertas para Inscripción
                            </h2>
                            <p
                                class="mt-0.5 text-xs font-medium text-slate-600 dark:text-slate-400"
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
                            class="flex max-w-full min-w-0 flex-col justify-between overflow-hidden rounded-xl border border-slate-200/90 bg-white transition-colors hover:border-[#296d88] dark:border-slate-800 dark:bg-slate-950"
                        >
                            <CardHeader
                                class="max-w-full min-w-0 space-y-1.5 p-4 pb-3 sm:p-5"
                            >
                                <div
                                    class="flex w-full min-w-0 items-center justify-between gap-1.5 text-xs"
                                >
                                    <span
                                        class="shrink-0 rounded border border-sky-200 bg-sky-100 px-2.5 py-0.5 font-mono font-bold text-sky-950 tabular-nums dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200"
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
                                    class="line-clamp-2 min-w-0 text-sm leading-snug font-bold break-words text-slate-950 sm:text-base dark:text-white"
                                >
                                    {{ course.titulo }}
                                </CardTitle>

                                <!-- Entidad Organizadora -->
                                <div
                                    class="flex w-full max-w-full min-w-0 items-center gap-1.5 overflow-hidden rounded-lg border border-[#1a6b8a]/20 bg-[#1a6b8a]/5 px-2.5 py-1 text-xs font-semibold text-[#1a6b8a] dark:border-[#3484a5]/40 dark:bg-[#1a6b8a]/20 dark:text-[#88c0d7]"
                                >
                                    <Building2
                                        class="size-3.5 shrink-0 text-[#1a6b8a] dark:text-[#3484a5]"
                                    />
                                    <span class="block min-w-0 flex-1 truncate">
                                        <span class="font-bold">Organiza:</span>
                                        {{
                                            course.institucion ||
                                            institutionName ||
                                            'Municipalidad de San Jerónimo'
                                        }}
                                    </span>
                                </div>

                                <!-- Ponente / Docente a Cargo -->
                                <div
                                    class="flex max-w-full min-w-0 items-center gap-2 rounded-lg border border-amber-200/90 bg-amber-50/80 px-2.5 py-1 text-xs font-semibold text-amber-950 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200"
                                >
                                    <GraduationCap
                                        class="size-3.5 shrink-0 text-amber-600 dark:text-amber-400"
                                    />
                                    <span class="min-w-0 flex-1 truncate">
                                        <span
                                            class="font-bold text-amber-700 dark:text-amber-400"
                                            >Ponente:</span
                                        >
                                        {{
                                            course.docente
                                                ? formatearNombrePersona(
                                                      course.docente,
                                                      'Docente asignado',
                                                  )
                                                : course.nombre_docente ||
                                                  'Docente asignado'
                                        }}
                                    </span>
                                </div>

                                <CardDescription
                                    class="flex min-w-0 items-center gap-1.5 pt-1 text-xs font-semibold text-slate-600 tabular-nums dark:text-slate-400"
                                >
                                    <Calendar
                                        class="size-3.5 shrink-0 text-[#296d88]"
                                    />
                                    <span class="truncate">
                                        Inicio:
                                        <strong>{{
                                            formatearFecha(
                                                course.fecha_inicio,
                                                'compacto',
                                            )
                                        }}</strong>
                                    </span>
                                    <span>•</span>
                                    <Clock
                                        class="size-3.5 shrink-0 text-amber-600"
                                    />
                                    <span class="truncate">{{
                                        formatearHoras(course.horas)
                                    }}</span>
                                </CardDescription>
                            </CardHeader>

                            <CardContent class="text-xs tabular-nums">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-1 rounded-lg border border-slate-200/90 bg-slate-50 p-2.5 font-semibold text-slate-800 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200"
                                >
                                    <span>Vacantes disponibles:</span>
                                    <strong
                                        class="text-sm font-extrabold text-[#296d88] dark:text-[#88c0d7]"
                                    >
                                        {{
                                            formatInteger(
                                                Math.max(
                                                    0,
                                                    course.capacidad -
                                                        (course.inscripciones_count ||
                                                            0),
                                                ),
                                            )
                                        }}
                                        cupos
                                    </strong>
                                </div>
                            </CardContent>

                            <div
                                class="flex flex-wrap items-center justify-between gap-2 rounded-b-xl border-t border-slate-200/90 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-900"
                            >
                                <Button
                                    as-child
                                    variant="outline"
                                    size="sm"
                                    class="min-h-10 flex-auto border-slate-300 text-xs font-bold text-slate-800 hover:text-slate-950 sm:min-h-9 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-200 dark:hover:text-white"
                                >
                                    <Link :href="`/cursos/${course.id}`">
                                        Temario
                                    </Link>
                                </Button>
                                <Button
                                    size="sm"
                                    class="min-h-10 flex-auto cursor-pointer bg-[#3484a5] px-4 text-xs font-bold text-white hover:bg-[#153542] sm:min-h-9"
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

            <!-- MODAL: PROYECCIÓN QR DE CAPACITACIÓN -->
            <Dialog :open="isQrModalOpen" @update:open="isQrModalOpen = $event">
                <DialogContent
                    class="flex max-h-[92vh] w-[96vw] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white p-0 text-center shadow-2xl sm:max-w-xl dark:border-slate-800 dark:bg-slate-900"
                >
                    <div
                        class="shrink-0 border-b border-slate-200 p-6 pr-12 pb-4 dark:border-slate-800"
                    >
                        <DialogHeader class="space-y-1.5 text-center">
                            <DialogTitle
                                class="text-center text-lg font-extrabold break-words text-slate-950 sm:text-xl dark:text-white"
                            >
                                {{ activeQrCourse?.titulo }}
                            </DialogTitle>
                            <DialogDescription
                                class="mx-auto max-w-lg text-center text-xs text-slate-600 sm:text-sm dark:text-slate-400"
                            >
                                Proyecta este código QR en pantalla para que los
                                participantes accedan directamente a la ficha
                                pública de la capacitación.
                            </DialogDescription>
                        </DialogHeader>
                    </div>

                    <div
                        class="custom-scrollbar flex-1 space-y-5 overflow-y-auto overscroll-contain p-6"
                    >
                        <div
                            v-if="isQrLoading"
                            class="mx-auto flex aspect-square w-full max-w-64 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 p-6 text-xs font-semibold text-slate-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300"
                        >
                            Generando código QR...
                        </div>
                        <div
                            v-else-if="activeQrSvg"
                            class="mx-auto flex aspect-square w-full max-w-64 items-center justify-center rounded-2xl border border-[#3484a5]/50 bg-white p-4 [&>svg]:h-auto [&>svg]:w-full"
                            v-html="activeQrSvg"
                        />
                        <div
                            v-else
                            class="rounded-2xl border border-slate-200 bg-slate-50 p-6 text-xs font-semibold text-slate-700 dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-300"
                        >
                            No se pudo generar el código QR. Intenta nuevamente.
                        </div>

                        <div class="space-y-2">
                            <div
                                class="inline-block max-w-full rounded-full border border-emerald-500/40 bg-emerald-50 px-4 py-1.5 font-mono text-xs font-bold break-words text-emerald-950 tabular-nums sm:text-sm dark:border-emerald-600/40 dark:bg-emerald-950/40 dark:text-emerald-200"
                            >
                                {{ activeQrCourse?.codigo }}
                            </div>
                            <p
                                class="text-xs text-slate-600 dark:text-slate-400"
                            >
                                Para el control de asistencia por sesión con
                                firma dinámica, abre el módulo de aula de la
                                capacitación.
                            </p>
                        </div>

                        <div class="pt-1">
                            <Button
                                type="button"
                                @click="isQrModalOpen = false"
                                class="h-10 w-full cursor-pointer bg-emerald-600 text-xs font-bold text-white hover:bg-emerald-700 sm:text-sm"
                            >
                                Cerrar Proyección
                            </Button>
                        </div>
                    </div>
                </DialogContent>
            </Dialog>

            <!-- MODAL DE INSCRIPCIÓN (CARGA DIFERIDA BAJO DEMANDA) -->
            <ModalInscripcion
                v-if="hasOpenedEnrollModal"
                :course="selectedCourseToEnroll"
                v-model:open="isEnrollModalOpen"
                @enrolled="isEnrollModalOpen = false"
            />
        </div>

        <!-- MODAL CREDENCIAL QR DEL PARTICIPANTE (CARGA DIFERIDA BAJO DEMANDA) -->
        <ModalCredencialCurso
            v-if="hasOpenedCredentialModal"
            v-model:open="modalCredencialAbierto"
            :course-title="activeCredentialCourseTitle"
            :enrollment="inscripcionCredencial"
            :is-loading="cargandoQrCredencial"
            :qr-svg="qrCredencialSvg"
            :qr-code="codigoQrCredencial"
        />
    </AppLayout>
</template>
