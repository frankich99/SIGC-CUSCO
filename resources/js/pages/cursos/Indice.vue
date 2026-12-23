<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import ModalInscripcion from '@/components/ModalInscripcion.vue';
import {
    formatearRangoFechas,
    formatearHoras,
    formatearNombrePersona,
} from '@/lib/formateadores';
import { notify } from '@/lib/notify';
import {
    INSIGNIAS_TEMA,
    BOTONES_TEMA,
    obtenerInsigniaEstadoCurso,
} from '@/lib/tema';
import {
    Calendar,
    ChevronLeft,
    ChevronRight,
    Clock,
    GraduationCap,
    Loader2,
    Plus,
    Search,
    User,
    Users,
    Eye,
    Pencil,
    Trash2,
    BookOpen,
    Building2,
    CheckCircle2,
    XCircle,
    AlertCircle,
} from '@lucide/vue';
import type { BreadcrumbItem } from '@/types';
import type {
    ResumenCurso as CourseItem,
    ResumenDocente as Instructor,
    EnlacePaginacion,
} from '@/types/cursos';

const props = defineProps<{
    cursos: {
        data: CourseItem[];
        links: EnlacePaginacion[];
        current_page: number;
        last_page: number;
        total: number;
    };
    filtros: {
        busqueda?: string;
        estado?: string;
    };
    estados: Array<{ valor: string; etiqueta: string }>;
    ids_cursos_inscritos?: number[];
    permisos: {
        crear: boolean;
    };
}>();
const courses = computed(() => props.cursos);
const myEnrolledCourseIds = computed(() => props.ids_cursos_inscritos ?? []);
const can = computed(() => ({ create: props.permisos.crear }));
const statuses = computed(() =>
    props.estados.map((e) => ({ value: e.valor, label: e.etiqueta })),
);

const page = usePage();
const authUser = computed(() => (page.props.auth as any)?.user);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    {
        title: authUser.value ? 'Panel Principal' : 'Portal Principal',
        href: authUser.value ? '/panel' : '/',
    },
    { title: 'Capacitaciones', href: '/cursos' },
]);

const searchQuery = ref(props.filtros.busqueda || '');
const selectedStatus = ref(props.filtros.estado || 'todos');

const selectedCourseToEnroll = ref<CourseItem | null>(null);
const isEnrollModalOpen = ref(false);
const courseToDelete = ref<CourseItem | null>(null);
const isDeletingCourse = ref(false);

function openEnroll(course: CourseItem) {
    selectedCourseToEnroll.value = course;
    isEnrollModalOpen.value = true;
}

function applyFilters() {
    router.get(
        '/cursos',
        {
            busqueda: searchQuery.value || undefined,
            estado:
                selectedStatus.value !== 'all' &&
                selectedStatus.value !== 'todos'
                    ? selectedStatus.value
                    : undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
}

function deleteCourse(course: CourseItem) {
    courseToDelete.value = course;
}

function confirmDeleteCourse() {
    if (!courseToDelete.value || isDeletingCourse.value) return;

    const target = courseToDelete.value;
    isDeletingCourse.value = true;

    router.delete(`/cursos/${target.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            courseToDelete.value = null;
            notify.success(
                'Capacitación eliminada',
                `${target.codigo} fue retirada del catálogo.`,
            );
        },
        onError: (errors) => {
            const firstError =
                Object.values(errors)[0] ||
                'No se pudo eliminar la capacitación.';
            notify.error('No se puede eliminar', String(firstError), 4000);
        },
        onFinish: () => {
            isDeletingCourse.value = false;
        },
    });
}

function getStatusBadge(status: string) {
    return obtenerInsigniaEstadoCurso(status);
}

function instructorName(inst?: Instructor | null): string {
    return formatearNombrePersona(inst ?? undefined, 'Por asignar');
}

function formatPaginationLink(label: string): {
    isPrev: boolean;
    isNext: boolean;
    text: string;
} {
    const normalized = label.toLowerCase();
    if (
        normalized.includes('previous') ||
        normalized.includes('anterior') ||
        normalized.includes('&laquo;') ||
        normalized.includes('«')
    ) {
        return { isPrev: true, isNext: false, text: 'Anterior' };
    }
    if (
        normalized.includes('next') ||
        normalized.includes('siguiente') ||
        normalized.includes('&raquo;') ||
        normalized.includes('»')
    ) {
        return { isPrev: false, isNext: true, text: 'Siguiente' };
    }
    return {
        isPrev: false,
        isNext: false,
        text: label.replace(/<[^>]*>/g, '').trim(),
    };
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Capacitaciones - SIGC-MDSJ" />

        <div
            class="mx-auto w-full max-w-7xl min-w-0 space-y-6 overflow-x-clip px-4 py-6 sm:px-6 sm:py-8 lg:px-8"
        >
            <!-- Header Section -->
            <div
                class="flex flex-col gap-4 border-b pb-5 sm:flex-row sm:items-center sm:justify-between dark:border-neutral-800"
            >
                <div class="min-w-0">
                    <h1
                        class="flex items-center gap-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-neutral-100"
                    >
                        <GraduationCap
                            class="size-7 shrink-0 text-[#3484a5] dark:text-[#88c0d7]"
                        />
                        <span class="min-w-0 break-words"
                            >Capacitaciones y Cursos</span
                        >
                    </h1>
                    <p
                        class="mt-1 text-sm font-medium text-slate-600 dark:text-neutral-400"
                    >
                        Control del ciclo formativo: vacantes, docentes, código
                        QR y certificaciones.
                    </p>
                </div>
                <div v-if="can.create" class="shrink-0">
                    <Button
                        as-child
                        class="h-9 bg-[#3484a5] px-4 text-xs font-black text-white shadow-xs hover:bg-[#256883]"
                    >
                        <Link
                            href="/cursos/crear"
                            class="flex items-center gap-1.5"
                        >
                            <Plus
                                class="size-4 shrink-0 stroke-[2.5] text-amber-300"
                            />
                            <span>Agregar Curso</span>
                        </Link>
                    </Button>
                </div>
            </div>

            <!-- Main Catalog with Filters -->
            <div class="space-y-6">
                <!-- Search and Status Bar -->
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                    <form
                        class="flex min-w-0 flex-1 gap-2"
                        @submit.prevent="applyFilters"
                    >
                        <div class="relative min-w-0 flex-1">
                            <Search
                                class="absolute top-2.5 left-3 size-4 text-slate-500"
                            />
                            <Input
                                v-model="searchQuery"
                                type="search"
                                placeholder="Buscar por título, código o contenido..."
                                class="pl-9 font-medium text-slate-900 dark:text-slate-100"
                            />
                        </div>
                        <Button
                            type="submit"
                            size="sm"
                            class="h-9 shrink-0 cursor-pointer bg-[#3484a5] px-3.5 text-xs font-bold text-white hover:bg-[#256883]"
                        >
                            <Search class="size-3.5 sm:mr-1.5" />
                            <span class="hidden sm:inline">Buscar</span>
                        </Button>
                    </form>
                    <div
                        class="custom-scrollbar flex max-w-full min-w-0 items-center gap-2 overflow-x-auto pb-1 lg:max-w-[55%] lg:pb-0"
                    >
                        <button
                            v-for="st in [
                                { value: 'todos', label: 'Todos' },
                                ...statuses,
                            ]"
                            :key="st.value"
                            type="button"
                            @click="
                                selectedStatus = st.value;
                                applyFilters();
                            "
                            :class="[
                                'shrink-0 rounded-xl px-3 py-1.5 text-xs font-bold transition-colors',
                                selectedStatus === st.value
                                    ? 'bg-[#3484a5] text-white shadow-xs dark:bg-[#296d88]'
                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300',
                            ]"
                        >
                            {{ st.label }}
                        </button>
                    </div>
                </div>

                <!-- Courses Grid -->
                <div
                    v-if="courses.data.length > 0"
                    class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3"
                >
                    <Card
                        v-for="course in courses.data"
                        :key="course.id"
                        class="flex max-w-full min-w-0 flex-col justify-between overflow-hidden border-slate-200 transition-all hover:border-[#3484a5]/60 hover:shadow-md dark:border-neutral-800"
                    >
                        <CardHeader
                            class="max-w-full min-w-0 space-y-2 p-4 pb-3 sm:p-5"
                        >
                            <div
                                class="flex w-full min-w-0 items-center justify-between gap-1.5"
                            >
                                <span
                                    class="max-w-[45%] truncate rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 font-mono text-xs font-bold text-[#3484a5] dark:border-[#296d88] dark:bg-[#153542]/60 dark:text-[#badbe9]"
                                >
                                    {{ course.codigo }}
                                </span>
                                <Badge
                                    variant="outline"
                                    :class="[
                                        'max-w-[55%] min-w-0 shrink truncate rounded-full border px-2.5 py-0.5 text-center text-[10px] font-bold sm:text-[11px]',
                                        getStatusBadge(course.estado).clase,
                                    ]"
                                >
                                    {{ getStatusBadge(course.estado).etiqueta }}
                                </Badge>
                            </div>

                            <!-- 1. Título Principal del Programa -->
                            <CardTitle
                                class="line-clamp-2 min-w-0 text-base leading-snug font-black break-words text-slate-950 dark:text-white"
                            >
                                {{ course.titulo }}
                            </CardTitle>

                            <!-- 2. Entidad Organizadora (Azul Institucional MDSJ) -->
                            <div
                                class="flex w-full max-w-full min-w-0 items-center gap-1.5 overflow-hidden rounded-lg border border-[#1a6b8a]/20 bg-[#1a6b8a]/5 px-2.5 py-1 text-xs font-bold text-[#1a6b8a] dark:border-[#3484a5]/40 dark:bg-[#1a6b8a]/20 dark:text-[#88c0d7]"
                            >
                                <Building2
                                    class="size-3.5 shrink-0 text-[#1a6b8a] dark:text-[#3484a5]"
                                />
                                <span class="block min-w-0 flex-1 truncate">
                                    <span
                                        class="font-extrabold text-[#1a6b8a] dark:text-[#88c0d7]"
                                        >Organiza:</span
                                    >
                                    {{
                                        course.institucion ||
                                        'Municipalidad de San Jerónimo'
                                    }}
                                </span>
                            </div>

                            <CardDescription
                                class="mt-0.5 line-clamp-2 min-w-0 text-xs break-words text-slate-600 dark:text-slate-400"
                            >
                                {{
                                    course.descripcion ||
                                    'Capacitación institucional oficial.'
                                }}
                            </CardDescription>
                        </CardHeader>

                        <CardContent
                            class="max-w-full min-w-0 space-y-2.5 overflow-hidden border-t px-4 pt-3 text-xs sm:px-5 dark:border-slate-800/80"
                        >
                            <!-- 3. Ponente / Docente a Cargo (Ámbar Vivo / Inconfundible) -->
                            <div
                                class="flex max-w-full min-w-0 items-center gap-2 rounded-lg border border-amber-200/90 bg-amber-50/90 px-2.5 py-1.5 text-xs font-bold text-amber-950 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200"
                            >
                                <GraduationCap
                                    class="size-4 shrink-0 text-amber-600 dark:text-amber-400"
                                />
                                <span class="min-w-0 flex-1 truncate">
                                    <span
                                        class="font-extrabold text-amber-700 dark:text-amber-400"
                                        >Ponente / Docente:</span
                                    >
                                    {{
                                        instructorName(course.docente) ||
                                        course.nombre_docente ||
                                        'Por asignar'
                                    }}
                                </span>
                            </div>

                            <!-- 4. Fechas y Duración Certificada -->
                            <div class="flex flex-wrap gap-2 text-xs">
                                <div
                                    class="flex max-w-full min-w-0 items-center gap-1.5 rounded-md border border-slate-200/80 bg-slate-50 px-2 py-1 font-semibold text-slate-800 dark:border-slate-800 dark:bg-slate-900/70 dark:text-slate-200"
                                >
                                    <Calendar
                                        class="size-3.5 shrink-0 text-sky-600 dark:text-sky-400"
                                    />
                                    <span class="min-w-0 break-words">{{
                                        formatearRangoFechas(
                                            course.fecha_inicio,
                                            course.fecha_fin,
                                            'compacto',
                                        )
                                    }}</span>
                                </div>
                                <div
                                    class="flex max-w-full min-w-0 items-center gap-1.5 rounded-md border border-slate-200/80 bg-slate-50 px-2 py-1 font-semibold text-slate-800 dark:border-slate-800 dark:bg-slate-900/70 dark:text-slate-200"
                                >
                                    <Clock
                                        class="size-3.5 shrink-0 text-amber-600 dark:text-amber-400"
                                    />
                                    <span class="min-w-0 break-words">{{
                                        formatearHoras(course.horas)
                                    }}</span>
                                </div>
                            </div>

                            <!-- 5. Cupos y Vacantes con Colores Vivos -->
                            <div
                                class="flex min-w-0 flex-wrap items-center justify-between gap-2 pt-1 text-[11px] font-bold text-slate-700 dark:text-slate-300"
                            >
                                <span
                                    class="inline-flex min-w-0 items-center gap-1.5"
                                >
                                    <Users
                                        class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400"
                                    />
                                    <span
                                        >Matriculados:
                                        <strong
                                            >{{
                                                course.inscripciones_count || 0
                                            }}
                                            / {{ course.capacidad }}</strong
                                        ></span
                                    >
                                </span>
                                <span
                                    v-if="
                                        course.capacidad -
                                            (course.inscripciones_count || 0) >
                                        0
                                    "
                                    class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-extrabold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300"
                                >
                                    {{
                                        course.capacidad -
                                        (course.inscripciones_count || 0)
                                    }}
                                    vacantes
                                </span>
                                <span
                                    v-else
                                    class="shrink-0 rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-extrabold text-red-800 dark:bg-red-950 dark:text-red-300"
                                >
                                    Agotado
                                </span>
                            </div>
                        </CardContent>

                        <CardFooter
                            class="flex max-w-full min-w-0 flex-wrap items-center justify-between gap-2 border-t px-4 pt-3 pb-4 sm:px-5 dark:border-neutral-800"
                        >
                            <Button
                                as-child
                                variant="outline"
                                size="sm"
                                class="min-h-10 min-w-0 flex-1 shrink text-xs font-semibold sm:min-h-9"
                            >
                                <Link :href="`/cursos/${course.id}`">
                                    <Eye class="mr-1 size-3.5 shrink-0" />
                                    <span class="truncate">Ver curso</span>
                                </Link>
                            </Button>

                            <!-- Si el participante ya está matriculado en esta capacitación -->
                            <Button
                                v-if="
                                    authUser &&
                                    myEnrolledCourseIds?.includes(course.id)
                                "
                                as-child
                                size="sm"
                                variant="outline"
                                class="min-h-10 min-w-0 flex-1 shrink border-emerald-600 bg-emerald-50 text-xs font-black text-emerald-800 sm:min-h-9 dark:border-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300"
                            >
                                <Link :href="`/cursos/${course.id}`">
                                    <CheckCircle2
                                        class="mr-1 size-3.5 shrink-0 text-emerald-600"
                                    />
                                    <span class="truncate">Matriculado</span>
                                </Link>
                            </Button>

                            <!-- Si el usuario es el docente responsable o administrador del curso -->
                            <Button
                                v-else-if="
                                    authUser &&
                                    (authUser.rol === 'superadmin' ||
                                        authUser.rol === 'admin' ||
                                        (authUser.rol === 'docente' &&
                                            course.docente?.id === authUser.id))
                                "
                                as-child
                                size="sm"
                                class="min-h-10 min-w-0 flex-1 shrink bg-amber-700 text-xs font-bold text-white shadow-xs hover:bg-amber-800 sm:min-h-9"
                            >
                                <Link :href="`/cursos/${course.id}`">
                                    <BookOpen class="mr-1 size-3.5 shrink-0" />
                                    <span class="truncate">Gestionar</span>
                                </Link>
                            </Button>

                            <!-- Si la convocatoria está abierta pero se agotaron los cupos -->
                            <div
                                v-else-if="
                                    course.estado === 'abierto' &&
                                    course.inscripciones_count !== undefined &&
                                    course.capacidad -
                                        course.inscripciones_count <=
                                        0
                                "
                                class="flex min-w-0 flex-1 shrink items-center justify-center gap-1.5 rounded-lg border border-amber-300 bg-amber-100/90 px-3 py-1.5 text-xs font-black text-amber-900 shadow-xs select-none dark:border-amber-600 dark:bg-amber-950/80 dark:text-amber-200"
                            >
                                <AlertCircle
                                    class="size-3.5 shrink-0 text-amber-600 dark:text-amber-300"
                                />
                                <span class="truncate">Agotado</span>
                            </div>

                            <!-- Si la convocatoria está abierta para postulaciones -->
                            <Button
                                v-else-if="course.estado === 'abierto'"
                                size="sm"
                                class="min-h-10 min-w-0 flex-1 shrink cursor-pointer bg-emerald-600 text-xs font-bold text-white shadow-xs hover:bg-emerald-700 sm:min-h-9"
                                @click="openEnroll(course)"
                            >
                                <span class="truncate">Inscribirme</span>
                            </Button>

                            <!-- Si no está abierto (concluido, cerrado o cancelado) -->
                            <div
                                v-else
                                class="flex min-w-0 flex-1 shrink items-center justify-center gap-1.5 rounded-lg border border-rose-300 bg-rose-100/90 px-3 py-1.5 text-xs font-black text-rose-800 shadow-xs select-none dark:border-rose-600 dark:bg-rose-950/80 dark:text-rose-200"
                            >
                                <XCircle
                                    class="size-3.5 shrink-0 text-rose-600 dark:text-rose-300"
                                />
                                <span class="truncate">{{
                                    course.estado === 'cancelado'
                                        ? 'Cancelado'
                                        : 'Cerrado'
                                }}</span>
                            </div>
                            <div
                                v-if="can.create"
                                class="ml-auto flex shrink-0 items-center gap-1"
                            >
                                <Button
                                    as-child
                                    variant="ghost"
                                    size="icon-sm"
                                    class="size-10 text-slate-600 hover:text-slate-900 sm:size-8 dark:text-slate-400 dark:hover:text-white"
                                >
                                    <Link
                                        :href="`/cursos/${course.id}/editar`"
                                        :aria-label="`Editar ${course.titulo}`"
                                    >
                                        <Pencil class="size-3.5" />
                                    </Link>
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    :aria-label="`Eliminar ${course.titulo}`"
                                    class="size-10 text-red-600 hover:bg-red-50 hover:text-red-800 sm:size-8 dark:hover:bg-red-950/40"
                                    @click="deleteCourse(course)"
                                >
                                    <Trash2 class="size-3.5" />
                                </Button>
                            </div>
                        </CardFooter>
                    </Card>
                </div>

                <!-- Empty State -->
                <div
                    v-else
                    class="rounded-xl border bg-slate-50/50 py-16 text-center dark:border-neutral-800 dark:bg-neutral-900/40"
                >
                    <BookOpen class="mx-auto size-12 text-slate-400" />
                    <h3
                        class="mt-3 text-sm font-bold text-slate-900 dark:text-neutral-100"
                    >
                        No se encontraron capacitaciones
                    </h3>
                    <p
                        class="mt-1 text-xs font-medium text-slate-600 dark:text-neutral-400"
                    >
                        Prueba ajustando los términos de búsqueda o el filtro de
                        estado.
                    </p>
                    <div v-if="can.create" class="mt-4">
                        <Button
                            as-child
                            size="sm"
                            class="bg-[#3484a5] text-xs font-bold text-white shadow-xs hover:bg-[#256883]"
                        >
                            <Link
                                href="/cursos/crear"
                                class="flex items-center gap-1.5"
                            >
                                <Plus
                                    class="size-3.5 stroke-[2.5] text-amber-300"
                                />
                                <span>Agregar Curso</span>
                            </Link>
                        </Button>
                    </div>
                </div>

                <!-- Pagination -->
                <div
                    v-if="courses.total > courses.data.length"
                    class="flex justify-center pt-4"
                >
                    <div class="flex flex-wrap justify-center gap-1">
                        <template v-for="(link, i) in courses.links" :key="i">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                :aria-label="
                                    formatPaginationLink(link.label).isPrev
                                        ? 'Página anterior'
                                        : formatPaginationLink(link.label)
                                                .isNext
                                          ? 'Página siguiente'
                                          : `Página ${formatPaginationLink(link.label).text}`
                                "
                                :class="[
                                    'inline-flex min-h-9 min-w-9 items-center justify-center rounded-xl border px-3 py-1.5 text-xs font-bold transition-colors',
                                    link.active
                                        ? 'border-[#3484a5] bg-[#3484a5] text-white shadow-xs'
                                        : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300',
                                ]"
                            >
                                <ChevronLeft
                                    v-if="
                                        formatPaginationLink(link.label).isPrev
                                    "
                                    class="size-4"
                                />
                                <ChevronRight
                                    v-else-if="
                                        formatPaginationLink(link.label).isNext
                                    "
                                    class="size-4"
                                />
                                <span v-else>{{
                                    formatPaginationLink(link.label).text
                                }}</span>
                            </Link>
                            <span
                                v-else
                                :aria-hidden="true"
                                class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-xl border border-neutral-200 px-3 py-1.5 text-xs text-neutral-400 dark:border-neutral-800"
                            >
                                <ChevronLeft
                                    v-if="
                                        formatPaginationLink(link.label).isPrev
                                    "
                                    class="size-4"
                                />
                                <ChevronRight
                                    v-else-if="
                                        formatPaginationLink(link.label).isNext
                                    "
                                    class="size-4"
                                />
                                <span v-else>{{
                                    formatPaginationLink(link.label).text
                                }}</span>
                            </span>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <ModalInscripcion
            :course="selectedCourseToEnroll"
            v-model:open="isEnrollModalOpen"
        />

        <!-- MODAL CONFIRMACIÓN ELIMINAR CAPACITACIÓN -->
        <Dialog
            :open="courseToDelete !== null"
            @update:open="
                if (!$event && !isDeletingCourse) courseToDelete = null;
            "
        >
            <DialogContent class="w-[94vw] rounded-2xl sm:max-w-md">
                <DialogHeader>
                    <DialogTitle
                        class="flex items-center gap-2 text-base font-black text-red-700 dark:text-red-400"
                    >
                        <Trash2 class="size-5 shrink-0" />
                        <span>Eliminar Capacitación</span>
                    </DialogTitle>
                    <DialogDescription
                        class="min-w-0 text-xs leading-relaxed break-words"
                    >
                        ¿Confirmas eliminar
                        <strong class="text-slate-900 dark:text-white">{{
                            courseToDelete?.titulo
                        }}</strong>
                        (<span class="font-mono">{{
                            courseToDelete?.codigo
                        }}</span
                        >)? Esta acción solo se permite si no existen actas
                        cerradas ni certificados emitidos.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2 pt-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="text-xs font-bold"
                        :disabled="isDeletingCourse"
                        @click="courseToDelete = null"
                    >
                        Cancelar
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        size="sm"
                        class="text-xs font-black text-white"
                        :disabled="isDeletingCourse"
                        @click="confirmDeleteCourse"
                    >
                        <Loader2
                            v-if="isDeletingCourse"
                            class="mr-1.5 size-3.5 animate-spin"
                        />
                        <Trash2 v-else class="mr-1.5 size-3.5" />
                        Sí, Eliminar
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
