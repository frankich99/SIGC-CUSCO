<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
    Printer,
    ArrowLeft,
    ShieldCheck,
    Lock,
    Award,
    Users,
    CheckCircle2,
    XCircle,
    Calendar,
    GraduationCap,
} from '@lucide/vue';
import type {
    DatosCursoActa as CourseData,
    DatosParticipanteActa as ParticipantData,
    DatosEstadisticasActa as StatsData,
} from '@/types/cursos';

const props = defineProps<{
    curso: CourseData;
    estadisticas: StatsData;
    participantes: ParticipantData[];
}>();
const course = computed(() => props.curso);
const stats = computed(() => props.estadisticas);
const participants = computed(() => props.participantes);

function printDocument(): void {
    window.print();
}

function formatGrade(value: string | number | null | undefined): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }
    const parsed = Number(value);
    if (!Number.isFinite(parsed)) {
        return String(value);
    }
    return parsed.toFixed(2);
}
</script>

<template>
    <div
        class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100 print:bg-white print:text-black"
    >
        <Head :title="`Acta Oficial - ${course.codigo} - ${course.titulo}`" />
        <!-- BARRA SUPERIOR DE ACCIONES (OCULTA AL IMPRIMIR) -->
        <header
            class="sticky top-0 z-50 border-b border-slate-200 bg-white/95 px-4 py-3 shadow-xs backdrop-blur dark:border-slate-800 dark:bg-slate-900/95 print:hidden"
        >
            <div
                class="mx-auto flex max-w-5xl items-center justify-between gap-2 sm:gap-4"
            >
                <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-3">
                    <Button
                        as-child
                        variant="ghost"
                        size="sm"
                        class="shrink-0 text-xs font-bold text-slate-600 dark:text-slate-300"
                    >
                        <Link :href="`/cursos/${course.id}`">
                            <ArrowLeft class="size-4 shrink-0" />
                            <span class="min-[380px]:hidden">Volver</span>
                            <span class="hidden min-[380px]:inline"
                                >Volver al Curso</span
                            >
                        </Link>
                    </Button>
                    <div
                        class="hidden h-4 w-px shrink-0 bg-slate-300 sm:block dark:bg-slate-700"
                    />
                    <span
                        class="hidden shrink-0 rounded border border-sky-300 bg-sky-100 px-2.5 py-0.5 font-mono text-xs font-black text-sky-950 sm:inline dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200"
                    >
                        {{ course.codigo }}
                    </span>
                    <span
                        class="hidden min-w-0 flex-1 truncate text-xs font-bold text-slate-600 md:block dark:text-slate-400"
                    >
                        {{ course.titulo }}
                    </span>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <Button
                        type="button"
                        size="sm"
                        class="cursor-pointer bg-[#3484a5] text-xs font-bold text-white shadow-sm hover:bg-[#256883]"
                        @click="printDocument"
                    >
                        <Printer class="size-4 shrink-0" />
                        <span class="min-[420px]:hidden">Imprimir / PDF</span>
                        <span class="hidden min-[420px]:inline"
                            >Imprimir / Guardar en PDF</span
                        >
                    </Button>
                </div>
            </div>
        </header>

        <!-- CONTENIDO DEL DOCUMENTO A4 IMPRIMIBLE -->
        <main class="mx-auto max-w-5xl p-4 sm:p-8 print:max-w-none print:p-0">
            <article
                class="rounded-xl border border-slate-200 bg-white p-4 text-slate-950 shadow-md sm:p-8 lg:p-12 print:rounded-none print:border-none print:p-0 print:shadow-none"
            >
                <!-- MEMBRETE OFICIAL MUNICIPALIDAD DE SAN JERÓNIMO -->
                <header class="mb-6 border-b-2 border-[#3484a5] pb-6">
                    <div
                        class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between sm:gap-6 print:flex-row"
                    >
                        <div
                            class="flex min-w-0 items-start gap-3 sm:items-center sm:gap-4"
                        >
                            <div
                                class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white p-1 shadow-sm ring-1 ring-sky-950/20 print:ring-0"
                            >
                                <picture
                                    ><source
                                        srcset="/images/mdsj/escudo_sm.webp"
                                        type="image/webp" />
                                    <img
                                        src="/images/mdsj/escudo_sm.png"
                                        alt="MDSJ"
                                        class="size-full object-contain"
                                        width="60"
                                        height="60"
                                /></picture>
                            </div>
                            <div class="min-w-0">
                                <h2
                                    class="text-xs font-black tracking-widest break-words text-[#153542] uppercase sm:text-sm"
                                >
                                    Municipalidad Distrital de San Jerónimo ·
                                    Cusco
                                </h2>
                                <h3
                                    class="text-[11px] font-bold tracking-wider break-words text-slate-600 uppercase sm:text-xs"
                                >
                                    Sistema Integral de Gestión de
                                    Capacitaciones — SIGC-MDSJ
                                </h3>
                                <p
                                    class="text-[10px] font-medium text-slate-500"
                                >
                                    Gerencia de Desarrollo Social y Humano ·
                                    Registro Oficial de Capacitaciones
                                </p>
                            </div>
                        </div>

                        <div class="shrink-0 text-left sm:text-right">
                            <div
                                class="inline-flex max-w-full items-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-black tracking-wider uppercase sm:px-3 sm:text-xs"
                                :class="
                                    course.acta_cerrada
                                        ? 'border-emerald-300 bg-emerald-50 text-emerald-900'
                                        : 'border-amber-300 bg-amber-50 text-amber-900'
                                "
                            >
                                <Lock
                                    v-if="course.acta_cerrada"
                                    class="size-3.5 shrink-0 text-emerald-700"
                                />
                                <span>{{
                                    course.acta_cerrada
                                        ? 'Acta Cerrada Oficialmente'
                                        : 'Acta en Edición'
                                }}</span>
                            </div>
                            <div
                                class="mt-1 font-mono text-[10px] text-slate-500"
                            >
                                Cód. Registro: {{ course.codigo }}
                            </div>
                        </div>
                    </div>

                    <!-- TÍTULO PRINCIPAL DEL ACTA -->
                    <div class="mt-6 text-center">
                        <h1
                            class="text-xl font-black tracking-wide break-words text-slate-950 uppercase sm:text-2xl"
                        >
                            Acta Oficial de Evaluación y Asistencia
                        </h1>
                        <p
                            class="mt-1 text-xs font-semibold break-words text-[#3484a5] sm:text-sm"
                        >
                            {{ course.titulo }}
                        </p>
                    </div>
                </header>

                <!-- METADATOS DEL CURSO -->
                <section
                    class="mb-6 grid grid-cols-1 gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 text-xs min-[420px]:grid-cols-2 md:grid-cols-4 print:grid-cols-4 print:bg-slate-50"
                >
                    <div>
                        <span
                            class="block text-[10px] font-bold text-slate-500 uppercase"
                            >Docente Titular:</span
                        >
                        <span class="font-bold text-slate-900">{{
                            course.nombre_docente
                        }}</span>
                    </div>
                    <div>
                        <span
                            class="block text-[10px] font-bold text-slate-500 uppercase"
                            >Horas Académicas:</span
                        >
                        <span class="font-bold text-slate-900"
                            >{{ course.horas }} horas lectivas ({{
                                course.total_sesiones
                            }}
                            sesiones)</span
                        >
                    </div>
                    <div>
                        <span
                            class="block text-[10px] font-bold text-slate-500 uppercase"
                            >Período de Ejecución:</span
                        >
                        <span class="font-bold text-slate-900">{{
                            course.rango_fechas_formal
                        }}</span>
                    </div>
                    <div>
                        <span
                            class="block text-[10px] font-bold text-slate-500 uppercase"
                            >Criterio Aprobatorio:</span
                        >
                        <span class="font-bold text-slate-900"
                            >Asistencia &ge;
                            {{ course.porcentaje_asistencia_minima }}% y Nota
                            &ge; 11.00</span
                        >
                    </div>
                    <div
                        v-if="course.codigo_pdp"
                        class="border-t border-slate-200 pt-2 min-[420px]:col-span-2"
                    >
                        <span
                            class="block text-[10px] font-bold text-sky-800 uppercase"
                            >Plan de Desarrollo de Personas (PDP / MDSJ):</span
                        >
                        <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                            <span class="font-mono font-bold text-slate-900">{{
                                course.codigo_pdp
                            }}</span>
                            <span
                                v-if="course.categoria_pdp"
                                class="rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-sky-800"
                                >{{ course.categoria_pdp }}</span
                            >
                        </div>
                    </div>
                    <div
                        v-if="course.modalidad"
                        class="border-t border-slate-200 pt-2 min-[420px]:col-span-2"
                    >
                        <span
                            class="block text-[10px] font-bold text-slate-500 uppercase"
                            >Modalidad de Capacitación:</span
                        >
                        <span class="font-bold text-slate-900 capitalize">{{
                            course.modalidad
                        }}</span>
                    </div>
                </section>

                <!-- CUADRO DE RESUMEN ESTADÍSTICO -->
                <section
                    class="mb-6 grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-5 print:grid-cols-5"
                >
                    <div
                        class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-center"
                    >
                        <div
                            class="text-[10px] font-bold text-slate-500 uppercase"
                        >
                            Matriculados
                        </div>
                        <div class="text-lg font-black text-slate-900">
                            {{ stats.total_inscritos }}
                        </div>
                    </div>
                    <div
                        class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-center"
                    >
                        <div
                            class="text-[10px] font-bold text-emerald-800 uppercase"
                        >
                            Aprobados
                        </div>
                        <div class="text-lg font-black text-emerald-900">
                            {{ stats.cantidad_aprobados }}
                        </div>
                    </div>
                    <div
                        class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-center"
                    >
                        <div
                            class="text-[10px] font-bold text-rose-800 uppercase"
                        >
                            Reprobados
                        </div>
                        <div class="text-lg font-black text-rose-900">
                            {{ stats.cantidad_reprobados }}
                        </div>
                    </div>
                    <div
                        class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-center"
                    >
                        <div
                            class="text-[10px] font-bold text-amber-800 uppercase"
                        >
                            % Aprobación
                        </div>
                        <div class="text-lg font-black text-amber-900">
                            {{ stats.tasa_aprobacion }}%
                        </div>
                    </div>
                    <div
                        class="col-span-2 rounded-lg border border-slate-200 bg-slate-50 p-3 text-center sm:col-span-1"
                    >
                        <div
                            class="text-[10px] font-bold text-slate-500 uppercase"
                        >
                            Nota Promedio
                        </div>
                        <div class="text-lg font-black text-slate-900">
                            {{ stats.promedio_notas }}
                        </div>
                    </div>
                </section>

                <!-- TABLA OFICIAL DE NOTAS Y ASISTENCIA -->
                <section class="mb-8">
                    <div class="overflow-x-auto">
                        <table
                            class="w-full border-collapse border border-slate-300 text-left text-[11px]"
                        >
                            <thead>
                                <tr
                                    class="bg-[#153542] text-[10px] font-bold tracking-wider text-white uppercase"
                                >
                                    <th
                                        class="w-8 border border-[#22596f] px-2 py-2 text-center"
                                    >
                                        N°
                                    </th>
                                    <th
                                        class="w-20 border border-[#22596f] px-2.5 py-2 text-center font-mono"
                                    >
                                        DNI
                                    </th>
                                    <th
                                        class="border border-[#22596f] px-3 py-2"
                                    >
                                        Apellidos y Nombres
                                    </th>
                                    <th
                                        class="w-16 border border-[#22596f] px-2 py-2 text-center"
                                    >
                                        Asist. (%)
                                    </th>
                                    <th
                                        class="w-14 border border-[#22596f] px-2 py-2 text-center"
                                    >
                                        Nota
                                    </th>
                                    <th
                                        class="border border-[#22596f] px-3 py-2"
                                    >
                                        Nota en Letras
                                    </th>
                                    <th
                                        class="w-24 border border-[#22596f] px-2 py-2 text-center"
                                    >
                                        Condición
                                    </th>
                                    <th
                                        class="border border-[#22596f] px-3 py-2 text-center font-mono text-[9px]"
                                    >
                                        Código Diploma
                                    </th>
                                    <th
                                        class="w-28 border border-[#22596f] px-2 py-2 text-center font-mono text-[8px]"
                                    >
                                        Firma HMAC
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="(p, index) in participants"
                                    :key="p.id"
                                    class="border-b border-slate-200 transition-colors hover:bg-slate-50/80"
                                    :class="
                                        index % 2 === 1
                                            ? 'bg-slate-50/50'
                                            : 'bg-white'
                                    "
                                >
                                    <td
                                        class="border border-slate-300 px-2 py-1.5 text-center font-bold text-slate-600"
                                    >
                                        {{ index + 1 }}
                                    </td>
                                    <td
                                        class="border border-slate-300 px-2.5 py-1.5 text-center font-mono font-bold text-slate-800"
                                    >
                                        {{ p.dni }}
                                    </td>
                                    <td
                                        class="border border-slate-300 px-3 py-1.5 font-bold text-slate-900 uppercase"
                                    >
                                        <div>{{ p.nombre_completo }}</div>
                                        <div
                                            v-if="p.unidad_organica || p.cargo"
                                            class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[9px] font-normal text-slate-500 normal-case print:text-[8px]"
                                        >
                                            <span
                                                v-if="p.unidad_organica"
                                                class="rounded bg-slate-100 px-1 py-0.5 font-semibold text-slate-700"
                                                >{{ p.unidad_organica }}</span
                                            >
                                            <span v-if="p.cargo">{{
                                                p.cargo
                                            }}</span>
                                        </div>
                                    </td>
                                    <td
                                        class="border border-slate-300 px-2 py-1.5 text-center font-semibold"
                                    >
                                        {{ p.porcentaje_asistencia }}%
                                    </td>
                                    <td
                                        class="border border-slate-300 px-2 py-1.5 text-center font-mono font-black"
                                        :class="
                                            p.estado === 'aprobado'
                                                ? 'text-emerald-700'
                                                : p.estado === 'reprobado'
                                                  ? 'text-rose-700'
                                                  : 'text-slate-700'
                                        "
                                    >
                                        {{ formatGrade(p.nota_final) }}
                                    </td>
                                    <td
                                        class="border border-slate-300 px-3 py-1.5 text-[10px] text-slate-700 capitalize"
                                    >
                                        {{ p.nota_final_texto }}
                                    </td>
                                    <td
                                        class="border border-slate-300 px-2 py-1.5 text-center text-[10px] font-bold"
                                    >
                                        <span
                                            class="inline-block rounded px-1.5 py-0.5 text-[9px] font-black uppercase"
                                            :class="
                                                p.estado === 'aprobado'
                                                    ? 'bg-emerald-100 text-emerald-900'
                                                    : p.estado === 'reprobado'
                                                      ? 'bg-rose-100 text-rose-800'
                                                      : 'bg-slate-100 text-slate-700'
                                            "
                                        >
                                            {{ p.estado }}
                                        </span>
                                    </td>
                                    <td
                                        class="border border-slate-300 px-2 py-1.5 text-center font-mono text-[9px] font-bold whitespace-nowrap text-slate-800 print:whitespace-normal"
                                    >
                                        {{ p.codigo_certificado }}
                                    </td>
                                    <td
                                        class="max-w-[110px] truncate border border-slate-300 px-2 py-1.5 text-center font-mono text-[8px] text-slate-500"
                                        :title="p.hash_certificado"
                                    >
                                        {{
                                            p.hash_certificado !== '-'
                                                ? p.hash_certificado.slice(
                                                      0,
                                                      14,
                                                  ) + '...'
                                                : '-'
                                        }}
                                    </td>
                                </tr>
                                <tr v-if="participants.length === 0">
                                    <td
                                        colspan="9"
                                        class="border border-slate-300 px-4 py-8 text-center text-slate-500 italic"
                                    >
                                        No hay participantes registrados en esta
                                        capacitación.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- FECHA Y FIRMAS OFICIALES -->
                <footer class="border-t border-slate-200 pt-6">
                    <div class="mb-12 text-right text-xs text-slate-600">
                        Cusco, {{ course.fecha_acta_formal }}
                    </div>

                    <div
                        class="grid grid-cols-1 gap-8 pt-8 text-center text-xs sm:grid-cols-3 print:grid-cols-3"
                    >
                        <div>
                            <div
                                class="mx-auto max-w-[200px] border-t border-slate-800 pt-2"
                            >
                                <div
                                    class="text-[11px] font-bold break-words text-slate-900 uppercase"
                                >
                                    {{ course.nombre_docente }}
                                </div>
                                <div class="text-[10px] text-slate-500">
                                    Docente Titular / Responsable
                                </div>
                            </div>
                        </div>
                        <div>
                            <div
                                class="mx-auto max-w-[200px] border-t border-slate-800 pt-2"
                            >
                                <div
                                    class="text-[11px] font-bold break-words text-slate-900 uppercase"
                                >
                                    Coordinación Académica
                                </div>
                                <div class="text-[10px] text-slate-500">
                                    Gerencia de Desarrollo Social - MDSJ
                                </div>
                            </div>
                        </div>
                        <div>
                            <div
                                class="mx-auto max-w-[200px] border-t border-slate-800 pt-2"
                            >
                                <div
                                    class="text-[11px] font-bold break-words text-slate-900 uppercase"
                                >
                                    Dirección General
                                </div>
                                <div class="text-[10px] text-slate-500">
                                    Sistema SIGC-MDSJ - San Jerónimo
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        class="mt-8 flex flex-col gap-1 border-t border-slate-100 pt-4 text-center font-mono text-[9px] text-slate-400 sm:flex-row sm:items-center sm:justify-between sm:text-left print:flex-row print:text-left"
                    >
                        <span
                            >Municipalidad Distrital de San Jerónimo · Sistema
                            SIGC-MDSJ</span
                        >
                        <span
                            >Documento Oficial Certificado
                            Criptográficamente</span
                        >
                    </div>
                </footer>
            </article>
        </main>
    </div>
</template>

<style>
@media print {
    @page {
        size: A4 landscape;
        margin: 10mm;
    }

    body {
        background: white !important;
        color: black !important;
    }
}
</style>
