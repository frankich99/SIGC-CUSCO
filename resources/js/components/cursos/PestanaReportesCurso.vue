<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { BOTONES_TEMA } from '@/lib/tema';
import { FileSpreadsheet, FileText, Printer, QrCode } from '@lucide/vue';

defineProps<{
    courseId: number;
    totalEnrolled: number;
    totalSessions: number;
}>();
</script>

<template>
    <div class="space-y-6">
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
                        <FileSpreadsheet
                            class="size-4 shrink-0 text-[#3484a5]"
                        />
                        Centro Oficial de Reportes Académicos CSV
                    </CardTitle>
                    <CardDescription class="mt-0.5 text-xs">
                        Archivos descargables con codificación UTF-8 e inclusión
                        de firmas para Microsoft Excel.
                    </CardDescription>
                </div>

                <span class="shrink-0 text-xs font-bold text-slate-500">
                    Total Matriculados: <strong>{{ totalEnrolled }}</strong>
                </span>
            </CardHeader>

            <CardContent class="p-4 sm:p-6">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div
                        class="flex min-w-0 flex-col justify-between space-y-4 rounded-2xl border border-slate-200 bg-slate-50/50 p-4 sm:p-5 dark:border-slate-800 dark:bg-slate-900/50"
                    >
                        <div class="space-y-1.5">
                            <div
                                class="flex items-center gap-2 text-sm font-black text-slate-900 dark:text-white"
                            >
                                <QrCode
                                    class="size-4 shrink-0 text-[#3484a5]"
                                />
                                Matriz Integral de Asistencia
                            </div>
                            <p
                                class="text-xs leading-relaxed text-slate-600 dark:text-slate-400"
                            >
                                Detalle de todas las sesiones programadas
                                (S1..S{{ totalSessions }}), total de asistencias
                                acumuladas y porcentaje oficial de asistencia.
                            </p>
                        </div>

                        <Button
                            as-child
                            size="sm"
                            :class="[
                                BOTONES_TEMA.primario,
                                'min-h-11 w-full text-xs font-black sm:min-h-9',
                            ]"
                        >
                            <a
                                :href="`/cursos/${courseId}/reportes/asistencia-csv`"
                                download
                            >
                                <FileSpreadsheet
                                    class="mr-1.5 size-3.5 shrink-0"
                                />
                                Descargar Matriz CSV
                            </a>
                        </Button>
                    </div>

                    <div
                        class="flex min-w-0 flex-col justify-between space-y-4 rounded-2xl border border-slate-200 bg-slate-50/50 p-4 sm:p-5 dark:border-slate-800 dark:bg-slate-900/50"
                    >
                        <div class="space-y-1.5">
                            <div
                                class="flex items-center gap-2 text-sm font-black text-slate-900 dark:text-white"
                            >
                                <FileText
                                    class="size-4 shrink-0 text-[#3484a5]"
                                />
                                Acta Oficial de Calificaciones Vigesimales
                            </div>
                            <p
                                class="text-xs leading-relaxed text-slate-600 dark:text-slate-400"
                            >
                                Nómina con DNI, nombres completos, notas
                                vigesimales (0-20), condición final
                                (Aprobado/Reprobado) y código de certificación
                                emitido.
                            </p>
                        </div>

                        <div
                            class="flex w-full flex-col gap-2 sm:flex-row md:flex-col xl:flex-row"
                        >
                            <Button
                                as-child
                                size="sm"
                                variant="outline"
                                class="min-h-11 flex-1 border-sky-300 text-xs font-bold text-sky-950 hover:bg-sky-50 sm:min-h-9 dark:border-[#3484a5]/60 dark:bg-slate-900/80 dark:text-sky-200 dark:hover:bg-[#153542]/40"
                            >
                                <a
                                    :href="`/cursos/${courseId}/reportes/acta-csv`"
                                    download
                                >
                                    <FileText
                                        class="mr-1.5 size-3.5 shrink-0"
                                    />
                                    Descargar CSV
                                </a>
                            </Button>

                            <Button
                                as-child
                                size="sm"
                                class="min-h-11 flex-1 cursor-pointer bg-[#3484a5] text-xs font-bold text-white shadow-xs hover:bg-[#256883] sm:min-h-9"
                            >
                                <a
                                    :href="`/cursos/${courseId}/reportes/acta`"
                                    target="_blank"
                                >
                                    <Printer class="mr-1.5 size-3.5 shrink-0" />
                                    Imprimir Acta (PDF)
                                </a>
                            </Button>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
