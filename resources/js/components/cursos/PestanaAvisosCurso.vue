<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
    Bell,
    Calendar,
    Clock,
    Mail,
    Send,
    Sparkles,
    Trash2,
    Users,
} from '@lucide/vue';
import {
    eliminar,
    guardar,
} from '@/actions/App/Http/Controllers/ControladorNotificacionCurso';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatearRangoFechas } from '@/lib/formateadores';
import { notify } from '@/lib/notify';
import type { ElementoAvisoCurso, TipoAvisoCurso } from '@/types/cursos';

const props = defineProps<{
    courseId: number;
    courseCode: string;
    courseTitle: string;
    startDate: string;
    endDate: string;
    modality?: string | null;
    totalEnrolled: number;
    announcements: ElementoAvisoCurso[];
    canManage: boolean;
}>();

const form = useForm<{
    tipo: TipoAvisoCurso;
    titulo: string;
    mensaje: string;
}>({
    tipo: 'recordatorio',
    titulo: '',
    mensaje: '',
});

const typeOptions: Array<{
    value: TipoAvisoCurso;
    label: string;
    badgeClass: string;
}> = [
    {
        value: 'recordatorio',
        label: 'Recordatorio de Sesión',
        badgeClass:
            'bg-amber-100 text-amber-900 dark:bg-amber-950/60 dark:text-amber-300',
    },
    {
        value: 'horario',
        label: 'Horario / Cronograma',
        badgeClass:
            'bg-sky-100 text-sky-900 dark:bg-[#153542] dark:text-sky-200',
    },
    {
        value: 'modificacion',
        label: 'Cambio de Fecha / Sala',
        badgeClass:
            'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300',
    },
    {
        value: 'aviso',
        label: 'Aviso Institucional',
        badgeClass:
            'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
    },
];

function applyQuickTemplate(preset: 'sesion' | 'horario' | 'evaluacion'): void {
    const dateRange = formatearRangoFechas(props.startDate, props.endDate);
    const mod = (props.modality || 'presencial').toUpperCase();
    form.clearErrors();

    if (preset === 'sesion') {
        form.tipo = 'recordatorio';
        form.titulo = `Recordatorio de sesión programada — ${props.courseCode}`;
        form.mensaje = `Estimados participantes de "${props.courseTitle}", les recordamos asistir puntualmente a la próxima sesión (${mod}). Tengan lista su credencial o DNI para el registro de asistencia.`;
        return;
    }

    if (preset === 'horario') {
        form.tipo = 'horario';
        form.titulo = `Confirmación de horarios y fechas (${dateRange})`;
        form.mensaje = `Les confirmamos el cronograma oficial de "${props.courseTitle}" programado ${dateRange} en modalidad ${mod}. Pueden revisar los bloques detallados en el módulo de Horarios.`;
        return;
    }

    form.tipo = 'aviso';
    form.titulo = `Aviso de evaluación final y certificación — ${props.courseCode}`;
    form.mensaje = `Se informa a los inscritos en "${props.courseTitle}" que la evaluación y consolidación del acta oficial exige asistencia mínima reglamentaria y nota aprobatoria (>= 11.00) para la emisión del certificado digital.`;
}

const deletingId = ref<number | null>(null);

function submitAnnouncement(): void {
    if (form.processing) {
        return;
    }

    const tituloLimpio = form.titulo.trim();
    const mensajeLimpio = form.mensaje.trim();

    if (!tituloLimpio || !mensajeLimpio) {
        if (!tituloLimpio) {
            form.setError(
                'titulo',
                'Ingrese el asunto del recordatorio o aviso.',
            );
        }
        if (!mensajeLimpio) {
            form.setError(
                'mensaje',
                'Ingrese el mensaje detallado para los participantes.',
            );
        }
        return;
    }

    form.titulo = tituloLimpio;
    form.mensaje = mensajeLimpio;

    form.post(guardar.url(props.courseId), {
        preserveScroll: true,
        onSuccess: (page) => {
            const flash = page.props.flash as
                | Record<string, string | null>
                | undefined;
            if (flash?.error) {
                notify.error('No se pudo enviar el aviso', flash.error);
                return;
            }
            if (flash?.warning) {
                notify.warning('Atención', flash.warning);
                return;
            }
            form.reset('titulo', 'mensaje');
            notify.success(
                'Comunicado enviado',
                flash?.success ||
                    'Los participantes inscritos recibieron la notificación.',
            );
        },
        onError: () => {
            notify.error(
                'No se pudo enviar el aviso',
                'Verifique el asunto y el contenido del mensaje.',
            );
        },
    });
}

function deleteAnnouncement(announcementId: number): void {
    if (deletingId.value !== null) {
        return;
    }

    deletingId.value = announcementId;

    router.delete(
        eliminar.url({ curso: props.courseId, aviso: announcementId }),
        {
            preserveScroll: true,
            onFinish: () => {
                deletingId.value = null;
            },
        },
    );
}

function typeBadge(type: string): { label: string; class: string } {
    const found = typeOptions.find((item) => item.value === type);
    if (found) {
        return { label: found.label, class: found.badgeClass };
    }

    return {
        label: type,
        class: 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200',
    };
}

function formatSentAt(iso: string): string {
    if (!iso) {
        return '';
    }

    const parsed = new Date(iso);
    if (Number.isNaN(parsed.getTime())) {
        return iso;
    }

    return parsed.toLocaleString('es-PE', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}
</script>

<template>
    <div class="space-y-6">
        <!-- Formulario de Emisión de Recordatorios y Avisos -->
        <Card
            v-if="canManage"
            class="overflow-hidden border-slate-200 shadow-sm dark:border-slate-800"
        >
            <CardHeader
                class="border-b border-slate-200 bg-slate-50/80 p-4 sm:p-5 dark:border-slate-800 dark:bg-slate-900/50"
            >
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="min-w-0">
                        <CardTitle
                            class="flex items-center gap-2 text-base font-black text-slate-950 sm:text-lg dark:text-white"
                        >
                            <Bell class="size-5 shrink-0 text-[#3484a5]" />
                            Enviar Recordatorios y Avisos a Participantes
                        </CardTitle>
                        <CardDescription class="mt-0.5 text-xs text-slate-500">
                            Notifica por bandeja interna y correo electrónico
                            sobre horarios, fechas, sesiones y modificaciones de
                            la actividad formativa.
                        </CardDescription>
                    </div>

                    <Badge
                        class="shrink-0 self-start rounded-full border-sky-300 bg-sky-100 px-3 py-1 text-xs font-extrabold text-[#3484a5] sm:self-auto dark:border-sky-800 dark:bg-[#153542] dark:text-sky-200"
                    >
                        <Users class="mr-1.5 size-3.5 shrink-0" />
                        {{ totalEnrolled }} destinatario(s) activo(s)
                    </Badge>
                </div>
            </CardHeader>

            <CardContent class="space-y-5 p-4 sm:p-6">
                <!-- Plantillas rápidas -->
                <div class="space-y-2">
                    <span
                        class="flex items-center gap-1.5 text-[11px] font-black tracking-wider text-slate-500 uppercase"
                    >
                        <Sparkles class="size-3.5 text-amber-500" />
                        Plantillas rápidas de comunicación:
                    </span>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-8 cursor-pointer text-xs font-bold"
                            @click="applyQuickTemplate('sesion')"
                        >
                            <Clock class="mr-1.5 size-3.5 text-amber-600" />
                            Recordatorio de sesión
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-8 cursor-pointer text-xs font-bold"
                            @click="applyQuickTemplate('horario')"
                        >
                            <Calendar class="mr-1.5 size-3.5 text-[#3484a5]" />
                            Confirmar horario y fechas
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-8 cursor-pointer text-xs font-bold"
                            @click="applyQuickTemplate('evaluacion')"
                        >
                            <Mail class="mr-1.5 size-3.5 text-emerald-600" />
                            Aviso de evaluación y acta
                        </Button>
                    </div>
                </div>

                <form class="space-y-4" @submit.prevent="submitAnnouncement">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div class="space-y-1.5">
                            <Label
                                for="announcement-type"
                                class="text-xs font-bold"
                            >
                                Tipo de comunicado
                            </Label>
                            <select
                                id="announcement-type"
                                v-model="form.tipo"
                                class="flex h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-900 focus:border-[#3484a5] focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                @change="form.clearErrors('tipo')"
                            >
                                <option
                                    v-for="opt in typeOptions"
                                    :key="opt.value"
                                    :value="opt.value"
                                >
                                    {{ opt.label }}
                                </option>
                            </select>
                            <p
                                v-if="form.errors.tipo"
                                class="text-xs font-semibold text-red-600"
                            >
                                {{ form.errors.tipo }}
                            </p>
                        </div>

                        <div class="space-y-1.5 md:col-span-2">
                            <Label
                                for="announcement-title"
                                class="text-xs font-bold"
                            >
                                Asunto del recordatorio o aviso
                            </Label>
                            <Input
                                id="announcement-title"
                                v-model="form.titulo"
                                type="text"
                                maxlength="180"
                                placeholder="Ej. Recordatorio de Sesión 2 — traer DNI para control de asistencia"
                                class="h-10 rounded-xl text-xs font-semibold"
                                @update:model-value="form.clearErrors('titulo')"
                            />
                            <p
                                v-if="form.errors.titulo"
                                class="text-xs font-semibold text-red-600"
                            >
                                {{ form.errors.titulo }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label
                            for="announcement-message"
                            class="text-xs font-bold"
                        >
                            Mensaje detallado para los participantes
                        </Label>
                        <textarea
                            id="announcement-message"
                            v-model="form.mensaje"
                            rows="3"
                            maxlength="2000"
                            placeholder="Escriba el detalle del horario, aula, enlace virtual o indicación académica..."
                            class="w-full rounded-xl border border-slate-300 bg-white p-3 text-xs leading-relaxed text-slate-900 focus:border-[#3484a5] focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                            @input="form.clearErrors('mensaje')"
                        />
                        <p
                            v-if="form.errors.mensaje"
                            class="text-xs font-semibold text-red-600"
                        >
                            {{ form.errors.mensaje }}
                        </p>
                    </div>

                    <div class="flex items-center justify-end">
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="form.processing"
                            class="min-h-10 w-full cursor-pointer justify-center bg-[#3484a5] px-5 text-xs font-black text-white shadow-xs hover:bg-[#256883] sm:w-auto"
                        >
                            <Send class="mr-1.5 size-3.5 shrink-0" />
                            {{
                                form.processing
                                    ? 'Enviando comunicado...'
                                    : 'Enviar Recordatorio / Aviso'
                            }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <!-- Historial de Comunicados y Recordatorios del Curso -->
        <Card
            class="overflow-hidden border-slate-200 shadow-sm dark:border-slate-800"
        >
            <CardHeader
                class="border-b border-slate-200 bg-slate-50/70 p-4 sm:p-5 dark:border-slate-800 dark:bg-slate-900/40"
            >
                <CardTitle
                    class="flex items-center gap-2 text-base font-black text-slate-950 dark:text-white"
                >
                    <Mail class="size-4 shrink-0 text-[#3484a5]" />
                    Historial de Avisos, Horarios y Modificaciones Notificadas
                </CardTitle>
                <CardDescription class="text-xs text-slate-500">
                    Registro auditable de recordatorios enviados manualmente y
                    avisos automáticos generados al actualizar fechas o
                    modalidad.
                </CardDescription>
            </CardHeader>

            <CardContent class="p-4 sm:p-6">
                <div
                    v-if="announcements.length === 0"
                    class="rounded-xl border border-dashed border-slate-300 p-8 text-center dark:border-slate-700"
                >
                    <Bell
                        class="mx-auto mb-2 size-9 text-slate-300 dark:text-slate-600"
                    />
                    <h4
                        class="text-sm font-bold text-slate-700 dark:text-slate-300"
                    >
                        Aún no se han emitido avisos en esta capacitación
                    </h4>
                    <p class="mt-1 text-xs text-slate-500">
                        Utilice el formulario superior o una plantilla rápida
                        para enviar recordatorios a los participantes inscritos.
                    </p>
                </div>

                <div v-else class="space-y-3">
                    <div
                        v-for="item in announcements"
                        :key="item.id"
                        class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs dark:border-slate-800 dark:bg-slate-900/80"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-md px-2 py-0.5 text-[10px] font-black uppercase"
                                    :class="typeBadge(item.tipo).class"
                                >
                                    {{ typeBadge(item.tipo).label }}
                                </span>
                                <span
                                    class="text-[11px] font-bold text-slate-500"
                                >
                                    {{ formatSentAt(item.enviado_en) }}
                                </span>
                                <span
                                    class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                >
                                    {{ item.cantidad_destinatarios }}
                                    notificado(s)
                                </span>
                            </div>

                            <button
                                v-if="canManage"
                                type="button"
                                :disabled="deletingId !== null"
                                class="inline-flex size-8 min-h-8 min-w-8 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-red-50 hover:text-red-600 disabled:pointer-events-none disabled:opacity-50 dark:hover:bg-red-950/30"
                                title="Eliminar del historial"
                                aria-label="Eliminar aviso"
                                @click="deleteAnnouncement(item.id)"
                            >
                                <Trash2 class="size-3.5" />
                            </button>
                        </div>

                        <h4
                            class="mt-2 text-sm font-black break-words text-slate-950 dark:text-white"
                        >
                            {{ item.titulo }}
                        </h4>
                        <p
                            class="mt-1 text-xs leading-relaxed break-words text-slate-600 dark:text-slate-300"
                        >
                            {{ item.mensaje }}
                        </p>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
