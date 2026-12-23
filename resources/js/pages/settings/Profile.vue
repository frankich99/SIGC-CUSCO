<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowUpCircle, Clock, ShieldCheck } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import ModalSolicitarRol from '@/components/ModalSolicitarRol.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatearFecha, soloDigitos } from '@/lib/formateadores';
import { obtenerInsigniaRolUsuario } from '@/lib/tema';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Configuración del perfil',
                href: edit(),
            },
        ],
    },
});

interface SolicitudRolItem {
    id: number;
    rol_actual: string;
    rol_solicitado: string;
    motivo: string;
    referencia: string | null;
    estado: 'pendiente' | 'aprobada' | 'rechazada';
    observacion_revision: string | null;
    revisado_en: string | null;
    created_at: string;
}

const page = usePage();
const user = computed(() => page.props.auth.user);
const emailInput = ref(user.value.email ?? '');
const dniInput = ref(user.value.dni ?? '');
const modalSolicitarRolAbierto = ref(false);

const solicitudesRol = computed<SolicitudRolItem[]>(() => {
    const lista = page.props.solicitudes_rol;
    return Array.isArray(lista) ? (lista as SolicitudRolItem[]) : [];
});

const tieneSolicitudPendiente = computed(() =>
    Boolean(page.props.tiene_solicitud_rol_pendiente),
);

const rolActualUsuario = computed(() =>
    String(user.value.rol ?? 'participante'),
);
const insigniaRolActual = computed(() =>
    obtenerInsigniaRolUsuario(rolActualUsuario.value),
);
const puedeSolicitarAscenso = computed(
    () =>
        rolActualUsuario.value === 'participante' ||
        rolActualUsuario.value === 'docente',
);

function etiquetaEstadoSolicitud(estado: string): {
    texto: string;
    clase: string;
} {
    if (estado === 'aprobada') {
        return {
            texto: 'Aprobada',
            clase: 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200',
        };
    }
    if (estado === 'rechazada') {
        return {
            texto: 'Rechazada',
            clase: 'border-rose-300 bg-rose-50 text-rose-900 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-200',
        };
    }
    return {
        texto: 'Pendiente de revisión',
        clase: 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-200',
    };
}

watch(
    () => user.value.email,
    (nuevoCorreo) => {
        emailInput.value = nuevoCorreo ?? '';
    },
);

watch(
    () => user.value.dni,
    (nuevoDni) => {
        dniInput.value = nuevoDni ?? '';
    },
);

const correoModificado = computed(
    () =>
        emailInput.value.trim().toLowerCase() !==
        (user.value.email ?? '').trim().toLowerCase(),
);
</script>

<template>
    <Head title="Configuración del perfil" />

    <h1 class="sr-only">Configuración del perfil</h1>

    <div class="w-full min-w-0 space-y-8">
        <!-- Tarjeta de Datos del Perfil -->
        <div
            class="space-y-6 rounded-2xl border border-slate-200/90 bg-white p-4 shadow-xs sm:p-7 dark:border-slate-800 dark:bg-slate-900"
        >
            <Heading
                variant="small"
                title="Información Personal"
                description="Actualiza tu nombre completo y dirección de correo electrónico institucional"
            />

            <Form
                v-bind="ProfileController.update.form()"
                class="space-y-6"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="name" class="text-xs font-bold"
                        >Nombre completo</Label
                    >
                    <Input
                        id="name"
                        class="h-10 text-xs font-semibold"
                        name="name"
                        :default-value="user.name"
                        required
                        autocomplete="name"
                        placeholder="Tu nombre completo"
                    />
                    <InputError class="mt-1" :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email" class="text-xs font-bold"
                        >Correo electrónico</Label
                    >
                    <Input
                        id="email"
                        type="email"
                        class="h-10 text-xs font-semibold"
                        name="email"
                        v-model="emailInput"
                        required
                        autocomplete="username"
                        placeholder="correo@ejemplo.com"
                    />
                    <p
                        v-if="page.props.mustVerifyEmail && correoModificado"
                        class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-[11px] font-medium text-amber-900 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-200"
                    >
                        Al cambiar tu correo electrónico deberás volver a
                        verificarlo antes de acceder a todas las funciones del
                        sistema.
                    </p>
                    <p
                        v-else-if="page.props.mustVerifyEmail"
                        class="text-[11px] text-slate-500 dark:text-slate-400"
                    >
                        Si cambias tu correo electrónico, será necesario volver
                        a verificarlo.
                    </p>
                    <InputError class="mt-1" :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="dni" class="text-xs font-bold"
                        >Documento Nacional de Identidad (DNI)</Label
                    >
                    <Input
                        id="dni"
                        type="text"
                        inputmode="numeric"
                        maxlength="8"
                        pattern="[0-9]{8}"
                        class="h-10 font-mono text-xs font-semibold"
                        name="dni"
                        :model-value="dniInput"
                        @update:model-value="
                            (val) => (dniInput = soloDigitos(String(val), 8))
                        "
                        placeholder="Ej: 71234567 (8 dígitos)"
                    />
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Al registrar tu DNI se vincularán automáticamente tus
                        matrículas, credenciales QR y certificados emitidos.
                    </p>
                    <InputError class="mt-1" :message="errors.dni" />
                </div>

                <div
                    v-if="page.props.mustVerifyEmail && !user.email_verified_at"
                >
                    <p class="-mt-4 text-xs text-muted-foreground">
                        Tu dirección de correo no está verificada.
                        <Link
                            :href="send()"
                            as="button"
                            class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                        >
                            Haz clic aquí para reenviar el correo de
                            verificación.
                        </Link>
                    </p>

                    <div
                        v-if="page.props.status === 'verification-link-sent'"
                        class="mt-2 text-xs font-medium text-emerald-600"
                    >
                        Se ha enviado un nuevo enlace de verificación a tu
                        dirección de correo.
                    </div>
                </div>

                <div class="flex items-center gap-4 pt-2">
                    <Button
                        :disabled="processing"
                        class="bg-[#3484a5] text-xs font-black text-white hover:bg-[#256883]"
                        data-test="update-profile-button"
                    >
                        Guardar cambios
                    </Button>
                </div>
            </Form>
        </div>

        <!-- Tarjeta de Rol Institucional y Solicitudes de Permisos -->
        <div
            id="solicitar-rol"
            class="space-y-4 rounded-2xl border border-slate-200/90 bg-white p-4 shadow-xs sm:p-7 dark:border-slate-800 dark:bg-slate-900"
        >
            <div
                class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start"
            >
                <Heading
                    variant="small"
                    title="Rol Institucional y Permisos"
                    description="Tu cuenta inicia como Participante / Alumno. Si dictas capacitaciones o administras programas, solicita un ascenso al Super Administrador."
                />
                <Badge
                    :class="insigniaRolActual.claseInsigniaSolida"
                    class="shrink-0 self-start rounded-full border px-3 py-1 text-[10px] font-black tracking-wide uppercase"
                >
                    <ShieldCheck class="mr-1 size-3" />
                    {{ insigniaRolActual.etiqueta }}
                </Badge>
            </div>

            <div
                v-if="puedeSolicitarAscenso"
                class="flex flex-col items-start justify-between gap-3 rounded-xl border border-sky-200 bg-sky-50/70 p-4 sm:flex-row sm:items-center dark:border-sky-900/60 dark:bg-sky-950/30"
            >
                <p
                    class="text-xs leading-relaxed font-medium text-sky-950 dark:text-sky-100"
                >
                    <span v-if="tieneSolicitudPendiente">
                        Ya tienes una solicitud pendiente. El Super
                        Administrador la está revisando y te avisaremos por
                        correo.
                    </span>
                    <span v-else>
                        ¿Necesitas acceso como
                        <strong>Docente / Instructor</strong> o
                        <strong>Administrador</strong>? Envía una solicitud
                        formal sin afectar tus inscripciones actuales.
                    </span>
                </p>
                <Button
                    type="button"
                    size="sm"
                    class="shrink-0 cursor-pointer rounded-xl bg-[#296d88] text-xs font-extrabold text-white hover:bg-[#153542]"
                    :disabled="tieneSolicitudPendiente"
                    @click="modalSolicitarRolAbierto = true"
                >
                    <ArrowUpCircle class="mr-1.5 size-4" />
                    <span>{{
                        tieneSolicitudPendiente
                            ? 'Solicitud en revisión'
                            : 'Solicitar cambio de rol'
                    }}</span>
                </Button>
            </div>

            <div v-if="solicitudesRol.length > 0" class="space-y-2 pt-1">
                <p
                    class="text-[11px] font-black tracking-wider text-slate-500 uppercase"
                >
                    Tus solicitudes recientes
                </p>
                <div class="space-y-2">
                    <div
                        v-for="item in solicitudesRol"
                        :key="item.id"
                        class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-xs dark:border-slate-800 dark:bg-slate-950/50"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <span
                                class="font-bold text-slate-900 dark:text-white"
                            >
                                Solicitud para
                                {{
                                    obtenerInsigniaRolUsuario(
                                        item.rol_solicitado,
                                    ).etiqueta
                                }}
                            </span>
                            <Badge
                                :class="
                                    etiquetaEstadoSolicitud(item.estado).clase
                                "
                                class="rounded-full border px-2 py-0.5 text-[10px] font-black uppercase"
                            >
                                {{ etiquetaEstadoSolicitud(item.estado).texto }}
                            </Badge>
                        </div>
                        <p
                            class="mt-1 text-[11px] text-slate-600 dark:text-slate-400"
                        >
                            {{ item.motivo }}
                        </p>
                        <p
                            v-if="item.observacion_revision"
                            class="mt-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-medium text-slate-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300"
                        >
                            <strong>Observación:</strong>
                            {{ item.observacion_revision }}
                        </p>
                        <div
                            class="mt-1.5 flex items-center gap-1 text-[10px] text-slate-500"
                        >
                            <Clock class="size-3" />
                            <span>{{ formatearFecha(item.created_at) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <ModalSolicitarRol
            v-if="puedeSolicitarAscenso"
            v-model:open="modalSolicitarRolAbierto"
            :rol-actual="rolActualUsuario"
        />

        <!-- Zona de Eliminación de Cuenta -->
        <div
            class="rounded-2xl border border-red-200/90 bg-white p-4 shadow-xs sm:p-7 dark:border-red-950/60 dark:bg-slate-900"
        >
            <DeleteUser />
        </div>
    </div>
</template>
