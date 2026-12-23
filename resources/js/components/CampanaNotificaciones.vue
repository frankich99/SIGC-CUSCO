<script setup lang="ts">
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import {
    Award,
    Bell,
    Calendar,
    CheckCheck,
    CheckCircle2,
    Clock,
    Sparkles,
} from '@lucide/vue';
import {
    marcarComoLeida,
    marcarTodasComoLeidas,
} from '@/actions/App/Http/Controllers/ControladorNotificacionCurso';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { ElementoNotificacionCompartida } from '@/types/cursos';

const pagina = usePage();

const cantidadNoLeidas = computed(
    () => pagina.props.notificaciones?.no_leidas ?? 0,
);
const elementos = computed<ElementoNotificacionCompartida[]>(
    () => pagina.props.notificaciones?.elementos ?? [],
);

function etiquetaCategoria(categoria: string): string {
    switch (categoria) {
        case 'inscripcion':
            return 'Inscripción';
        case 'recordatorio':
            return 'Recordatorio';
        case 'horario':
            return 'Horario';
        case 'modificacion':
            return 'Cambio';
        case 'certificado':
            return 'Certificado';
        default:
            return 'Aviso';
    }
}

function claseCategoria(categoria: string): string {
    switch (categoria) {
        case 'inscripcion':
            return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300';
        case 'recordatorio':
        case 'horario':
            return 'bg-amber-100 text-amber-900 dark:bg-amber-950/60 dark:text-amber-300';
        case 'modificacion':
            return 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300';
        case 'certificado':
            return 'bg-purple-100 text-purple-800 dark:bg-purple-950/60 dark:text-purple-300';
        default:
            return 'bg-sky-100 text-sky-900 dark:bg-[#153542] dark:text-sky-200';
    }
}

function abrirNotificacion(elemento: ElementoNotificacionCompartida): void {
    if (!elemento.leida_en) {
        router.post(
            marcarComoLeida.url(elemento.id),
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    if (elemento.url_accion) {
                        router.visit(elemento.url_accion);
                    }
                },
            },
        );

        return;
    }

    if (elemento.url_accion) {
        router.visit(elemento.url_accion);
    }
}

function marcarTodasLeidas(): void {
    if (cantidadNoLeidas.value <= 0) {
        return;
    }

    router.post(
        marcarTodasComoLeidas.url(),
        {},
        {
            preserveScroll: true,
        },
    );
}
</script>

<template>
    <DropdownMenu :modal="false">
        <DropdownMenuTrigger as-child>
            <button
                type="button"
                class="relative inline-flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-2xs transition-colors hover:bg-sky-50 hover:text-[#3484a5] sm:size-9.5 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                aria-label="Centro de notificaciones y recordatorios"
                title="Notificaciones y recordatorios"
            >
                <Bell class="size-4" />
                <span
                    v-if="cantidadNoLeidas > 0"
                    class="absolute -top-1 -right-1 inline-flex min-w-4.5 items-center justify-center rounded-full bg-rose-600 px-1 py-0.5 text-[10px] leading-none font-black text-white shadow-xs"
                >
                    {{ cantidadNoLeidas > 9 ? '9+' : cantidadNoLeidas }}
                </span>
            </button>
        </DropdownMenuTrigger>

        <DropdownMenuContent
            align="end"
            :collision-padding="12"
            class="w-80 max-w-[calc(100vw-1.5rem)] rounded-2xl border border-slate-200/90 bg-white/95 p-2 shadow-2xl backdrop-blur-md sm:w-96 dark:border-slate-800 dark:bg-slate-900/95"
        >
            <DropdownMenuLabel
                class="flex items-center justify-between gap-2 px-2.5 py-1.5"
            >
                <div class="flex min-w-0 items-center gap-1.5">
                    <Bell class="size-4 shrink-0 text-[#3484a5]" />
                    <span
                        class="truncate text-xs font-black tracking-wide text-slate-900 uppercase dark:text-white"
                    >
                        Avisos y Recordatorios
                    </span>
                </div>

                <button
                    v-if="cantidadNoLeidas > 0"
                    type="button"
                    class="inline-flex shrink-0 cursor-pointer items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-bold whitespace-nowrap text-[#3484a5] transition-colors hover:bg-sky-50 dark:text-sky-300 dark:hover:bg-slate-800"
                    @click.stop="marcarTodasLeidas"
                >
                    <CheckCheck class="size-3.5 shrink-0" />
                    <span>Marcar leídas</span>
                </button>
            </DropdownMenuLabel>

            <DropdownMenuSeparator
                class="my-1 border-slate-200 dark:border-slate-800"
            />

            <div
                v-if="elementos.length === 0"
                class="px-4 py-8 text-center text-xs text-slate-500 dark:text-slate-400"
            >
                <Sparkles
                    class="mx-auto mb-2 size-7 text-slate-300 dark:text-slate-600"
                />
                <p class="font-bold text-slate-700 dark:text-slate-300">
                    Sin notificaciones pendientes
                </p>
                <p class="mt-0.5 text-[11px]">
                    Aquí recibirás confirmaciones de inscripción, recordatorios
                    de horarios y avisos de tus capacitaciones.
                </p>
            </div>

            <div v-else class="max-h-80 space-y-1 overflow-y-auto pr-0.5">
                <button
                    v-for="elemento in elementos"
                    :key="elemento.id"
                    type="button"
                    class="flex w-full cursor-pointer items-start gap-2.5 rounded-xl p-2.5 text-left transition-colors hover:bg-sky-50/90 dark:hover:bg-slate-800/80"
                    :class="
                        !elemento.leida_en
                            ? 'border border-sky-200/80 bg-sky-50/50 dark:border-sky-900/60 dark:bg-[#153542]/40'
                            : ''
                    "
                    @click="abrirNotificacion(elemento)"
                >
                    <div
                        class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-[#3484a5] dark:bg-slate-800 dark:text-sky-300"
                    >
                        <Award
                            v-if="elemento.categoria === 'certificado'"
                            class="size-3.5 text-amber-600"
                        />
                        <CheckCircle2
                            v-else-if="elemento.categoria === 'inscripcion'"
                            class="size-3.5 text-emerald-600"
                        />
                        <Calendar
                            v-else-if="
                                elemento.categoria === 'horario' ||
                                elemento.categoria === 'modificacion'
                            "
                            class="size-3.5 text-[#3484a5]"
                        />
                        <Clock v-else class="size-3.5 text-amber-600" />
                    </div>

                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex items-center justify-between gap-1.5">
                            <span
                                class="shrink-0 rounded px-1.5 py-0.5 text-[9px] font-black uppercase"
                                :class="claseCategoria(elemento.categoria)"
                            >
                                {{ etiquetaCategoria(elemento.categoria) }}
                            </span>
                            <span
                                class="shrink-0 text-[10px] whitespace-nowrap text-slate-400"
                            >
                                {{ elemento.hace_tiempo }}
                            </span>
                        </div>

                        <p
                            class="line-clamp-1 text-xs font-black text-slate-900 dark:text-white"
                        >
                            {{ elemento.titulo }}
                        </p>

                        <p
                            class="line-clamp-2 text-[11px] leading-snug text-slate-600 dark:text-slate-300"
                        >
                            {{ elemento.mensaje }}
                        </p>

                        <p
                            v-if="elemento.codigo_curso"
                            class="truncate font-mono text-[10px] font-bold text-[#3484a5] dark:text-sky-300"
                        >
                            {{ elemento.codigo_curso }} ·
                            {{ elemento.titulo_curso }}
                        </p>
                    </div>
                </button>
            </div>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
