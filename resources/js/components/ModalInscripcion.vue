<script setup lang="ts">
import { ref, watch, computed, onUnmounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    permitirTeclasNumericas,
    soloDigitos,
    formatearRangoFechas,
    formatearHoras,
} from '@/lib/formateadores';
import { BOTONES_TEMA, MODAL_TEMA } from '@/lib/tema';
import { consultarDniConCache, esAbortoConsultaDni } from '@/lib/dniCache';
import { notify } from '@/lib/notify';
import type { DestinoCursoInscripcion } from '@/types/cursos';
import {
    Search,
    Loader2,
    CheckCircle2,
    AlertCircle,
    UserCheck,
    GraduationCap,
    Calendar,
    Clock,
    Users,
    Building2,
    ShieldCheck,
    Phone,
    Mail,
    IdCard,
    QrCode,
    Lock,
    RefreshCw,
    Award,
    Info,
} from '@lucide/vue';

const props = defineProps<{
    course: DestinoCursoInscripcion | null;
    open: boolean;
    municipalUnits?: Array<{
        valor?: string;
        etiqueta?: string;
        value?: string;
        label?: string;
    }>;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'enrolled'): void;
}>();

const page = usePage();
const authUser = computed(() => page.props.auth?.user);

// Form state
const dni = ref('');
const nombres = ref('');
const paterno = ref('');
const materno = ref('');
const email = ref('');
const phone = ref('');
const organizationalUnit = ref('');
const position = ref('');
const employmentRegime = ref('');
const termsAccepted = ref(false);

const MUNICIPAL_UNITS_FALLBACK = [
    { value: 'OTI', label: 'Oficina de Tecnologías de la Información (OTI)' },
    { value: 'RRHH', label: 'Subgerencia de Recursos Humanos' },
    {
        value: 'SOMA',
        label: 'Seguridad, Salud en el Trabajo y Medio Ambiente (SOMA)',
    },
    { value: 'GDUR', label: 'Gerencia de Desarrollo Urbano y Rural' },
    { value: 'GDSH', label: 'Gerencia de Desarrollo Social y Humano' },
    { value: 'GAF', label: 'Gerencia de Administración y Finanzas' },
    {
        value: 'GSMA',
        label: 'Gerencia de Servicios Municipales y Medio Ambiente',
    },
    { value: 'GDE', label: 'Gerencia de Desarrollo Económico' },
    { value: 'GAT', label: 'Gerencia de Administración Tributaria (Rentas)' },
    { value: 'PPM', label: 'Procuraduría Pública Municipal' },
    { value: 'ALC', label: 'Alcaldía y Secretaría General' },
    { value: 'EXTERNO', label: 'Participante Externo / Comunidad' },
];

const unitOptions = computed<Array<{ value: string; label: string }>>(() =>
    props.municipalUnits && props.municipalUnits.length > 0
        ? props.municipalUnits.map((u) => ({
              value: String(u.valor ?? u.value ?? ''),
              label: String(u.etiqueta ?? u.label ?? ''),
          }))
        : MUNICIPAL_UNITS_FALLBACK,
);

const EMPLOYMENT_REGIMES = [
    'CAS',
    'D.L. 276',
    'D.L. 728',
    'Locación de Servicios',
    'Otro / Externo',
];

const isLookingUpDni = ref(false);
const dniLookupSuccess = ref(false);
const dniLookupError = ref<string | null>(null);
const manualEntry = ref(false);
const isSubmitting = ref(false);
const submitSuccess = ref(false);
const submitError = ref<string | null>(null);
const lastAutoQueriedDni = ref('');
let autoLookupTimer: ReturnType<typeof setTimeout> | null = null;
let dniAbortController: AbortController | null = null;

function clearAutoLookupTimer(): void {
    if (autoLookupTimer !== null) {
        clearTimeout(autoLookupTimer);
        autoLookupTimer = null;
    }
}

function abortarConsultaDni(): void {
    if (dniAbortController !== null) {
        const controladorActivo = dniAbortController;
        dniAbortController = null;
        controladorActivo.abort();
    }
    isLookingUpDni.value = false;
}

watch(manualEntry, (esManual) => {
    if (esManual) {
        clearAutoLookupTimer();
        abortarConsultaDni();
    }
});

onUnmounted(() => {
    clearAutoLookupTimer();
    abortarConsultaDni();
});

// Validation computed properties
const isDniFormatValid = computed(() => /^[0-9]{8}$/.test(dni.value.trim()));
const isEmailValid = computed(() =>
    /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim()),
);
const isPhoneValid = computed(
    () => !phone.value || /^9[0-9]{8}$/.test(phone.value.trim()),
);

function onPhoneInput(e: Event) {
    const target = e.target as HTMLInputElement;
    phone.value = soloDigitos(target.value, 9);
}

function onDniInput(e: Event) {
    const target = e.target as HTMLInputElement;
    const cleaned = soloDigitos(target.value, 8);
    const cambioDni = cleaned !== dni.value;
    dni.value = cleaned;
    dniLookupError.value = null;
    clearAutoLookupTimer();

    if (cambioDni) {
        abortarConsultaDni();
    }

    if (cleaned.length < 8) {
        lastAutoQueriedDni.value = '';
        return;
    }

    if (
        cleaned.length === 8 &&
        !dniLookupSuccess.value &&
        !isLookingUpDni.value &&
        !manualEntry.value &&
        lastAutoQueriedDni.value !== cleaned
    ) {
        autoLookupTimer = setTimeout(() => {
            if (
                dni.value.trim() === cleaned &&
                !dniLookupSuccess.value &&
                !isLookingUpDni.value &&
                !manualEntry.value
            ) {
                lastAutoQueriedDni.value = cleaned;
                void lookupDni();
            }
        }, 220);
    }
}

function allowOnlyNumbers(e: KeyboardEvent) {
    permitirTeclasNumericas(e);
}

const canSubmit = computed(() => {
    return (
        props.course !== null &&
        (dniLookupSuccess.value || manualEntry.value) &&
        isDniFormatValid.value &&
        nombres.value.trim().length > 0 &&
        paterno.value.trim().length > 0 &&
        isEmailValid.value &&
        isPhoneValid.value &&
        termsAccepted.value &&
        !isSubmitting.value
    );
});

// Reset form when modal opens or course changes
watch(
    () => props.open,
    (isOpen) => {
        clearAutoLookupTimer();
        abortarConsultaDni();

        if (isOpen) {
            submitSuccess.value = false;
            submitError.value = null;
            dniLookupError.value = null;
            manualEntry.value = false;
            lastAutoQueriedDni.value = '';
            termsAccepted.value = false;

            // Pre-fill if user is logged in
            if (authUser.value) {
                dni.value = authUser.value.dni || '';
                nombres.value = authUser.value.name || '';
                paterno.value = authUser.value.paterno || '';
                materno.value = authUser.value.materno || '';
                email.value = String(authUser.value.email || '');
                phone.value = String(authUser.value.telefono || '');
                organizationalUnit.value = authUser.value.unidad_organica || '';
                position.value = authUser.value.cargo || '';
                employmentRegime.value = authUser.value.regimen_laboral || '';
                const cleanAuthDni = dni.value.trim();
                const hasValidDni = /^[0-9]{8}$/.test(cleanAuthDni);
                const hasCompleteName =
                    nombres.value.trim().length > 0 &&
                    paterno.value.trim().length > 0;
                if (hasValidDni && hasCompleteName) {
                    dniLookupSuccess.value = true;
                } else {
                    dniLookupSuccess.value = false;
                    if (hasValidDni) {
                        lastAutoQueriedDni.value = cleanAuthDni;
                        void lookupDni();
                    }
                }
            } else {
                dni.value = '';
                nombres.value = '';
                paterno.value = '';
                materno.value = '';
                email.value = '';
                phone.value = '';
                organizationalUnit.value = '';
                position.value = '';
                employmentRegime.value = '';
                dniLookupSuccess.value = false;
            }
        }
    },
);

// Consulta DNI en API RENIEC con caché local y cancelación instantánea
async function lookupDni(): Promise<void> {
    clearAutoLookupTimer();

    const cleanDni = dni.value.trim();
    if (!/^[0-9]{8}$/.test(cleanDni)) {
        abortarConsultaDni();
        dniLookupError.value =
            'El DNI debe contener exactamente 8 dígitos numéricos.';
        dniLookupSuccess.value = false;
        return;
    }

    abortarConsultaDni();

    const controller = new AbortController();
    dniAbortController = controller;
    lastAutoQueriedDni.value = cleanDni;
    isLookingUpDni.value = true;
    dniLookupError.value = null;
    dniLookupSuccess.value = false;

    try {
        const resultado = await consultarDniConCache(
            cleanDni,
            controller.signal,
        );

        if (controller.signal.aborted || dniAbortController !== controller) {
            return;
        }

        if (resultado.exito && resultado.datos) {
            nombres.value = resultado.datos.nombres;
            paterno.value = resultado.datos.paterno;
            materno.value = resultado.datos.materno;
            dniLookupSuccess.value = true;
            dniLookupError.value = null;
            manualEntry.value = false;
            notify.success(
                'RENIEC Validado',
                `${nombres.value} ${paterno.value}`.trim(),
                2000,
            );
        } else {
            dniLookupError.value = resultado.mensaje;
            manualEntry.value = true;
            dniLookupSuccess.value = false;
            notify.info(
                'Ingreso manual habilitado',
                'Ingrese sus nombres y apellidos manualmente.',
                2500,
            );
        }
    } catch (error) {
        if (
            controller.signal.aborted ||
            dniAbortController !== controller ||
            esAbortoConsultaDni(error)
        ) {
            return;
        }

        dniLookupError.value =
            'Error al comunicarse con RENIEC. Puedes ingresar los datos manualmente.';
        manualEntry.value = true;
        dniLookupSuccess.value = false;
        notify.info(
            'Ingreso manual habilitado',
            'Ingrese sus nombres y apellidos manualmente.',
            2500,
        );
    } finally {
        if (dniAbortController === controller) {
            dniAbortController = null;
            isLookingUpDni.value = false;
        }
    }
}

// Reset DNI to allow querying another citizen
function resetDni(): void {
    clearAutoLookupTimer();
    abortarConsultaDni();
    lastAutoQueriedDni.value = '';
    dniLookupSuccess.value = false;
    manualEntry.value = false;
    dniLookupError.value = null;
    nombres.value = '';
    paterno.value = '';
    materno.value = '';
    dni.value = '';
}

// Envío de matrícula con validaciones estrictas
function submitEnrollment() {
    if (!props.course) return;

    if (!dniLookupSuccess.value && !manualEntry.value) {
        submitError.value =
            'Debe validar su DNI con RENIEC o habilitar ingreso manual.';
        notify.warning('Validación requerida', submitError.value, 2500);
        return;
    }

    if (!nombres.value || !paterno.value) {
        submitError.value =
            'Los datos de nombres y apellidos son obligatorios.';
        notify.warning('Campos incompletos', submitError.value, 2500);
        return;
    }

    if (!isEmailValid.value) {
        submitError.value =
            'Ingrese una dirección de correo electrónico válida para recibir su comprobante.';
        notify.warning('Correo inválido', submitError.value, 2500);
        return;
    }

    if (phone.value && !isPhoneValid.value) {
        submitError.value =
            'El número de celular debe contener 9 dígitos numéricos.';
        notify.warning('Teléfono inválido', submitError.value, 2500);
        return;
    }

    if (!termsAccepted.value) {
        submitError.value =
            'Debe aceptar la declaración jurada para confirmar su inscripción.';
        notify.warning('Términos requeridos', submitError.value, 2500);
        return;
    }

    isSubmitting.value = true;
    submitError.value = null;

    router.post(
        `/cursos/${props.course.id}/inscribir`,
        {
            dni: dni.value.trim(),
            nombres: nombres.value.trim(),
            paterno: paterno.value.trim(),
            materno: materno.value.trim() || null,
            correo: email.value.trim(),
            telefono: phone.value.trim() || null,
            unidad_organica: organizationalUnit.value || null,
            cargo: position.value.trim() || null,
            regimen_laboral: employmentRegime.value || null,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                isSubmitting.value = false;
                submitSuccess.value = true;
                notify.success(
                    '¡Inscripción Confirmada!',
                    `Inscrito exitosamente en ${props.course?.titulo}`,
                    2500,
                );
                emit('enrolled');
            },
            onError: (errors) => {
                isSubmitting.value = false;
                const firstKey = Object.keys(errors)[0];
                submitError.value =
                    errors[firstKey] ||
                    'Ocurrió un error al procesar la inscripción.';
                notify.error('Error de inscripción', submitError.value, 3000);
            },
        },
    );
}

function closeModal(): void {
    clearAutoLookupTimer();
    abortarConsultaDni();
    emit('update:open', false);
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <!-- MODAL AMPLIO Y ESPACIOSO (MODAL_TEMA.dialogoInscripcion) -->
        <DialogContent :class="MODAL_TEMA.dialogoInscripcion">
            <!-- Header Superior del Modal (FIJO / PINNED) -->
            <div
                class="shrink-0 border-b border-slate-200 bg-white p-4 pr-11 sm:px-7 sm:py-5 dark:border-slate-800 dark:bg-slate-950"
            >
                <DialogHeader class="min-w-0 space-y-1.5 text-left">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <div class="flex min-w-0 flex-wrap items-center gap-2">
                            <span
                                class="rounded border border-sky-300 bg-sky-100 px-2.5 py-0.5 font-mono text-xs font-black text-sky-950 dark:border-[#296d88] dark:bg-[#153542] dark:text-sky-200"
                            >
                                {{ course?.codigo }}
                            </span>
                            <span
                                v-if="course?.institucion"
                                class="max-w-full rounded border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-xs font-bold break-words text-[#3484a5] dark:border-[#296d88] dark:bg-[#153542]/60 dark:text-sky-200"
                            >
                                {{ course.institucion }}
                            </span>
                        </div>

                        <div
                            class="flex max-w-full items-center gap-1.5 rounded-xl border border-sky-200 bg-sky-50 px-3 py-1 text-xs font-black text-[#3484a5] sm:rounded-full dark:border-[#296d88] dark:bg-[#153542] dark:text-[#badbe9]"
                        >
                            <ShieldCheck
                                class="size-4 shrink-0 text-[#296d88]"
                            />
                            <span class="min-w-0 break-words"
                                >Inscripción Oficial con Validación RENIEC</span
                            >
                        </div>
                    </div>

                    <DialogTitle
                        class="pt-1 text-lg leading-snug font-black break-words text-slate-950 sm:text-2xl dark:text-white"
                    >
                        Ficha de Inscripción: {{ course?.titulo }}
                    </DialogTitle>
                    <DialogDescription
                        class="text-xs font-medium text-slate-600 dark:text-slate-400"
                    >
                        Completa la verificación de tu DNI para reservar tu
                        vacante oficial en el sistema académico.
                    </DialogDescription>
                </DialogHeader>
            </div>

            <!-- Contenedor Scrollable Interno con scrollbar redondeado y limpio -->
            <div
                class="custom-scrollbar min-h-0 flex-1 overflow-y-auto overscroll-contain p-4 sm:p-7"
            >
                <!-- Success State -->
                <div
                    v-if="submitSuccess"
                    class="space-y-4 py-2 text-center sm:py-4"
                >
                    <div
                        class="mx-auto flex size-16 items-center justify-center rounded-full bg-sky-100 text-[#296d88] shadow-inner ring-6 ring-sky-50 dark:bg-[#153542] dark:text-[#badbe9] dark:ring-[#3484a5]/40"
                    >
                        <CheckCircle2 class="size-8" />
                    </div>
                    <div class="space-y-1.5">
                        <h3
                            class="text-2xl font-black text-slate-950 dark:text-white"
                        >
                            ¡Inscripción Confirmada Exitosamente!
                        </h3>
                        <p
                            class="mx-auto max-w-lg text-sm font-semibold text-slate-700 dark:text-slate-300"
                        >
                            Has quedado registrado formalmente en la
                            capacitación
                            <strong
                                class="text-[#3484a5] dark:text-[#badbe9]"
                                >{{ course?.titulo }}</strong
                            >.
                        </p>
                    </div>

                    <div
                        class="mx-auto max-w-lg space-y-2.5 rounded-2xl border border-sky-200 bg-sky-50/80 p-5 text-left text-xs font-semibold text-slate-900 shadow-xs dark:border-[#296d88] dark:bg-[#153542]/40 dark:text-slate-200"
                    >
                        <div
                            class="flex flex-wrap justify-between gap-1 border-b border-sky-200/80 pb-2"
                        >
                            <span
                                class="font-medium text-slate-600 dark:text-slate-400"
                                >Participante:</span
                            >
                            <strong
                                class="text-sm text-slate-950 dark:text-white"
                                >{{ nombres }} {{ paterno }}
                                {{ materno }}</strong
                            >
                        </div>
                        <div
                            class="flex flex-wrap justify-between gap-1 border-b border-sky-200/80 pb-2"
                        >
                            <span
                                class="font-medium text-slate-600 dark:text-slate-400"
                                >DNI Registrado:</span
                            >
                            <strong
                                class="font-mono text-slate-950 dark:text-white"
                                >{{ dni }}</strong
                            >
                        </div>
                        <div
                            class="flex flex-wrap justify-between gap-1 border-b border-sky-200/80 pb-2"
                        >
                            <span
                                class="font-medium text-slate-600 dark:text-slate-400"
                                >Correo Electrónico:</span
                            >
                            <span
                                class="font-bold break-all text-slate-950 dark:text-white"
                                >{{ email }}</span
                            >
                        </div>
                        <div
                            v-if="phone"
                            class="flex flex-wrap justify-between gap-1 border-b border-sky-200/80 pb-2"
                        >
                            <span
                                class="font-medium text-slate-600 dark:text-slate-400"
                                >Teléfono / WhatsApp:</span
                            >
                            <span
                                class="font-bold text-slate-950 dark:text-white"
                                >{{ phone }}</span
                            >
                        </div>
                        <div
                            class="flex items-center gap-2 pt-2 text-xs font-bold text-sky-950 dark:text-sky-200"
                        >
                            <QrCode class="size-5 shrink-0 text-[#296d88]" />
                            <span
                                >Podrás marcar tu asistencia con código QR en
                                cada clase y descargar tu diploma digital.</span
                            >
                        </div>
                        <div
                            class="flex items-center gap-2 pt-1 text-xs font-medium text-slate-600 dark:text-slate-300"
                        >
                            <Mail class="size-4 shrink-0 text-[#3484a5]" />
                            <span
                                >Enviamos el comprobante con los datos de tu
                                inscripción y tu código de credencial a tu
                                correo electrónico.</span
                            >
                        </div>
                    </div>

                    <div class="pt-2">
                        <Button
                            @click="closeModal"
                            class="bg-[#3484a5] px-8 py-2.5 text-xs font-black text-white shadow-md hover:bg-[#153542]"
                        >
                            Entendido / Cerrar Ventana
                        </Button>
                    </div>
                </div>

                <!-- Form State: Distribución Amplia de 2 Columnas -->
                <form
                    v-else
                    @submit.prevent="submitEnrollment"
                    class="space-y-5 py-2"
                >
                    <!-- Grilla Principal: Izquierda (Resumen) + Derecha (Formulario) -->
                    <div
                        class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12"
                    >
                        <!-- Columna Izquierda (5 cols): Resumen del Programa -->
                        <div
                            class="min-w-0 space-y-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:p-5 lg:col-span-5 dark:border-slate-800 dark:bg-slate-900/60"
                        >
                            <div
                                class="flex items-center gap-1.5 border-b pb-2 text-xs font-black tracking-wider text-[#3484a5] uppercase dark:text-[#88c0d7]"
                            >
                                <GraduationCap class="size-4 text-[#296d88]" />
                                <span>Detalles de la Capacitación</span>
                            </div>

                            <div class="space-y-3 text-xs">
                                <div>
                                    <span
                                        class="block text-[11px] font-medium text-slate-600 dark:text-slate-400"
                                        >Programa Académico:</span
                                    >
                                    <h4
                                        class="leading-tight font-bold text-slate-950 dark:text-white"
                                    >
                                        {{ course?.titulo }}
                                    </h4>
                                </div>

                                <div
                                    v-if="course?.institucion"
                                    class="flex items-center gap-2 text-slate-800 dark:text-slate-200"
                                >
                                    <Building2
                                        class="size-4 shrink-0 text-[#296d88]"
                                    />
                                    <div>
                                        <span
                                            class="block text-[10px] text-slate-600 dark:text-slate-400"
                                            >Entidad Convocante:</span
                                        >
                                        <strong class="font-semibold">{{
                                            course.institucion
                                        }}</strong>
                                    </div>
                                </div>

                                <div
                                    class="flex items-center gap-2 text-slate-800 dark:text-slate-200"
                                >
                                    <Calendar
                                        class="size-4 shrink-0 text-[#296d88]"
                                    />
                                    <div>
                                        <span
                                            class="block text-[10px] text-slate-600 dark:text-slate-400"
                                            >Periodo de Clases:</span
                                        >
                                        <strong class="font-semibold">{{
                                            formatearRangoFechas(
                                                course?.fecha_inicio,
                                                course?.fecha_fin,
                                                'compacto',
                                            )
                                        }}</strong>
                                    </div>
                                </div>

                                <div
                                    class="flex items-center gap-2 text-slate-800 dark:text-slate-200"
                                >
                                    <Clock
                                        class="size-4 shrink-0 text-amber-600"
                                    />
                                    <div>
                                        <span
                                            class="block text-[10px] text-slate-600 dark:text-slate-400"
                                            >Carga Horaria:</span
                                        >
                                        <strong class="font-semibold">{{
                                            formatearHoras(course?.horas)
                                        }}</strong>
                                    </div>
                                </div>

                                <div
                                    class="flex items-center gap-2 text-slate-800 dark:text-slate-200"
                                >
                                    <Users
                                        class="size-4 shrink-0 text-blue-600"
                                    />
                                    <div>
                                        <span
                                            class="block text-[10px] text-slate-600 dark:text-slate-400"
                                            >Vacantes Oficiales:</span
                                        >
                                        <strong
                                            class="font-bold text-[#3484a5] dark:text-[#badbe9]"
                                        >
                                            {{
                                                course?.capacidad
                                                    ? `${course.capacidad} vacantes programadas`
                                                    : 'Disponibilidad abierta'
                                            }}
                                        </strong>
                                    </div>
                                </div>
                            </div>

                            <!-- Garantías Institucionales -->
                            <div
                                class="space-y-2 border-t border-slate-200 pt-3 text-[11px] text-slate-700 dark:border-slate-800 dark:text-slate-300"
                            >
                                <div class="flex items-start gap-2">
                                    <QrCode
                                        class="mt-0.5 size-3.5 shrink-0 text-[#296d88]"
                                    />
                                    <span
                                        >Asistencia controlada mediante QR
                                        individual.</span
                                    >
                                </div>
                                <div class="flex items-start gap-2">
                                    <Award
                                        class="mt-0.5 size-3.5 shrink-0 text-amber-600"
                                    />
                                    <span
                                        >Certificado digital con código de
                                        verificación web.</span
                                    >
                                </div>
                                <div class="flex items-start gap-2">
                                    <ShieldCheck
                                        class="mt-0.5 size-3.5 shrink-0 text-blue-600"
                                    />
                                    <span
                                        >Conexión en línea con RENIEC para
                                        validar nombres.</span
                                    >
                                </div>
                            </div>
                        </div>

                        <!-- Columna Derecha (7 cols): Formulario de Matrícula y Validación -->
                        <div class="min-w-0 space-y-5 lg:col-span-7">
                            <!-- Paso 1: Verificación de DNI con RENIEC -->
                            <div
                                class="space-y-2.5 rounded-xl border border-sky-200/90 bg-sky-50/40 p-4 dark:border-[#3484a5]/60 dark:bg-[#153542]/20"
                            >
                                <div
                                    class="flex flex-wrap items-center justify-between gap-1.5"
                                >
                                    <Label
                                        for="dni-input"
                                        class="flex items-center gap-1.5 text-xs font-black text-slate-950 dark:text-white"
                                    >
                                        <IdCard class="size-4 text-[#296d88]" />
                                        <span
                                            >Paso 1: DNI del Participante</span
                                        >
                                        <span
                                            class="text-[#296d88] dark:text-sky-400"
                                            >*</span
                                        >
                                    </Label>
                                    <span
                                        class="rounded bg-[#3484a5] px-2 py-0.5 text-[10px] font-black text-white"
                                    >
                                        RENIEC PERÚ
                                    </span>
                                </div>

                                <div class="flex flex-col gap-2 sm:flex-row">
                                    <Input
                                        id="dni-input"
                                        v-model="dni"
                                        type="text"
                                        inputmode="numeric"
                                        pattern="[0-9]*"
                                        maxlength="8"
                                        placeholder="Ingresa 8 dígitos numéricos"
                                        class="bg-white font-mono text-sm font-bold tracking-wider dark:bg-slate-950"
                                        :disabled="
                                            isSubmitting || dniLookupSuccess
                                        "
                                        @keypress="allowOnlyNumbers"
                                        @input="onDniInput"
                                        @keyup.enter.prevent="lookupDni"
                                    />
                                    <Button
                                        v-if="!dniLookupSuccess"
                                        type="button"
                                        :disabled="
                                            isLookingUpDni || !isDniFormatValid
                                        "
                                        @click="lookupDni"
                                        class="w-full shrink-0 bg-[#3484a5] px-4 text-xs font-black text-white shadow-xs hover:bg-[#153542] sm:w-auto"
                                    >
                                        <Loader2
                                            v-if="isLookingUpDni"
                                            class="mr-1.5 size-3.5 animate-spin"
                                        />
                                        <Search
                                            v-else
                                            class="mr-1.5 size-3.5"
                                        />
                                        Validar RENIEC
                                    </Button>
                                    <Button
                                        v-else
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        @click="resetDni"
                                        class="w-full shrink-0 border-slate-300 text-xs font-bold text-[#3484a5] hover:bg-sky-50 sm:w-auto dark:border-slate-700 dark:text-[#88c0d7] dark:hover:bg-slate-800"
                                    >
                                        <RefreshCw class="mr-1.5 size-3.5" />
                                        Cambiar DNI
                                    </Button>
                                </div>

                                <!-- Estado: Error al buscar DNI -->
                                <div
                                    v-if="dniLookupError"
                                    class="flex flex-col gap-1 pt-1 text-xs font-bold text-[#22596f] dark:text-[#88c0d7]"
                                >
                                    <div class="flex items-center gap-1.5">
                                        <AlertCircle
                                            class="size-4 shrink-0 text-[#296d88]"
                                        />
                                        <span>{{ dniLookupError }}</span>
                                    </div>
                                    <button
                                        type="button"
                                        @click="manualEntry = true"
                                        class="cursor-pointer pl-5 text-left text-xs font-bold text-[#3484a5] underline hover:text-sky-950 dark:text-[#badbe9]"
                                    >
                                        ✍️ Ingresar nombres y apellidos
                                        manualmente para continuar
                                    </button>
                                </div>

                                <!-- Estado: Mensaje cuando aún no se validó -->
                                <div
                                    v-if="!dniLookupSuccess && !dniLookupError"
                                    class="flex flex-col gap-1.5 pt-0.5"
                                >
                                    <div
                                        class="flex items-center gap-1.5 text-[11px] font-medium text-slate-600 dark:text-slate-400"
                                    >
                                        <Info
                                            class="size-3.5 shrink-0 text-slate-500"
                                        />
                                        <span
                                            >Al completar los 8 dígitos se
                                            consultará automáticamente, o pulsa
                                            «Validar RENIEC».</span
                                        >
                                    </div>
                                    <button
                                        type="button"
                                        @click="manualEntry = !manualEntry"
                                        class="cursor-pointer text-left text-[11px] font-bold text-[#3484a5] hover:underline dark:text-[#88c0d7]"
                                    >
                                        {{
                                            manualEntry
                                                ? 'Volver a validación automática RENIEC'
                                                : '¿Problemas con el servicio RENIEC? Habilitar ingreso manual'
                                        }}
                                    </button>
                                </div>

                                <!-- Estado: Éxito en RENIEC (Tarjeta de confirmación) -->
                                <div
                                    v-if="dniLookupSuccess"
                                    class="mt-2 flex items-center gap-3 rounded-xl border border-sky-300 bg-sky-100/90 p-3 dark:border-sky-700 dark:bg-[#153542]/70"
                                >
                                    <div
                                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#3484a5] font-black text-white shadow-xs"
                                    >
                                        <UserCheck
                                            class="size-5 text-amber-300"
                                        />
                                    </div>
                                    <div class="min-w-0 flex-1 text-xs">
                                        <div
                                            class="truncate text-sm font-black text-slate-950 dark:text-white"
                                        >
                                            {{ nombres }} {{ paterno }}
                                            {{ materno }}
                                        </div>
                                        <div
                                            class="mt-0.5 flex items-center gap-1 text-[11px] font-bold text-[#3484a5] dark:text-[#badbe9]"
                                        >
                                            <ShieldCheck
                                                class="size-3.5 shrink-0"
                                            />
                                            <span
                                                >Identidad verificada
                                                exitosamente en la base de datos
                                                nacional.</span
                                            >
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Paso 2: Datos de Identidad -->
                            <div
                                class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900"
                            >
                                <div
                                    class="flex flex-wrap items-center justify-between gap-1.5 border-b pb-2"
                                >
                                    <div
                                        class="flex items-center gap-1.5 text-xs font-black text-slate-950 dark:text-white"
                                    >
                                        <Lock
                                            v-if="dniLookupSuccess"
                                            class="size-3.5 text-[#3484a5]"
                                        />
                                        <UserCheck
                                            v-else
                                            class="size-3.5 text-amber-600"
                                        />
                                        <span>Paso 2: Datos de Identidad</span>
                                    </div>
                                    <span
                                        class="rounded px-2 py-0.5 text-[10px] font-bold"
                                        :class="
                                            dniLookupSuccess
                                                ? 'bg-sky-100 text-[#3484a5] dark:bg-[#153542] dark:text-sky-200'
                                                : manualEntry
                                                  ? 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200'
                                                  : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'
                                        "
                                    >
                                        {{
                                            dniLookupSuccess
                                                ? '🔒 Verificado (RENIEC)'
                                                : manualEntry
                                                  ? '✍️ Ingreso Manual Habilitado'
                                                  : 'Pendiente de DNI'
                                        }}
                                    </span>
                                </div>

                                <div
                                    class="grid grid-cols-1 gap-3 sm:grid-cols-2"
                                >
                                    <div
                                        class="min-w-0 space-y-1 sm:col-span-2"
                                    >
                                        <Label
                                            for="nombres"
                                            class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-xs font-bold text-slate-800 dark:text-slate-200"
                                        >
                                            <span
                                                >Nombres Completos
                                                <span
                                                    class="text-[#296d88] dark:text-sky-400"
                                                    >*</span
                                                ></span
                                            >
                                            <span
                                                v-if="dniLookupSuccess"
                                                class="text-[10px] font-bold text-[#296d88]"
                                                >Oficial RENIEC</span
                                            >
                                            <span
                                                v-else-if="manualEntry"
                                                class="text-[10px] font-bold text-amber-700"
                                                >Ingreso Manual</span
                                            >
                                        </Label>
                                        <div class="relative">
                                            <Input
                                                id="nombres"
                                                v-model="nombres"
                                                type="text"
                                                :readonly="dniLookupSuccess"
                                                :tabindex="
                                                    dniLookupSuccess ? -1 : 0
                                                "
                                                :placeholder="
                                                    dniLookupSuccess
                                                        ? 'Nombres oficiales'
                                                        : manualEntry
                                                          ? 'Ingresa los nombres del participante'
                                                          : 'Pendiente de consulta DNI'
                                                "
                                                :class="[
                                                    'pr-8 text-xs font-bold',
                                                    dniLookupSuccess
                                                        ? 'cursor-not-allowed border-slate-300 bg-slate-100/90 text-slate-900 dark:border-slate-700 dark:bg-slate-950/80 dark:text-white'
                                                        : 'border-slate-300 bg-white text-slate-900 focus:ring-2 focus:ring-[#3484a5] dark:border-slate-700 dark:bg-slate-950 dark:text-white',
                                                ]"
                                            />
                                            <Lock
                                                v-if="dniLookupSuccess"
                                                class="pointer-events-none absolute top-1/2 right-2.5 size-3.5 -translate-y-1/2 text-slate-400"
                                            />
                                        </div>
                                    </div>

                                    <div class="min-w-0 space-y-1">
                                        <Label
                                            for="paterno"
                                            class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-xs font-bold text-slate-800 dark:text-slate-200"
                                        >
                                            <span
                                                >Apellido Paterno
                                                <span
                                                    class="text-[#296d88] dark:text-sky-400"
                                                    >*</span
                                                ></span
                                            >
                                            <span
                                                v-if="manualEntry"
                                                class="text-[10px] font-bold text-amber-700"
                                                >Manual</span
                                            >
                                        </Label>
                                        <div class="relative">
                                            <Input
                                                id="paterno"
                                                v-model="paterno"
                                                type="text"
                                                :readonly="dniLookupSuccess"
                                                :tabindex="
                                                    dniLookupSuccess ? -1 : 0
                                                "
                                                :placeholder="
                                                    dniLookupSuccess
                                                        ? 'Apellido paterno'
                                                        : manualEntry
                                                          ? 'Primer apellido'
                                                          : 'Pendiente de DNI'
                                                "
                                                :class="[
                                                    'pr-8 text-xs font-bold',
                                                    dniLookupSuccess
                                                        ? 'cursor-not-allowed border-slate-300 bg-slate-100/90 text-slate-900 dark:border-slate-700 dark:bg-slate-950/80 dark:text-white'
                                                        : 'border-slate-300 bg-white text-slate-900 focus:ring-2 focus:ring-[#3484a5] dark:border-slate-700 dark:bg-slate-950 dark:text-white',
                                                ]"
                                            />
                                            <Lock
                                                v-if="dniLookupSuccess"
                                                class="pointer-events-none absolute top-1/2 right-2.5 size-3.5 -translate-y-1/2 text-slate-400"
                                            />
                                        </div>
                                    </div>

                                    <div class="min-w-0 space-y-1">
                                        <Label
                                            for="materno"
                                            class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-xs font-bold text-slate-800 dark:text-slate-200"
                                        >
                                            <span>Apellido Materno</span>
                                            <span
                                                v-if="manualEntry"
                                                class="text-[10px] font-normal text-slate-500"
                                                >Opcional</span
                                            >
                                        </Label>
                                        <div class="relative">
                                            <Input
                                                id="materno"
                                                v-model="materno"
                                                type="text"
                                                :readonly="dniLookupSuccess"
                                                :tabindex="
                                                    dniLookupSuccess ? -1 : 0
                                                "
                                                :placeholder="
                                                    dniLookupSuccess
                                                        ? 'Apellido materno'
                                                        : manualEntry
                                                          ? 'Segundo apellido'
                                                          : 'Pendiente de DNI'
                                                "
                                                :class="[
                                                    'pr-8 text-xs font-bold',
                                                    dniLookupSuccess
                                                        ? 'cursor-not-allowed border-slate-300 bg-slate-100/90 text-slate-900 dark:border-slate-700 dark:bg-slate-950/80 dark:text-white'
                                                        : 'border-slate-300 bg-white text-slate-900 focus:ring-2 focus:ring-[#3484a5] dark:border-slate-700 dark:bg-slate-950 dark:text-white',
                                                ]"
                                            />
                                            <Lock
                                                v-if="dniLookupSuccess"
                                                class="pointer-events-none absolute top-1/2 right-2.5 size-3.5 -translate-y-1/2 text-slate-400"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Paso 3: Datos de Contacto (EDITABLES) -->
                            <div
                                class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900"
                            >
                                <div
                                    class="flex items-center gap-1.5 border-b pb-2 text-xs font-black text-slate-950 dark:text-white"
                                >
                                    <Mail class="size-3.5 text-[#3484a5]" />
                                    <span>Paso 3: Información de Contacto</span>
                                </div>

                                <div
                                    class="grid grid-cols-1 gap-3 sm:grid-cols-2"
                                >
                                    <div
                                        class="min-w-0 space-y-1 sm:col-span-2"
                                    >
                                        <Label
                                            for="email"
                                            class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-xs font-bold text-slate-800 dark:text-slate-200"
                                        >
                                            <span
                                                class="flex items-center gap-1"
                                            >
                                                <Mail
                                                    class="size-3 text-[#296d88]"
                                                />
                                                Correo Electrónico
                                                <span
                                                    class="text-[#296d88] dark:text-sky-400"
                                                    >*</span
                                                >
                                            </span>
                                            <span
                                                class="text-[10px] font-normal text-slate-500"
                                                >Para envío de confirmación y
                                                diplomas</span
                                            >
                                        </Label>
                                        <Input
                                            id="email"
                                            v-model="email"
                                            type="email"
                                            placeholder="ejemplo@correo.com"
                                            class="text-xs font-medium text-slate-900 dark:text-white"
                                            :class="{
                                                'border-red-500 ring-red-500/20':
                                                    email && !isEmailValid,
                                            }"
                                            required
                                        />
                                        <span
                                            v-if="email && !isEmailValid"
                                            class="text-[11px] font-bold text-red-600 dark:text-red-400"
                                        >
                                            Ingrese un correo válido con formato
                                            usuario@dominio.com
                                        </span>
                                    </div>

                                    <div
                                        class="min-w-0 space-y-1 sm:col-span-2"
                                    >
                                        <Label
                                            for="phone"
                                            class="flex items-center gap-1 text-xs font-bold text-slate-800 dark:text-slate-200"
                                        >
                                            <Phone
                                                class="size-3 text-[#296d88]"
                                            />
                                            <span
                                                >Celular / WhatsApp (Perú)</span
                                            >
                                        </Label>
                                        <Input
                                            id="phone"
                                            v-model="phone"
                                            type="tel"
                                            inputmode="numeric"
                                            pattern="[0-9]*"
                                            maxlength="9"
                                            placeholder="9XXXXXXXX (9 dígitos numéricos)"
                                            class="font-mono text-xs font-medium text-slate-900 dark:text-white"
                                            :class="{
                                                'border-red-500 ring-red-500/20':
                                                    phone && !isPhoneValid,
                                            }"
                                            @keypress="allowOnlyNumbers"
                                            @input="onPhoneInput"
                                        />
                                        <span
                                            v-if="phone && !isPhoneValid"
                                            class="text-[11px] font-bold text-red-600 dark:text-red-400"
                                        >
                                            El número de celular debe contener 9
                                            dígitos numéricos e iniciar con 9.
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Paso 4: Datos del Servidor Municipal (MDSJ • SERVIR) -->
                            <div
                                class="space-y-3 rounded-xl border border-sky-200 bg-sky-50/50 p-4 dark:border-sky-900/60 dark:bg-[#153542]/40"
                            >
                                <div
                                    class="flex items-center gap-1.5 border-b border-sky-200 pb-2 text-xs font-black text-sky-950 dark:border-sky-800 dark:text-sky-200"
                                >
                                    <Building2
                                        class="size-3.5 text-[#3484a5]"
                                    />
                                    <span
                                        >Paso 4: Clasificación Municipal (MDSJ •
                                        SERVIR)</span
                                    >
                                </div>

                                <div
                                    class="grid grid-cols-1 gap-3 sm:grid-cols-2"
                                >
                                    <div
                                        class="min-w-0 space-y-1 sm:col-span-2"
                                    >
                                        <Label
                                            for="org_unit"
                                            class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5 text-xs font-bold text-slate-800 dark:text-slate-200"
                                        >
                                            <span
                                                >Unidad Orgánica / Área
                                                Municipal</span
                                            >
                                            <span
                                                class="text-[10px] font-normal text-slate-500"
                                                >Plan de Desarrollo de
                                                Personas</span
                                            >
                                        </Label>
                                        <Select v-model="organizationalUnit">
                                            <SelectTrigger
                                                id="org_unit"
                                                class="w-full min-w-0 cursor-pointer overflow-hidden rounded-md border-slate-300 bg-white text-xs font-bold text-slate-900 focus-visible:border-[#3484a5] dark:border-slate-700 dark:bg-slate-950 dark:text-white"
                                            >
                                                <SelectValue
                                                    placeholder="Seleccionar..."
                                                />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem
                                                    v-for="unit in unitOptions"
                                                    :key="unit.value"
                                                    :value="unit.value"
                                                    class="text-xs font-bold"
                                                >
                                                    {{ unit.label }}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>

                                    <div class="min-w-0 space-y-1">
                                        <Label
                                            for="pos"
                                            class="text-xs font-bold text-slate-800 dark:text-slate-200"
                                        >
                                            Cargo / Puesto del Servidor
                                        </Label>
                                        <Input
                                            id="pos"
                                            v-model="position"
                                            type="text"
                                            placeholder="Ej. Especialista TI, Inspector SOMA..."
                                            class="text-xs font-medium text-slate-900 dark:text-white"
                                        />
                                    </div>

                                    <div class="min-w-0 space-y-1">
                                        <Label
                                            for="regime"
                                            class="text-xs font-bold text-slate-800 dark:text-slate-200"
                                        >
                                            Régimen Laboral
                                        </Label>
                                        <Select v-model="employmentRegime">
                                            <SelectTrigger
                                                id="regime"
                                                class="w-full min-w-0 cursor-pointer overflow-hidden rounded-md border-slate-300 bg-white text-xs font-bold text-slate-900 focus-visible:border-[#3484a5] dark:border-slate-700 dark:bg-slate-950 dark:text-white"
                                            >
                                                <SelectValue
                                                    placeholder="Seleccionar..."
                                                />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem
                                                    v-for="r in EMPLOYMENT_REGIMES"
                                                    :key="r"
                                                    :value="r"
                                                    class="text-xs font-bold"
                                                >
                                                    {{ r }}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>
                                </div>
                            </div>

                            <!-- Declaración Jurada Obligatoria -->
                            <div
                                class="rounded-xl border bg-slate-50 p-3 transition-colors dark:bg-slate-900/60"
                                :class="
                                    !termsAccepted
                                        ? 'border-amber-300 bg-amber-50/50 dark:border-amber-800 dark:bg-amber-950/20'
                                        : 'border-slate-200 dark:border-slate-800'
                                "
                            >
                                <label
                                    class="flex cursor-pointer items-start gap-3 text-xs text-slate-800 select-none dark:text-slate-200"
                                >
                                    <input
                                        type="checkbox"
                                        v-model="termsAccepted"
                                        class="mt-0.5 size-4 shrink-0 cursor-pointer rounded border-slate-300 text-[#3484a5] accent-[#3484a5] focus:ring-2 focus:ring-[#3484a5]/30"
                                    />
                                    <span class="leading-relaxed font-medium">
                                        Declaro bajo juramento que los datos de
                                        DNI y contacto son legítimos y acepto
                                        participar cumpliendo con la asistencia
                                        por código QR y evaluaciones de la
                                        capacitación.
                                    </span>
                                </label>
                            </div>

                            <!-- Banner de Error antes de enviar si existe -->
                            <div
                                v-if="submitError"
                                class="flex animate-in items-start gap-2.5 rounded-xl border border-red-300 bg-red-50 p-3 text-xs font-bold text-red-900 fade-in dark:border-red-900 dark:bg-red-950/60 dark:text-red-200"
                            >
                                <AlertCircle
                                    class="mt-0.5 size-4 shrink-0 text-red-600 dark:text-red-400"
                                />
                                <span>{{ submitError }}</span>
                            </div>

                            <p
                                v-if="!canSubmit && !isSubmitting"
                                class="text-right text-[11px] font-medium text-amber-800 dark:text-amber-300"
                            >
                                Completa DNI validado, nombres, correo válido y
                                acepta la declaración jurada para continuar.
                            </p>

                            <!-- Botones de Acción -->
                            <div
                                class="flex flex-col-reverse items-center justify-end gap-3 pt-2 sm:flex-row"
                            >
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="default"
                                    @click="closeModal"
                                    :disabled="isSubmitting"
                                    class="w-full border-slate-300 text-xs font-bold sm:w-auto"
                                >
                                    Cancelar
                                </Button>
                                <Button
                                    type="submit"
                                    size="default"
                                    :class="[
                                        'h-auto min-h-10 w-full cursor-pointer px-4 py-2.5 text-center text-xs font-black whitespace-normal shadow-md disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto sm:px-6',
                                        BOTONES_TEMA.primario,
                                    ]"
                                    :disabled="!canSubmit || isSubmitting"
                                >
                                    <Loader2
                                        v-if="isSubmitting"
                                        class="mr-2 size-4 shrink-0 animate-spin"
                                    />
                                    <CheckCircle2
                                        v-else
                                        class="mr-2 size-4 shrink-0"
                                    />
                                    Confirmar Inscripción Oficial
                                </Button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </DialogContent>
    </Dialog>
</template>
