<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, GraduationCap } from '@lucide/vue';
import FormularioCurso from '@/components/cursos/FormularioCurso.vue';
import PageContainer from '@/components/PageContainer.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type { DatosEditablesCurso, ResumenDocente } from '@/types/cursos';

const props = defineProps<{
    curso: DatosEditablesCurso;
    docentes?: ResumenDocente[];
}>();
const course = props.curso;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel Principal', href: '/panel' },
    { title: 'Capacitaciones', href: '/cursos' },
    { title: props.curso.titulo, href: `/cursos/${props.curso.id}` },
    { title: 'Editar', href: `/cursos/${props.curso.id}/editar` },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head :title="`Editar Capacitación: ${course.codigo} - SIGC-MDSJ`" />

        <PageContainer>
            <!-- CABECERA INSTITUCIONAL MDSJ CUSCO -->
            <div
                class="flex flex-col justify-between gap-4 border-b border-slate-200/90 pb-5 sm:flex-row sm:items-center dark:border-slate-800"
            >
                <div class="min-w-0 space-y-1">
                    <div class="flex items-center gap-2">
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#3484a5] text-white shadow-xs ring-1 ring-[#3484a5]/30"
                        >
                            <GraduationCap class="size-5 text-amber-300" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1
                                    class="text-xl font-black tracking-tight text-slate-950 sm:text-2xl dark:text-white"
                                >
                                    Editar Capacitación
                                </h1>
                                <span
                                    class="shrink-0 rounded border border-sky-300 bg-sky-100 px-2 py-0.5 font-mono text-xs font-black whitespace-nowrap text-sky-950 dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200"
                                >
                                    {{ course.codigo }}
                                </span>
                            </div>
                            <p
                                class="text-xs font-medium text-slate-600 sm:text-sm dark:text-slate-400"
                            >
                                Modificación de parámetros académicos, fechas y
                                aforo del programa.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2.5">
                    <Button
                        as-child
                        variant="outline"
                        size="sm"
                        class="min-h-10 cursor-pointer border-slate-300 bg-white text-xs font-bold text-slate-800 shadow-2xs hover:bg-sky-50 hover:text-[#3484a5] sm:min-h-8 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800 dark:hover:text-[#88c0d7]"
                    >
                        <Link :href="`/cursos/${course.id}`">
                            <ArrowLeft
                                class="mr-1.5 size-3.5 text-[#296d88] dark:text-[#88c0d7]"
                            />
                            Ver Detalles del Curso
                        </Link>
                    </Button>
                </div>
            </div>

            <FormularioCurso
                mode="edit"
                :course="course"
                :docentes="docentes ?? []"
            />
        </PageContainer>
    </AppLayout>
</template>
