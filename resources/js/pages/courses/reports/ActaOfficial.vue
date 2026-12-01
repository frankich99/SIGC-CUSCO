<script setup lang="ts">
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
    ActaCourseData as CourseData,
    ActaParticipantData as ParticipantData,
    ActaStatsData as StatsData,
} from '@/types/courses';

const props = defineProps<{
    course: CourseData;
    stats: StatsData;
    participants: ParticipantData[];
}>();

function printDocument(): void {
    window.print();
}
</script>

<template>
    <Head :title="`Acta Oficial - ${course.code} - ${course.title}`" />

    <div
        class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100 print:bg-white print:text-black"
    >
        <!-- BARRA SUPERIOR DE ACCIONES (OCULTA AL IMPRIMIR) -->
        <header
            class="sticky top-0 z-50 border-b border-slate-200 bg-white/95 px-4 py-3 shadow-xs backdrop-blur dark:border-slate-800 dark:bg-slate-900/95 print:hidden"
        >
            <div
                class="mx-auto flex max-w-5xl items-center justify-between gap-4"
            >
                <div class="flex items-center gap-3">
                    <Button
                        as-child
                        variant="ghost"
                        size="sm"
                        class="text-xs font-bold text-slate-600 dark:text-slate-300"
                    >
                        <Link :href="`/courses/${course.id}`">
                            <ArrowLeft class="mr-1.5 size-4" />
                            Volver al Curso
                        </Link>
                    </Button>
                    <div
                        class="hidden h-4 w-px bg-slate-300 sm:block dark:bg-slate-700"
                    />
                    <span
                        class="hidden rounded border border-sky-300 bg-sky-100 px-2.5 py-0.5 font-mono text-xs font-black text-sky-950 sm:inline"
                    >
                        {{ course.code }}
                    </span>
                    <span
                        class="hidden max-w-xs truncate text-xs font-bold text-slate-600 md:inline md:max-w-md dark:text-slate-400"
                    >
                        {{ course.title }}
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <Button
                        type="button"
                        size="sm"
                        class="cursor-pointer bg-[#3484a5] text-xs font-bold text-white shadow-sm hover:bg-[#256883]"
                        @click="printDocument"
                    >
                        <Printer class="mr-1.5 size-4" />
                        Imprimir / Guardar en PDF
                    </Button>
                </div>
            </div>
        </header>

        <!-- CONTENIDO DEL DOCUMENTO A4 IMPRIMIBLE -->
        <main class="mx-auto max-w-5xl p-4 sm:p-8 print:max-w-none print:p-0">
            <article
                class="rounded-xl border border-slate-200 bg-white p-8 text-slate-950 shadow-md sm:p-12 print:rounded-none print:border-none print:p-0 print:shadow-none"
            >
                <!-- MEMBRETE OFICIAL MUNICIPALIDAD DE SAN JERÓNIMO -->
                <header class="mb-6 border-b-2 border-[#3484a5] pb-6">
                    <div
                        class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between sm:gap-6 print:flex-row"
                    >
                        <div class="flex items-center gap-4">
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
                            <div>
                                <h2
                                    class="text-xs font-black tracking-widest text-[#153542] uppercase sm:text-sm"
                                >
                                    Municipalidad Distrital de San Jerónimo ·
                                    Cusco
                                </h2>
                                <h3
                                    class="text-[11px] font-bold tracking-wider text-slate-600 uppercase sm:text-xs"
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

                        <div class="shrink-0 text-right">
                            <div
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-black tracking-wider uppercase"
                                :class="
                                    course.is_acta_closed
                                        ? 'border-emerald-300 bg-emerald-50 text-emerald-900'
                                        : 'border-amber-300 bg-amber-50 text-amber-900'
                                "
                            >
                                <Lock
                                    v-if="course.is_acta_closed"
                                    class="size-3.5 text-emerald-700"
                                />
                                <span>{{
                                    course.is_acta_closed
                                        ? 'Acta Cerrada Oficialmente'
                                        : 'Acta en Edición'
                                }}</span>
                            </div>
                            <div
                                class="mt-1 font-mono text-[10px] text-slate-500"
                            >
                                Cód. Registro: {{ course.code }}
                            </div>
                        </div>
                    </div>

                    <!-- TÍTULO PRINCIPAL DEL ACTA -->
                    <div class="mt-6 text-center">
                        <h1
                            class="text-xl font-black tracking-wide text-slate-950 uppercase sm:text-2xl"
                        >
                            Acta Oficial de Evaluación y Asistencia
                        </h1>
                        <p
                            class="mt-1 text-xs font-semibold text-[#3484a5] sm:text-sm"
                        >
                            {{ course.title }}
                        </p>
                    </div>
                </header>

                <!-- METADATOS DEL CURSO -->
                <section
                    class="mb-6 grid grid-cols-2 gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 text-xs md:grid-cols-4 print:bg-slate-50"
                >
                    <div>
                        <span
                            class="block text-[10px] font-bold text-slate-500 uppercase"
                            >Docente Titular:</span
                        >
                        <span class="font-bold text-slate-900">{{
                            course.instructor_name
                        }}</span>
                    </div>
                    <div>
                        <span
                            class="block text-[10px] font-bold text-slate-500 uppercase"
                            >Horas Académicas:</span
                        >
                        <span class="font-bold text-slate-900"
                            >{{ course.hours }} horas lectivas ({{
                                course.total_sessions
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
                            course.date_range_formal
                        }}</span>
                    </div>
                    <div>
                        <span
                            class="block text-[10px] font-bold text-slate-500 uppercase"
                            >Criterio Aprobatorio:</span
                        >
                        <span class="font-bold text-slate-900"
                            >Asistencia &ge;
                            {{ course.min_attendance_percentage }}% y Nota &ge;
                            11.00</span
                        >
                    </div>
                    <div
                        v-if="course.pdp_code"
                        class="col-span-2 border-t border-slate-200 pt-2"
                    >
                        <span
                            class="block text-[10px] font-bold text-sky-800 uppercase"
                            >Plan de Desarrollo de Personas (PDP / MDSJ):</span
                        >
                        <span class="font-mono font-bold text-slate-900">{{
                            course.pdp_code
                        }}</span>
                        <span
                            v-if="course.pdp_category"
                            class="ml-2 rounded bg-sky-50 px-1.5 py-0.5 text-[10px] font-semibold text-sky-800"
                            >{{ course.pdp_category }}</span
                        >
                    </div>
                    <div
                        v-if="course.modality"
                        class="col-span-2 border-t border-slate-200 pt-2"
                    >
                        <span
                            class="block text-[10px] font-bold text-slate-500 uppercase"
                            >Modalidad de Capacitación:</span
                        >
                        <span class="font-bold text-slate-900 capitalize">{{
                            course.modality
                        }}</span>
                    </div>
                </section>

                <!-- CUADRO DE RESUMEN ESTADÍSTICO -->
                <section
                    class="mb-6 grid grid-cols-2 gap-2 sm:grid-cols-5 print:grid-cols-5"
                >
                    <div class="rounded-lg border bg-slate-50 p-3 text-center">
                        <div
                            class="text-[10px] font-bold text-slate-500 uppercase"
                        >
                            Matriculados
                        </div>
                        <div class="text-lg font-black text-slate-900">
                            {{ stats.total_enrolled }}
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
                            {{ stats.approved_count }}
                        </div>
                    </div>
                    <div
                        class="rounded-lg border border-sky-200 bg-sky-50 p-3 text-center"
                    >
                        <div
                            class="text-[10px] font-bold text-[#296d88] uppercase"
                        >
                            Reprobados
                        </div>
                        <div class="text-lg font-black text-[#3484a5]">
                            {{ stats.failed_count }}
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
                            {{ stats.approval_rate }}%
                        </div>
                    </div>
                    <div
                        class="col-span-2 rounded-lg border bg-slate-50 p-3 text-center sm:col-span-1"
                    >
                        <div
                            class="text-[10px] font-bold text-slate-500 uppercase"
                        >
                            Nota Promedio
                        </div>
                        <div class="text-lg font-black text-slate-900">
                            {{ stats.avg_grade }}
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
                                        <div>{{ p.full_name }}</div>
                                        <div
                                            v-if="
                                                p.organizational_unit ||
                                                p.position
                                            "
                                            class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[9px] font-normal text-slate-500 normal-case print:text-[8px]"
                                        >
                                            <span
                                                v-if="p.organizational_unit"
                                                class="py-0.2 rounded bg-slate-100 px-1 font-semibold text-slate-700"
                                                >{{
                                                    p.organizational_unit
                                                }}</span
                                            >
                                            <span v-if="p.position">{{
                                                p.position
                                            }}</span>
                                        </div>
                                    </td>
                                    <td
                                        class="border border-slate-300 px-2 py-1.5 text-center font-semibold"
                                    >
                                        {{ p.attendance_percentage }}%
                                    </td>
                                    <td
                                        class="border border-slate-300 px-2 py-1.5 text-center font-mono font-black"
                                        :class="
                                            p.status === 'aprobado'
                                                ? 'text-emerald-700'
                                                : 'text-[#22596f]'
                                        "
                                    >
                                        {{ p.final_grade }}
                                    </td>
                                    <td
                                        class="border border-slate-300 px-3 py-1.5 text-[10px] text-slate-700 capitalize"
                                    >
                                        {{ p.final_grade_text }}
                                    </td>
                                    <td
                                        class="border border-slate-300 px-2 py-1.5 text-center text-[10px] font-bold"
                                    >
                                        <span
                                            class="inline-block rounded px-1.5 py-0.5 text-[9px] font-black uppercase"
                                            :class="
                                                p.status === 'aprobado'
                                                    ? 'bg-emerald-100 text-emerald-900'
                                                    : p.status === 'reprobado'
                                                      ? 'bg-sky-100 text-[#3484a5]'
                                                      : 'bg-slate-100 text-slate-700'
                                            "
                                        >
                                            {{ p.status }}
                                        </span>
                                    </td>
                                    <td
                                        class="border border-slate-300 px-2 py-1.5 text-center font-mono text-[9px] font-bold text-slate-800"
                                    >
                                        {{ p.certificate_code }}
                                    </td>
                                    <td
                                        class="max-w-[110px] truncate border border-slate-300 px-2 py-1.5 text-center font-mono text-[8px] text-slate-500"
                                        :title="p.certificate_hash"
                                    >
                                        {{
                                            p.certificate_hash !== '-'
                                                ? p.certificate_hash.slice(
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
                        Cusco, {{ course.acta_date_formal }}
                    </div>

                    <div
                        class="grid grid-cols-1 gap-8 pt-8 text-center text-xs sm:grid-cols-3 print:grid-cols-3"
                    >
                        <div>
                            <div
                                class="mx-auto max-w-[200px] border-t border-slate-800 pt-2"
                            >
                                <div
                                    class="text-[11px] font-bold text-slate-900 uppercase"
                                >
                                    {{ course.instructor_name }}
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
                                    class="text-[11px] font-bold text-slate-900 uppercase"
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
                                    class="text-[11px] font-bold text-slate-900 uppercase"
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

<style scoped>
@media print {
    @page {
        size: A4 portrait;
        margin: 12mm 10mm;
    }

    body {
        background: white !important;
        color: black !important;
    }
}
</style>
