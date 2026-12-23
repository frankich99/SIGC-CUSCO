<script setup lang="ts">
import { computed } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    BookOpen,
    Building2,
    Calendar,
    Check,
    CheckCircle2,
    Clock,
    GraduationCap,
    Lock,
    ShieldCheck,
    Sparkles,
    Users,
} from '@lucide/vue';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { formatearNombrePersona } from '@/lib/formateadores';
import { notify } from '@/lib/notify';
import { INSIGNIAS_TEMA } from '@/lib/tema';
import type {
    DatosEditablesCurso,
    ResumenDocente,
    ValorEstadoCurso,
} from '@/types/cursos';

const props = withDefaults(
    defineProps<{
        mode: 'create' | 'edit';
        course?: DatosEditablesCurso;
        suggestedCode?: string;
        docentes?: ResumenDocente[];
    }>(),
    {
        docentes: () => [],
    },
);

const page = usePage();
const authUser = computed(() => page.props.auth?.user);
const isAdmin = computed(
    () =>
        authUser.value?.rol === 'superadmin' || authUser.value?.rol === 'admin',
);
const isEdit = computed(() => props.mode === 'edit' && !!props.course);

const defaultDocenteId = computed<number | null>(() => {
    if (isEdit.value) {
        return props.course?.docente_id ?? null;
    }
    if (!isAdmin.value && authUser.value?.id) {
        return Number(authUser.value.id);
    }
    return null;
});

const defaultDocenteName = computed<string>(() => {
    const existing =
        props.course?.nombre_docente ||
        props.course?.nombre_docente_mostrar ||
        '';
    if (existing) {
        return existing;
    }
    if (!isEdit.value && !isAdmin.value && authUser.value) {
        return formatearNombrePersona(authUser.value, authUser.value.name);
    }
    return '';
});

const form = useForm({
    codigo: props.course?.codigo ?? props.suggestedCode ?? '',
    codigo_pdp: props.course?.codigo_pdp || '',
    anio_pdp: props.course?.anio_pdp ?? new Date().getFullYear(),
    categoria_pdp: props.course?.categoria_pdp || 'Desarrollo de Competencias',
    modalidad: props.course?.modalidad || 'presencial',
    tipo_curso: props.course?.tipo_curso || 'interno',
    presupuesto_asignado: Number(props.course?.presupuesto_asignado || 0),
    presupuesto_ejecutado: Number(props.course?.presupuesto_ejecutado || 0),
    enlace_reunion_virtual: props.course?.enlace_reunion_virtual || '',
    titulo: props.course?.titulo ?? '',
    institucion:
        props.course?.institucion ?? 'Municipalidad Distrital de San Jerónimo',
    descripcion: props.course?.descripcion || '',
    docente_id: defaultDocenteId.value,
    nombre_docente: defaultDocenteName.value,
    fecha_inicio: props.course?.fecha_inicio ?? '',
    fecha_fin: props.course?.fecha_fin ?? '',
    horas: props.course?.horas ?? 30,
    total_sesiones: props.course?.total_sesiones ?? 4,
    porcentaje_asistencia_minima:
        props.course?.porcentaje_asistencia_minima ?? 75,
    capacidad: props.course?.capacidad ?? 30,
    estado: (props.course?.estado ?? 'abierto') as ValorEstadoCurso,
});

function docenteDisplayName(docente: ResumenDocente): string {
    return (
        docente.nombre_completo || formatearNombrePersona(docente, docente.name)
    );
}

const docenteSelectValue = computed({
    get: () =>
        form.docente_id !== null && form.docente_id !== undefined
            ? String(form.docente_id)
            : '__none__',
    set: (val: string) => {
        if (!val || val === '__none__') {
            form.docente_id = null;
            return;
        }
        const parsed = Number(val);
        if (!Number.isFinite(parsed)) {
            form.docente_id = null;
            return;
        }
        form.docente_id = parsed;
        if (!form.nombre_docente.trim()) {
            const match = props.docentes.find((d) => d.id === parsed);
            if (match) {
                form.nombre_docente = docenteDisplayName(match);
            }
        }
    },
});

const assignedDocenteLabel = computed<string>(() => {
    if (form.docente_id) {
        const match = props.docentes.find((d) => d.id === form.docente_id);
        if (match) {
            return docenteDisplayName(match);
        }
    }
    if (authUser.value) {
        return formatearNombrePersona(authUser.value, authUser.value.name);
    }
    return 'Asignado automáticamente';
});

const statusOptions: Array<{
    value: ValorEstadoCurso;
    label: string;
    dotClass: string;
    activeClass: string;
    checkBadgeClass: string;
}> = [
    {
        value: 'abierto',
        label: 'Abierto',
        dotClass: 'bg-emerald-500 shadow-xs shadow-emerald-500/50',
        activeClass:
            'bg-emerald-50/90 dark:bg-emerald-950/60 border-emerald-500 text-emerald-950 dark:text-emerald-100 ring-2 ring-emerald-500/20 shadow-xs',
        checkBadgeClass: 'bg-emerald-600 text-white',
    },
    {
        value: 'en_curso',
        label: 'En Curso',
        dotClass: 'bg-blue-500 shadow-xs shadow-blue-500/50',
        activeClass:
            'bg-blue-50/90 dark:bg-blue-950/60 border-blue-500 text-blue-950 dark:text-blue-100 ring-2 ring-blue-500/20 shadow-xs',
        checkBadgeClass: 'bg-blue-600 text-white',
    },
    {
        value: 'concluido',
        label: 'Concluido',
        dotClass: 'bg-purple-500 shadow-xs shadow-purple-500/50',
        activeClass:
            'bg-purple-50/90 dark:bg-purple-950/60 border-purple-500 text-purple-950 dark:text-purple-100 ring-2 ring-purple-500/20 shadow-xs',
        checkBadgeClass: 'bg-purple-600 text-white',
    },
    {
        value: 'cancelado',
        label: 'Cancelado',
        dotClass: 'bg-red-500 shadow-xs shadow-red-500/50',
        activeClass:
            'bg-red-50/90 dark:bg-red-950/60 border-red-500 text-red-950 dark:text-red-100 ring-2 ring-red-500/20 shadow-xs',
        checkBadgeClass: 'bg-red-600 text-white',
    },
];

const isDateOrderInvalid = computed(() => {
    if (form.fecha_inicio && form.fecha_fin) {
        return new Date(form.fecha_fin) < new Date(form.fecha_inicio);
    }
    return false;
});

const cancelHref = computed(() =>
    isEdit.value && props.course ? `/cursos/${props.course.id}` : '/cursos',
);

function submit() {
    const errorTitle = isEdit.value
        ? 'Errores al actualizar'
        : 'Errores en el formulario';
    const onError = () => {
        notify.error(
            errorTitle,
            'Revise los campos requeridos marcados en rojo.',
        );
    };

    if (isEdit.value && props.course) {
        form.put(`/cursos/${props.course.id}`, { onError });
        return;
    }

    form.post('/cursos', { onError });
}
</script>

<template>
    <form
        @submit.prevent="submit"
        class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12"
    >
        <div class="min-w-0 space-y-6 lg:col-span-7">
            <!-- SECCIÓN 1: IDENTIFICACIÓN Y CONVOCATORIA -->
            <Card
                class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
                <CardHeader
                    class="border-b bg-slate-50/70 px-5 pb-3.5 sm:px-6 dark:bg-slate-900/80"
                >
                    <div
                        class="flex items-center gap-2 text-xs font-black tracking-wider text-[#3484a5] uppercase dark:text-[#88c0d7]"
                    >
                        <BookOpen class="size-4 shrink-0 text-[#296d88]" />
                        <span>1. Identificación y Convocatoria</span>
                    </div>
                    <CardTitle
                        class="text-base font-bold text-slate-950 dark:text-white"
                    >
                        Datos Generales del Programa
                    </CardTitle>
                    <CardDescription
                        class="text-xs text-slate-600 dark:text-slate-400"
                    >
                        {{
                            isEdit
                                ? 'El código oficial es inmutable para preservar la validez legal de las actas y certificados emitidos.'
                                : 'El código institucional es asignado automáticamente y el título figurará en las certificaciones emitidas.'
                        }}
                    </CardDescription>
                </CardHeader>

                <CardContent class="space-y-5 p-5 sm:p-6">
                    <!-- Fila 1: Código Institucional + Estado -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="min-w-0 space-y-1.5">
                            <div
                                class="flex flex-wrap items-center justify-between gap-1.5"
                            >
                                <Label
                                    for="code"
                                    class="flex items-center gap-1.5 text-xs font-bold text-slate-800 dark:text-slate-200"
                                >
                                    <Lock
                                        v-if="isEdit"
                                        class="size-3.5 shrink-0 text-[#296d88]"
                                    />
                                    <Sparkles
                                        v-else
                                        class="size-3.5 shrink-0 text-amber-600"
                                    />
                                    <span>{{
                                        isEdit
                                            ? 'Código Oficial'
                                            : 'Código Institucional'
                                    }}</span>
                                </Label>
                                <span
                                    v-if="isEdit"
                                    class="flex items-center gap-1 rounded-full border border-slate-300 bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                >
                                    <Lock class="size-2.5 shrink-0" />
                                    Inmutable
                                </span>
                                <span
                                    v-else
                                    class="flex items-center gap-1 rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
                                >
                                    <Lock class="size-2.5 shrink-0" />
                                    Autogenerado Incremental
                                </span>
                            </div>
                            <div class="relative">
                                <Input
                                    id="code"
                                    :model-value="form.codigo"
                                    readonly
                                    tabindex="-1"
                                    class="h-10 cursor-not-allowed border-slate-300 bg-slate-100/90 pr-10 pl-3 font-mono text-sm font-black tracking-wider text-sky-950 select-none dark:border-slate-700 dark:bg-slate-800/80 dark:text-sky-200"
                                />
                                <div
                                    class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-slate-400"
                                >
                                    <Lock class="size-4" />
                                </div>
                            </div>
                            <p class="text-[11px] font-medium text-slate-500">
                                {{
                                    isEdit
                                        ? 'Código institucional único registrado.'
                                        : 'Generado automáticamente en orden correlativo oficial. No modificable.'
                                }}
                            </p>
                        </div>

                        <div class="min-w-0 space-y-1.5">
                            <div
                                class="flex flex-wrap items-center justify-between gap-1.5"
                            >
                                <Label
                                    class="text-xs font-bold text-slate-800 dark:text-slate-200"
                                >
                                    Estado de la Convocatoria
                                    <span
                                        class="text-[#22596f] dark:text-sky-400"
                                        >*</span
                                    >
                                </Label>
                                <Badge
                                    class="rounded-full px-2.5 py-0.5 text-[10px] font-bold capitalize"
                                    :class="
                                        INSIGNIAS_TEMA[
                                            form.estado as keyof typeof INSIGNIAS_TEMA
                                        ] || 'bg-slate-100 text-slate-800'
                                    "
                                >
                                    {{ form.estado.replace('_', ' ') }}
                                </Badge>
                            </div>
                            <div
                                class="grid grid-cols-1 gap-2 min-[380px]:grid-cols-2"
                                role="radiogroup"
                                aria-label="Estado de la convocatoria"
                            >
                                <button
                                    v-for="st in statusOptions"
                                    :key="st.value"
                                    type="button"
                                    role="radio"
                                    :aria-checked="form.estado === st.value"
                                    @click="form.estado = st.value"
                                    class="flex h-10 min-w-0 cursor-pointer items-center justify-between gap-1.5 rounded-xl border px-2.5 text-xs font-bold shadow-2xs transition-all duration-150 select-none focus:ring-2 focus:ring-[#3484a5]/30 focus:outline-hidden"
                                    :class="
                                        form.estado === st.value
                                            ? st.activeClass
                                            : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-400 dark:hover:border-slate-700 dark:hover:bg-slate-800/50'
                                    "
                                >
                                    <div
                                        class="flex min-w-0 items-center gap-1.5 truncate"
                                    >
                                        <span
                                            class="size-2 shrink-0 rounded-full"
                                            :class="st.dotClass"
                                        />
                                        <span class="truncate font-semibold">{{
                                            st.label
                                        }}</span>
                                    </div>
                                    <div
                                        v-if="form.estado === st.value"
                                        class="flex size-4.5 shrink-0 items-center justify-center rounded-full"
                                        :class="st.checkBadgeClass"
                                    >
                                        <Check class="size-3 stroke-[3]" />
                                    </div>
                                </button>
                            </div>
                            <p class="text-[11px] font-medium text-slate-500">
                                {{
                                    isEdit
                                        ? 'Selección táctil directa. Define el estado operativo del curso.'
                                        : 'Selección táctil directa. Define el estado operativo de inicio.'
                                }}
                            </p>
                            <span
                                v-if="form.errors.estado"
                                class="block text-xs font-semibold text-red-600 dark:text-red-400"
                            >
                                {{ form.errors.estado }}
                            </span>
                        </div>
                    </div>

                    <!-- Sección Institucional: PDP • SERVIR • MDSJ -->
                    <div
                        class="space-y-4 rounded-2xl border border-sky-200 bg-sky-50/40 p-4 dark:border-sky-900/60 dark:bg-[#153542]/30"
                    >
                        <div
                            class="flex items-start gap-2 border-b border-sky-200 pb-2.5 text-xs font-black text-sky-950 uppercase sm:items-center dark:border-sky-800 dark:text-sky-200"
                        >
                            <Building2 class="size-4 shrink-0 text-[#3484a5]" />
                            <span
                                >Alineación al Plan de Desarrollo de Personas
                                (PDP • SERVIR • San Jerónimo)</span
                            >
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="min-w-0 space-y-1.5">
                                <Label
                                    for="codigo_pdp"
                                    class="text-xs font-bold text-slate-800 dark:text-slate-200"
                                >
                                    Código de Acción PDP
                                </Label>
                                <Input
                                    id="codigo_pdp"
                                    v-model="form.codigo_pdp"
                                    placeholder="Ej: PDP-2026-001"
                                    class="h-10 rounded-lg border-slate-300 font-mono text-xs font-bold dark:border-slate-700"
                                />
                                <span
                                    v-if="form.errors.codigo_pdp"
                                    class="block text-xs font-semibold text-red-600 dark:text-red-400"
                                >
                                    {{ form.errors.codigo_pdp }}
                                </span>
                            </div>

                            <div class="min-w-0 space-y-1.5">
                                <Label
                                    for="categoria_pdp"
                                    class="text-xs font-bold text-slate-800 dark:text-slate-200"
                                >
                                    Categoría / Eje SERVIR
                                </Label>
                                <Input
                                    id="categoria_pdp"
                                    v-model="form.categoria_pdp"
                                    placeholder="Ej: Seguridad SOMA, Cero Papel..."
                                    class="h-10 rounded-lg border-slate-300 text-xs font-medium dark:border-slate-700"
                                />
                                <span
                                    v-if="form.errors.categoria_pdp"
                                    class="block text-xs font-semibold text-red-600 dark:text-red-400"
                                >
                                    {{ form.errors.categoria_pdp }}
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="min-w-0 space-y-1.5">
                                <Label
                                    for="modality"
                                    class="text-xs font-bold text-slate-800 dark:text-slate-200"
                                >
                                    Modalidad de Clase
                                </Label>
                                <Select v-model="form.modalidad">
                                    <SelectTrigger
                                        id="modality"
                                        class="w-full min-w-0 cursor-pointer overflow-hidden rounded-lg border-slate-300 bg-white text-xs font-bold text-slate-900 focus-visible:border-[#3484a5] data-[size=default]:h-10 dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                    >
                                        <SelectValue
                                            placeholder="Seleccionar modalidad"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            value="presencial"
                                            class="text-xs font-bold"
                                        >
                                            Presencial (Auditorio)
                                        </SelectItem>
                                        <SelectItem
                                            value="virtual"
                                            class="text-xs font-bold"
                                        >
                                            Virtual (Remoto)
                                        </SelectItem>
                                        <SelectItem
                                            value="hibrido"
                                            class="text-xs font-bold"
                                        >
                                            Híbrido (Mixto)
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <span
                                    v-if="form.errors.modalidad"
                                    class="block text-xs font-semibold text-red-600 dark:text-red-400"
                                >
                                    {{ form.errors.modalidad }}
                                </span>
                            </div>

                            <div class="min-w-0 space-y-1.5">
                                <Label
                                    for="tipo_curso"
                                    class="text-xs font-bold text-slate-800 dark:text-slate-200"
                                >
                                    Tipo de Capacitación
                                </Label>
                                <Select v-model="form.tipo_curso">
                                    <SelectTrigger
                                        id="tipo_curso"
                                        class="w-full min-w-0 cursor-pointer overflow-hidden rounded-lg border-slate-300 bg-white text-xs font-bold text-slate-900 focus-visible:border-[#3484a5] data-[size=default]:h-10 dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                    >
                                        <SelectValue
                                            placeholder="Seleccionar tipo"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            value="interno"
                                            class="text-xs font-bold"
                                        >
                                            Interno (Organizado por MDSJ)
                                        </SelectItem>
                                        <SelectItem
                                            value="externo"
                                            class="text-xs font-bold"
                                        >
                                            Externo (Entidad Invitada)
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <span
                                    v-if="form.errors.tipo_curso"
                                    class="block text-xs font-semibold text-red-600 dark:text-red-400"
                                >
                                    {{ form.errors.tipo_curso }}
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="min-w-0 space-y-1.5">
                                <Label
                                    for="presupuesto_asignado"
                                    class="text-xs font-bold text-slate-800 dark:text-slate-200"
                                >
                                    Presupuesto Programado (S/)
                                </Label>
                                <Input
                                    id="presupuesto_asignado"
                                    v-model.number="form.presupuesto_asignado"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    placeholder="0.00"
                                    class="h-10 rounded-lg border-slate-300 font-mono text-xs font-bold dark:border-slate-700"
                                />
                                <span
                                    v-if="form.errors.presupuesto_asignado"
                                    class="block text-xs font-semibold text-red-600 dark:text-red-400"
                                >
                                    {{ form.errors.presupuesto_asignado }}
                                </span>
                            </div>

                            <div class="min-w-0 space-y-1.5">
                                <Label
                                    for="presupuesto_ejecutado"
                                    class="text-xs font-bold text-slate-800 dark:text-slate-200"
                                >
                                    Presupuesto Ejecutado (S/)
                                </Label>
                                <Input
                                    id="presupuesto_ejecutado"
                                    v-model.number="form.presupuesto_ejecutado"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    placeholder="0.00"
                                    class="h-10 rounded-lg border-slate-300 font-mono text-xs font-bold dark:border-slate-700"
                                />
                                <span
                                    v-if="form.errors.presupuesto_ejecutado"
                                    class="block text-xs font-semibold text-red-600 dark:text-red-400"
                                >
                                    {{ form.errors.presupuesto_ejecutado }}
                                </span>
                            </div>
                        </div>

                        <div
                            v-if="form.modalidad !== 'presencial'"
                            class="min-w-0 space-y-1.5"
                        >
                            <Label
                                for="virtual_url"
                                class="text-xs font-bold text-slate-800 dark:text-slate-200"
                            >
                                Enlace a Sala Virtual (Google Meet / Zoom)
                            </Label>
                            <Input
                                id="virtual_url"
                                v-model="form.enlace_reunion_virtual"
                                placeholder="https://meet.google.com/..."
                                class="h-10 rounded-lg border-slate-300 text-xs font-medium dark:border-slate-700"
                            />
                            <span
                                v-if="form.errors.enlace_reunion_virtual"
                                class="block text-xs font-semibold text-red-600 dark:text-red-400"
                            >
                                {{ form.errors.enlace_reunion_virtual }}
                            </span>
                        </div>
                    </div>

                    <!-- Nombre Completo -->
                    <div class="min-w-0 space-y-1.5">
                        <Label
                            for="title"
                            class="text-xs font-bold text-slate-800 dark:text-slate-200"
                        >
                            Nombre Oficial de la Capacitación
                            <span class="text-[#22596f] dark:text-sky-400"
                                >*</span
                            >
                        </Label>
                        <Input
                            id="title"
                            v-model="form.titulo"
                            placeholder="Ej: Especialización en Desarrollo Web Fullstack e Inteligencia Artificial"
                            class="h-10 rounded-lg border-slate-300 text-sm font-bold focus-visible:ring-[#3484a5] dark:border-slate-700"
                            required
                        />
                        <span
                            v-if="form.errors.titulo"
                            class="block text-xs font-semibold text-red-600 dark:text-red-400"
                        >
                            {{ form.errors.titulo }}
                        </span>
                    </div>

                    <!-- Entidad Responsable + Ponente -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="min-w-0 space-y-1.5">
                            <Label
                                for="institution"
                                class="flex items-center gap-1.5 text-xs font-bold text-slate-800 dark:text-slate-200"
                            >
                                <Building2
                                    class="size-3.5 shrink-0 text-[#296d88]"
                                />
                                <span>Entidad u Organización Responsable</span>
                            </Label>
                            <Input
                                id="institution"
                                v-model="form.institucion"
                                placeholder="Ej: Colegio de Ingenieros del Perú - CD Cusco"
                                class="h-10 rounded-lg border-slate-300 text-xs focus-visible:ring-[#3484a5] sm:text-sm dark:border-slate-700"
                            />
                            <span
                                v-if="form.errors.institucion"
                                class="block text-xs font-semibold text-red-600 dark:text-red-400"
                            >
                                {{ form.errors.institucion }}
                            </span>
                        </div>

                        <div class="min-w-0 space-y-1.5">
                            <Label
                                for="docente_id"
                                class="flex items-center gap-1.5 text-xs font-bold text-slate-800 dark:text-slate-200"
                            >
                                <GraduationCap
                                    class="size-3.5 shrink-0 text-[#296d88]"
                                />
                                <span>Usuario Docente Responsable</span>
                            </Label>
                            <Select v-if="isAdmin" v-model="docenteSelectValue">
                                <SelectTrigger
                                    id="docente_id"
                                    class="w-full min-w-0 cursor-pointer overflow-hidden rounded-lg border-slate-300 bg-white text-xs font-bold text-slate-900 focus-visible:border-[#3484a5] data-[size=default]:h-10 dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                >
                                    <SelectValue
                                        placeholder="Seleccionar usuario docente..."
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        value="__none__"
                                        class="text-xs font-medium text-slate-500"
                                    >
                                        Sin usuario docente asignado
                                    </SelectItem>
                                    <SelectItem
                                        v-for="docente in docentes"
                                        :key="docente.id"
                                        :value="String(docente.id)"
                                        class="text-xs font-bold"
                                    >
                                        {{ docenteDisplayName(docente) }}
                                        <span
                                            v-if="docente.email"
                                            class="text-slate-500"
                                        >
                                            — {{ docente.email }}
                                        </span>
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <div
                                v-else
                                id="docente_id"
                                class="flex h-10 min-w-0 items-center overflow-hidden rounded-lg border border-slate-200 bg-slate-100/90 px-3 text-xs font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-200"
                            >
                                <span class="min-w-0 truncate">{{
                                    assignedDocenteLabel
                                }}</span>
                            </div>
                            <span
                                v-if="form.errors.docente_id"
                                class="block text-xs font-semibold text-red-600 dark:text-red-400"
                            >
                                {{ form.errors.docente_id }}
                            </span>
                        </div>

                        <div class="min-w-0 space-y-1.5">
                            <Label
                                for="nombre_docente"
                                class="flex items-center gap-1.5 text-xs font-bold text-slate-800 dark:text-slate-200"
                            >
                                <GraduationCap
                                    class="size-3.5 shrink-0 text-[#296d88]"
                                />
                                <span
                                    >Ponente / Docente a Cargo
                                    <span
                                        class="text-[#22596f] dark:text-sky-400"
                                        >*</span
                                    ></span
                                >
                            </Label>
                            <Input
                                id="nombre_docente"
                                v-model="form.nombre_docente"
                                placeholder="Ej: Ing. Carlos Alberto Quispe Pérez"
                                class="h-10 rounded-lg border-slate-300 text-xs font-bold focus-visible:ring-[#3484a5] sm:text-sm dark:border-slate-700"
                                required
                            />
                            <span
                                v-if="form.errors.nombre_docente"
                                class="block text-xs font-semibold text-red-600 dark:text-red-400"
                            >
                                {{ form.errors.nombre_docente }}
                            </span>
                        </div>
                    </div>

                    <!-- Descripción -->
                    <div class="min-w-0 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <Label
                                for="description"
                                class="text-xs font-bold text-slate-800 dark:text-slate-200"
                            >
                                Descripción y Temario del Programa
                            </Label>
                            <span class="font-mono text-[10px] text-slate-500">
                                {{ form.descripcion.length }} caracteres
                            </span>
                        </div>
                        <textarea
                            id="description"
                            v-model="form.descripcion"
                            rows="3"
                            class="w-full rounded-lg border border-slate-300 bg-white p-3 text-xs leading-relaxed font-normal shadow-2xs focus:border-[#3484a5] focus:ring-2 focus:ring-[#3484a5]/20 focus:outline-hidden sm:text-sm dark:border-slate-700 dark:bg-slate-950"
                            placeholder="Describe brevemente los módulos temáticos, competencias a desarrollar y prerrequisitos del curso..."
                        ></textarea>
                        <span
                            v-if="form.errors.descripcion"
                            class="block text-xs font-semibold text-red-600 dark:text-red-400"
                        >
                            {{ form.errors.descripcion }}
                        </span>
                    </div>
                </CardContent>
            </Card>
        </div>

        <div class="min-w-0 space-y-6 lg:col-span-5">
            <!-- SECCIÓN 2: PLANIFICACIÓN, AFORO Y ACREDITACIÓN -->
            <Card
                class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
                <CardHeader
                    class="border-b bg-slate-50/70 px-5 pb-3.5 sm:px-6 dark:bg-slate-900/80"
                >
                    <div
                        class="flex items-center gap-2 text-xs font-black tracking-wider text-[#3484a5] uppercase dark:text-[#88c0d7]"
                    >
                        <Calendar class="size-4 shrink-0 text-[#296d88]" />
                        <span>2. Cronograma, Aforo y Acreditación</span>
                    </div>
                    <CardTitle
                        class="text-base font-bold text-slate-950 dark:text-white"
                    >
                        Parámetros Lectivos y Reglas de Evaluación
                    </CardTitle>
                    <CardDescription
                        class="text-xs text-slate-600 dark:text-slate-400"
                    >
                        Determinan la vigencia de la convocatoria, la matriz de
                        asistencia y el criterio de certificación.
                    </CardDescription>
                </CardHeader>

                <CardContent class="space-y-5 p-5 sm:p-6">
                    <div
                        class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2"
                    >
                        <div class="min-w-0 space-y-1.5">
                            <Label
                                for="fecha_inicio"
                                class="flex items-center gap-1 text-xs font-bold text-slate-800 dark:text-slate-200"
                            >
                                <span>Fecha de Inicio</span>
                                <span class="text-[#22596f] dark:text-sky-400"
                                    >*</span
                                >
                            </Label>
                            <Input
                                id="fecha_inicio"
                                type="date"
                                v-model="form.fecha_inicio"
                                class="h-10 cursor-pointer rounded-lg border-slate-300 text-xs font-medium focus-visible:ring-[#3484a5] sm:text-sm dark:border-slate-700"
                                required
                            />
                            <span
                                v-if="form.errors.fecha_inicio"
                                class="block text-xs font-semibold text-red-600 dark:text-red-400"
                            >
                                {{ form.errors.fecha_inicio }}
                            </span>
                        </div>

                        <div class="min-w-0 space-y-1.5">
                            <Label
                                for="fecha_fin"
                                class="flex items-center gap-1 text-xs font-bold text-slate-800 dark:text-slate-200"
                            >
                                <span>Fecha de Fin</span>
                                <span class="text-[#22596f] dark:text-sky-400"
                                    >*</span
                                >
                            </Label>
                            <Input
                                id="fecha_fin"
                                type="date"
                                v-model="form.fecha_fin"
                                class="h-10 cursor-pointer rounded-lg border-slate-300 text-xs font-medium focus-visible:ring-[#3484a5] sm:text-sm dark:border-slate-700"
                                required
                            />
                            <span
                                v-if="form.errors.fecha_fin"
                                class="block text-xs font-semibold text-red-600 dark:text-red-400"
                            >
                                {{ form.errors.fecha_fin }}
                            </span>
                        </div>

                        <div class="min-w-0 space-y-1.5">
                            <Label
                                for="hours"
                                class="flex items-center gap-1 text-xs font-bold text-slate-800 dark:text-slate-200"
                            >
                                <Clock
                                    class="size-3.5 shrink-0 text-amber-700 dark:text-amber-400"
                                />
                                <span>Horas Lectivas</span>
                                <span class="text-[#22596f] dark:text-sky-400"
                                    >*</span
                                >
                            </Label>
                            <Input
                                id="hours"
                                type="number"
                                min="1"
                                v-model.number="form.horas"
                                placeholder="30"
                                class="h-10 rounded-lg border-slate-300 font-bold focus-visible:ring-[#3484a5] dark:border-slate-700"
                                required
                            />
                            <span
                                v-if="form.errors.horas"
                                class="block text-xs font-semibold text-red-600 dark:text-red-400"
                            >
                                {{ form.errors.horas }}
                            </span>
                        </div>

                        <div class="min-w-0 space-y-1.5">
                            <Label
                                for="capacity"
                                class="flex items-center gap-1 text-xs font-bold text-slate-800 dark:text-slate-200"
                            >
                                <Users
                                    class="size-3.5 shrink-0 text-[#296d88]"
                                />
                                <span>Aforo / Vacantes</span>
                                <span class="text-[#22596f] dark:text-sky-400"
                                    >*</span
                                >
                            </Label>
                            <Input
                                id="capacity"
                                type="number"
                                min="1"
                                v-model.number="form.capacidad"
                                placeholder="30"
                                class="h-10 rounded-lg border-slate-300 font-bold focus-visible:ring-[#3484a5] dark:border-slate-700"
                                required
                            />
                            <span
                                v-if="form.errors.capacidad"
                                class="block text-xs font-semibold text-red-600 dark:text-red-400"
                            >
                                {{ form.errors.capacidad }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-if="isDateOrderInvalid"
                        class="flex items-center gap-2 rounded-xl border border-red-300 bg-red-50 p-3 text-xs font-bold text-red-900 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200"
                    >
                        <AlertCircle
                            class="size-4 shrink-0 text-red-600 dark:text-red-400"
                        />
                        <span
                            >La fecha de fin no puede ser anterior a la fecha de
                            inicio.</span
                        >
                    </div>

                    <div
                        class="grid grid-cols-1 gap-4 border-t border-slate-100 pt-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2 dark:border-slate-800"
                    >
                        <div class="min-w-0 space-y-1.5">
                            <Label
                                for="total_sesiones"
                                class="flex items-center gap-1 text-xs font-bold text-slate-800 dark:text-slate-200"
                            >
                                <BookOpen
                                    class="size-3.5 shrink-0 text-[#296d88]"
                                />
                                <span>N° Sesiones Programadas</span>
                                <span class="text-[#22596f] dark:text-sky-400"
                                    >*</span
                                >
                            </Label>
                            <Input
                                id="total_sesiones"
                                type="number"
                                min="1"
                                max="200"
                                v-model.number="form.total_sesiones"
                                placeholder="4"
                                class="h-10 rounded-lg border-slate-300 font-bold focus-visible:ring-[#3484a5] dark:border-slate-700"
                                required
                            />
                            <p
                                class="text-[11px] text-slate-500 dark:text-slate-400"
                            >
                                Total de clases para la matriz de asistencia y
                                control QR.
                            </p>
                            <span
                                v-if="form.errors.total_sesiones"
                                class="block text-xs font-semibold text-red-600 dark:text-red-400"
                            >
                                {{ form.errors.total_sesiones }}
                            </span>
                        </div>

                        <div class="min-w-0 space-y-1.5">
                            <Label
                                for="porcentaje_asistencia_minima"
                                class="flex items-center gap-1 text-xs font-bold text-slate-800 dark:text-slate-200"
                            >
                                <CheckCircle2
                                    class="size-3.5 shrink-0 text-emerald-700 dark:text-emerald-400"
                                />
                                <span>Asistencia Mínima Exigida (%)</span>
                                <span class="text-[#22596f] dark:text-sky-400"
                                    >*</span
                                >
                            </Label>
                            <Input
                                id="porcentaje_asistencia_minima"
                                type="number"
                                min="0"
                                max="100"
                                v-model.number="
                                    form.porcentaje_asistencia_minima
                                "
                                placeholder="75"
                                class="h-10 rounded-lg border-slate-300 font-bold focus-visible:ring-[#3484a5] dark:border-slate-700"
                                required
                            />
                            <p
                                class="text-[11px] text-slate-500 dark:text-slate-400"
                            >
                                Mínimo reglamentario MDSJ: 75% de asistencia.
                            </p>
                            <span
                                v-if="form.errors.porcentaje_asistencia_minima"
                                class="block text-xs font-semibold text-red-600 dark:text-red-400"
                            >
                                {{ form.errors.porcentaje_asistencia_minima }}
                            </span>
                        </div>
                    </div>

                    <div
                        class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300"
                    >
                        <ShieldCheck
                            class="mt-0.5 size-4.5 shrink-0 text-emerald-700 dark:text-emerald-400"
                        />
                        <div class="leading-relaxed">
                            <strong class="text-slate-900 dark:text-white"
                                >Criterio Oficial de Acreditación MDSJ:</strong
                            >
                            Al cerrar el acta académica, calificarán a
                            certificación únicamente los participantes con
                            asistencia ≥
                            {{ form.porcentaje_asistencia_minima || 75 }}% y
                            nota vigesimal ≥ 11.00.
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- BARRA DE ACCIÓN Y GUARDADO -->
            <div
                class="flex flex-col items-stretch justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center lg:flex-col lg:items-stretch dark:border-slate-800 dark:bg-slate-900"
            >
                <div
                    class="min-w-0 text-xs font-medium break-words text-slate-600 dark:text-slate-400"
                >
                    <template v-if="isEdit && course">
                        Capacitación oficial
                        <strong
                            class="font-mono text-[#3484a5] dark:text-[#badbe9]"
                            >{{ course.codigo }}</strong
                        >
                    </template>
                    <template v-else>
                        El código institucional
                        <strong
                            class="font-mono text-[#3484a5] dark:text-[#badbe9]"
                            >{{ form.codigo }}</strong
                        >
                        se registrará en el sistema.
                    </template>
                </div>

                <div
                    class="flex w-full flex-col-reverse gap-2 min-[400px]:flex-row min-[400px]:items-center min-[400px]:justify-end sm:w-auto lg:w-full"
                >
                    <Button
                        as-child
                        variant="ghost"
                        size="sm"
                        class="min-h-10 w-full cursor-pointer text-xs font-bold text-slate-700 hover:bg-slate-100 hover:text-[#3484a5] min-[400px]:w-auto dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-[#88c0d7]"
                    >
                        <Link :href="cancelHref">Cancelar</Link>
                    </Button>
                    <Button
                        type="submit"
                        :disabled="form.processing || isDateOrderInvalid"
                        class="min-h-10 w-full cursor-pointer bg-[#3484a5] px-4 text-xs font-bold text-white shadow-xs hover:bg-[#153542] min-[400px]:w-auto sm:px-5"
                    >
                        <Spinner v-if="form.processing" class="mr-2 size-4" />
                        <Check v-else class="mr-2 size-4" />
                        <span>{{
                            isEdit
                                ? 'Actualizar Capacitación'
                                : 'Guardar Capacitación'
                        }}</span>
                    </Button>
                </div>
            </div>
        </div>
    </form>
</template>
