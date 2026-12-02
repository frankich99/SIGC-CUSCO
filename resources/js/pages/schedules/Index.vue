<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import PageContainer from '@/components/PageContainer.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { getCourseStatusBadge } from '@/lib/theme';
import { formatDate } from '@/lib/formatters';
import {
    Calendar,
    Clock,
    MapPin,
    Search,
    GraduationCap,
    Filter,
    RotateCcw,
    Eye,
    Layers,
    MonitorPlay,
} from '@lucide/vue';
import type { BreadcrumbItem } from '@/types';
import type { CourseScheduleItem as ScheduleItem } from '@/types/courses';

const props = defineProps<{
    schedules: ScheduleItem[];
    filters: {
        search?: string;
        modality?: string;
        status?: string;
        date?: string;
    };
    statuses: Array<{ value: string; label: string }>;
    modalities: Array<{ value: string; label: string }>;
}>();

const page = usePage();
const authUser = computed(() => (page.props.auth as any)?.user);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    {
        title: authUser.value ? 'Panel Principal' : 'Portal Principal',
        href: authUser.value ? '/dashboard' : '/',
    },
    { title: 'Consulta de Horarios', href: '/horarios' },
]);

const searchQuery = ref(props.filters.search || '');
const selectedModality = ref(props.filters.modality || 'all');
const selectedStatus = ref(props.filters.status || 'all');
const selectedDate = ref(props.filters.date || '');

function applyFilters() {
    router.get(
        '/horarios',
        {
            search: searchQuery.value.trim() || undefined,
            modality:
                selectedModality.value !== 'all'
                    ? selectedModality.value
                    : undefined,
            status:
                selectedStatus.value !== 'all'
                    ? selectedStatus.value
                    : undefined,
            date: selectedDate.value || undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
}

function resetFilters() {
    searchQuery.value = '';
    selectedModality.value = 'all';
    selectedStatus.value = 'all';
    selectedDate.value = '';
    applyFilters();
}

function modalityLabel(modality: string): string {
    switch (modality) {
        case 'virtual':
            return 'Virtual';
        case 'hibrido':
            return 'Híbrido';
        default:
            return 'Presencial';
    }
}

function modalityBadgeClass(modality: string): string {
    switch (modality) {
        case 'virtual':
            return 'border-indigo-300 bg-indigo-50 text-indigo-900 dark:border-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-200';
        case 'hibrido':
            return 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-200';
        default:
            return 'border-sky-300 bg-sky-50 text-sky-950 dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200';
    }
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Consulta de Horarios - SIGC-MDSJ" />

        <PageContainer>
            <!-- Encabezado -->
            <div
                class="flex flex-col gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800"
            >
                <div>
                    <h1
                        class="flex items-center gap-2 text-2xl font-black tracking-tight text-slate-950 dark:text-white"
                    >
                        <Calendar
                            class="size-7 text-[#3484a5] dark:text-[#88c0d7]"
                        />
                        Consulta de Horarios y Sesiones
                    </h1>
                    <p
                        class="mt-1 text-sm font-medium text-slate-600 dark:text-slate-400"
                    >
                        Cronograma oficial de capacitaciones, bloques horarios,
                        modalidad y fechas por sesión.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <Badge
                        variant="outline"
                        class="border-[#3484a5]/40 bg-sky-50 px-3 py-1 text-xs font-black text-[#153542] dark:bg-[#153542] dark:text-sky-200"
                    >
                        {{ schedules.length }} programas encontrados
                    </Badge>
                </div>
            </div>

            <!-- Barra de Filtros de Consulta -->
            <Card class="border-slate-200 shadow-xs dark:border-slate-800">
                <CardContent class="p-4 sm:p-5">
                    <form
                        @submit.prevent="applyFilters"
                        class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end"
                    >
                        <div class="space-y-1 md:col-span-4">
                            <label
                                for="schedule-search"
                                class="text-xs font-bold text-slate-700 dark:text-slate-300"
                            >
                                Curso, código o docente
                            </label>
                            <div class="relative">
                                <Search
                                    class="absolute top-2.5 left-3 size-4 text-slate-400"
                                />
                                <Input
                                    id="schedule-search"
                                    v-model="searchQuery"
                                    placeholder="Ej: Laravel, SIGC-2026, Carolay..."
                                    class="h-9 pl-9 text-xs font-medium"
                                />
                            </div>
                        </div>

                        <div class="space-y-1 md:col-span-2">
                            <label
                                for="schedule-modality"
                                class="text-xs font-bold text-slate-700 dark:text-slate-300"
                            >
                                Modalidad
                            </label>
                            <Select v-model="selectedModality">
                                <SelectTrigger
                                    id="schedule-modality"
                                    class="w-full cursor-pointer rounded-md border-slate-300 bg-white text-xs font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                >
                                    <SelectValue placeholder="Todas" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        value="all"
                                        class="text-xs font-bold"
                                    >
                                        Todas
                                    </SelectItem>
                                    <SelectItem
                                        v-for="mod in modalities"
                                        :key="mod.value"
                                        :value="mod.value"
                                        class="text-xs font-bold"
                                    >
                                        {{ mod.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="space-y-1 md:col-span-2">
                            <label
                                for="schedule-status"
                                class="text-xs font-bold text-slate-700 dark:text-slate-300"
                            >
                                Estado
                            </label>
                            <Select v-model="selectedStatus">
                                <SelectTrigger
                                    id="schedule-status"
                                    class="w-full cursor-pointer rounded-md border-slate-300 bg-white text-xs font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-white"
                                >
                                    <SelectValue placeholder="Todos" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        value="all"
                                        class="text-xs font-bold"
                                    >
                                        Todos
                                    </SelectItem>
                                    <SelectItem
                                        v-for="st in statuses"
                                        :key="st.value"
                                        :value="st.value"
                                        class="text-xs font-bold"
                                    >
                                        {{ st.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="space-y-1 md:col-span-2">
                            <label
                                for="schedule-date"
                                class="text-xs font-bold text-slate-700 dark:text-slate-300"
                            >
                                Fecha activa
                            </label>
                            <Input
                                id="schedule-date"
                                v-model="selectedDate"
                                type="date"
                                class="h-9 text-xs font-medium"
                            />
                        </div>

                        <div class="flex gap-2 md:col-span-2">
                            <Button
                                type="submit"
                                size="sm"
                                class="h-9 flex-1 cursor-pointer bg-[#3484a5] text-xs font-bold text-white hover:bg-[#256883]"
                            >
                                <Filter class="mr-1 size-3.5" />
                                Consultar
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-9 cursor-pointer px-2.5 text-xs font-bold"
                                title="Limpiar filtros"
                                @click="resetFilters"
                            >
                                <RotateCcw class="size-3.5" />
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>

            <!-- Listado de Horarios -->
            <div v-if="schedules.length > 0" class="space-y-4">
                <Card
                    v-for="item in schedules"
                    :key="item.code"
                    class="overflow-hidden border-slate-200 shadow-xs transition-all hover:border-[#3484a5]/60 dark:border-slate-800"
                >
                    <CardHeader
                        class="border-b border-slate-100 bg-slate-50/70 p-4 sm:p-5 dark:border-slate-800 dark:bg-slate-900/60"
                    >
                        <div
                            class="flex flex-col justify-between gap-3 md:flex-row md:items-center"
                        >
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="rounded border border-sky-200 bg-sky-50 px-2 py-0.5 font-mono text-xs font-black text-[#3484a5] dark:border-[#296d88] dark:bg-[#153542] dark:text-[#badbe9]"
                                    >
                                        {{ item.code }}
                                    </span>
                                    <span
                                        class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                                        :class="
                                            getCourseStatusBadge(item.status)
                                                .class
                                        "
                                    >
                                        {{
                                            getCourseStatusBadge(item.status)
                                                .label
                                        }}
                                    </span>
                                    <span
                                        class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                                        :class="
                                            modalityBadgeClass(item.modality)
                                        "
                                    >
                                        {{ modalityLabel(item.modality) }}
                                    </span>
                                </div>
                                <CardTitle
                                    class="text-base font-black text-slate-950 sm:text-lg dark:text-white"
                                >
                                    {{ item.title }}
                                </CardTitle>
                                <CardDescription
                                    class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-semibold text-slate-600 dark:text-slate-400"
                                >
                                    <span
                                        class="inline-flex items-center gap-1"
                                    >
                                        <GraduationCap
                                            class="size-3.5 text-amber-600"
                                        />
                                        {{ item.instructor }}
                                    </span>
                                    <span
                                        class="inline-flex items-center gap-1"
                                    >
                                        <Clock
                                            class="size-3.5 text-[#3484a5]"
                                        />
                                        Horario:
                                        <strong
                                            class="text-slate-900 dark:text-white"
                                            >{{ item.time_range }}</strong
                                        >
                                    </span>
                                    <span
                                        class="inline-flex items-center gap-1"
                                    >
                                        <MapPin
                                            class="size-3.5 text-emerald-600"
                                        />
                                        {{ item.location }}
                                    </span>
                                </CardDescription>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <Button
                                    v-if="item.course_id"
                                    as-child
                                    variant="outline"
                                    size="sm"
                                    class="text-xs font-bold"
                                >
                                    <Link :href="`/courses/${item.course_id}`">
                                        <Eye class="mr-1.5 size-3.5" />
                                        Ver capacitación
                                    </Link>
                                </Button>
                            </div>
                        </div>
                    </CardHeader>

                    <CardContent class="p-4 sm:p-5">
                        <div
                            class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-slate-600 dark:text-slate-400"
                        >
                            <span class="inline-flex items-center gap-1.5">
                                <Layers class="size-3.5 text-[#3484a5]" />
                                Cronograma de {{ item.total_sessions }}
                                {{
                                    item.total_sessions === 1
                                        ? 'sesión'
                                        : 'sesiones'
                                }}
                                ({{ item.hours }} hrs totales)
                            </span>
                            <span>
                                Del
                                {{ formatDate(item.start_date, 'compact') }} al
                                {{ formatDate(item.end_date, 'compact') }}
                            </span>
                        </div>

                        <div
                            class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4"
                        >
                            <div
                                v-for="session in item.sessions"
                                :key="session.session_number"
                                class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/50"
                            >
                                <div
                                    class="flex items-center justify-between text-[11px] font-black text-[#3484a5] dark:text-[#88c0d7]"
                                >
                                    <span
                                        >SESIÓN
                                        {{ session.session_number }}</span
                                    >
                                    <span>{{ session.date_formatted }}</span>
                                </div>
                                <div
                                    class="mt-1 flex items-center gap-1.5 text-xs font-bold text-slate-900 dark:text-white"
                                >
                                    <Clock class="size-3.5 text-amber-600" />
                                    <span>{{ session.time_range }} hrs</span>
                                </div>
                                <div
                                    class="mt-0.5 flex items-center gap-1 truncate text-[11px] text-slate-500 dark:text-slate-400"
                                >
                                    <MonitorPlay class="size-3 shrink-0" />
                                    <span class="truncate">{{
                                        session.location
                                    }}</span>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Estado vacío -->
            <div
                v-else
                class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 py-14 text-center dark:border-slate-800 dark:bg-slate-900/40"
            >
                <Calendar class="mx-auto size-11 text-slate-400" />
                <h3
                    class="mt-3 text-base font-bold text-slate-900 dark:text-white"
                >
                    No se encontraron horarios para los filtros aplicados
                </h3>
                <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                    Intenta ampliar la fecha o seleccionar todas las
                    modalidades.
                </p>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="mt-4 text-xs font-bold"
                    @click="resetFilters"
                >
                    Mostrar todos los horarios
                </Button>
            </div>
        </PageContainer>
    </AppLayout>
</template>
