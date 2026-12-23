<script setup lang="ts">
import {
    ref,
    computed,
    onMounted,
    nextTick,
    defineAsyncComponent,
    watch,
} from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Award,
    Search,
    Loader2,
    Calendar,
    Clock,
    CheckCircle2,
    Download,
    Building2,
    AlertCircle,
    Printer,
    FileCheck,
    Copy,
    Check,
    ShieldCheck,
    ArrowLeft,
    Eye,
    QrCode,
    ExternalLink,
    BookOpen,
    Share2,
    ZoomIn,
    ZoomOut,
    RotateCcw,
    Layers,
    X,
    FileSearch,
    BadgeCheck,
    GraduationCap,
    Lock,
    HelpCircle,
    Info,
} from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import VerificadorIntegridadPdf from '@/components/VerificadorIntegridadPdf.vue';

const DialogoDiplomaCertificado = defineAsyncComponent(
    () => import('@/components/certificados/DialogoDiplomaCertificado.vue'),
);
import { copyToClipboard } from '@/lib/clipboard';
import { notify } from '@/lib/notify';
import {
    permitirTeclasNumericas,
    soloDigitos,
    formatearRangoFechas,
    formatearHoras,
} from '@/lib/formateadores';
import type { BreadcrumbItem } from '@/types';
import {
    type RegistroCertificado,
    imprimirCertificado,
} from '@/lib/plantillaCertificado';

export type { RegistroCertificado };

const props = defineProps<{
    dni_inicial?: string;
    codigo_inicial?: string;
    firma_inicial?: string;
    showModalOnLoad?: boolean;
}>();

const page = usePage();
const authUser = computed(() => (page.props.auth as any)?.user);

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    {
        title: authUser.value ? 'Panel Principal' : 'Portal Principal',
        href: authUser.value ? '/panel' : '/',
    },
    { title: 'Validación de Certificados', href: '/certificados' },
]);

// Pestaña principal: 'search' para consulta de certificados | 'pdf' para validación de archivo PDF
const activeTab = ref<'search' | 'pdf'>('search');

// Modalidad de consulta: 'dni' (Documento 8 dígitos) o 'code' (Código alfanumérico de certificado)
const searchMode = ref<'dni' | 'code'>(props.codigo_inicial ? 'code' : 'dni');
const queryInput = ref(props.codigo_inicial || props.dni_inicial || '');

const loading = ref(false);
const searched = ref(false);
const error = ref<string | null>(null);
const studentName = ref<string | null>(null);
const records = ref<RegistroCertificado[]>([]);
const currentQrSig = ref(props.firma_inicial || '');

// Modal de Vista Previa del Diploma de Estudio
const selectedCert = ref<RegistroCertificado | null>(null);
const isCertModalOpen = ref(false);
const hasOpenedCertModal = ref(false);
const isVerifiedByQr = ref(false);
const copiedCodeMap = ref<Record<string, boolean>>({});

watch(isCertModalOpen, (open) => {
    if (open) {
        hasOpenedCertModal.value = true;
    }
});

function setSearchMode(mode: 'dni' | 'code') {
    if (searchMode.value === mode) return;
    searchMode.value = mode;
    error.value = null;
    queryInput.value = '';
    currentQrSig.value = '';
    searched.value = false;
    records.value = [];
    studentName.value = null;
}

function allowOnlyNumbers(e: KeyboardEvent) {
    if (searchMode.value !== 'dni') return;
    permitirTeclasNumericas(e);
}

function onQueryInput(e: Event) {
    const target = e.target as HTMLInputElement;
    if (searchMode.value === 'dni') {
        const sanitized = soloDigitos(target.value, 8);
        if (target.value !== sanitized) {
            target.value = sanitized;
        }
        queryInput.value = sanitized;
    } else {
        queryInput.value = target.value.trim();
    }
    if (error.value) error.value = null;
}

async function performSearch(
    overrideQuery?: string,
    overrideMode?: 'dni' | 'code',
    overrideSig?: string,
) {
    const mode = overrideMode || searchMode.value;
    const rawVal = (
        overrideQuery !== undefined ? overrideQuery : queryInput.value
    ).trim();

    if (!rawVal) {
        error.value =
            mode === 'dni'
                ? 'Ingrese un número de DNI de 8 dígitos para consultar.'
                : 'Ingrese el código de verificación del certificado (ej. CERT-2026-XXXX).';
        return;
    }

    if (mode === 'dni' && !/^\d{8}$/.test(rawVal)) {
        error.value = 'El DNI debe contener exactamente 8 dígitos numéricos.';
        return;
    }

    loading.value = true;
    error.value = null;
    records.value = [];
    searched.value = true;

    try {
        const queryParams = new URLSearchParams();
        if (mode === 'dni') {
            queryParams.set('dni', rawVal);
        } else {
            queryParams.set('codigo', rawVal);
            const sigVal = (
                overrideSig !== undefined ? overrideSig : currentQrSig.value
            ).trim();
            if (sigVal) {
                queryParams.set('sig', sigVal);
            }
        }

        const response = await fetch(
            `/api/certificados/consultar?${queryParams.toString()}`,
            {
                headers: {
                    Accept: 'application/json',
                },
            },
        );

        let data: Record<string, any> = {};
        try {
            data = await response.json();
        } catch {
            data = {
                exito: false,
                mensaje:
                    response.status === 429
                        ? 'Demasiadas consultas en poco tiempo. Espere un minuto e intente nuevamente.'
                        : 'Respuesta inesperada del servidor al verificar el certificado.',
            };
        }

        if (response.ok && (data.exito ?? data.success)) {
            records.value = data.registros || data.records || [];
            studentName.value =
                data.nombre_estudiante ||
                (records.value[0]?.nombre_estudiante ?? null);

            if (records.value.length > 0) {
                if (mode === 'code') {
                    const matched =
                        records.value.find(
                            (r) =>
                                r.codigo_certificado.toLowerCase() ===
                                rawVal.toLowerCase(),
                        ) || records.value[0];
                    selectedCert.value = matched;
                    isVerifiedByQr.value = true;
                    isCertModalOpen.value = true;
                    notify.success(
                        'Certificado Verificado con Éxito',
                        `Acreditado a nombre de ${matched.nombre_estudiante}`,
                        3000,
                    );
                } else {
                    notify.success(
                        'Certificados Encontrados',
                        `Se encontraron ${records.value.length} diploma(s) oficial(es)`,
                        2000,
                    );
                }
            } else {
                studentName.value = null;
                notify.warning(
                    'Sin registros oficiales',
                    mode === 'dni'
                        ? 'No se encontraron certificados para el DNI consultado.'
                        : 'No se encontró ningún certificado con el código ingresado.',
                    3000,
                );
            }
        } else {
            error.value =
                data.mensaje ||
                data.message ||
                'No se encontraron registros para la consulta solicitada.';
            notify.error(
                'Búsqueda sin resultados',
                error.value || 'Intente nuevamente.',
                3000,
            );
        }
    } catch {
        error.value =
            'Error al conectarse con el servidor de validación. Intente nuevamente.';
        notify.error(
            'Error de conexión',
            error.value || 'Intente nuevamente.',
            3000,
        );
    } finally {
        loading.value = false;
    }
}

function resetSearch(): void {
    queryInput.value = '';
    error.value = null;
    records.value = [];
    searched.value = false;
    studentName.value = null;
    nextTick(() => {
        const input = document.getElementById(
            'cert-search-input',
        ) as HTMLInputElement | null;
        if (input) input.focus();
    });
}

function openCertificatePreview(record: RegistroCertificado) {
    selectedCert.value = record;
    isVerifiedByQr.value = false;
    isCertModalOpen.value = true;
}

async function copyVerificationCode(code: string) {
    const ok = await copyToClipboard(code);
    if (ok) {
        copiedCodeMap.value[code] = true;
        setTimeout(() => {
            copiedCodeMap.value[code] = false;
        }, 2000);
    }
}

onMounted(() => {
    const params = new URLSearchParams(window.location.search);
    const codeParam = params.get('code') || props.codigo_inicial;
    const sigParam = params.get('sig') || props.firma_inicial || '';
    const dniParam = params.get('dni') || props.dni_inicial;

    if (codeParam && codeParam.trim()) {
        searchMode.value = 'code';
        queryInput.value = codeParam.trim();
        currentQrSig.value = sigParam.trim();
        performSearch(codeParam.trim(), 'code', sigParam.trim());
    } else if (dniParam && /^\d{8}$/.test(dniParam.trim())) {
        searchMode.value = 'dni';
        queryInput.value = dniParam.trim();
        performSearch(dniParam.trim(), 'dni');
    }
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Validación Oficial de Certificados - SIGC-MDSJ" />

        <div
            class="mx-auto w-full max-w-7xl min-w-0 space-y-8 overflow-x-clip px-4 py-6 sm:px-6 sm:py-8 lg:px-8"
        >
            <!-- HEADER DE SECCIÓN ACADÉMICA INSTITUCIONAL -->
            <div
                class="flex flex-col justify-between gap-4 border-b border-slate-200/90 pb-5 sm:flex-row sm:items-center dark:border-slate-800"
            >
                <div class="min-w-0 space-y-1">
                    <div class="flex min-w-0 items-center gap-3">
                        <div
                            class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-[#1a6b8a] text-white shadow-md ring-1 ring-[#1a6b8a]/30 dark:bg-[#1a6b8a]"
                        >
                            <Award class="size-6 text-amber-300" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1
                                    class="text-xl font-black tracking-tight break-words text-slate-950 sm:text-2xl dark:text-white"
                                >
                                    Consulta y Validación de Certificados
                                </h1>
                                <Badge
                                    class="hidden border-amber-300 bg-amber-50 text-[10px] font-black text-amber-900 sm:inline-flex dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-200"
                                >
                                    <ShieldCheck
                                        class="mr-1 size-3 text-amber-600"
                                    />
                                    Fe Pública Oficial
                                </Badge>
                            </div>
                            <p
                                class="text-xs font-medium text-slate-600 sm:text-sm dark:text-slate-400"
                            >
                                Acreditación oficial institucional, diplomas con
                                firma digital y verificación criptográfica
                                SHA-256.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <Button
                        as-child
                        variant="outline"
                        size="sm"
                        class="cursor-pointer border-slate-300 text-xs font-bold hover:border-[#1a6b8a] hover:text-[#1a6b8a] dark:border-slate-700 dark:hover:text-sky-300"
                    >
                        <Link :href="authUser ? '/panel' : '/'">
                            <ArrowLeft
                                class="mr-1 size-3.5 text-slate-600 dark:text-slate-400"
                            />
                            {{
                                authUser
                                    ? 'Volver al Panel'
                                    : 'Portal Principal'
                            }}
                        </Link>
                    </Button>
                </div>
            </div>

            <!-- SELECTOR DE MODALIDAD (TABS RESPONSIVE) -->
            <div
                class="mx-auto flex w-full max-w-xl items-center justify-center px-1"
            >
                <div
                    class="grid w-full grid-cols-2 gap-1 rounded-xl border border-slate-200 bg-slate-100 p-1 shadow-xs dark:border-slate-800 dark:bg-slate-900"
                >
                    <button
                        type="button"
                        @click="activeTab = 'search'"
                        class="flex min-w-0 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-2.5 py-2 text-center text-xs font-black transition-all sm:gap-2 sm:px-5"
                        :class="
                            activeTab === 'search'
                                ? 'bg-[#1a6b8a] text-white shadow-sm'
                                : 'text-slate-700 hover:text-[#1a6b8a] dark:text-slate-300 dark:hover:text-sky-300'
                        "
                    >
                        <Search class="size-3.5 shrink-0" />
                        <span class="truncate sm:hidden">Por DNI / Código</span>
                        <span class="hidden truncate sm:inline"
                            >Búsqueda de Certificados</span
                        >
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'pdf'"
                        class="flex min-w-0 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-2.5 py-2 text-center text-xs font-black transition-all sm:gap-2 sm:px-5"
                        :class="
                            activeTab === 'pdf'
                                ? 'bg-[#1a6b8a] text-white shadow-sm'
                                : 'text-slate-700 hover:text-[#1a6b8a] dark:text-slate-300 dark:hover:text-sky-300'
                        "
                    >
                        <FileCheck
                            class="size-3.5 shrink-0"
                            :class="
                                activeTab === 'pdf'
                                    ? 'text-amber-300'
                                    : 'text-amber-500'
                            "
                        />
                        <span class="truncate sm:hidden">Validar PDF</span>
                        <span class="hidden truncate sm:inline"
                            >Comprobador PDF (SHA-256)</span
                        >
                    </button>
                </div>
            </div>

            <!-- PESTAÑA 1: CONSULTA DE CERTIFICADOS OFICIALES -->
            <div v-if="activeTab === 'search'" class="space-y-8">
                <!-- FORMULARIO EN LAYOUT DE 2 COLUMNAS BALANCEADO (SI NO HA BUSCADO O PARA NUEVA CONSULTA) -->
                <div
                    v-if="!searched"
                    class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12"
                >
                    <!-- COLUMNA PRINCIPAL (7 cols): Búsqueda por DNI / Código Oficial -->
                    <div class="min-w-0 space-y-5 lg:col-span-7">
                        <Card
                            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
                        >
                            <CardHeader
                                class="border-b border-slate-100 bg-slate-50/70 p-5 pb-4 sm:p-6 sm:pb-4 dark:border-slate-800 dark:bg-slate-900/90"
                            >
                                <div
                                    class="flex flex-col items-start justify-between gap-3.5 xl:flex-row xl:items-center"
                                >
                                    <div class="min-w-0">
                                        <div
                                            class="flex items-center gap-1.5 text-[11px] font-black tracking-wider text-[#1a6b8a] uppercase dark:text-sky-400"
                                        >
                                            <BadgeCheck
                                                class="size-4 shrink-0 text-[#1a6b8a] dark:text-sky-400"
                                            />
                                            <span class="min-w-0 break-words"
                                                >Padrón Oficial de Fe Pública •
                                                SIGC-MDSJ</span
                                            >
                                        </div>
                                        <CardTitle
                                            class="mt-1 text-base font-black text-slate-950 sm:text-lg dark:text-white"
                                        >
                                            Consultar Certificados y Diplomas
                                            Oficiales
                                        </CardTitle>
                                        <CardDescription
                                            class="text-xs font-medium text-slate-600 dark:text-slate-400"
                                        >
                                            {{
                                                searchMode === 'dni'
                                                    ? 'Ingrese el número de DNI para consultar las acreditaciones emitidas al participante.'
                                                    : 'Ingrese el código de verificación único para validar la autenticidad e inmutabilidad del diploma.'
                                            }}
                                        </CardDescription>
                                    </div>

                                    <!-- Selector de Modo de Búsqueda (Pills Limpias) -->
                                    <div
                                        class="grid w-full shrink-0 grid-cols-2 rounded-xl border border-slate-200 bg-slate-100 p-1 shadow-2xs sm:inline-flex sm:w-auto dark:border-slate-700 dark:bg-slate-800"
                                    >
                                        <button
                                            type="button"
                                            @click="setSearchMode('dni')"
                                            class="min-w-0 cursor-pointer truncate rounded-lg px-2.5 py-1.5 text-[11px] font-bold transition-all sm:px-3 sm:text-xs"
                                            :class="
                                                searchMode === 'dni'
                                                    ? 'bg-white font-black text-slate-950 shadow-xs dark:bg-slate-900 dark:text-white'
                                                    : 'text-slate-600 hover:text-slate-950 dark:text-slate-400 dark:hover:text-white'
                                            "
                                        >
                                            Por DNI (8 dígitos)
                                        </button>
                                        <button
                                            type="button"
                                            @click="setSearchMode('code')"
                                            class="min-w-0 cursor-pointer truncate rounded-lg px-2.5 py-1.5 text-[11px] font-bold transition-all sm:px-3 sm:text-xs"
                                            :class="
                                                searchMode === 'code'
                                                    ? 'bg-white font-black text-slate-950 shadow-xs dark:bg-slate-900 dark:text-white'
                                                    : 'text-slate-600 hover:text-slate-950 dark:text-slate-400 dark:hover:text-white'
                                            "
                                        >
                                            Por Código Oficial
                                        </button>
                                    </div>
                                </div>
                            </CardHeader>

                            <CardContent class="space-y-4 p-5 sm:p-6">
                                <form
                                    @submit.prevent="performSearch()"
                                    class="flex flex-col gap-3 sm:flex-row"
                                >
                                    <div class="relative flex-1">
                                        <Search
                                            class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400"
                                        />
                                        <input
                                            id="cert-search-input"
                                            v-model="queryInput"
                                            @input="onQueryInput"
                                            @keypress="allowOnlyNumbers"
                                            type="text"
                                            :inputmode="
                                                searchMode === 'dni'
                                                    ? 'numeric'
                                                    : 'text'
                                            "
                                            :pattern="
                                                searchMode === 'dni'
                                                    ? '[0-9]*'
                                                    : undefined
                                            "
                                            :maxlength="
                                                searchMode === 'dni' ? 8 : 40
                                            "
                                            :placeholder="
                                                searchMode === 'dni'
                                                    ? 'Ingrese número de DNI (8 dígitos)'
                                                    : 'Ej: CERT-2026-UNSAAC-001-0001'
                                            "
                                            class="h-12 w-full rounded-xl border border-slate-300 bg-white pr-14 pl-10 text-sm font-bold tracking-normal text-slate-950 shadow-2xs transition-all placeholder:font-normal placeholder:text-slate-400 focus:border-[#1a6b8a] focus:ring-2 focus:ring-[#1a6b8a]/20 focus:outline-hidden disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-950 dark:text-white"
                                            :class="
                                                searchMode === 'dni'
                                                    ? 'font-mono tracking-widest'
                                                    : ''
                                            "
                                            :disabled="loading"
                                            autofocus
                                        />
                                        <div
                                            v-if="searchMode === 'dni'"
                                            class="pointer-events-none absolute top-1/2 right-3.5 -translate-y-1/2 font-mono text-[11px] font-bold text-slate-400"
                                        >
                                            {{ queryInput.length }}/8
                                        </div>
                                    </div>

                                    <Button
                                        type="submit"
                                        :disabled="
                                            loading ||
                                            !queryInput.trim() ||
                                            (searchMode === 'dni' &&
                                                queryInput.length !== 8)
                                        "
                                        class="h-12 shrink-0 cursor-pointer bg-[#059669] px-6 text-xs font-bold text-white shadow-md shadow-emerald-700/20 transition-all hover:bg-[#047857] disabled:cursor-not-allowed disabled:border disabled:border-slate-300 disabled:bg-slate-200 disabled:text-slate-600 sm:text-sm dark:bg-[#059669] dark:hover:bg-[#047857] dark:disabled:border-slate-700 dark:disabled:bg-slate-800/90 dark:disabled:text-slate-300"
                                    >
                                        <Loader2
                                            v-if="loading"
                                            class="mr-2 size-4 animate-spin"
                                        />
                                        <ShieldCheck
                                            v-else
                                            class="mr-2 size-4 text-emerald-200"
                                        />
                                        <span>{{
                                            searchMode === 'dni'
                                                ? 'Consultar Certificados'
                                                : 'Validar Código'
                                        }}</span>
                                    </Button>
                                </form>

                                <div
                                    v-if="error"
                                    class="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs font-bold text-rose-950 dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-200"
                                >
                                    <AlertCircle
                                        class="size-4 shrink-0 text-rose-600 dark:text-rose-400"
                                    />
                                    <span>{{ error }}</span>
                                </div>

                                <div
                                    class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 p-3.5 text-xs text-slate-600 dark:border-slate-800 dark:bg-slate-950/40 dark:text-slate-400"
                                >
                                    <div
                                        class="flex items-center gap-2 font-bold text-slate-800 dark:text-slate-200"
                                    >
                                        <Info
                                            class="size-4 text-[#1a6b8a] dark:text-sky-400"
                                        />
                                        <span
                                            >Verificación Directa mediante
                                            QR</span
                                        >
                                    </div>
                                    <p
                                        class="mt-1 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400"
                                    >
                                        Cada diploma emitido por la
                                        Municipalidad Distrital de San Jerónimo
                                        cuenta con un código QR único para
                                        validación inmediata sin intermediarios.
                                    </p>
                                </div>
                            </CardContent>
                        </Card>
                    </div>

                    <!-- COLUMNA LATERAL (5 cols): Respaldo y Garantías Institucionales MDSJ -->
                    <div class="min-w-0 space-y-4 lg:col-span-5">
                        <Card
                            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900"
                        >
                            <CardHeader
                                class="border-b border-slate-100 pb-3 dark:border-slate-800"
                            >
                                <div class="flex items-center gap-2.5">
                                    <div
                                        class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-[#1a6b8a] dark:bg-sky-950/80 dark:text-sky-300"
                                    >
                                        <ShieldCheck class="size-4.5" />
                                    </div>
                                    <div>
                                        <CardTitle
                                            class="text-sm font-bold text-slate-950 dark:text-white"
                                        >
                                            Garantía de Autenticidad MDSJ
                                        </CardTitle>
                                        <p
                                            class="text-[11px] text-slate-500 dark:text-slate-400"
                                        >
                                            Fe Pública y Validez Institucional
                                        </p>
                                    </div>
                                </div>
                            </CardHeader>
                            <CardContent class="space-y-3.5 p-4 text-xs">
                                <div class="flex items-start gap-3">
                                    <div
                                        class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-md bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300"
                                    >
                                        <CheckCircle2 class="size-4" />
                                    </div>
                                    <div>
                                        <div
                                            class="font-bold text-slate-900 dark:text-slate-100"
                                        >
                                            Validación RENIEC en Tiempo Real
                                        </div>
                                        <p
                                            class="text-[11px] leading-relaxed text-slate-600 dark:text-slate-400"
                                        >
                                            Se cotejan los datos de identidad
                                            con el padrón oficial civil.
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-start gap-3">
                                    <div
                                        class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-md bg-sky-100 text-[#1a6b8a] dark:bg-sky-950/60 dark:text-sky-300"
                                    >
                                        <Lock class="size-4" />
                                    </div>
                                    <div>
                                        <div
                                            class="font-bold text-slate-900 dark:text-slate-100"
                                        >
                                            Criptografía SHA-256 Inmutable
                                        </div>
                                        <p
                                            class="text-[11px] leading-relaxed text-slate-600 dark:text-slate-400"
                                        >
                                            Cada diploma posee un hash
                                            criptográfico único que impide su
                                            adulteración.
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-start gap-3">
                                    <div
                                        class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-md bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300"
                                    >
                                        <QrCode class="size-4" />
                                    </div>
                                    <div>
                                        <div
                                            class="font-bold text-slate-900 dark:text-slate-100"
                                        >
                                            Código QR de Fe Pública
                                        </div>
                                        <p
                                            class="text-[11px] leading-relaxed text-slate-600 dark:text-slate-400"
                                        >
                                            Escaneable desde smartphones para
                                            verificar nota, horas y docente
                                            responsable.
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-start gap-3">
                                    <div
                                        class="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-md bg-indigo-100 text-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-300"
                                    >
                                        <Building2 class="size-4" />
                                    </div>
                                    <div>
                                        <div
                                            class="font-bold text-slate-900 dark:text-slate-100"
                                        >
                                            Reconocimiento Municipal y Legal
                                        </div>
                                        <p
                                            class="text-[11px] leading-relaxed text-slate-600 dark:text-slate-400"
                                        >
                                            Expedido por la Municipalidad
                                            Distrital de San Jerónimo con valor
                                            curricular oficial.
                                        </p>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        <div
                            class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div
                                class="flex items-center gap-2 text-xs font-bold text-slate-800 dark:text-slate-200"
                            >
                                <HelpCircle class="size-4 text-slate-400" />
                                <span
                                    >¿Necesitas asistencia con tu
                                    certificado?</span
                                >
                            </div>
                            <p
                                class="mt-1 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400"
                            >
                                Comunícate con la Gerencia de Desarrollo Social
                                o acércate a la sede de la Municipalidad
                                Distrital de San Jerónimo.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- ESTADO DE CARGA -->
                <div
                    v-if="loading"
                    class="mx-auto max-w-3xl space-y-3 py-10 text-center"
                >
                    <Loader2
                        class="mx-auto size-9 animate-spin text-[#1a6b8a] dark:text-sky-400"
                    />
                    <p
                        class="text-xs font-bold text-slate-700 sm:text-sm dark:text-slate-300"
                    >
                        Consultando registro oficial de acreditación
                        institucional...
                    </p>
                </div>

                <!-- RESULTADOS DE CONSULTA -->
                <div v-else-if="searched" class="w-full space-y-6">
                    <template v-if="records.length > 0">
                        <!-- TARJETA DEL TITULAR ACREDITADO (PROPORCIONES PERFECTAS A ANCHO COMPLETO) -->
                        <div
                            class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:p-6 dark:border-slate-800 dark:bg-slate-900"
                        >
                            <div class="flex min-w-0 items-center gap-3.5">
                                <div
                                    class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-[#1a6b8a] text-white shadow-sm ring-1 ring-[#1a6b8a]/30 dark:bg-[#1a6b8a]"
                                >
                                    <GraduationCap
                                        class="size-6 text-amber-300"
                                    />
                                </div>
                                <div class="min-w-0">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <h2
                                            class="text-base font-black tracking-tight break-words text-slate-950 uppercase sm:text-lg dark:text-white"
                                        >
                                            {{ studentName }}
                                        </h2>
                                        <Badge
                                            class="border-emerald-200 bg-emerald-50 text-[10px] font-black text-emerald-900 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-300"
                                        >
                                            <CheckCircle2
                                                class="mr-1 size-3 shrink-0 text-emerald-600"
                                            />
                                            Titular Oficial Acreditado
                                        </Badge>
                                    </div>
                                    <div
                                        class="mt-1 flex flex-wrap items-center gap-3 text-xs text-slate-600 dark:text-slate-400"
                                    >
                                        <span
                                            v-if="records[0]?.dni"
                                            class="font-mono"
                                        >
                                            DNI:
                                            <strong
                                                class="text-slate-900 dark:text-white"
                                                >{{ records[0].dni }}</strong
                                            >
                                        </span>
                                        <span>•</span>
                                        <span
                                            class="text-slate-600 dark:text-slate-400"
                                            >Municipalidad Distrital de San
                                            Jerónimo</span
                                        >
                                    </div>
                                </div>
                            </div>

                            <div
                                class="flex flex-wrap items-center gap-2 sm:shrink-0"
                            >
                                <Badge
                                    variant="outline"
                                    class="border-[#1a6b8a]/30 bg-sky-50 px-3 py-1 text-xs font-bold text-[#1a6b8a] dark:border-sky-800/60 dark:bg-sky-950/40 dark:text-sky-200"
                                >
                                    <Award
                                        class="mr-1 size-3.5 text-[#1a6b8a] dark:text-sky-300"
                                    />
                                    {{ records.length }}
                                    {{
                                        records.length === 1
                                            ? 'Diploma Oficial'
                                            : 'Diplomas Oficiales'
                                    }}
                                </Badge>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    class="cursor-pointer border-slate-300 text-xs font-bold hover:border-[#1a6b8a] hover:text-[#1a6b8a] dark:border-slate-700 dark:hover:text-sky-300"
                                    @click="resetSearch"
                                >
                                    <RotateCcw
                                        class="mr-1 size-3.5 text-slate-600 dark:text-slate-400"
                                    />
                                    <span>Nueva Consulta</span>
                                </Button>
                            </div>
                        </div>

                        <!-- LISTADO DE CERTIFICADOS EN GRILLA DE 2 COLUMNAS RESPONSIVA -->
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <Card
                                v-for="record in records"
                                :key="record.id"
                                class="flex min-w-0 flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs transition-all hover:border-[#1a6b8a]/40 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700"
                            >
                                <CardHeader
                                    class="flex flex-col justify-between gap-3 border-b border-slate-100 bg-slate-50/70 p-4 pb-3 dark:border-slate-800 dark:bg-slate-900/80"
                                >
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-2"
                                    >
                                        <span
                                            class="max-w-full truncate rounded-lg bg-[#1a6b8a] px-2.5 py-0.5 font-mono text-xs font-black text-white"
                                        >
                                            {{ record.codigo_curso }}
                                        </span>
                                        <Badge
                                            class="max-w-full border border-sky-200 bg-sky-50 text-[11px] font-bold whitespace-normal text-[#1a6b8a] dark:border-sky-900/60 dark:bg-sky-950/40 dark:text-sky-300"
                                        >
                                            <Building2
                                                class="mr-1 size-3 shrink-0 text-[#1a6b8a] dark:text-sky-300"
                                            />
                                            <span class="min-w-0 break-words">{{
                                                record.institucion || 'MDSJ'
                                            }}</span>
                                        </Badge>
                                    </div>
                                    <Badge
                                        class="w-fit max-w-full border-emerald-200 bg-emerald-50 text-[11px] font-black whitespace-normal text-emerald-900 dark:border-emerald-800/60 dark:bg-emerald-950/40 dark:text-emerald-300"
                                    >
                                        <CheckCircle2
                                            class="mr-1 size-3 shrink-0 text-emerald-600"
                                        />
                                        Acreditado Oficialmente • Fe Pública
                                    </Badge>
                                </CardHeader>

                                <CardContent
                                    class="min-w-0 flex-1 space-y-4 p-4 sm:p-5"
                                >
                                    <h3
                                        class="line-clamp-2 text-base leading-snug font-black tracking-tight break-words text-slate-950 dark:text-white"
                                    >
                                        {{ record.titulo_curso }}
                                    </h3>

                                    <!-- Calificación Oficial Acreditada -->
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <div
                                            v-if="record.nota_final"
                                            class="inline-flex max-w-full flex-wrap items-center gap-x-1.5 gap-y-0.5 rounded-xl border border-emerald-300 bg-emerald-50/90 px-3.5 py-1 text-xs font-black text-emerald-950 sm:rounded-full dark:border-emerald-800/70 dark:bg-emerald-950/40 dark:text-emerald-200"
                                        >
                                            <CheckCircle2
                                                class="size-3.5 shrink-0 text-emerald-600"
                                            />
                                            <span>Calificación Oficial:</span>
                                            <span
                                                class="text-sm text-emerald-800 dark:text-emerald-300"
                                                >{{ record.nota_final }} /
                                                20.00</span
                                            >
                                            <span
                                                class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400"
                                            >
                                                ({{
                                                    record.nota_final_texto ||
                                                    (Number.isFinite(
                                                        parseFloat(
                                                            String(
                                                                record.nota_final ??
                                                                    '',
                                                            ),
                                                        ),
                                                    ) &&
                                                    parseFloat(
                                                        String(
                                                            record.nota_final,
                                                        ),
                                                    ) >= 18
                                                        ? 'Excelencia Académica'
                                                        : 'Aprobado')
                                                }})
                                            </span>
                                        </div>
                                        <div
                                            v-else
                                            class="inline-flex max-w-full flex-wrap items-center gap-x-1.5 gap-y-0.5 rounded-xl border border-sky-300 bg-sky-50/90 px-3.5 py-1 text-xs font-bold text-[#153542] sm:rounded-full dark:border-[#3484a5]/60 dark:bg-[#153542]/40 dark:text-sky-200"
                                        >
                                            <ShieldCheck
                                                class="size-3.5 shrink-0 text-[#3484a5]"
                                            />
                                            <span
                                                >Nota reservada (consulte con
                                                código QR o sesión)</span
                                            >
                                        </div>
                                    </div>

                                    <!-- Ficha Técnica Proporcionada -->
                                    <div
                                        class="grid grid-cols-1 gap-2.5 text-xs sm:grid-cols-2"
                                    >
                                        <!-- Ponente / Docente Responsable -->
                                        <div
                                            class="min-w-0 rounded-xl border border-slate-200 bg-slate-50 p-2.5 dark:border-slate-800 dark:bg-slate-800/50"
                                        >
                                            <div
                                                class="mb-0.5 text-[10px] font-black tracking-wider text-slate-500 uppercase dark:text-slate-400"
                                            >
                                                Docente
                                            </div>
                                            <div
                                                class="truncate font-bold text-slate-900 dark:text-white"
                                            >
                                                {{ record.nombre_docente }}
                                            </div>
                                        </div>

                                        <!-- Carga Lectiva Oficial -->
                                        <div
                                            class="min-w-0 rounded-xl border border-slate-200 bg-slate-50 p-2.5 dark:border-slate-800 dark:bg-slate-800/50"
                                        >
                                            <div
                                                class="mb-0.5 text-[10px] font-black tracking-wider text-slate-500 uppercase dark:text-slate-400"
                                            >
                                                Carga Lectiva
                                            </div>
                                            <div
                                                class="flex items-center gap-1 font-bold text-slate-900 dark:text-white"
                                            >
                                                <Clock
                                                    class="size-3 shrink-0 text-amber-600"
                                                />
                                                {{
                                                    formatearHoras(record.horas)
                                                }}
                                            </div>
                                        </div>

                                        <!-- Período de Capacitación -->
                                        <div
                                            class="rounded-xl border border-slate-200 bg-slate-50 p-2.5 sm:col-span-2 dark:border-slate-800 dark:bg-slate-800/50"
                                        >
                                            <div
                                                class="mb-0.5 text-[10px] font-black tracking-wider text-slate-500 uppercase dark:text-slate-400"
                                            >
                                                Período
                                            </div>
                                            <div
                                                class="flex items-center gap-1 font-bold text-slate-900 dark:text-white"
                                            >
                                                <Calendar
                                                    class="size-3 shrink-0 text-slate-500"
                                                />
                                                {{
                                                    formatearRangoFechas(
                                                        record.fecha_inicio,
                                                        record.fecha_fin,
                                                        'medio',
                                                    )
                                                }}
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Código Oficial y Acciones -->
                                    <div
                                        class="flex flex-col justify-between gap-3 border-t border-slate-200 pt-3.5 dark:border-slate-800"
                                    >
                                        <div
                                            class="flex min-w-0 flex-wrap items-center justify-between gap-2 font-mono text-xs text-slate-600 dark:text-slate-400"
                                        >
                                            <div
                                                class="flex max-w-full min-w-0 items-center gap-1.5"
                                            >
                                                <span
                                                    class="shrink-0 font-bold text-slate-900 dark:text-slate-200"
                                                    >Cód:</span
                                                >
                                                <span
                                                    class="min-w-0 rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 font-black break-all text-[#1a6b8a] dark:border-slate-700 dark:bg-slate-800 dark:text-sky-300"
                                                >
                                                    {{
                                                        record.codigo_certificado
                                                    }}
                                                </span>
                                                <button
                                                    type="button"
                                                    @click="
                                                        copyVerificationCode(
                                                            record.codigo_certificado,
                                                        )
                                                    "
                                                    class="shrink-0 cursor-pointer text-slate-400 hover:text-slate-700 dark:hover:text-white"
                                                    title="Copiar código"
                                                    :aria-label="`Copiar código ${record.codigo_certificado}`"
                                                >
                                                    <Check
                                                        v-if="
                                                            copiedCodeMap[
                                                                record
                                                                    .codigo_certificado
                                                            ]
                                                        "
                                                        class="size-3.5 text-emerald-600"
                                                    />
                                                    <Copy
                                                        v-else
                                                        class="size-3.5"
                                                    />
                                                </button>
                                            </div>
                                            <div
                                                class="text-[10px] text-slate-500"
                                            >
                                                {{
                                                    record.certificado_emitido_en ||
                                                    'Oficial'
                                                }}
                                            </div>
                                        </div>

                                        <div
                                            class="grid grid-cols-1 gap-2 pt-1 sm:grid-cols-2"
                                        >
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                class="min-h-11 cursor-pointer justify-center border-slate-300 px-3 text-xs font-bold hover:border-[#1a6b8a] hover:text-[#1a6b8a] sm:min-h-9 dark:border-slate-700 dark:hover:text-sky-300"
                                                @click="
                                                    openCertificatePreview(
                                                        record,
                                                    )
                                                "
                                            >
                                                <Eye class="mr-1.5 size-3.5" />
                                                Ver Diploma
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                class="min-h-11 cursor-pointer justify-center bg-[#059669] px-3 text-xs font-bold text-white shadow-xs transition-all hover:bg-[#047857] sm:min-h-9"
                                                @click="
                                                    imprimirCertificado(record)
                                                "
                                            >
                                                <Download
                                                    class="mr-1.5 size-3.5 text-emerald-200"
                                                />
                                                Descargar PDF
                                            </Button>
                                        </div>
                                    </div>
                                </CardContent>
                            </Card>
                        </div>
                    </template>

                    <!-- ESTADO VACÍO (SIN REGISTROS) -->
                    <div
                        v-else
                        class="space-y-3 rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-xs dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div
                            class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800"
                        >
                            <FileSearch class="size-6 text-slate-500" />
                        </div>
                        <h3
                            class="text-base font-bold text-slate-950 dark:text-white"
                        >
                            No se encontraron certificados oficiales
                        </h3>
                        <p
                            class="mx-auto max-w-md text-xs leading-relaxed text-slate-600 dark:text-slate-400"
                        >
                            No se registran diplomas emitidos con los datos
                            consultados. Verifique que el número de DNI o código
                            sea correcto, o consulte tras el cierre de actas
                            académicas.
                        </p>
                        <div class="pt-2">
                            <Button
                                variant="outline"
                                size="sm"
                                class="border-slate-300 font-semibold hover:border-[#1a6b8a] hover:text-[#1a6b8a] dark:border-slate-700"
                                @click="resetSearch"
                            >
                                <RotateCcw class="mr-1.5 size-3.5" />
                                Intentar otra búsqueda
                            </Button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PESTAÑA 2: COMPROBADOR CRIPTOGRÁFICO HMAC -->
            <div v-else class="mx-auto w-full max-w-5xl space-y-6">
                <VerificadorIntegridadPdf
                    :certificate-code="
                        selectedCert?.codigo_certificado ||
                        records[0]?.codigo_certificado
                    "
                    :expected-hash="
                        selectedCert?.hash_certificado ||
                        records[0]?.hash_certificado
                    "
                />
            </div>
        </div>

        <!-- MODAL DE VISTA PREVIA DEL DIPLOMA OFICIAL (VISOR ESTUDIO A4 LANDSCAPE) -->
        <DialogoDiplomaCertificado
            v-if="isCertModalOpen || hasOpenedCertModal"
            v-model:open="isCertModalOpen"
            :certificate="selectedCert"
            :verified-by-qr="isVerifiedByQr"
        />
    </AppLayout>
</template>
