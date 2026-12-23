<script setup lang="ts">
import { ref, computed, defineAsyncComponent, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    formatearRangoFechas,
    formatearNombrePersona,
} from '@/lib/formateadores';
import { obtenerInsigniaEstadoCurso, BOTONES_TEMA } from '@/lib/tema';
import ModalCredencialCurso from '@/components/cursos/ModalCredencialCurso.vue';

const DialogoDiplomaCertificado = defineAsyncComponent(
    () => import('@/components/certificados/DialogoDiplomaCertificado.vue'),
);
import {
    type ModuloTemarioCertificado,
    type RegistroCertificado,
} from '@/lib/plantillaCertificado';
import { copyToClipboard } from '@/lib/clipboard';
import {
    Calendar,
    Clock,
    Users,
    CheckCircle2,
    Award,
    UserCheck,
    Building2,
    Sparkles,
    ShieldCheck,
    FileText,
    ExternalLink,
    Plus,
    QrCode,
    GraduationCap,
    Check,
    Mail,
    BookOpen,
    Layers,
    User,
    ArrowRight,
    Bell,
} from '@lucide/vue';
import type { ElementoAvisoCurso } from '@/types/cursos';

export interface PublicCourseDetail {
    id: number;
    codigo: string;
    titulo: string;
    institucion?: string | null;
    descripcion?: string | null;
    fecha_inicio: string;
    fecha_fin: string;
    horas: number;
    total_sesiones: number;
    porcentaje_asistencia_minima: number;
    capacidad: number;
    estado: 'abierto' | 'en_curso' | 'concluido' | 'cancelado';
    inscripciones_count?: number;
    nombre_docente?: string | null;
    nombre_docente_mostrar?: string | null;
    docente?: {
        id: number;
        name: string;
        paterno?: string | null;
        materno?: string | null;
        email?: string;
        rol?: string;
    } | null;
    avisos?: ElementoAvisoCurso[];
}

export interface MyEnrollmentInfo {
    id: number;
    dni: string;
    nombres: string;
    paterno: string;
    materno?: string | null;
    nombre_completo: string;
    correo: string;
    telefono?: string | null;
    estado: 'inscrito' | 'en_curso' | 'aprobado' | 'reprobado' | 'cancelado';
    sesiones_asistidas: number;
    porcentaje_asistencia: number;
    nota_final?: number | string | null;
    codigo_credencial?: string | null;
    qr_credencial_svg?: string | null;
    codigo_certificado?: string | null;
    hash_certificado?: string | null;
    certificado_emitido_en?: string | null;
    certificado?: RegistroCertificado | null;
}

const props = defineProps<{
    course: PublicCourseDetail;
    modules: ModuloTemarioCertificado[];
    myEnrollment?: MyEnrollmentInfo | null;
}>();

const emit = defineEmits<{
    (e: 'openEnrollment'): void;
}>();

// Cálculos de aforo público
const totalEnrolled = computed(() => props.course.inscripciones_count ?? 0);
const availableSpots = computed(() =>
    Math.max(0, props.course.capacidad - totalEnrolled.value),
);
const enrollmentPercentage = computed(() => {
    if (!props.course.capacidad || props.course.capacidad <= 0) return 0;
    return Math.min(
        100,
        Math.round((totalEnrolled.value / props.course.capacidad) * 100),
    );
});

// Nombre y detalles del docente
const instructorDisplayName = computed(() => {
    if (props.course.docente) {
        return formatearNombrePersona(
            props.course.docente,
            props.course.docente.name,
        );
    }
    return (
        props.course.nombre_docente_mostrar ||
        props.course.nombre_docente ||
        'Instructor Acreditado MDSJ'
    );
});

// Estado badge
const statusConfig = computed(() => {
    const badge = obtenerInsigniaEstadoCurso(props.course.estado);
    return {
        label: badge.etiqueta,
        badgeClass: badge.clase,
        canEnroll: props.course.estado === 'abierto',
    };
});

// Modal de Credencial QR Personal del Alumno
const modalCredencialAbierto = ref(false);
const qrCredencialSvg = computed(
    () => props.myEnrollment?.qr_credencial_svg || '',
);

// Modal y Visor de Certificado Oficial (Anverso / Reverso)
const isCertificateModalOpen = ref(false);
const hasOpenedCertificateModal = ref(false);

watch(isCertificateModalOpen, (open) => {
    if (open) {
        hasOpenedCertificateModal.value = true;
    }
});

function openCertificatePreview() {
    if (!props.myEnrollment?.certificado) return;
    hasOpenedCertificateModal.value = true;
    isCertificateModalOpen.value = true;
}

async function copyCode(code: string) {
    await copyToClipboard(code);
}
</script>

<template>
    <div class="max-w-full min-w-0 space-y-8">
        <!-- 1. HERO INFORMATIVO INSTITUCIONAL -->
        <div
            class="relative overflow-hidden rounded-2xl border border-[#3484a5]/20 bg-gradient-to-br from-[#0b1e27] via-[#153542] to-slate-950 p-4 text-white shadow-lg sm:p-8 lg:p-10"
        >
            <!-- Efecto decorativo de fondo -->
            <div
                class="pointer-events-none absolute -top-16 -right-16 size-72 rounded-full bg-sky-500/10 blur-3xl"
            />
            <div
                class="pointer-events-none absolute -bottom-16 -left-16 size-72 rounded-full bg-amber-500/10 blur-3xl"
            />

            <div class="relative z-10 min-w-0 space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="max-w-full truncate rounded-md border border-white/20 bg-white/10 px-2.5 py-1 font-mono text-xs font-black tracking-wider text-sky-200 uppercase backdrop-blur-xs"
                    >
                        {{ course.codigo }}
                    </span>
                    <Badge
                        variant="outline"
                        :class="[
                            statusConfig.badgeClass,
                            'max-w-full border text-xs font-black',
                        ]"
                    >
                        {{ statusConfig.label }}
                    </Badge>
                    <!-- Entidad Organizadora (Azul Institucional MDSJ) -->
                    <div
                        class="flex max-w-full min-w-0 items-center gap-1.5 rounded-lg border border-[#3484a5]/40 bg-[#1a6b8a]/30 px-3 py-1 text-xs font-bold text-sky-200"
                    >
                        <Building2 class="size-3.5 shrink-0 text-sky-300" />
                        <span class="min-w-0 break-words"
                            ><span class="font-extrabold text-sky-300"
                                >Organiza:</span
                            >
                            {{
                                course.institucion ||
                                'Municipalidad de San Jerónimo'
                            }}</span
                        >
                    </div>

                    <!-- Ponente / Docente a Cargo (Ámbar Vivo) -->
                    <div
                        class="flex max-w-full min-w-0 items-center gap-1.5 rounded-lg border border-amber-400/50 bg-amber-950/70 px-3 py-1 text-xs font-bold text-amber-200"
                    >
                        <GraduationCap
                            class="size-3.5 shrink-0 text-amber-300"
                        />
                        <span class="min-w-0 break-words"
                            ><span class="font-extrabold text-amber-300"
                                >Ponente / Docente:</span
                            >
                            {{ instructorDisplayName }}</span
                        >
                    </div>
                </div>

                <div class="max-w-4xl min-w-0 space-y-2">
                    <h1
                        class="text-2xl leading-tight font-black tracking-tight break-words text-white sm:text-3xl lg:text-4xl"
                    >
                        {{ course.titulo }}
                    </h1>
                    <p
                        v-if="course.descripcion"
                        class="pt-1 text-sm leading-relaxed font-normal break-words text-sky-100/90 sm:text-base"
                    >
                        {{ course.descripcion }}
                    </p>
                </div>

                <!-- Call to action principal -->
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <!-- Si el usuario logueado ya está matriculado -->
                    <div
                        v-if="myEnrollment"
                        class="flex max-w-full min-w-0 items-center gap-2 rounded-xl border border-emerald-500/40 bg-emerald-950/80 px-3.5 py-2 text-xs font-bold text-emerald-200"
                    >
                        <CheckCircle2
                            class="size-4 shrink-0 text-emerald-400"
                        />
                        <span class="min-w-0 break-words"
                            >Ya te encuentras matriculado en este curso</span
                        >
                    </div>

                    <!-- Si el curso está abierto y hay vacantes -->
                    <Button
                        v-else-if="statusConfig.canEnroll && availableSpots > 0"
                        size="lg"
                        class="h-auto min-h-11 w-full cursor-pointer bg-emerald-600 px-4 py-2.5 text-center text-sm font-black whitespace-normal text-white shadow-md hover:bg-emerald-700 sm:w-auto sm:px-6"
                        @click="emit('openEnrollment')"
                    >
                        <Plus class="mr-2 size-4 shrink-0" />
                        Inscribirme en esta Capacitación
                    </Button>

                    <!-- Si está abierto pero no hay vacantes -->
                    <div
                        v-else-if="
                            statusConfig.canEnroll && availableSpots <= 0
                        "
                        class="rounded-xl border border-amber-300 bg-amber-100/90 px-4 py-2 text-xs font-black text-amber-900 dark:border-amber-600 dark:bg-amber-950/80 dark:text-amber-200"
                    >
                        Vacantes agotadas (Aforo completo)
                    </div>

                    <!-- Si no está abierto -->
                    <div
                        v-else
                        class="rounded-xl border border-rose-300 bg-rose-100/90 px-4 py-2 text-xs font-black text-rose-900 dark:border-rose-600 dark:bg-rose-950/80 dark:text-rose-200"
                    >
                        Inscripciones cerradas ({{ statusConfig.label }})
                    </div>

                    <Button
                        as-child
                        variant="ghost"
                        size="sm"
                        class="h-auto w-full justify-center py-2 text-xs whitespace-normal text-sky-200 hover:bg-white/10 hover:text-white sm:w-auto"
                    >
                        <Link href="/certificados">
                            <ShieldCheck
                                class="mr-1.5 size-3.5 shrink-0 text-amber-300"
                            />
                            Verificar Certificaciones Oficiales
                        </Link>
                    </Button>
                </div>
            </div>
        </div>

        <!-- 2. TARJETAS DE MÉTRICAS PÚBLICAS Y SEGURAS (FICHA TÉCNICA RÁPIDA) -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Horas Lectivas -->
            <Card
                class="border-slate-200 shadow-xs transition-all hover:border-sky-300 dark:border-slate-800"
            >
                <CardHeader class="pb-2">
                    <div class="flex items-center justify-between gap-2">
                        <CardDescription
                            class="text-xs font-bold text-slate-600 dark:text-slate-400"
                        >
                            Horas Académicas
                        </CardDescription>
                        <div
                            class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-[#3484a5] dark:bg-[#153542] dark:text-sky-200"
                        >
                            <Clock class="size-4" />
                        </div>
                    </div>
                    <CardTitle
                        class="pt-1 text-2xl font-black text-slate-900 dark:text-white"
                    >
                        {{ course.horas }} hrs.
                    </CardTitle>
                </CardHeader>
                <CardContent class="text-xs text-slate-600 dark:text-slate-400">
                    Capacitación lectiva y práctica certificada
                </CardContent>
            </Card>

            <!-- Sesiones y Calendario -->
            <Card
                class="border-slate-200 shadow-xs transition-all hover:border-amber-300 dark:border-slate-800"
            >
                <CardHeader class="pb-2">
                    <div class="flex items-center justify-between gap-2">
                        <CardDescription
                            class="text-xs font-bold text-slate-600 dark:text-slate-400"
                        >
                            Sesiones de Clase
                        </CardDescription>
                        <div
                            class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200"
                        >
                            <Calendar class="size-4" />
                        </div>
                    </div>
                    <CardTitle
                        class="pt-1 text-2xl font-black text-slate-900 dark:text-white"
                    >
                        {{ course.total_sesiones }} sesiones
                    </CardTitle>
                </CardHeader>
                <CardContent class="text-xs text-slate-600 dark:text-slate-400">
                    {{
                        formatearRangoFechas(
                            course.fecha_inicio,
                            course.fecha_fin,
                        )
                    }}
                </CardContent>
            </Card>

            <!-- Asistencia Mínima Requerida -->
            <Card
                class="border-slate-200 shadow-xs transition-all hover:border-emerald-300 dark:border-slate-800"
            >
                <CardHeader class="pb-2">
                    <div class="flex items-center justify-between gap-2">
                        <CardDescription
                            class="text-xs font-bold text-slate-600 dark:text-slate-400"
                        >
                            Asistencia Requerida
                        </CardDescription>
                        <div
                            class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200"
                        >
                            <UserCheck class="size-4" />
                        </div>
                    </div>
                    <CardTitle
                        class="pt-1 text-2xl font-black text-slate-900 dark:text-white"
                    >
                        {{ course.porcentaje_asistencia_minima }}% mínimo
                    </CardTitle>
                </CardHeader>
                <CardContent class="text-xs text-slate-600 dark:text-slate-400">
                    Obligatorio para obtención de certificación
                </CardContent>
            </Card>

            <!-- Vacantes y Disponibilidad -->
            <Card
                class="border-slate-200 shadow-xs transition-all hover:border-sky-300 dark:border-slate-800"
            >
                <CardHeader class="pb-2">
                    <div class="flex items-center justify-between gap-2">
                        <CardDescription
                            class="text-xs font-bold text-slate-600 dark:text-slate-400"
                        >
                            Vacantes Disponibles
                        </CardDescription>
                        <div
                            class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-900 dark:bg-slate-800 dark:text-slate-200"
                        >
                            <Users class="size-4" />
                        </div>
                    </div>
                    <CardTitle
                        class="flex flex-wrap items-baseline gap-2 pt-1 text-2xl font-black text-sky-950 dark:text-[#badbe9]"
                    >
                        <span>{{ availableSpots }}</span>
                        <span class="text-xs font-normal text-slate-500"
                            >de {{ course.capacidad }} cupos</span
                        >
                    </CardTitle>
                </CardHeader>
                <CardContent
                    class="space-y-1.5 text-xs text-slate-600 dark:text-slate-400"
                >
                    <div
                        class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800"
                    >
                        <div
                            class="h-full rounded-full bg-[#3484a5] transition-all dark:bg-[#2ca792]"
                            :style="{ width: `${enrollmentPercentage}%` }"
                        />
                    </div>
                    <div class="text-[11px] text-slate-500">
                        {{ totalEnrolled }} participantes registrados
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- AVISOS Y RECORDATORIOS DEL CURSO PARA PARTICIPANTES INSCRITOS -->
        <Card
            v-if="myEnrollment && course.avisos && course.avisos.length > 0"
            class="border-sky-200 bg-sky-50/40 shadow-xs dark:border-sky-900/60 dark:bg-[#112833]/50"
        >
            <CardHeader class="pb-3">
                <CardTitle
                    class="flex items-center gap-2 text-sm font-black text-slate-900 sm:text-base dark:text-white"
                >
                    <Bell class="size-4 shrink-0 text-[#3484a5]" />
                    <span class="min-w-0 break-words"
                        >Avisos y Recordatorios Oficiales de la
                        Capacitación</span
                    >
                </CardTitle>
                <CardDescription
                    class="text-xs text-slate-600 dark:text-slate-400"
                >
                    Comunicados sobre horarios, fechas, sesiones y
                    actualizaciones emitidos por el instructor.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-2.5">
                <div
                    v-for="notice in course.avisos"
                    :key="notice.id"
                    class="min-w-0 rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-2xs dark:border-slate-800 dark:bg-slate-900/90"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <span
                            class="min-w-0 text-xs font-black break-words text-slate-900 dark:text-white"
                        >
                            {{ notice.titulo }}
                        </span>
                        <span
                            class="shrink-0 rounded-full bg-sky-100 px-2 py-0.5 text-[10px] font-black text-[#3484a5] uppercase dark:bg-[#153542] dark:text-sky-200"
                        >
                            {{ notice.tipo }}
                        </span>
                    </div>
                    <p
                        class="mt-1 text-xs leading-relaxed break-words text-slate-600 dark:text-slate-300"
                    >
                        {{ notice.mensaje }}
                    </p>
                </div>
            </CardContent>
        </Card>

        <!-- 3. SI EL PARTICIPANTE ESTÁ AUTENTICADO Y MATRICULADO: TARJETA CONFIDENCIAL PERSONAL -->
        <Card
            v-if="myEnrollment"
            class="border-2 border-emerald-400 bg-emerald-50/40 shadow-md dark:border-emerald-800 dark:bg-emerald-950/20"
        >
            <CardHeader
                class="border-b border-emerald-200 bg-emerald-100/50 p-4 sm:p-5 dark:border-emerald-900/60 dark:bg-emerald-900/30"
            >
                <div
                    class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between"
                >
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <Badge
                                class="bg-emerald-700 text-xs font-bold text-white"
                            >
                                <Check class="mr-1 size-3 shrink-0" />
                                Matrícula Activa
                            </Badge>
                            <span
                                class="font-mono text-xs font-bold text-slate-600 dark:text-slate-400"
                            >
                                DNI: {{ myEnrollment.dni }}
                            </span>
                        </div>
                        <CardTitle
                            class="text-lg font-black break-words text-slate-900 dark:text-white"
                        >
                            Tu Estado Académico en este Curso
                        </CardTitle>
                        <CardDescription
                            class="text-xs break-words text-slate-700 dark:text-slate-300"
                        >
                            Participante:
                            <strong>{{ myEnrollment.nombre_completo }}</strong>
                        </CardDescription>
                    </div>

                    <!-- Botones de Acción Personal -->
                    <div class="flex flex-wrap items-center gap-2">
                        <!-- Botón Ver Credencial con QR -->
                        <Button
                            variant="outline"
                            size="sm"
                            class="h-auto min-h-9 w-full border-emerald-300 bg-white py-2 text-center text-xs font-bold whitespace-normal hover:bg-emerald-50 sm:w-auto dark:border-emerald-800 dark:bg-slate-900"
                            @click="modalCredencialAbierto = true"
                        >
                            <QrCode
                                class="mr-1.5 size-3.5 shrink-0 text-[#3484a5] dark:text-[#88c0d7]"
                            />
                            Mi Credencial QR
                        </Button>

                        <!-- Botón Descargar Certificado si fue emitido -->
                        <Button
                            v-if="myEnrollment.certificado"
                            size="sm"
                            class="h-auto min-h-9 w-full bg-emerald-700 py-2 text-center text-xs font-black whitespace-normal text-white shadow-xs hover:bg-emerald-800 sm:w-auto"
                            @click="openCertificatePreview"
                        >
                            <Award
                                class="mr-1.5 size-4 shrink-0 text-amber-300"
                            />
                            Ver / Descargar Mi Certificado Oficial
                        </Button>
                    </div>
                </div>
            </CardHeader>

            <CardContent class="space-y-4 p-4 sm:p-5">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <!-- Estado Académico -->
                    <div
                        class="rounded-xl border border-slate-200 bg-white p-3.5 dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div
                            class="text-xs font-bold tracking-wider text-slate-500 uppercase"
                        >
                            Estado Académico
                        </div>
                        <div
                            class="mt-1 flex items-center gap-1.5 text-sm font-black text-slate-900 capitalize dark:text-white"
                        >
                            <span
                                class="size-2 rounded-full"
                                :class="
                                    myEnrollment.estado === 'aprobado'
                                        ? 'bg-emerald-500'
                                        : 'bg-amber-500'
                                "
                            />
                            {{ myEnrollment.estado.replace('_', ' ') }}
                        </div>
                    </div>

                    <!-- Asistencia Acumulada -->
                    <div
                        class="rounded-xl border border-slate-200 bg-white p-3.5 dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div
                            class="text-xs font-bold tracking-wider text-slate-500 uppercase"
                        >
                            Asistencia Registrada
                        </div>
                        <div
                            class="mt-1 text-sm font-black text-slate-900 dark:text-white"
                        >
                            {{ myEnrollment.sesiones_asistidas }} de
                            {{ course.total_sesiones }} sesiones ({{
                                myEnrollment.porcentaje_asistencia
                            }}%)
                        </div>
                        <div
                            class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                        >
                            <div
                                class="h-full rounded-full transition-all"
                                :class="
                                    myEnrollment.porcentaje_asistencia >=
                                    course.porcentaje_asistencia_minima
                                        ? 'bg-emerald-600'
                                        : 'bg-amber-500'
                                "
                                :style="{
                                    width: `${Math.min(100, myEnrollment.porcentaje_asistencia)}%`,
                                }"
                            />
                        </div>
                    </div>

                    <!-- Calificación Final -->
                    <div
                        class="rounded-xl border border-slate-200 bg-white p-3.5 dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div
                            class="text-xs font-bold tracking-wider text-slate-500 uppercase"
                        >
                            Calificación Final
                        </div>
                        <div
                            v-if="
                                myEnrollment.nota_final !== null &&
                                myEnrollment.nota_final !== undefined
                            "
                            class="mt-1 text-base font-black text-sky-950 dark:text-[#badbe9]"
                        >
                            {{ Number(myEnrollment.nota_final).toFixed(2) }} /
                            20.00
                        </div>
                        <div
                            v-else
                            class="mt-1 text-xs font-bold text-slate-500 italic"
                        >
                            Pendiente de calificación final
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- 4. CONTENIDO PRINCIPAL: 2 COLUMNAS (CURRÍCULO Y DOCENTE) -->
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
            <!-- Columna Izquierda (2/3): Malla Curricular y Certificación -->
            <div class="min-w-0 space-y-6 lg:col-span-2">
                <!-- Malla Curricular / Temario Oficial -->
                <Card
                    class="overflow-hidden border-slate-200 shadow-sm dark:border-slate-800"
                >
                    <CardHeader
                        class="border-b bg-slate-50/80 p-5 dark:bg-slate-900/80"
                    >
                        <CardTitle
                            class="flex items-center gap-2 text-base font-black"
                        >
                            <Layers
                                class="size-4 shrink-0 text-[#3484a5] dark:text-[#88c0d7]"
                            />
                            <span class="min-w-0 break-words"
                                >Plan de Estudios y Malla Curricular
                                Oficial</span
                            >
                        </CardTitle>
                        <CardDescription class="text-xs">
                            Estructura académica organizada en módulos temáticos
                            con horas pedagógicas acreditadas.
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4 p-5">
                        <div
                            v-for="(mod, idx) in modules"
                            :key="idx"
                            class="min-w-0 space-y-2 rounded-xl border border-slate-200 bg-white p-4 transition-all hover:border-sky-300 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="flex min-w-0 items-center gap-2">
                                    <span
                                        class="shrink-0 rounded border border-sky-300 bg-sky-100 px-2 py-0.5 font-mono text-xs font-black text-sky-950 dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200"
                                    >
                                        {{ mod.numero }}
                                    </span>
                                    <h3
                                        class="min-w-0 text-sm font-black break-words text-slate-900 dark:text-white"
                                    >
                                        {{ mod.titulo }}
                                    </h3>
                                </div>
                                <span
                                    class="shrink-0 text-xs font-bold text-slate-500"
                                >
                                    {{ mod.horas }}
                                </span>
                            </div>
                            <p
                                class="pl-1 text-xs leading-relaxed break-words text-slate-600 dark:text-slate-400"
                            >
                                {{ mod.temas }}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <!-- Garantía de Calidad y Certificación MDSJ -->
                <Card
                    class="border-sky-200 bg-gradient-to-br from-sky-50/40 via-sky-50/20 to-amber-50/30 shadow-sm dark:border-[#3484a5]/40 dark:from-sky-950/20 dark:via-slate-900 dark:to-amber-950/10"
                >
                    <CardHeader
                        class="border-b border-sky-100 p-5 dark:border-[#3484a5]/40"
                    >
                        <CardTitle
                            class="flex items-center gap-2 text-base font-black text-sky-950 dark:text-sky-200"
                        >
                            <Sparkles class="size-4 text-amber-600" />
                            Certificación Oficial con Validez Nacional
                        </CardTitle>
                        <CardDescription
                            class="text-xs text-[#3484a5]/80 dark:text-[#badbe9]/80"
                        >
                            Garantía académica institucional respaldada por la
                            Municipalidad Distrital de San Jerónimo.
                        </CardDescription>
                    </CardHeader>
                    <CardContent
                        class="space-y-3 p-5 text-xs leading-relaxed text-slate-700 dark:text-slate-300"
                    >
                        <div class="flex items-start gap-2.5">
                            <CheckCircle2
                                class="mt-0.5 size-4 shrink-0 text-emerald-600"
                            />
                            <span
                                ><strong>Requisito de Aprobación:</strong> Haber
                                alcanzado una calificación vigesimal mínima de
                                11.00 puntos y cumplir con al menos el
                                {{ course.porcentaje_asistencia_minima }}% de
                                asistencias a las clases programadas.</span
                            >
                        </div>
                        <div class="flex items-start gap-2.5">
                            <CheckCircle2
                                class="mt-0.5 size-4 shrink-0 text-emerald-600"
                            />
                            <span
                                ><strong
                                    >Código QR Perpetuo e Inalterable:</strong
                                >
                                Cada diploma incorpora un código QR vectorial
                                nativo de validación permanente que redirige a
                                los registros oficiales en vivo.</span
                            >
                        </div>
                        <div class="flex items-start gap-2.5">
                            <CheckCircle2
                                class="mt-0.5 size-4 shrink-0 text-emerald-600"
                            />
                            <span
                                ><strong>Formato Oficial de 2 Caras:</strong>
                                Diploma de Honor institucional en el anverso y
                                detalle completo de la malla curricular con
                                firma digital en el reverso.</span
                            >
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Columna Derecha (1/3): Docente Responsable y Admisión -->
            <div class="min-w-0 space-y-6">
                <!-- Tarjeta del Docente Responsable -->
                <Card class="border-slate-200 shadow-sm dark:border-slate-800">
                    <CardHeader
                        class="border-b bg-slate-50/80 p-5 dark:bg-slate-900/80"
                    >
                        <CardTitle
                            class="flex items-center gap-2 text-sm font-black"
                        >
                            <GraduationCap
                                class="size-4 shrink-0 text-[#3484a5] dark:text-[#88c0d7]"
                            />
                            Docente Responsable
                        </CardTitle>
                        <CardDescription class="text-xs">
                            Catedrático o especialista a cargo de la cátedra
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-3 p-5">
                        <div class="flex min-w-0 items-center gap-3">
                            <div
                                class="flex size-12 shrink-0 items-center justify-center rounded-full bg-[#3484a5] text-sm font-black text-amber-300 shadow-xs"
                            >
                                {{
                                    instructorDisplayName
                                        .slice(0, 2)
                                        .toUpperCase()
                                }}
                            </div>
                            <div class="min-w-0">
                                <div
                                    class="text-sm font-black break-words text-slate-900 dark:text-white"
                                >
                                    {{ instructorDisplayName }}
                                </div>
                                <div
                                    class="text-xs font-bold text-[#3484a5] dark:text-[#88c0d7]"
                                >
                                    Docente Titular / Especialista
                                </div>
                                <div class="text-[11px] text-slate-500">
                                    Municipalidad Distrital de San Jerónimo -
                                    Cusco, Perú
                                </div>
                            </div>
                        </div>

                        <div
                            v-if="course.docente?.email"
                            class="flex min-w-0 items-center gap-2 border-t pt-2 text-xs text-slate-600 dark:text-slate-400"
                        >
                            <Mail class="size-3.5 shrink-0 text-slate-400" />
                            <span class="min-w-0 truncate">{{
                                course.docente.email
                            }}</span>
                        </div>
                    </CardContent>
                </Card>

                <!-- Requisitos y Admisión -->
                <Card class="border-slate-200 shadow-sm dark:border-slate-800">
                    <CardHeader
                        class="border-b bg-slate-50/80 p-5 dark:bg-slate-900/80"
                    >
                        <CardTitle
                            class="flex items-center gap-2 text-sm font-black"
                        >
                            <BookOpen
                                class="size-4 text-[#3484a5] dark:text-[#88c0d7]"
                            />
                            Requisitos de Participación
                        </CardTitle>
                    </CardHeader>
                    <CardContent
                        class="space-y-2.5 p-5 text-xs text-slate-700 dark:text-slate-300"
                    >
                        <div class="flex items-center gap-2">
                            <div
                                class="size-1.5 shrink-0 rounded-full bg-[#3484a5]"
                            />
                            <span
                                >Documento Nacional de Identidad (DNI)
                                vigente.</span
                            >
                        </div>
                        <div class="flex items-center gap-2">
                            <div
                                class="size-1.5 shrink-0 rounded-full bg-[#3484a5]"
                            />
                            <span
                                >Disponibilidad horaria para las
                                {{ course.total_sesiones }} sesiones.</span
                            >
                        </div>
                        <div class="flex items-center gap-2">
                            <div
                                class="size-1.5 shrink-0 rounded-full bg-[#3484a5]"
                            />
                            <span
                                >Compromiso de asistencia mínima del
                                {{
                                    course.porcentaje_asistencia_minima
                                }}%.</span
                            >
                        </div>
                    </CardContent>
                </Card>

                <!-- Banner de Inscripción Rápida -->
                <div
                    v-if="statusConfig.canEnroll && availableSpots > 0"
                    class="space-y-3 rounded-2xl bg-gradient-to-br from-[#153542] to-[#0b1e27] p-5 text-white shadow-md"
                >
                    <div class="text-sm font-black">
                        ¿Deseas participar en esta capacitación?
                    </div>
                    <p class="text-xs text-sky-200">
                        Quedan únicamente
                        <strong>{{ availableSpots }} vacantes</strong>
                        disponibles para este curso.
                    </p>
                    <Button
                        size="sm"
                        class="w-full cursor-pointer bg-amber-500 text-xs font-black text-slate-950 hover:bg-amber-400"
                        @click="emit('openEnrollment')"
                    >
                        <Plus class="mr-1.5 size-3.5" />
                        Inscribirme Ahora
                    </Button>
                </div>
            </div>
        </div>

        <!-- MODAL: CREDENCIAL QR DEL ALUMNO -->
        <ModalCredencialCurso
            v-model:open="modalCredencialAbierto"
            :course-title="course.titulo"
            :enrollment="
                myEnrollment ? { ...myEnrollment, curso_id: course.id } : null
            "
            :is-loading="false"
            :qr-svg="qrCredencialSvg"
            :qr-code="
                myEnrollment?.codigo_credencial ||
                (myEnrollment ? `INS-${course.id}-${myEnrollment.dni}` : '')
            "
        />

        <!-- MODAL UNIFICADO: VISOR DE CERTIFICADO OFICIAL DEL ALUMNO (ANVERSO / REVERSO) -->
        <DialogoDiplomaCertificado
            v-if="isCertificateModalOpen || hasOpenedCertificateModal"
            :open="isCertificateModalOpen"
            :certificate="myEnrollment?.certificado ?? null"
            @update:open="isCertificateModalOpen = $event"
        />
    </div>
</template>
