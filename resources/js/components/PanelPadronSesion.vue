<script setup lang="ts">
/**
 * Padrón en vivo de una sesión (SC-33) con control de permanencia (SC-32):
 * presentes, en sala, parciales, sin salida, ausentes, hora y origen de cada marca,
 * lista «No inscritos», cierre de sesión y justificación con motivo.
 */
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { notify } from '@/lib/notify';
import { firstErrorMessage, getJson, postJson } from '@/lib/http';
import { BOTONES_TEMA } from '@/lib/tema';
import {
    formatearHoraLima,
    ETIQUETAS_ORIGEN,
    CLASES_ESTADO_PADRON,
    ETIQUETAS_ESTADO_PADRON,
    type ParticipantePadron,
    type EstadoPadron,
    type PadronSesion,
} from '@/types/asistencia';
import {
    DoorClosed,
    Loader2,
    RefreshCw,
    Search,
    ShieldAlert,
    UserX,
    Users,
} from '@lucide/vue';

const props = withDefaults(
    defineProps<{
        courseId: number;
        session: number;
        initialRoster?: PadronSesion | null;
        pollMs?: number;
        canManage?: boolean;
    }>(),
    {
        initialRoster: null,
        pollMs: 5000,
        canManage: true,
    },
);

const emit = defineEmits<{
    (e: 'updated', roster: PadronSesion): void;
}>();

const roster = ref<PadronSesion | null>(props.initialRoster);
const isLoading = ref(false);
const loadError = ref<string | null>(null);
const lastUpdated = ref<Date | null>(props.initialRoster ? new Date() : null);
const search = ref('');

type FilterKey =
    | 'todos'
    | 'presentes'
    | 'en_sala'
    | 'parcial'
    | 'sin_salida'
    | 'ausentes';
const filter = ref<FilterKey>('todos');

const FILTER_STATES: Record<Exclude<FilterKey, 'todos'>, EstadoPadron[]> = {
    presentes: ['presente', 'tardanza'],
    en_sala: ['en_sala'],
    parcial: ['parcial'],
    sin_salida: ['sin_salida'],
    ausentes: ['ausente', 'falta'],
};

const filters = computed(() => {
    const s = roster.value?.resumen;

    return [
        { key: 'todos' as const, label: 'Todos', count: s?.total ?? 0 },
        {
            key: 'presentes' as const,
            label: 'Presentes',
            count: s?.presentes ?? 0,
        },
        { key: 'en_sala' as const, label: 'En sala', count: s?.en_sala ?? 0 },
        { key: 'parcial' as const, label: 'Parcial', count: s?.parciales ?? 0 },
        {
            key: 'sin_salida' as const,
            label: 'Sin salida',
            count: s?.sin_salida ?? 0,
        },
        {
            key: 'ausentes' as const,
            label: 'Ausentes',
            count: s?.ausentes ?? 0,
        },
    ];
});

const visibleParticipants = computed<ParticipantePadron[]>(() => {
    const list = roster.value?.participantes ?? [];
    const term = search.value.trim().toLowerCase();

    return list.filter((p) => {
        const matchesFilter =
            filter.value === 'todos' ||
            FILTER_STATES[filter.value].includes(p.situacion);
        const matchesSearch =
            !term ||
            p.dni.includes(term) ||
            p.nombre_completo.toLowerCase().includes(term);

        return matchesFilter && matchesSearch;
    });
});

const rosterUrl = computed(
    () => `/cursos/${props.courseId}/sesiones/${props.session}/padron`,
);

// Each request gets a sequence number so a slow response for a previous session never overwrites the current one.
let requestSeq = 0;

async function refresh(force = false): Promise<void> {
    if (isLoading.value && !force) return;

    const seq = ++requestSeq;
    isLoading.value = true;
    try {
        const { ok, data } = await getJson<PadronSesion>(rosterUrl.value);
        if (seq !== requestSeq) return;
        if (!ok) {
            throw new Error(
                firstErrorMessage(
                    data,
                    'No se pudo cargar el padrón de la sesión.',
                ),
            );
        }
        roster.value = data;
        loadError.value = null;
        lastUpdated.value = new Date();
        emit('updated', data);
    } catch (e) {
        if (seq !== requestSeq) return;
        loadError.value =
            e instanceof Error ? e.message : 'No se pudo cargar el padrón.';
    } finally {
        if (seq === requestSeq) isLoading.value = false;
    }
}

let pollTimer: ReturnType<typeof setInterval> | null = null;

function startPolling(): void {
    stopPolling();
    if (props.pollMs > 0) {
        pollTimer = setInterval(() => {
            if (typeof document !== 'undefined' && document.hidden) return;
            void refresh();
        }, props.pollMs);
    }
}

function stopPolling(): void {
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = null;
}

watch(
    () => props.session,
    () => {
        roster.value = null;
        void refresh(true);
    },
);

onMounted(() => {
    if (!roster.value) void refresh();
    startPolling();
});

onUnmounted(stopPolling);

// Cierre de la sesión: quienes solo tienen ingreso quedan «Sin salida».
const isCloseDialogOpen = ref(false);
const isClosing = ref(false);

async function closeSession(): Promise<void> {
    isClosing.value = true;
    try {
        const { ok, data } = await postJson<{ mensaje: string }>(
            `/cursos/${props.courseId}/sesiones/${props.session}/cerrar`,
        );
        if (!ok) {
            notify.error(
                'No se pudo cerrar la sesión',
                firstErrorMessage(data, 'Intente nuevamente.'),
                3500,
            );
            return;
        }
        notify.success('Sesión cerrada', data.mensaje, 3000);
        isCloseDialogOpen.value = false;
        await refresh();
    } catch {
        notify.error(
            'Error de conexión',
            'No se pudo comunicar con el servidor para cerrar la sesión.',
            3500,
        );
    } finally {
        isClosing.value = false;
    }
}

// Justificación con motivo (bitácora con usuario y hora).
const justifyTarget = ref<ParticipantePadron | null>(null);
const justifyReason = ref('');
const justifyError = ref<string | null>(null);
const isJustifying = ref(false);

function openJustify(participant: ParticipantePadron): void {
    justifyTarget.value = participant;
    justifyReason.value = '';
    justifyError.value = null;
}

async function submitJustify(): Promise<void> {
    if (!justifyTarget.value) return;

    isJustifying.value = true;
    justifyError.value = null;
    try {
        const { ok, data } = await postJson<{ mensaje: string }>(
            `/cursos/${props.courseId}/sesiones/${props.session}/justificar/${justifyTarget.value.id}`,
            { motivo: justifyReason.value },
        );
        if (!ok) {
            justifyError.value = firstErrorMessage(
                data,
                'No se pudo registrar la justificación.',
            );
            return;
        }
        notify.success('Justificación registrada', data.mensaje, 2500);
        justifyTarget.value = null;
        await refresh();
    } catch {
        justifyError.value =
            'No se pudo comunicar con el servidor. Intente nuevamente.';
    } finally {
        isJustifying.value = false;
    }
}

function originLabel(origin: string | null): string {
    return origin ? (ETIQUETAS_ORIGEN[origin] ?? origin) : '';
}

defineExpose({ refresh });
</script>

<template>
    <div
        class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-950"
    >
        <div
            class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/80 p-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-900/80"
        >
            <div class="min-w-0">
                <h3
                    class="flex items-center gap-2 text-sm font-black text-slate-900 dark:text-white"
                >
                    <Users class="size-4 shrink-0 text-[#3484a5]" />
                    Lista en vivo · Sesión {{ session }}
                </h3>
                <p class="mt-0.5 text-[11px] text-slate-500">
                    <template v-if="pollMs > 0">
                        Se actualiza cada {{ Math.round(pollMs / 1000) }} s.
                    </template>
                    <template v-else>
                        Actualización automática desactivada.
                    </template>
                    <template v-if="roster">
                        Duración programada:
                        {{ roster.duracion_minutos }} min · permanencia mínima
                        {{ roster.porcentaje_requerido }} %.
                    </template>
                    <template v-if="lastUpdated">
                        Última actualización:
                        {{ formatearHoraLima(lastUpdated.toISOString()) }}.
                    </template>
                </p>
            </div>
            <div
                class="flex w-full shrink-0 flex-wrap items-center gap-2 sm:w-auto"
            >
                <Button
                    size="sm"
                    variant="outline"
                    class="min-h-10 flex-1 text-xs font-bold sm:flex-initial lg:min-h-9"
                    :disabled="isLoading"
                    @click="refresh(true)"
                >
                    <RefreshCw
                        :class="[
                            'mr-1.5 size-3.5',
                            isLoading && 'animate-spin',
                        ]"
                    />
                    Actualizar
                </Button>
                <Button
                    v-if="canManage"
                    size="sm"
                    :class="[
                        BOTONES_TEMA.primario,
                        'min-h-10 flex-1 text-xs font-black sm:flex-initial lg:min-h-9',
                    ]"
                    :disabled="!roster || roster.acta_cerrada"
                    @click="isCloseDialogOpen = true"
                >
                    <DoorClosed class="mr-1.5 size-3.5" />
                    Cerrar sesión
                </Button>
            </div>
        </div>

        <div class="space-y-3 p-4">
            <div
                v-if="loadError"
                class="rounded-lg border border-red-200 bg-red-50 p-2.5 text-xs font-bold text-red-800"
            >
                {{ loadError }}
            </div>

            <div class="flex flex-wrap gap-1.5">
                <button
                    v-for="f in filters"
                    :key="f.key"
                    type="button"
                    :class="[
                        'inline-flex min-h-9 items-center rounded-full border px-2.5 py-1 text-[11px] font-black transition-colors lg:min-h-8',
                        filter === f.key
                            ? 'border-[#3484a5] bg-[#3484a5] text-white'
                            : 'border-slate-200 bg-white text-slate-700 hover:border-[#3484a5]/60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300',
                    ]"
                    @click="filter = f.key"
                >
                    {{ f.label }} · {{ f.count }}
                </button>
            </div>

            <div class="relative w-full sm:w-72">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400"
                />
                <Input
                    v-model="search"
                    type="text"
                    placeholder="Buscar por DNI o nombre..."
                    class="h-10 pl-9 text-base sm:h-9 sm:text-xs md:text-xs"
                />
            </div>

            <div
                v-if="!roster && isLoading"
                class="flex items-center justify-center p-6"
            >
                <Loader2 class="size-6 animate-spin text-[#3484a5]" />
            </div>

            <template v-else>
                <!-- Lista móvil en tarjetas -->
                <div
                    class="divide-y divide-slate-100 md:hidden dark:divide-slate-800"
                >
                    <div
                        v-if="visibleParticipants.length === 0"
                        class="py-4 text-center text-xs text-slate-500"
                    >
                        No hay participantes en esta vista.
                    </div>
                    <div
                        v-for="p in visibleParticipants"
                        :key="`mobile-${p.id}`"
                        class="space-y-2.5 py-3 text-xs"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p
                                    class="font-bold break-words text-slate-900 dark:text-white"
                                >
                                    {{ p.nombre_completo }}
                                </p>
                                <p class="font-mono text-[11px] text-slate-500">
                                    DNI: {{ p.dni }}
                                </p>
                            </div>
                            <span
                                :class="[
                                    'inline-flex shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-black whitespace-nowrap',
                                    CLASES_ESTADO_PADRON[p.situacion],
                                ]"
                            >
                                {{ ETIQUETAS_ESTADO_PADRON[p.situacion] }}
                            </span>
                        </div>

                        <div
                            class="grid grid-cols-3 gap-1.5 rounded-lg bg-slate-50 p-2 text-[11px] dark:bg-slate-900/70"
                        >
                            <div class="min-w-0">
                                <span
                                    class="block text-[10px] font-bold text-slate-500 uppercase"
                                    >Ingreso</span
                                >
                                <span class="block font-mono font-bold">{{
                                    formatearHoraLima(p.entrada_en)
                                }}</span>
                                <span
                                    v-if="p.origen_entrada"
                                    class="block truncate text-[10px] leading-tight text-slate-500"
                                    >{{ originLabel(p.origen_entrada) }}</span
                                >
                            </div>
                            <div class="min-w-0">
                                <span
                                    class="block text-[10px] font-bold text-slate-500 uppercase"
                                    >Salida</span
                                >
                                <span class="block font-mono font-bold">{{
                                    formatearHoraLima(p.salida_en)
                                }}</span>
                                <span
                                    v-if="p.origen_salida"
                                    class="block truncate text-[10px] leading-tight text-slate-500"
                                    >{{ originLabel(p.origen_salida) }}</span
                                >
                            </div>
                            <div class="min-w-0 text-right">
                                <span
                                    class="block text-[10px] font-bold text-slate-500 uppercase"
                                    >Min.</span
                                >
                                <span class="block font-mono font-bold">{{
                                    p.minutos_presente ?? '—'
                                }}</span>
                            </div>
                        </div>

                        <p
                            v-if="p.justificacion"
                            class="text-[11px] font-medium break-words text-slate-500"
                        >
                            Justificada: {{ p.justificacion }}
                        </p>

                        <Button
                            v-if="canManage && p.situacion === 'sin_salida'"
                            size="sm"
                            variant="outline"
                            class="min-h-10 w-full border-amber-300 bg-amber-50/70 px-2.5 text-[11px] font-bold text-amber-950 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-200"
                            :disabled="roster?.acta_cerrada"
                            @click="openJustify(p)"
                        >
                            Justificar
                        </Button>
                    </div>
                </div>

                <!-- Tabla de escritorio -->
                <div class="hidden w-full overflow-x-auto md:block">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr
                                class="border-b bg-slate-100/90 text-[10px] font-black tracking-wider text-slate-700 uppercase dark:bg-slate-900 dark:text-slate-300"
                            >
                                <th class="px-2.5 py-2">DNI</th>
                                <th class="px-2.5 py-2">Participante</th>
                                <th class="px-2.5 py-2">Estado</th>
                                <th class="px-2.5 py-2">Hora de marcación</th>
                                <th class="px-2.5 py-2">Ingreso</th>
                                <th class="px-2.5 py-2">Salida</th>
                                <th class="px-2.5 py-2 text-right">Min.</th>
                                <th v-if="canManage" class="px-2.5 py-2"></th>
                            </tr>
                        </thead>
                        <tbody
                            class="divide-y divide-slate-100 dark:divide-slate-800"
                        >
                            <tr v-if="visibleParticipants.length === 0">
                                <td
                                    :colspan="canManage ? 8 : 7"
                                    class="px-2.5 py-4 text-center text-slate-500"
                                >
                                    No hay participantes en esta vista.
                                </td>
                            </tr>
                            <tr
                                v-for="p in visibleParticipants"
                                :key="p.id"
                                class="hover:bg-sky-50/40 dark:hover:bg-slate-800/40"
                            >
                                <td class="px-2.5 py-2 font-mono font-bold">
                                    {{ p.dni }}
                                </td>
                                <td
                                    class="px-2.5 py-2 font-bold text-slate-900 dark:text-white"
                                >
                                    {{ p.nombre_completo }}
                                    <span
                                        v-if="p.justificacion"
                                        class="mt-0.5 block text-[10px] font-medium text-slate-500"
                                        :title="p.justificacion"
                                    >
                                        Justificada:
                                        {{ p.justificacion }}
                                    </span>
                                </td>
                                <td class="px-2.5 py-2">
                                    <span
                                        :class="[
                                            'inline-flex rounded-full border px-2 py-0.5 text-[10px] font-black whitespace-nowrap',
                                            CLASES_ESTADO_PADRON[p.situacion],
                                        ]"
                                    >
                                        {{
                                            ETIQUETAS_ESTADO_PADRON[p.situacion]
                                        }}
                                    </span>
                                </td>
                                <td
                                    class="px-2.5 py-2 font-mono whitespace-nowrap"
                                >
                                    {{
                                        formatearHoraLima(
                                            p.registrado_en ?? p.entrada_en,
                                        )
                                    }}
                                    <span
                                        v-if="p.metodo"
                                        class="block font-sans text-[10px] leading-tight text-slate-500"
                                        >({{ originLabel(p.metodo) }})</span
                                    >
                                </td>
                                <td
                                    class="px-2.5 py-2 font-mono whitespace-nowrap"
                                >
                                    {{ formatearHoraLima(p.entrada_en) }}
                                    <span
                                        v-if="p.origen_entrada"
                                        class="block font-sans text-[10px] leading-tight text-slate-500"
                                        >{{
                                            originLabel(p.origen_entrada)
                                        }}</span
                                    >
                                </td>
                                <td
                                    class="px-2.5 py-2 font-mono whitespace-nowrap"
                                >
                                    {{ formatearHoraLima(p.salida_en) }}
                                    <span
                                        v-if="p.origen_salida"
                                        class="block font-sans text-[10px] leading-tight text-slate-500"
                                        >{{
                                            originLabel(p.origen_salida)
                                        }}</span
                                    >
                                </td>
                                <td class="px-2.5 py-2 text-right font-mono">
                                    {{ p.minutos_presente ?? '—' }}
                                </td>
                                <td
                                    v-if="canManage"
                                    class="px-2.5 py-2 text-right whitespace-nowrap"
                                >
                                    <Button
                                        v-if="p.situacion === 'sin_salida'"
                                        size="sm"
                                        variant="outline"
                                        class="min-h-10 border-amber-300 bg-amber-50/70 px-2.5 text-[11px] font-bold text-amber-950 sm:min-h-8 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-200"
                                        :disabled="roster?.acta_cerrada"
                                        @click="openJustify(p)"
                                    >
                                        Justificar
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>

            <div
                v-if="roster && roster.no_inscritos.length > 0"
                class="rounded-xl border border-amber-200 bg-amber-50/70 p-3 dark:border-amber-900 dark:bg-amber-950/30"
            >
                <h4
                    class="mb-2 flex items-center gap-1.5 text-xs font-black text-amber-900 dark:text-amber-300"
                >
                    <UserX class="size-3.5 shrink-0" />
                    No inscritos ({{ roster.no_inscritos.length }}) · para que
                    RR.HH. decida
                </h4>
                <ul
                    class="space-y-1 text-[11px] text-amber-950 dark:text-amber-200"
                >
                    <li
                        v-for="scan in roster.no_inscritos"
                        :key="scan.id"
                        class="flex flex-wrap items-center gap-x-2"
                    >
                        <span class="font-mono font-black break-all">{{
                            scan.dni
                        }}</span>
                        <span>· {{ scan.tipo }}</span>
                        <span
                            >· {{ formatearHoraLima(scan.escaneado_en) }}</span
                        >
                        <span class="text-amber-800 dark:text-amber-400"
                            >· {{ scan.motivo }}</span
                        >
                    </li>
                </ul>
            </div>
        </div>

        <!-- Confirmar cierre de sesión -->
        <Dialog
            :open="isCloseDialogOpen"
            @update:open="isCloseDialogOpen = $event"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <DoorClosed class="size-4 shrink-0 text-[#3484a5]" />
                        Cerrar la sesión {{ session }}
                    </DialogTitle>
                    <DialogDescription class="break-words">
                        Quien solo tenga marca de ingreso quedará «Sin salida» y
                        no sumará horas, salvo que luego se justifique con
                        motivo.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <Button
                        variant="outline"
                        class="min-h-10 sm:min-h-9"
                        :disabled="isClosing"
                        @click="isCloseDialogOpen = false"
                    >
                        Cancelar
                    </Button>
                    <Button
                        :class="[BOTONES_TEMA.primario, 'min-h-10 sm:min-h-9']"
                        :disabled="isClosing"
                        @click="closeSession"
                    >
                        <Loader2
                            v-if="isClosing"
                            class="mr-1.5 size-4 animate-spin"
                        />
                        Cerrar sesión
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Justificar «Sin salida» -->
        <Dialog
            :open="justifyTarget !== null"
            @update:open="(open: boolean) => !open && (justifyTarget = null)"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <ShieldAlert class="size-4 shrink-0 text-[#3484a5]" />
                        Justificar sesión sin salida
                    </DialogTitle>
                    <DialogDescription class="break-words">
                        {{ justifyTarget?.nombre_completo }} · DNI
                        {{ justifyTarget?.dni }}. El motivo queda en la bitácora
                        con su usuario y la hora.
                    </DialogDescription>
                </DialogHeader>
                <form class="space-y-2" @submit.prevent="submitJustify">
                    <Label
                        for="justify-reason"
                        class="text-xs font-bold text-slate-800 dark:text-slate-200"
                    >
                        Motivo de justificación
                    </Label>
                    <textarea
                        id="justify-reason"
                        v-model="justifyReason"
                        aria-label="Motivo de justificación"
                        rows="3"
                        maxlength="500"
                        required
                        placeholder="Ej.: salió por comisión de servicio autorizada por su jefe inmediato."
                        class="w-full rounded-xl border border-slate-300 bg-white p-2.5 text-xs dark:border-slate-700 dark:bg-slate-900"
                    ></textarea>
                    <p
                        v-if="justifyError"
                        class="text-xs font-bold text-red-700"
                    >
                        {{ justifyError }}
                    </p>
                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-10 sm:min-h-9"
                            :disabled="isJustifying"
                            @click="justifyTarget = null"
                        >
                            Cancelar
                        </Button>
                        <Button
                            type="submit"
                            :class="[
                                BOTONES_TEMA.primario,
                                'min-h-10 sm:min-h-9',
                            ]"
                            :disabled="
                                isJustifying || justifyReason.trim().length < 5
                            "
                        >
                            <Loader2
                                v-if="isJustifying"
                                class="mr-1.5 size-4 animate-spin"
                            />
                            Guardar justificación
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
