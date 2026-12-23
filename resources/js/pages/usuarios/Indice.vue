<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowUpDown,
    Award,
    BookOpen,
    Check,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock,
    Crown,
    Filter,
    GraduationCap,
    IdCard,
    Mail,
    Phone,
    Plus,
    QrCode,
    Search,
    Shield,
    ShieldAlert,
    ShieldCheck,
    UserCheck,
    UserCog,
    Users,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { notify } from '@/lib/notify';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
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
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { getInitials } from '@/composables/useInitials';
import {
    formatearFecha as formatearFechaSegura,
    formatearNombrePersona,
} from '@/lib/formateadores';
import { obtenerInsigniaRolUsuario } from '@/lib/tema';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import type {
    ElementoUsuarioDirectorio as UserItem,
    EnlacePaginacion as PaginationLinks,
} from '@/types/cursos';

interface Props {
    usuarios: {
        data: UserItem[];
        links: PaginationLinks[];
        current_page: number;
        last_page: number;
        total: number;
        from: number;
        to: number;
    };
    filtros: {
        busqueda: string;
        rol: string;
    };
    estadisticas: {
        total: number;
        administradores: number;
        docentes: number;
        participantes: number;
    };
    matriz_permisos: Array<{
        modulo: string;
        descripcion: string;
        admin: string;
        docente: string;
        participante: string;
    }>;
    roles: Array<{
        valor: string;
        etiqueta: string;
        descripcion: string;
    }>;
    es_superadmin?: boolean;
    solicitudes_pendientes?: number;
    tab_inicial?: 'directorio' | 'solicitudes' | 'matriz';
    solicitudes_rol?: Array<{
        id: number;
        usuario_id: number;
        solicitante_nombre: string;
        solicitante_correo: string;
        solicitante_dni: string | null;
        rol_actual: string;
        rol_solicitado: string;
        motivo: string;
        referencia: string | null;
        estado: 'pendiente' | 'aprobada' | 'rechazada';
        observacion_revision: string | null;
        revisor_nombre: string | null;
        revisado_en: string | null;
        created_at: string;
    }>;
}

const props = defineProps<Props>();
const esSuperAdmin = computed(() => Boolean(props.es_superadmin));
const solicitudesRol = computed(() => props.solicitudes_rol ?? []);
const solicitudesPendientes = computed(() => props.solicitudes_pendientes ?? 0);
const users = computed(() => props.usuarios);
const filters = computed(() => ({
    search: props.filtros.busqueda,
    rol: props.filtros.rol,
}));
const stats = computed(() => ({
    total: props.estadisticas.total,
    admins: props.estadisticas.administradores,
    docentes: props.estadisticas.docentes,
    participantes: props.estadisticas.participantes,
}));
const permissionsMatrix = computed(() => props.matriz_permisos);
const roleOptions = computed(() =>
    props.roles.map((r) => ({
        value: r.valor,
        label: r.etiqueta,
        description: r.descripcion,
    })),
);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel Principal', href: '/panel' },
    { title: 'Usuarios y Roles', href: '/usuarios' },
];

const activeTab = ref<'directorio' | 'solicitudes' | 'matriz'>(
    props.tab_inicial || 'directorio',
);
const searchQuery = ref(props.filtros.busqueda || '');
const selectedRoleFilter = ref(props.filtros.rol || 'all');

// Modal de cambio de rol
const isRoleModalOpen = ref(false);
const userToEdit = ref<UserItem | null>(null);
const newRole = ref<'superadmin' | 'admin' | 'docente' | 'participante'>(
    'participante',
);
const isUpdatingRole = ref(false);

// Modal de resolución de solicitud de rol
const isRequestModalOpen = ref(false);
const requestToResolve = ref<
    NonNullable<Props['solicitudes_rol']>[number] | null
>(null);
const requestAction = ref<'aprobar' | 'rechazar'>('aprobar');
const requestObservation = ref('');
const isResolvingRequest = ref(false);

function openResolveModal(
    item: NonNullable<Props['solicitudes_rol']>[number],
    action: 'aprobar' | 'rechazar',
) {
    requestToResolve.value = item;
    requestAction.value = action;
    requestObservation.value = '';
    isRequestModalOpen.value = true;
}

function submitResolveRequest() {
    if (!requestToResolve.value) return;

    isResolvingRequest.value = true;
    const url = `/solicitudes-rol/${requestToResolve.value.id}/${requestAction.value}`;
    router.post(
        url,
        {
            observacion_revision: requestObservation.value.trim() || null,
        },
        {
            preserveScroll: true,
            onSuccess: (page) => {
                const flash = page.props.flash as
                    | Record<string, string | null>
                    | undefined;
                if (flash?.error) {
                    notify.error('Operación denegada', flash.error);
                    return;
                }
                isRequestModalOpen.value = false;
                requestToResolve.value = null;
                requestObservation.value = '';
                notify.success(
                    requestAction.value === 'aprobar'
                        ? 'Solicitud aprobada'
                        : 'Solicitud rechazada',
                    flash?.success ||
                        'La solicitud fue resuelta correctamente.',
                );
            },
            onError: (errors) => {
                const msg =
                    Object.values(errors)[0] ||
                    'No se pudo procesar la solicitud.';
                notify.error('Error al resolver solicitud', String(msg));
            },
            onFinish: () => {
                isResolvingRequest.value = false;
            },
        },
    );
}

function puedeEditarUsuario(u: UserItem): boolean {
    if (esSuperAdmin.value) return true;
    return u.rol !== 'superadmin' && u.rol !== 'admin';
}

function applyFilters() {
    router.get(
        '/usuarios',
        {
            busqueda: searchQuery.value ? searchQuery.value : undefined,
            rol:
                selectedRoleFilter.value !== 'all' &&
                selectedRoleFilter.value !== 'todos'
                    ? selectedRoleFilter.value
                    : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function clearFilters() {
    searchQuery.value = '';
    selectedRoleFilter.value = 'all';
    applyFilters();
}

function openRoleModal(user: UserItem) {
    userToEdit.value = user;
    newRole.value = (user.rol as any) || 'participante';
    isRoleModalOpen.value = true;
}

function saveRoleChange() {
    if (!userToEdit.value) return;

    isUpdatingRole.value = true;
    router.put(
        `/usuarios/${userToEdit.value.id}/rol`,
        {
            rol: newRole.value,
        },
        {
            preserveScroll: true,
            onSuccess: (page) => {
                const flash = page.props.flash as
                    | Record<string, string | null>
                    | undefined;
                if (flash?.error) {
                    notify.error('Operación denegada', flash.error);
                    return;
                }

                isRoleModalOpen.value = false;
                userToEdit.value = null;
                notify.success(
                    'Rol actualizado',
                    flash?.success ||
                        'El rol institucional fue actualizado exitosamente.',
                );
            },
            onError: (errors) => {
                const msg =
                    Object.values(errors)[0] || 'Error al actualizar el rol.';
                notify.error('Error al actualizar rol', String(msg));
            },
            onFinish: () => {
                isUpdatingRole.value = false;
            },
        },
    );
}

function getFullName(u: UserItem): string {
    return formatearNombrePersona(u, u.name);
}

function roleBadge(role: string) {
    const info = obtenerInsigniaRolUsuario(role);
    const icons = {
        superadmin: Crown,
        admin: ShieldCheck,
        docente: GraduationCap,
        participante: UserCheck,
    } as const;
    return {
        label:
            info.clave === 'admin' || info.clave === 'superadmin'
                ? info.etiquetaCorta
                : info.etiqueta,
        class: info.claseInsigniaSolida,
        icon: icons[info.clave],
    };
}

function formatearFecha(dateStr?: string): string {
    if (!dateStr) return '-';
    return formatearFechaSegura(dateStr);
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
        <Head title="Gestión de Usuarios y Roles - SIGC-MDSJ" />

        <div
            class="mx-auto w-full max-w-7xl min-w-0 space-y-8 overflow-x-clip px-4 py-6 sm:px-6 sm:py-8 lg:px-8"
        >
            <!-- HEADER DE SECCIÓN INSTITUCIONAL -->
            <div
                class="flex flex-col justify-between gap-4 border-b border-slate-200/90 pb-5 lg:flex-row lg:items-center dark:border-slate-800"
            >
                <div class="min-w-0 space-y-1">
                    <div class="flex items-center gap-2">
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[#3484a5] text-white shadow-sm ring-1 ring-[#3484a5]/30"
                        >
                            <ShieldCheck class="size-5 text-amber-300" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1
                                    class="text-xl font-black tracking-tight text-slate-950 sm:text-2xl dark:text-white"
                                >
                                    Usuarios, Roles y Permisos
                                </h1>
                                <span
                                    class="hidden shrink-0 items-center rounded-full border border-emerald-300 bg-emerald-100 px-2.5 py-0.5 text-[10px] font-black tracking-wider whitespace-nowrap text-emerald-950 uppercase sm:inline-flex dark:border-emerald-700 dark:bg-emerald-950/80 dark:text-emerald-200"
                                >
                                    Admin Oficial
                                </span>
                            </div>
                            <p
                                class="text-xs font-medium text-slate-600 sm:text-sm dark:text-slate-400"
                            >
                                Control de accesos institucionales, reasignación
                                de roles y matriz de capacidades SIGC-MDSJ.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- SELECTOR DE PESTAÑAS OVALADAS -->
                <div
                    class="flex w-full shrink-0 flex-wrap gap-1 self-start rounded-2xl border border-slate-200 bg-slate-100 p-1 shadow-2xs lg:inline-flex lg:w-auto lg:self-auto dark:border-slate-800 dark:bg-slate-900"
                >
                    <button
                        v-if="esSuperAdmin"
                        type="button"
                        class="flex min-h-10 flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl px-3.5 py-1.5 text-xs font-black transition-all sm:min-h-9 lg:flex-initial"
                        :class="
                            activeTab === 'solicitudes'
                                ? 'bg-white text-slate-950 shadow-xs dark:bg-slate-800 dark:text-white'
                                : 'text-slate-600 hover:text-slate-900 dark:text-slate-400'
                        "
                        @click="activeTab = 'solicitudes'"
                    >
                        <Crown class="size-3.5 shrink-0 text-amber-500" />
                        <span>Solicitudes</span>
                        <span
                            v-if="solicitudesPendientes > 0"
                            class="inline-flex min-w-5 items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-black text-white"
                        >
                            {{ solicitudesPendientes }}
                        </span>
                    </button>
                    <button
                        type="button"
                        class="flex min-h-10 flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl px-3.5 py-1.5 text-xs font-black transition-all sm:min-h-9 lg:flex-initial"
                        :class="
                            activeTab === 'directorio'
                                ? 'bg-white text-slate-950 shadow-xs dark:bg-slate-800 dark:text-white'
                                : 'text-slate-600 hover:text-slate-900 dark:text-slate-400'
                        "
                        @click="activeTab = 'directorio'"
                    >
                        <Users class="size-3.5 shrink-0" />
                        <span>Directorio y Roles</span>
                    </button>
                    <button
                        v-if="esSuperAdmin"
                        type="button"
                        class="flex min-h-10 flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl px-3.5 py-1.5 text-xs font-black transition-all sm:min-h-9 lg:flex-initial"
                        :class="
                            activeTab === 'solicitudes'
                                ? 'bg-white text-slate-950 shadow-xs dark:bg-slate-800 dark:text-white'
                                : 'text-slate-600 hover:text-slate-900 dark:text-slate-400'
                        "
                        @click="activeTab = 'solicitudes'"
                    >
                        <Crown class="size-3.5 shrink-0 text-amber-500" />
                        <span>Solicitudes</span>
                        <span
                            v-if="solicitudesPendientes > 0"
                            class="inline-flex min-w-5 items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-black text-white"
                        >
                            {{ solicitudesPendientes }}
                        </span>
                    </button>
                    <button
                        type="button"
                        class="flex min-h-10 flex-1 cursor-pointer items-center justify-center gap-2 rounded-xl px-3.5 py-1.5 text-xs font-black transition-all sm:min-h-9 lg:flex-initial"
                        :class="
                            activeTab === 'matriz'
                                ? 'bg-white text-slate-950 shadow-xs dark:bg-slate-800 dark:text-white'
                                : 'text-slate-600 hover:text-slate-900 dark:text-slate-400'
                        "
                        @click="activeTab = 'matriz'"
                    >
                        <Shield class="size-3.5 shrink-0 text-amber-600" />
                        <span>Matriz de Permisos</span>
                    </button>
                </div>
            </div>

            <!-- TARJETAS DE MÉTRICAS INSTITUCIONALES (KPIs) -->
            <div
                class="grid grid-cols-1 gap-4 min-[420px]:grid-cols-2 lg:grid-cols-4"
            >
                <Card
                    class="gap-2 rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs dark:border-slate-800/90 dark:bg-slate-900/60"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="min-w-0 text-xs font-bold text-slate-600 dark:text-slate-400"
                            >Total Usuarios</span
                        >
                        <div
                            class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                        >
                            <Users class="size-4" />
                        </div>
                    </div>
                    <div
                        class="text-2xl font-black text-slate-950 dark:text-white"
                    >
                        {{ stats.total }}
                    </div>
                    <p class="text-[11px] text-slate-600 dark:text-slate-400">
                        Registrados en la plataforma
                    </p>
                </Card>

                <Card
                    class="gap-2 rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs transition-all hover:border-[#3484a5] dark:border-slate-800/90 dark:bg-slate-900/60"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="min-w-0 text-xs font-bold text-slate-700 dark:text-slate-300"
                            >Administradores</span
                        >
                        <div
                            class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-[#3484a5] text-white shadow-xs"
                        >
                            <ShieldCheck class="size-4 text-amber-300" />
                        </div>
                    </div>
                    <div
                        class="text-2xl font-black text-slate-950 dark:text-white"
                    >
                        {{ stats.admins }}
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Control total del sistema
                    </p>
                </Card>

                <Card
                    class="gap-2 rounded-2xl border border-amber-200 bg-amber-50/40 p-5 shadow-xs dark:border-amber-900/40 dark:bg-amber-950/20"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="min-w-0 text-xs font-bold text-amber-950 dark:text-amber-300"
                            >Docentes / Ponentes</span
                        >
                        <div
                            class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-amber-700 text-white"
                        >
                            <GraduationCap class="size-4 text-white" />
                        </div>
                    </div>
                    <div
                        class="text-2xl font-black text-amber-950 dark:text-amber-200"
                    >
                        {{ stats.docentes }}
                    </div>
                    <p class="text-[11px] text-amber-800 dark:text-amber-400">
                        Gestores de capacitaciones
                    </p>
                </Card>

                <Card
                    class="gap-2 rounded-2xl border border-blue-200 bg-blue-50/40 p-5 shadow-xs dark:border-blue-900/40 dark:bg-blue-950/20"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="min-w-0 text-xs font-bold text-blue-950 dark:text-blue-300"
                            >Participantes</span
                        >
                        <div
                            class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-blue-800 text-white"
                        >
                            <UserCheck class="size-4 text-white" />
                        </div>
                    </div>
                    <div
                        class="text-2xl font-black text-blue-950 dark:text-blue-200"
                    >
                        {{ stats.participantes }}
                    </div>
                    <p class="text-[11px] text-blue-800 dark:text-blue-400">
                        Alumnos y beneficiarios
                    </p>
                </Card>
            </div>

            <!-- CONTENIDO PESTAÑA 1: DIRECTORIO DE USUARIOS Y ASIGNACIÓN DE ROLES -->
            <div v-if="activeTab === 'directorio'" class="space-y-6">
                <!-- Barra de Búsqueda y Filtros Unificada -->
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:flex-wrap md:items-center"
                >
                    <div class="relative min-w-0 flex-1 sm:min-w-[240px]">
                        <Search
                            class="absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400"
                        />
                        <Input
                            v-model="searchQuery"
                            placeholder="Buscar por DNI, nombres, apellidos o correo electrónico institucional..."
                            class="h-10 rounded-xl border-slate-200 bg-white pl-10 text-xs font-medium sm:text-sm dark:border-slate-800 dark:bg-slate-900"
                            @keydown.enter="applyFilters"
                        />
                    </div>

                    <div class="w-full shrink-0 sm:w-56">
                        <Select
                            v-model="selectedRoleFilter"
                            @update:model-value="applyFilters"
                        >
                            <SelectTrigger
                                class="h-10 w-full min-w-0 overflow-hidden rounded-xl border-slate-200 bg-white text-xs font-bold dark:border-slate-800 dark:bg-slate-900"
                            >
                                <SelectValue placeholder="Filtrar por Rol" />
                            </SelectTrigger>
                            <SelectContent class="rounded-2xl">
                                <SelectItem value="all"
                                    >Todos los Roles</SelectItem
                                >
                                <SelectItem value="superadmin"
                                    >Super Administrador</SelectItem
                                >
                                <SelectItem value="admin"
                                    >Administrador</SelectItem
                                >
                                <SelectItem value="docente"
                                    >Docente / Instructor</SelectItem
                                >
                                <SelectItem value="participante"
                                    >Participante / Alumno</SelectItem
                                >
                            </SelectContent>
                        </Select>
                    </div>

                    <Button
                        type="button"
                        class="h-10 cursor-pointer rounded-xl bg-[#3484a5] px-5 text-xs font-extrabold text-white shadow-xs hover:bg-[#153542]"
                        @click="applyFilters"
                    >
                        Filtrar
                    </Button>

                    <Button
                        v-if="filters.search || filters.rol !== 'all'"
                        variant="outline"
                        type="button"
                        class="h-10 cursor-pointer rounded-lg border-slate-300 text-xs font-bold dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                        @click="clearFilters"
                    >
                        Limpiar
                    </Button>
                </div>

                <!-- Tabla de Usuarios con Bordes Ovalados y Responsive -->
                <Card
                    class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
                >
                    <div class="hidden overflow-x-auto lg:block">
                        <table class="w-full text-left text-xs">
                            <thead
                                class="border-b border-slate-200 bg-slate-50/90 font-extrabold tracking-wider text-slate-600 uppercase dark:border-slate-800 dark:bg-slate-950/60 dark:text-slate-400"
                            >
                                <tr>
                                    <th class="px-5 py-3.5">
                                        Usuario e Identificación
                                    </th>
                                    <th class="px-4 py-3.5">
                                        Rol Institucional
                                    </th>
                                    <th class="px-4 py-3.5">Contacto</th>
                                    <th class="px-4 py-3.5 text-center">
                                        Actividad
                                    </th>
                                    <th class="px-4 py-3.5 text-center">
                                        Registro
                                    </th>
                                    <th class="px-5 py-3.5 text-right">
                                        Acción
                                    </th>
                                </tr>
                            </thead>
                            <tbody
                                class="divide-y divide-slate-100 dark:divide-slate-800/80"
                            >
                                <tr
                                    v-for="u in users.data"
                                    :key="u.id"
                                    class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                                >
                                    <!-- Usuario e Identificación -->
                                    <td
                                        class="max-w-[220px] px-5 py-4 xl:max-w-xs"
                                    >
                                        <div class="flex items-center gap-3">
                                            <Avatar
                                                class="size-9 shrink-0 rounded-full ring-1 ring-slate-200 dark:ring-slate-700"
                                            >
                                                <AvatarFallback
                                                    class="bg-[#3484a5] text-xs font-black text-white"
                                                >
                                                    {{ getInitials(u.name) }}
                                                </AvatarFallback>
                                            </Avatar>
                                            <div class="min-w-0">
                                                <div
                                                    class="truncate text-xs font-black text-slate-900 sm:text-sm dark:text-white"
                                                >
                                                    {{ getFullName(u) }}
                                                </div>
                                                <div
                                                    class="mt-0.5 flex items-center gap-2 text-[11px] text-slate-600 dark:text-slate-400"
                                                >
                                                    <span
                                                        v-if="u.dni"
                                                        class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                                    >
                                                        DNI: {{ u.dni }}
                                                    </span>
                                                    <span
                                                        v-else
                                                        class="text-slate-400 italic"
                                                        >Sin DNI
                                                        registrado</span
                                                    >
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Rol Institucional -->
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <Badge
                                            :class="roleBadge(u.rol).class"
                                            class="rounded-full border px-2.5 py-1 text-[10px] font-black tracking-wide uppercase"
                                        >
                                            <component
                                                :is="roleBadge(u.rol).icon"
                                                class="mr-1 size-3"
                                            />
                                            <span>{{
                                                roleBadge(u.rol).label
                                            }}</span>
                                        </Badge>
                                    </td>

                                    <!-- Contacto -->
                                    <td
                                        class="px-4 py-4 whitespace-nowrap text-slate-600 dark:text-slate-400"
                                    >
                                        <div class="space-y-0.5">
                                            <div
                                                class="flex max-w-[200px] min-w-0 items-center gap-1.5 overflow-hidden font-medium"
                                                :title="u.email"
                                            >
                                                <Mail
                                                    class="size-3 shrink-0 text-slate-400"
                                                />
                                                <span
                                                    class="min-w-0 truncate"
                                                    >{{ u.email }}</span
                                                >
                                            </div>
                                            <div
                                                v-if="u.telefono"
                                                class="flex items-center gap-1.5 text-[11px]"
                                            >
                                                <Phone
                                                    class="size-3 shrink-0 text-slate-400"
                                                />
                                                <span>{{ u.telefono }}</span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Actividad Institucional -->
                                    <td
                                        class="px-4 py-4 text-center whitespace-nowrap"
                                    >
                                        <div
                                            v-if="u.rol === 'docente'"
                                            class="font-bold text-amber-800 dark:text-amber-400"
                                        >
                                            {{ u.cursos_dictados_count ?? 0 }}
                                            capacitaciones dictadas
                                        </div>
                                        <div
                                            v-else-if="u.rol === 'superadmin'"
                                            class="font-black text-indigo-800 dark:text-amber-300"
                                        >
                                            Propietario / Control Total
                                        </div>
                                        <div
                                            v-else-if="u.rol === 'admin'"
                                            class="font-black text-[#3484a5] dark:text-[#88c0d7]"
                                        >
                                            Administrador General
                                        </div>
                                        <div
                                            v-else
                                            class="font-bold text-blue-800 dark:text-blue-400"
                                        >
                                            {{ u.inscripciones_count ?? 0 }}
                                            cursos matriculados
                                        </div>
                                    </td>

                                    <!-- Fecha de Registro -->
                                    <td
                                        class="px-4 py-4 text-center font-mono text-[11px] whitespace-nowrap text-slate-500"
                                    >
                                        {{ formatearFecha(u.created_at) }}
                                    </td>

                                    <!-- Acción: Gestionar Rol -->
                                    <td
                                        class="px-5 py-4 text-right whitespace-nowrap"
                                    >
                                        <Button
                                            v-if="puedeEditarUsuario(u)"
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            class="cursor-pointer rounded-lg border-slate-300 text-xs font-bold hover:border-sky-300 hover:bg-sky-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-[#153542]/40"
                                            @click="openRoleModal(u)"
                                        >
                                            <UserCog
                                                class="mr-1 size-3.5 text-[#296d88] dark:text-[#88c0d7]"
                                            />
                                            <span>Cambiar Rol</span>
                                        </Button>
                                        <span
                                            v-else
                                            class="text-[11px] font-bold text-slate-400 italic"
                                        >
                                            Protegido
                                        </span>
                                    </td>
                                </tr>

                                <tr v-if="users.data.length === 0">
                                    <td
                                        colspan="6"
                                        class="space-y-2 p-12 text-center text-slate-500"
                                    >
                                        <Users
                                            class="mx-auto size-10 text-slate-300 dark:text-slate-700"
                                        />
                                        <p class="text-sm font-bold">
                                            No se encontraron usuarios
                                            registrados con los filtros
                                            seleccionados.
                                        </p>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            class="mt-2 cursor-pointer rounded-xl"
                                            @click="clearFilters"
                                        >
                                            Limpiar Filtros
                                        </Button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Vista en Tarjetas para Móvil -->
                    <div
                        class="divide-y divide-slate-100 lg:hidden dark:divide-slate-800/80"
                    >
                        <div
                            v-for="u in users.data"
                            :key="`mobile-${u.id}`"
                            class="space-y-3 p-4"
                        >
                            <div
                                class="flex flex-col gap-2.5 min-[440px]:flex-row min-[440px]:items-start min-[440px]:justify-between"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <Avatar
                                        class="size-10 shrink-0 rounded-full ring-1 ring-slate-200 dark:ring-slate-700"
                                    >
                                        <AvatarFallback
                                            class="bg-[#3484a5] text-xs font-black text-white"
                                        >
                                            {{ getInitials(u.name) }}
                                        </AvatarFallback>
                                    </Avatar>
                                    <div class="min-w-0">
                                        <p
                                            class="truncate text-sm font-black text-slate-900 dark:text-white"
                                        >
                                            {{ getFullName(u) }}
                                        </p>
                                        <div
                                            class="mt-0.5 text-[11px] text-slate-600 dark:text-slate-400"
                                        >
                                            <span
                                                v-if="u.dni"
                                                class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                            >
                                                DNI: {{ u.dni }}
                                            </span>
                                            <span
                                                v-else
                                                class="text-slate-400 italic"
                                                >Sin DNI registrado</span
                                            >
                                        </div>
                                    </div>
                                </div>
                                <Badge
                                    :class="roleBadge(u.rol).class"
                                    class="shrink-0 self-start rounded-full border px-2.5 py-1 text-[10px] font-black tracking-wide uppercase"
                                >
                                    <component
                                        :is="roleBadge(u.rol).icon"
                                        class="mr-1 size-3"
                                    />
                                    <span>{{ roleBadge(u.rol).label }}</span>
                                </Badge>
                            </div>

                            <div
                                class="space-y-1 text-xs text-slate-600 dark:text-slate-400"
                            >
                                <div
                                    class="flex min-w-0 items-center gap-1.5 overflow-hidden"
                                >
                                    <Mail
                                        class="size-3.5 shrink-0 text-slate-400"
                                    />
                                    <span class="min-w-0 truncate">{{
                                        u.email
                                    }}</span>
                                </div>
                                <div
                                    v-if="u.telefono"
                                    class="flex items-center gap-1.5 text-[11px]"
                                >
                                    <Phone
                                        class="size-3.5 shrink-0 text-slate-400"
                                    />
                                    <span>{{ u.telefono }}</span>
                                </div>
                            </div>

                            <div
                                class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2 text-xs dark:bg-slate-950/60"
                            >
                                <div
                                    v-if="u.rol === 'docente'"
                                    class="font-bold text-amber-800 dark:text-amber-400"
                                >
                                    {{ u.cursos_dictados_count ?? 0 }}
                                    capacitaciones dictadas
                                </div>
                                <div
                                    v-else-if="u.rol === 'superadmin'"
                                    class="font-black text-indigo-800 dark:text-amber-300"
                                >
                                    Propietario / Control Total
                                </div>
                                <div
                                    v-else-if="u.rol === 'admin'"
                                    class="font-black text-[#3484a5] dark:text-[#88c0d7]"
                                >
                                    Administrador General
                                </div>
                                <div
                                    v-else
                                    class="font-bold text-blue-800 dark:text-blue-400"
                                >
                                    {{ u.inscripciones_count ?? 0 }} cursos
                                    matriculados
                                </div>
                                <span
                                    class="font-mono text-[11px] text-slate-500"
                                >
                                    {{ formatearFecha(u.created_at) }}
                                </span>
                            </div>

                            <Button
                                v-if="puedeEditarUsuario(u)"
                                type="button"
                                size="sm"
                                variant="outline"
                                class="min-h-11 w-full cursor-pointer rounded-lg border-slate-300 text-xs font-bold hover:border-sky-300 hover:bg-sky-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-[#153542]/40"
                                @click="openRoleModal(u)"
                            >
                                <UserCog
                                    class="mr-1.5 size-4 text-[#296d88] dark:text-[#88c0d7]"
                                />
                                <span>Cambiar Rol</span>
                            </Button>
                            <div
                                v-else
                                class="rounded-lg border border-slate-200 bg-slate-50 py-2 text-center text-[11px] font-bold text-slate-400 italic dark:border-slate-800 dark:bg-slate-950/60"
                            >
                                Cuenta protegida
                            </div>
                        </div>

                        <div
                            v-if="users.data.length === 0"
                            class="space-y-2 p-10 text-center text-slate-500"
                        >
                            <Users
                                class="mx-auto size-10 text-slate-300 dark:text-slate-700"
                            />
                            <p class="text-sm font-bold">
                                No se encontraron usuarios registrados con los
                                filtros seleccionados.
                            </p>
                            <Button
                                size="sm"
                                variant="outline"
                                class="mt-2 min-h-10 cursor-pointer rounded-xl"
                                @click="clearFilters"
                            >
                                Limpiar Filtros
                            </Button>
                        </div>
                    </div>

                    <!-- Paginación -->
                    <div
                        v-if="users.links.length > 3"
                        class="flex flex-col gap-3 border-t border-slate-100 p-4 text-xs sm:flex-row sm:items-center sm:justify-between dark:border-slate-800"
                    >
                        <div
                            class="text-center font-medium text-slate-500 sm:text-left"
                        >
                            Mostrando {{ users.from }} a {{ users.to }} de
                            {{ users.total }} usuarios
                        </div>
                        <div
                            class="flex flex-wrap items-center justify-center gap-1"
                        >
                            <template v-for="(link, i) in users.links" :key="i">
                                <Button
                                    v-if="link.url"
                                    as-child
                                    size="sm"
                                    :variant="
                                        link.active ? 'default' : 'outline'
                                    "
                                    class="min-h-10 min-w-10 rounded-lg px-2.5 text-xs font-bold sm:min-h-8 sm:min-w-8 sm:px-2"
                                    :class="
                                        link.active
                                            ? 'bg-[#3484a5] text-white'
                                            : ''
                                    "
                                >
                                    <Link
                                        :href="link.url"
                                        preserve-scroll
                                        :aria-label="
                                            formatPaginationLink(link.label)
                                                .isPrev
                                                ? 'Página anterior'
                                                : formatPaginationLink(
                                                        link.label,
                                                    ).isNext
                                                  ? 'Página siguiente'
                                                  : `Página ${formatPaginationLink(link.label).text}`
                                        "
                                    >
                                        <ChevronLeft
                                            v-if="
                                                formatPaginationLink(link.label)
                                                    .isPrev
                                            "
                                            class="size-4"
                                        />
                                        <ChevronRight
                                            v-else-if="
                                                formatPaginationLink(link.label)
                                                    .isNext
                                            "
                                            class="size-4"
                                        />
                                        <span v-else>{{
                                            formatPaginationLink(link.label)
                                                .text
                                        }}</span>
                                    </Link>
                                </Button>
                                <span
                                    v-else
                                    class="flex min-h-10 min-w-10 items-center justify-center px-2 text-xs text-slate-300 sm:min-h-8 sm:min-w-8"
                                    :aria-hidden="true"
                                >
                                    <ChevronLeft
                                        v-if="
                                            formatPaginationLink(link.label)
                                                .isPrev
                                        "
                                        class="size-4"
                                    />
                                    <ChevronRight
                                        v-else-if="
                                            formatPaginationLink(link.label)
                                                .isNext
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
                </Card>
            </div>

            <!-- CONTENIDO PESTAÑA SOLICITUDES DE ROL (SOLO SUPER ADMIN) -->
            <div
                v-else-if="activeTab === 'solicitudes' && esSuperAdmin"
                class="space-y-4"
            >
                <Card
                    v-if="solicitudesRol.length === 0"
                    class="rounded-2xl border border-slate-200 bg-white p-10 text-center dark:border-slate-800 dark:bg-slate-900"
                >
                    <Crown class="mx-auto mb-2 size-10 text-amber-400/70" />
                    <p
                        class="text-sm font-black text-slate-900 dark:text-white"
                    >
                        No hay solicitudes de rol registradas
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Cuando un participante o docente solicite un ascenso de
                        permisos, aparecerá aquí y recibirás un correo en tu
                        bandeja de Super Administrador.
                    </p>
                </Card>

                <div v-else class="space-y-3">
                    <Card
                        v-for="item in solicitudesRol"
                        :key="item.id"
                        class="rounded-2xl border bg-white p-5 shadow-xs dark:bg-slate-900"
                        :class="
                            item.estado === 'pendiente'
                                ? 'border-amber-300/90 dark:border-amber-700/70'
                                : 'border-slate-200 dark:border-slate-800'
                        "
                    >
                        <div
                            class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start"
                        >
                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="text-sm font-black text-slate-950 dark:text-white"
                                    >
                                        {{ item.solicitante_nombre }}
                                    </span>
                                    <Badge
                                        :class="
                                            item.estado === 'pendiente'
                                                ? 'border-amber-300 bg-amber-100 text-amber-950'
                                                : item.estado === 'aprobada'
                                                  ? 'border-emerald-300 bg-emerald-100 text-emerald-950'
                                                  : 'border-rose-300 bg-rose-100 text-rose-950'
                                        "
                                        class="rounded-full border px-2.5 py-0.5 text-[10px] font-black uppercase"
                                    >
                                        {{ item.estado }}
                                    </Badge>
                                </div>
                                <div
                                    class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-600 dark:text-slate-400"
                                >
                                    <span class="font-medium">{{
                                        item.solicitante_correo
                                    }}</span>
                                    <span
                                        v-if="item.solicitante_dni"
                                        class="font-mono"
                                        >DNI: {{ item.solicitante_dni }}</span
                                    >
                                    <span
                                        v-if="item.referencia"
                                        class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold dark:bg-slate-800"
                                        >{{ item.referencia }}</span
                                    >
                                </div>
                                <div
                                    class="flex flex-wrap items-center gap-2 text-xs"
                                >
                                    <Badge
                                        :class="
                                            roleBadge(item.rol_actual).class
                                        "
                                        class="rounded-full border px-2 py-0.5 text-[10px] font-black uppercase"
                                    >
                                        {{ roleBadge(item.rol_actual).label }}
                                    </Badge>
                                    <span class="font-bold text-slate-400"
                                        >→</span
                                    >
                                    <Badge
                                        :class="
                                            roleBadge(item.rol_solicitado).class
                                        "
                                        class="rounded-full border px-2 py-0.5 text-[10px] font-black uppercase"
                                    >
                                        {{
                                            roleBadge(item.rol_solicitado).label
                                        }}
                                    </Badge>
                                </div>
                                <p
                                    class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs leading-relaxed text-slate-700 dark:border-slate-800 dark:bg-slate-950/60 dark:text-slate-300"
                                >
                                    {{ item.motivo }}
                                </p>
                                <p
                                    v-if="item.observacion_revision"
                                    class="text-[11px] text-slate-500"
                                >
                                    <strong>Observación:</strong>
                                    {{ item.observacion_revision }}
                                </p>
                                <p class="text-[10px] text-slate-400">
                                    Recibida:
                                    {{ formatearFecha(item.created_at) }}
                                    <span v-if="item.revisado_en">
                                        · Resuelta:
                                        {{ formatearFecha(item.revisado_en) }}
                                    </span>
                                </p>
                            </div>

                            <div
                                v-if="item.estado === 'pendiente'"
                                class="flex shrink-0 gap-2 sm:flex-row"
                            >
                                <Button
                                    type="button"
                                    size="sm"
                                    class="cursor-pointer rounded-xl bg-emerald-600 text-xs font-extrabold text-white hover:bg-emerald-700"
                                    @click="openResolveModal(item, 'aprobar')"
                                >
                                    <Check class="mr-1 size-3.5" />
                                    Aprobar
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    class="cursor-pointer rounded-xl border-rose-300 text-xs font-bold text-rose-700 hover:bg-rose-50 dark:border-rose-800 dark:text-rose-300 dark:hover:bg-rose-950/40"
                                    @click="openResolveModal(item, 'rechazar')"
                                >
                                    <X class="mr-1 size-3.5" />
                                    Rechazar
                                </Button>
                            </div>
                        </div>
                    </Card>
                </div>
            </div>

            <!-- CONTENIDO PESTAÑA 2: MATRIZ OFICIAL DE ROLES Y PERMISOS -->
            <div v-else-if="activeTab === 'matriz'" class="space-y-6">
                <!-- Tarjeta de Introducción Institucional -->
                <Card
                    class="gap-3 rounded-2xl border border-slate-200 bg-slate-50/80 p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900/60"
                >
                    <div class="flex items-center gap-2">
                        <ShieldCheck
                            class="size-5 shrink-0 text-[#3484a5] dark:text-[#88c0d7]"
                        />
                        <h2
                            class="text-base font-black text-slate-950 dark:text-white"
                        >
                            Políticas de Control de Acceso Basadas en Roles
                            (RBAC) - SIGC-MDSJ
                        </h2>
                    </div>
                    <p
                        class="text-xs leading-relaxed font-medium text-slate-600 dark:text-slate-400"
                    >
                        El Sistema Integral de Gestión de Capacitaciones cuenta
                        con tres roles institucionales rigurosamente definidos
                        conforme al modelo de seguridad y proceso de desarrollo
                        académico. A continuación se desglosan los privilegios
                        asignados a cada función.
                    </p>
                </Card>

                <!-- Resumen Visual de los 3 Roles -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <Card
                        class="gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition-all hover:border-[#3484a5] dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div class="flex items-center gap-2.5">
                            <div
                                class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-[#3484a5] text-white shadow-xs"
                            >
                                <ShieldCheck class="size-4 text-amber-300" />
                            </div>
                            <div>
                                <h3
                                    class="text-sm font-black text-slate-900 dark:text-white"
                                >
                                    Administrador
                                </h3>
                                <span
                                    class="text-[10px] font-bold text-[#3484a5] uppercase dark:text-[#badbe9]"
                                    >Nivel Superior</span
                                >
                            </div>
                        </div>
                        <p
                            class="text-xs leading-relaxed text-slate-600 dark:text-slate-400"
                        >
                            Supervisa globalmente todas las capacitaciones de la
                            institución, administra roles de usuario, emite
                            actas y certificados oficiales, y posee control
                            absoluto sobre los cursos y padrones.
                        </p>
                    </Card>

                    <Card
                        class="gap-3 rounded-2xl border border-amber-200 bg-white p-5 shadow-xs dark:border-amber-900/60 dark:bg-slate-900"
                    >
                        <div class="flex items-center gap-2.5">
                            <div
                                class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-amber-700 text-white"
                            >
                                <GraduationCap class="size-4 text-white" />
                            </div>
                            <div>
                                <h3
                                    class="text-sm font-black text-slate-900 dark:text-white"
                                >
                                    Docente / Instructor
                                </h3>
                                <span
                                    class="text-[10px] font-bold text-amber-700 uppercase dark:text-amber-400"
                                    >Facultad Académica</span
                                >
                            </div>
                        </div>
                        <p
                            class="text-xs leading-relaxed text-slate-600 dark:text-slate-400"
                        >
                            Imparte los cursos asignados, proyecta códigos QR en
                            pantalla para asistencia en tiempo real, registra
                            asistencia manual, califica alumnos y cierra actas
                            de sus cursos a cargo.
                        </p>
                    </Card>

                    <Card
                        class="gap-3 rounded-2xl border border-blue-200 bg-white p-5 shadow-xs dark:border-blue-900/60 dark:bg-slate-900"
                    >
                        <div class="flex items-center gap-2.5">
                            <div
                                class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-blue-800 text-white"
                            >
                                <UserCheck class="size-4 text-white" />
                            </div>
                            <div>
                                <h3
                                    class="text-sm font-black text-slate-900 dark:text-white"
                                >
                                    Participante / Alumno
                                </h3>
                                <span
                                    class="text-[10px] font-bold text-blue-700 uppercase dark:text-blue-400"
                                    >Beneficiario Formativo</span
                                >
                            </div>
                        </div>
                        <p
                            class="text-xs leading-relaxed text-slate-600 dark:text-slate-400"
                        >
                            Se inscribe en cursos con vacantes, porta su
                            Credencial QR para el escaneo presencial en aula,
                            consulta su porcentaje de asistencia y récord de
                            notas, y descarga sus diplomas verificados.
                        </p>
                    </Card>
                </div>

                <!-- Tabla Comparativa Detallada de Permisos por Módulo -->
                <Card
                    class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
                >
                    <CardHeader
                        class="border-b border-slate-100 p-5 dark:border-slate-800"
                    >
                        <CardTitle
                            class="text-sm font-black text-slate-900 dark:text-white"
                        >
                            Matriz de Permisos por Módulo Académico
                        </CardTitle>
                        <CardDescription class="text-xs text-slate-500">
                            Detalle exhaustivo de capacidades y restricciones
                            operativas por cada rol del sistema.
                        </CardDescription>
                    </CardHeader>
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full text-left text-xs">
                            <thead
                                class="border-b border-slate-200 bg-slate-50/90 font-extrabold tracking-wider text-slate-600 uppercase dark:border-slate-800 dark:bg-slate-950/60 dark:text-slate-400"
                            >
                                <tr>
                                    <th class="w-1/4 px-5 py-3.5">
                                        Módulo del Sistema
                                    </th>
                                    <th class="w-1/4 px-4 py-3.5">
                                        Administrador
                                    </th>
                                    <th class="w-1/4 px-4 py-3.5">
                                        Docente / Instructor
                                    </th>
                                    <th class="w-1/4 px-5 py-3.5">
                                        Participante / Alumno
                                    </th>
                                </tr>
                            </thead>
                            <tbody
                                class="divide-y divide-slate-100 dark:divide-slate-800/80"
                            >
                                <tr
                                    v-for="(row, idx) in permissionsMatrix"
                                    :key="idx"
                                    class="transition-colors hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                                >
                                    <td class="px-5 py-4">
                                        <div
                                            class="text-xs font-black text-slate-900 sm:text-sm dark:text-white"
                                        >
                                            {{ row.modulo }}
                                        </div>
                                        <div
                                            class="mt-0.5 text-[11px] leading-relaxed text-slate-500"
                                        >
                                            {{ row.descripcion }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div
                                            class="flex items-start gap-1.5 font-bold text-sky-950 dark:text-sky-200"
                                        >
                                            <CheckCircle2
                                                class="mt-0.5 size-4 shrink-0 text-emerald-600"
                                            />
                                            <span>{{ row.admin }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div
                                            class="flex items-start gap-1.5 font-bold text-amber-950 dark:text-amber-200"
                                        >
                                            <CheckCircle2
                                                class="mt-0.5 size-4 shrink-0 text-amber-600"
                                            />
                                            <span>{{ row.docente }}</span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div
                                            class="flex items-start gap-1.5 font-medium text-slate-700 dark:text-slate-300"
                                        >
                                            <CheckCircle2
                                                class="mt-0.5 size-4 shrink-0 text-blue-600"
                                            />
                                            <span>{{ row.participante }}</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Vista en Tarjetas Móvil de Matriz RBAC -->
                    <div
                        class="divide-y divide-slate-100 md:hidden dark:divide-slate-800/80"
                    >
                        <div
                            v-for="(row, idx) in permissionsMatrix"
                            :key="`mobile-rbac-${idx}`"
                            class="space-y-3 p-4 text-xs"
                        >
                            <div>
                                <div
                                    class="text-sm font-black text-slate-900 dark:text-white"
                                >
                                    {{ row.modulo }}
                                </div>
                                <div
                                    class="mt-0.5 text-[11px] leading-relaxed text-slate-500"
                                >
                                    {{ row.descripcion }}
                                </div>
                            </div>
                            <div
                                class="space-y-2 rounded-xl bg-slate-50 p-3 dark:bg-slate-950/60"
                            >
                                <div class="flex items-start gap-2">
                                    <CheckCircle2
                                        class="mt-0.5 size-4 shrink-0 text-emerald-600"
                                    />
                                    <div>
                                        <span
                                            class="block text-[10px] font-black tracking-wider text-slate-500 uppercase"
                                            >Administrador</span
                                        >
                                        <span
                                            class="font-bold text-sky-950 dark:text-sky-200"
                                            >{{ row.admin }}</span
                                        >
                                    </div>
                                </div>
                                <div class="flex items-start gap-2">
                                    <CheckCircle2
                                        class="mt-0.5 size-4 shrink-0 text-amber-600"
                                    />
                                    <div>
                                        <span
                                            class="block text-[10px] font-black tracking-wider text-slate-500 uppercase"
                                            >Docente / Instructor</span
                                        >
                                        <span
                                            class="font-bold text-amber-950 dark:text-amber-200"
                                            >{{ row.docente }}</span
                                        >
                                    </div>
                                </div>
                                <div class="flex items-start gap-2">
                                    <CheckCircle2
                                        class="mt-0.5 size-4 shrink-0 text-blue-600"
                                    />
                                    <div>
                                        <span
                                            class="block text-[10px] font-black tracking-wider text-slate-500 uppercase"
                                            >Participante / Alumno</span
                                        >
                                        <span
                                            class="font-medium text-slate-700 dark:text-slate-300"
                                            >{{ row.participante }}</span
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </Card>
            </div>
        </div>

        <!-- MODAL DE CAMBIO DE ROL INSTITUCIONAL CON BORDES OVALADOS -->
        <Dialog v-model:open="isRoleModalOpen">
            <DialogContent
                class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 sm:max-w-md dark:border-slate-800 dark:bg-slate-950"
            >
                <DialogHeader class="space-y-1">
                    <DialogTitle
                        class="flex items-center gap-2 text-base font-black text-slate-950 dark:text-white"
                    >
                        <UserCog
                            class="size-5 shrink-0 text-[#3484a5] dark:text-[#88c0d7]"
                        />
                        Reasignar Rol Institucional
                    </DialogTitle>
                    <DialogDescription
                        class="text-xs font-medium text-slate-600 dark:text-slate-400"
                    >
                        Actualiza los privilegios y nivel de acceso para este
                        usuario en el sistema SIGC-MDSJ.
                    </DialogDescription>
                </DialogHeader>

                <div v-if="userToEdit" class="min-w-0 space-y-4 pt-1">
                    <!-- Ficha del Usuario -->
                    <div
                        class="space-y-1 rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div
                            class="text-sm font-black break-words text-slate-900 dark:text-white"
                        >
                            {{ getFullName(userToEdit) }}
                        </div>
                        <div class="font-mono text-xs break-all text-slate-500">
                            {{ userToEdit.email }}
                            <span v-if="userToEdit.dni"
                                >• DNI: {{ userToEdit.dni }}</span
                            >
                        </div>
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <span class="text-[11px] font-bold text-slate-500"
                                >Rol actual:</span
                            >
                            <Badge
                                :class="roleBadge(userToEdit.rol).class"
                                class="rounded-full border px-2 py-0.5 text-[10px] font-black uppercase"
                            >
                                {{ roleBadge(userToEdit.rol).label }}
                            </Badge>
                        </div>
                    </div>

                    <!-- Selector de Nuevo Rol -->
                    <div class="space-y-2">
                        <label
                            for="new-role-select"
                            class="text-xs font-black text-slate-800 dark:text-slate-200"
                        >
                            Nuevo Rol a Asignar:
                        </label>
                        <Select v-model="newRole">
                            <SelectTrigger
                                id="new-role-select"
                                class="h-10 w-full min-w-0 overflow-hidden rounded-xl border-slate-200 bg-white text-xs font-bold dark:border-slate-800 dark:bg-slate-900"
                            >
                                <SelectValue placeholder="Seleccione un rol" />
                            </SelectTrigger>
                            <SelectContent class="rounded-2xl">
                                <SelectItem
                                    v-for="opt in roleOptions"
                                    :key="opt.value"
                                    :value="opt.value"
                                >
                                    <div class="flex items-center gap-2">
                                        <Crown
                                            v-if="opt.value === 'superadmin'"
                                            class="size-4 text-amber-500"
                                        />
                                        <ShieldCheck
                                            v-else-if="opt.value === 'admin'"
                                            class="size-4 text-[#3484a5]"
                                        />
                                        <GraduationCap
                                            v-else-if="opt.value === 'docente'"
                                            class="size-4 text-amber-600"
                                        />
                                        <UserCheck
                                            v-else
                                            class="size-4 text-blue-600"
                                        />
                                        <span>{{ opt.label }}</span>
                                    </div>
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <!-- Explicación del Rol Seleccionado -->
                    <div
                        class="space-y-1 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700 dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-300"
                    >
                        <div class="flex items-center gap-1.5 font-bold">
                            <ShieldAlert class="size-3.5 shrink-0" />
                            <span>Implicancia de Seguridad:</span>
                        </div>
                        <p
                            v-if="newRole === 'superadmin'"
                            class="text-[11px] leading-relaxed"
                        >
                            Tendrá autoridad máxima sobre el sistema, incluida
                            la aprobación de solicitudes de rol y gestión de
                            administradores.
                        </p>
                        <p
                            v-else-if="newRole === 'admin'"
                            class="text-[11px] leading-relaxed"
                        >
                            Tendrá acceso a la creación y eliminación de cursos,
                            actas de notas, asignación de roles y
                            configuraciones avanzadas.
                        </p>
                        <p
                            v-else-if="newRole === 'docente'"
                            class="text-[11px] leading-relaxed"
                        >
                            Podrá ser asignado como titular de cursos, proyectar
                            el QR de asistencia en aula y asentar notas en
                            actas.
                        </p>
                        <p v-else class="text-[11px] leading-relaxed">
                            Podrá matricularse en cursos abiertos, portar su
                            credencial QR y consultar sus notas y diplomas.
                        </p>
                    </div>
                </div>

                <DialogFooter class="flex gap-2 pt-2 sm:justify-end">
                    <Button
                        type="button"
                        variant="ghost"
                        class="min-h-10 cursor-pointer rounded-xl text-xs font-bold sm:min-h-9"
                        :disabled="isUpdatingRole"
                        @click="isRoleModalOpen = false"
                    >
                        Cancelar
                    </Button>
                    <Button
                        type="button"
                        class="min-h-10 cursor-pointer rounded-xl bg-[#3484a5] px-4 text-xs font-extrabold text-white shadow-xs hover:bg-[#153542] sm:min-h-9"
                        :disabled="isUpdatingRole"
                        @click="saveRoleChange"
                    >
                        <Check v-if="!isUpdatingRole" class="mr-1 size-3.5" />
                        <span>{{
                            isUpdatingRole ? 'Guardando...' : 'Confirmar Rol'
                        }}</span>
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- MODAL DE APROBACIÓN / RECHAZO DE SOLICITUD DE ROL (SOLO SUPER ADMIN) -->
        <Dialog v-model:open="isRequestModalOpen">
            <DialogContent
                class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 sm:max-w-md dark:border-slate-800 dark:bg-slate-950"
            >
                <DialogHeader class="space-y-1">
                    <DialogTitle
                        class="flex items-center gap-2 text-base font-black text-slate-950 dark:text-white"
                    >
                        <CheckCircle2
                            v-if="requestAction === 'aprobar'"
                            class="size-5 text-emerald-600"
                        />
                        <ShieldAlert v-else class="size-5 text-rose-600" />
                        {{
                            requestAction === 'aprobar'
                                ? 'Aprobar Solicitud de Rol'
                                : 'Rechazar Solicitud de Rol'
                        }}
                    </DialogTitle>
                    <DialogDescription
                        class="text-xs text-slate-600 dark:text-slate-400"
                    >
                        Se notificará por correo electrónico institucional el
                        resultado al usuario solicitante.
                    </DialogDescription>
                </DialogHeader>

                <div v-if="requestToResolve" class="space-y-3">
                    <div
                        class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div class="font-black text-slate-900 dark:text-white">
                            {{ requestToResolve.solicitante_nombre }}
                        </div>
                        <div class="text-slate-500">
                            Solicita:
                            <strong>{{
                                roleBadge(requestToResolve.rol_solicitado).label
                            }}</strong>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="obs-revision"
                            class="text-xs font-bold text-slate-800 dark:text-slate-200"
                        >
                            Observación para el solicitante (opcional)
                        </label>
                        <textarea
                            id="obs-revision"
                            v-model="requestObservation"
                            rows="3"
                            maxlength="500"
                            placeholder="Ej: Bienvenido al equipo docente / Falta adjuntar sustento de tu unidad..."
                            class="w-full rounded-xl border border-input bg-transparent px-3 py-2 text-xs shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        />
                    </div>
                </div>

                <DialogFooter class="flex gap-2 pt-2 sm:justify-end">
                    <Button
                        type="button"
                        variant="ghost"
                        class="rounded-xl text-xs font-bold"
                        :disabled="isResolvingRequest"
                        @click="isRequestModalOpen = false"
                    >
                        Cancelar
                    </Button>
                    <Button
                        type="button"
                        class="rounded-xl text-xs font-extrabold text-white"
                        :class="
                            requestAction === 'aprobar'
                                ? 'bg-emerald-600 hover:bg-emerald-700'
                                : 'bg-rose-600 hover:bg-rose-700'
                        "
                        :disabled="isResolvingRequest"
                        @click="submitResolveRequest"
                    >
                        {{
                            isResolvingRequest
                                ? 'Procesando...'
                                : requestAction === 'aprobar'
                                  ? 'Confirmar aprobación'
                                  : 'Confirmar rechazo'
                        }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
