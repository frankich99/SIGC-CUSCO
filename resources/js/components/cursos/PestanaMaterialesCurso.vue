<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { urlHttpSegura } from '@/lib/sanitizar';
import type { ElementoMaterialCurso } from '@/types/cursos';
import { ExternalLink, Plus, Trash2, Video } from '@lucide/vue';

export type { ElementoMaterialCurso };

defineProps<{
    materials: ElementoMaterialCurso[];
    canManage: boolean;
}>();

const emit = defineEmits<{
    (e: 'add'): void;
    (e: 'delete', materialId: number): void;
}>();

function badgeClass(type: ElementoMaterialCurso['tipo']): string {
    switch (type) {
        case 'video':
            return 'bg-sky-100 text-[#153542] dark:bg-[#153542] dark:text-sky-200';
        case 'diapositiva':
            return 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
        case 'documento':
            return 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300';
        default:
            return 'bg-purple-100 text-purple-800 dark:bg-purple-950/60 dark:text-purple-300';
    }
}
</script>

<template>
    <div class="space-y-6">
        <Card
            class="overflow-hidden border-slate-200 shadow-sm dark:border-slate-800"
        >
            <CardHeader
                class="border-b border-slate-200 bg-slate-50/70 p-4 sm:p-5 dark:border-slate-800 dark:bg-slate-900/40"
            >
                <div
                    class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
                >
                    <div class="min-w-0">
                        <CardTitle
                            class="flex items-center gap-2 text-base font-black text-slate-950 sm:text-lg dark:text-white"
                        >
                            <Video class="size-5 shrink-0 text-[#3484a5]" />
                            Recursos Didácticos y Grabaciones Oficiales
                        </CardTitle>
                        <CardDescription class="text-xs text-slate-500">
                            Repositorio institucional de diapositivas,
                            normativas, materiales de lectura y grabaciones de
                            las sesiones.
                        </CardDescription>
                    </div>

                    <Button
                        v-if="canManage"
                        type="button"
                        size="sm"
                        class="min-h-11 w-full shrink-0 justify-center bg-[#3484a5] px-4 text-xs font-bold text-white hover:bg-[#286a85] sm:min-h-9 md:w-auto"
                        @click="emit('add')"
                    >
                        <Plus class="mr-1.5 size-4 shrink-0" />
                        Agregar Material / Grabación
                    </Button>
                </div>
            </CardHeader>

            <CardContent class="p-4 sm:p-6">
                <div
                    v-if="materials.length === 0"
                    class="rounded-xl border border-dashed border-slate-300 p-8 text-center sm:p-12 dark:border-slate-700"
                >
                    <Video
                        class="mx-auto mb-2 size-10 text-slate-300 dark:text-slate-600"
                    />
                    <h4
                        class="text-sm font-bold text-slate-700 dark:text-slate-300"
                    >
                        No hay materiales didácticos registrados
                    </h4>
                    <p class="mt-1 text-xs text-slate-500">
                        El ponente o administrador aún no ha cargado
                        diapositivas o grabaciones para este curso.
                    </p>
                    <Button
                        v-if="canManage"
                        type="button"
                        variant="outline"
                        size="sm"
                        class="mt-4 min-h-11 px-4 text-xs font-bold sm:min-h-9"
                        @click="emit('add')"
                    >
                        <Plus class="mr-1.5 size-3.5" />
                        Adjuntar primer recurso
                    </Button>
                </div>

                <div
                    v-else
                    class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <div
                        v-for="mat in materials"
                        :key="mat.id"
                        class="flex min-w-0 flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 transition-all hover:shadow-md dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div class="min-w-0">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <span
                                    class="rounded-md px-2 py-0.5 text-[10px] font-black uppercase"
                                    :class="badgeClass(mat.tipo)"
                                >
                                    {{ mat.tipo }}
                                </span>

                                <button
                                    v-if="canManage"
                                    type="button"
                                    @click="emit('delete', mat.id)"
                                    class="flex min-h-11 min-w-11 shrink-0 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-red-50 hover:text-red-600 sm:min-h-8 sm:min-w-8 dark:hover:bg-red-950/30"
                                    title="Eliminar recurso"
                                    aria-label="Eliminar recurso"
                                >
                                    <Trash2 class="size-4" />
                                </button>
                            </div>

                            <h4
                                class="mt-2.5 line-clamp-2 text-sm font-black break-words text-slate-950 dark:text-white"
                            >
                                {{ mat.titulo }}
                            </h4>

                            <p
                                v-if="mat.descripcion"
                                class="mt-1 line-clamp-3 text-xs break-words text-slate-500"
                            >
                                {{ mat.descripcion }}
                            </p>
                        </div>

                        <div
                            class="mt-4 border-t border-slate-100 pt-3 dark:border-slate-800"
                        >
                            <a
                                v-if="urlHttpSegura(mat.enlace)"
                                :href="urlHttpSegura(mat.enlace)!"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg bg-[#3484a5]/10 px-3 py-2 text-xs font-bold text-[#3484a5] transition-colors hover:bg-[#3484a5] hover:text-white sm:min-h-9"
                            >
                                <ExternalLink class="size-3.5" />
                                <span>Abrir Recurso / Enlace</span>
                            </a>
                            <span
                                v-else
                                class="inline-flex w-full items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-[11px] font-semibold text-slate-500 dark:border-slate-800 dark:bg-slate-950"
                            >
                                Enlace externo inválido
                            </span>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
