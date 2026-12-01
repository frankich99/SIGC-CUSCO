<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import {
    Award,
    BookOpen,
    Check,
    CheckCircle2,
    Copy,
    ExternalLink,
    Layers,
    Printer,
    QrCode,
    RotateCcw,
    Share2,
    ShieldCheck,
    X,
    ZoomIn,
    ZoomOut,
} from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import {
    type CertificateRecord,
    DIRECCION_STAMP_SVG,
    DOCENTE_STAMP_SVG,
    EMBLEM_SVG,
    GOLD_MEDAL_SVG,
    formatSpanishDate,
    formatSpanishDateRange,
    printCertificate,
    resolveCertificateConfig,
} from '@/lib/certificateTemplate';
import { formatHours } from '@/lib/formatters';
import { notify } from '@/lib/notify';

const props = defineProps<{
    open: boolean;
    certificate: CertificateRecord | null;
    verifiedByQr?: boolean;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const previewTab = ref<'anverso' | 'reverso' | 'completa'>('anverso');
const zoomScale = ref<number>(100);
const copiedCodeMap = ref<Record<string, boolean>>({});
const copiedUrl = ref(false);

const cfg = computed(() =>
    props.certificate ? resolveCertificateConfig(props.certificate) : null,
);

const issuedDateDisplay = computed(() => {
    if (!props.certificate || !cfg.value) {
        return '';
    }
    if (cfg.value.issue_date_override) {
        return formatSpanishDate(cfg.value.issue_date_override);
    }
    return (
        props.certificate.issued_date_formal ||
        formatSpanishDate(
            props.certificate.certificate_issued_at ||
                props.certificate.end_date,
        )
    );
});

const cityIssuedDisplay = computed(() => {
    if (!props.certificate || !cfg.value) {
        return '';
    }
    return (
        props.certificate.city_issued_formal ||
        `${cfg.value.issue_city || 'Cusco'}, ${issuedDateDisplay.value}`
    );
});

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            previewTab.value = 'anverso';
        }
    },
);

function zoomIn(): void {
    if (zoomScale.value < 130) {
        zoomScale.value += 15;
    }
}

function zoomOut(): void {
    if (zoomScale.value > 65) {
        zoomScale.value -= 15;
    }
}

function resetZoom(): void {
    zoomScale.value = 100;
}

async function copyVerificationCode(code: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(code);
        copiedCodeMap.value[code] = true;
        notify.success('Código copiado al portapapeles', code, 1500);
        setTimeout(() => {
            copiedCodeMap.value[code] = false;
        }, 2000);
    } catch {
        // Fallback silencioso
    }
}

async function copyVerificationUrl(url: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(url);
        copiedUrl.value = true;
        notify.success(
            'Enlace de validación copiado',
            'Puedes compartir este enlace permanente (sin caducidad)',
            1500,
        );
        setTimeout(() => {
            copiedUrl.value = false;
        }, 2000);
    } catch {
        // Fallback silencioso
    }
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent
            :show-close-button="false"
            class="flex h-[94dvh] max-h-[96dvh] w-[96vw] max-w-7xl flex-col overflow-hidden rounded-2xl border border-slate-800 bg-slate-950 p-0 text-slate-100 shadow-2xl sm:max-w-none"
        >
            <DialogTitle class="sr-only">
                Diploma Oficial de Capacitación - SIGC-MDSJ
            </DialogTitle>

            <!-- BARRA SUPERIOR DE ESTUDIO -->
            <div
                class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-b border-slate-800/90 bg-slate-900/95 px-4 py-3 backdrop-blur-md select-none sm:px-6"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl text-white shadow-xs ring-1 ring-white/20"
                        :style="{
                            backgroundColor: cfg?.primary_color || '#1a6b8a',
                        }"
                    >
                        <Award class="size-5 text-amber-300" />
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="text-sm font-black tracking-tight text-white"
                            >
                                {{ cfg?.document_label || 'Diploma Oficial' }}
                            </span>
                            <Badge
                                class="border border-emerald-700/80 bg-emerald-950 px-2 py-0.5 text-[10px] font-bold text-emerald-200"
                            >
                                <CheckCircle2
                                    class="mr-1 size-3 text-emerald-400"
                                />
                                Fe Pública • QR Permanente
                            </Badge>
                        </div>
                        <div
                            class="mt-0.5 flex items-center gap-2 text-[11px] text-slate-400"
                        >
                            <span class="truncate">{{
                                cfg?.institution_header ||
                                'SIGC-MDSJ • Capacitación'
                            }}</span>
                            <span class="text-slate-600">•</span>
                            <span class="font-mono font-bold text-amber-400">{{
                                certificate?.certificate_code
                            }}</span>
                        </div>
                    </div>
                </div>

                <!-- Selector de Caras -->
                <div
                    class="inline-flex max-w-full flex-wrap rounded-xl border border-slate-800 bg-slate-950 p-1 shadow-inner"
                >
                    <button
                        type="button"
                        @click="previewTab = 'anverso'"
                        class="flex min-h-10 cursor-pointer items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-bold transition-all sm:min-h-8 sm:px-4"
                        :class="
                            previewTab === 'anverso'
                                ? 'text-white shadow-xs'
                                : 'text-slate-400 hover:text-white'
                        "
                        :style="
                            previewTab === 'anverso'
                                ? {
                                      backgroundColor:
                                          cfg?.primary_color || '#1a6b8a',
                                  }
                                : {}
                        "
                    >
                        <Award class="size-3.5 text-amber-300" />
                        <span class="hidden sm:inline">Cara 1:</span>
                        <span>Anverso</span>
                    </button>
                    <button
                        type="button"
                        @click="previewTab = 'reverso'"
                        class="flex min-h-10 cursor-pointer items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-bold transition-all sm:min-h-8 sm:px-4"
                        :class="
                            previewTab === 'reverso'
                                ? 'text-white shadow-xs'
                                : 'text-slate-400 hover:text-white'
                        "
                        :style="
                            previewTab === 'reverso'
                                ? {
                                      backgroundColor:
                                          cfg?.primary_color || '#1a6b8a',
                                  }
                                : {}
                        "
                    >
                        <QrCode class="size-3.5 text-amber-300" />
                        <span class="hidden sm:inline">Cara 2:</span>
                        <span>Reverso</span>
                    </button>
                    <button
                        type="button"
                        @click="previewTab = 'completa'"
                        class="flex min-h-10 cursor-pointer items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-bold transition-all sm:min-h-8 sm:px-4"
                        :class="
                            previewTab === 'completa'
                                ? 'text-white shadow-xs'
                                : 'text-slate-400 hover:text-white'
                        "
                        :style="
                            previewTab === 'completa'
                                ? {
                                      backgroundColor:
                                          cfg?.primary_color || '#1a6b8a',
                                  }
                                : {}
                        "
                    >
                        <Layers class="size-3.5 text-amber-300" />
                        <span class="sm:hidden">Completa</span>
                        <span class="hidden sm:inline"
                            >Vista Completa (2 Páginas)</span
                        >
                    </button>
                </div>

                <!-- Controles Zoom y PDF -->
                <div class="flex flex-wrap items-center gap-2">
                    <div
                        class="inline-flex items-center rounded-lg border border-slate-800 bg-slate-950 p-0.5 text-xs text-slate-300"
                    >
                        <button
                            type="button"
                            @click="zoomOut"
                            class="min-h-9 min-w-9 cursor-pointer rounded p-1.5 text-slate-400 transition-colors hover:bg-slate-800 hover:text-white sm:min-h-7 sm:min-w-7"
                            title="Reducir zoom"
                        >
                            <ZoomOut class="mx-auto size-3.5" />
                        </button>
                        <span
                            class="px-2 font-mono text-[11px] font-bold text-amber-400"
                            >{{ zoomScale }}%</span
                        >
                        <button
                            type="button"
                            @click="zoomIn"
                            class="min-h-9 min-w-9 cursor-pointer rounded p-1.5 text-slate-400 transition-colors hover:bg-slate-800 hover:text-white sm:min-h-7 sm:min-w-7"
                            title="Aumentar zoom"
                        >
                            <ZoomIn class="mx-auto size-3.5" />
                        </button>
                        <button
                            type="button"
                            @click="resetZoom"
                            class="ml-0.5 min-h-9 min-w-9 cursor-pointer rounded border-l border-slate-800 p-1.5 text-slate-400 transition-colors hover:bg-slate-800 hover:text-white sm:min-h-7 sm:min-w-7"
                            title="Restablecer zoom 100%"
                        >
                            <RotateCcw class="mx-auto size-3.5" />
                        </button>
                    </div>

                    <Button
                        size="sm"
                        class="min-h-10 cursor-pointer rounded-xl bg-[#059669] px-3.5 py-2 text-xs font-black text-white shadow-md transition-all hover:bg-[#047857] active:scale-95 sm:min-h-8 sm:px-4"
                        @click="certificate && printCertificate(certificate)"
                    >
                        <Printer class="mr-1.5 size-3.5 text-amber-200" />
                        <span>Descargar / Imprimir PDF</span>
                    </Button>

                    <button
                        type="button"
                        @click="emit('update:open', false)"
                        class="flex size-10 cursor-pointer items-center justify-center rounded-xl border border-slate-700 bg-slate-800 text-slate-300 transition-all hover:border-slate-600 hover:bg-slate-700 hover:text-white sm:size-9"
                        title="Cerrar visor"
                    >
                        <X class="size-4" />
                    </button>
                </div>
            </div>

            <!-- LIENZO DEL DIPLOMA -->
            <div
                v-if="certificate && cfg"
                class="relative flex min-h-0 flex-1 flex-col items-center justify-start space-y-6 overflow-x-auto overflow-y-auto bg-zinc-950 p-3 select-text sm:space-y-8 sm:p-6 lg:p-8"
                style="overscroll-behavior-y: contain"
            >
                <div
                    v-if="verifiedByQr"
                    class="flex w-full max-w-5xl shrink-0 flex-col gap-2 rounded-xl border border-emerald-700 bg-emerald-950/80 p-3 text-xs font-bold text-emerald-200 shadow-lg sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex items-center gap-2">
                        <ShieldCheck
                            class="size-4.5 shrink-0 text-emerald-400"
                        />
                        <span
                            >Verificación Criptográfica Exitosa: El certificado
                            digital coincide con los registros inmutables y no
                            caduca.</span
                        >
                    </div>
                    <Badge
                        variant="outline"
                        class="border-emerald-600 bg-emerald-900/40 font-mono text-emerald-300"
                    >
                        VALIDADO
                    </Badge>
                </div>

                <!-- CONTENEDOR ZOOM -->
                <div
                    class="flex w-full origin-top flex-col items-center space-y-8 transition-transform duration-150"
                    :style="{
                        transform: `scale(${zoomScale / 100})`,
                        transformOrigin: 'top center',
                    }"
                >
                    <!-- CARA 1: ANVERSO -->
                    <div
                        v-if="
                            previewTab === 'anverso' ||
                            previewTab === 'completa'
                        "
                        class="flex w-full max-w-5xl flex-col items-center"
                    >
                        <div
                            v-if="previewTab === 'completa'"
                            class="mb-2 flex w-full items-center justify-between px-2 font-mono text-xs font-bold text-slate-400"
                        >
                            <span
                                class="flex items-center gap-1.5 text-amber-400"
                            >
                                <Award class="size-3.5" />
                                PÁGINA 1 DE 2: ANVERSO OFICIAL
                            </span>
                            <span
                                class="hidden font-sans text-slate-500 sm:inline"
                                >FORMATO OFICIAL A4 LANDSCAPE (297mm ×
                                210mm)</span
                            >
                        </div>

                        <div
                            class="relative flex min-h-0 w-full flex-col justify-between overflow-hidden rounded-xl bg-[#fefefc] p-4 pb-6 text-slate-950 shadow-[0_25px_60px_-15px_rgba(0,0,0,0.7)] select-text sm:p-8 sm:pb-9 md:aspect-[297/210] md:min-h-[680px] md:p-11 md:pb-11"
                            :style="{
                                border:
                                    cfg.border_style === 'minimal'
                                        ? '1.5px solid #cbd5e1'
                                        : `3px solid ${cfg.primary_color}`,
                            }"
                        >
                            <!-- Borde interior clásico o banda moderna -->
                            <div
                                v-if="cfg.border_style === 'clasico'"
                                class="pointer-events-none absolute inset-2 z-10 rounded-lg border sm:inset-3"
                                :style="{ borderColor: cfg.accent_color }"
                            ></div>
                            <div
                                v-else-if="cfg.border_style === 'moderno'"
                                class="pointer-events-none absolute inset-x-0 top-0 z-10 h-2.5"
                                :style="{
                                    background: `linear-gradient(90deg, ${cfg.primary_color}, ${cfg.accent_color})`,
                                }"
                            ></div>

                            <!-- Marca de agua / Fondo personalizado -->
                            <div
                                v-if="cfg.show_watermark"
                                class="pointer-events-none absolute inset-0 z-0 flex items-center justify-center select-none"
                            >
                                <img
                                    v-if="cfg.background_url"
                                    :src="cfg.background_url"
                                    alt="Fondo personalizado"
                                    class="size-full object-cover opacity-[0.13]"
                                />
                                <img
                                    v-else-if="cfg.logo_url"
                                    :src="cfg.logo_url"
                                    alt="Marca de Agua"
                                    class="size-72 object-contain opacity-[0.05] sm:size-96"
                                />
                            </div>

                            <div
                                class="relative z-20 flex h-full flex-col justify-between text-center"
                            >
                                <!-- Cabecera Institucional -->
                                <div
                                    class="mb-2 flex items-center justify-between border-b-2 pb-3"
                                    :style="{ borderColor: cfg.primary_color }"
                                >
                                    <div
                                        class="flex w-16 shrink-0 justify-center sm:w-24 md:w-28"
                                    >
                                        <img
                                            v-if="
                                                cfg.show_institution_logo &&
                                                cfg.logo_url
                                            "
                                            :src="cfg.logo_url"
                                            alt="Logo Institucional"
                                            class="h-14 object-contain drop-shadow-xs sm:h-20 md:h-24"
                                        />
                                    </div>
                                    <div
                                        class="min-w-0 flex-1 px-2 text-center sm:px-3"
                                    >
                                        <div
                                            class="text-[9px] font-black tracking-[0.2em] uppercase sm:text-xs"
                                            :style="{
                                                color: cfg.primary_color,
                                            }"
                                        >
                                            REPÚBLICA DEL PERÚ • REGIÓN CUSCO
                                        </div>
                                        <h1
                                            class="mt-1 font-serif text-sm leading-tight font-black tracking-tight text-slate-950 uppercase sm:text-2xl md:text-[26px]"
                                        >
                                            {{ cfg.institution_header }}
                                        </h1>
                                        <div
                                            v-if="cfg.institution_subheader"
                                            class="mt-0.5 text-[9px] font-bold tracking-wider text-slate-700 uppercase sm:text-xs"
                                        >
                                            {{ cfg.institution_subheader }}
                                        </div>
                                        <div
                                            class="mt-1.5 inline-block rounded px-3 py-0.5 text-[8px] font-black tracking-widest text-white uppercase shadow-xs sm:text-[10px]"
                                            :style="{
                                                backgroundColor:
                                                    cfg.primary_color,
                                            }"
                                        >
                                            Sistema Integral de Gestión de
                                            Capacitaciones
                                        </div>
                                    </div>
                                    <div
                                        class="flex w-16 shrink-0 justify-center sm:w-24 md:w-28"
                                    >
                                        <div
                                            v-if="cfg.show_gold_seal"
                                            class="size-14 sm:size-20 [&>svg]:size-full"
                                            v-html="GOLD_MEDAL_SVG"
                                        ></div>
                                    </div>
                                </div>

                                <!-- Separador -->
                                <div
                                    class="my-1 flex w-full items-center justify-center"
                                >
                                    <div
                                        class="h-0.5 w-full opacity-70"
                                        :style="{
                                            background: `linear-gradient(90deg, transparent, ${cfg.accent_color}, transparent)`,
                                        }"
                                    ></div>
                                    <div class="shrink-0 px-2">
                                        <span
                                            class="inline-block size-2 rotate-45"
                                            :style="{
                                                backgroundColor:
                                                    cfg.accent_color,
                                            }"
                                        ></span>
                                    </div>
                                    <div
                                        class="h-0.5 w-full opacity-70"
                                        :style="{
                                            background: `linear-gradient(90deg, transparent, ${cfg.accent_color}, transparent)`,
                                        }"
                                    ></div>
                                </div>

                                <!-- Título -->
                                <div class="my-1 space-y-1">
                                    <h2
                                        class="font-serif text-2xl leading-none font-black tracking-[0.2em] uppercase sm:text-4xl md:text-[50px]"
                                        :style="{ color: cfg.primary_color }"
                                    >
                                        {{ cfg.document_label }}
                                    </h2>
                                    <p
                                        v-if="cfg.subtitle_text"
                                        class="font-serif text-[11px] tracking-wide text-slate-600 italic sm:text-xs"
                                    >
                                        {{ cfg.subtitle_text }}
                                    </p>
                                </div>

                                <!-- Participante -->
                                <div class="my-2 sm:my-3">
                                    <p
                                        class="font-serif text-[10px] font-bold tracking-widest text-slate-600 uppercase sm:text-xs"
                                    >
                                        Conferido en testimonio de honor y
                                        mérito académico a:
                                    </p>
                                    <div
                                        class="mt-0.5 inline-block border-b-2 px-6 py-1 font-serif text-lg font-black tracking-tight text-slate-950 uppercase sm:px-8 sm:text-3xl md:text-[34px]"
                                        :style="{
                                            borderColor: cfg.primary_color,
                                        }"
                                    >
                                        {{ certificate.student_name }}
                                    </div>
                                    <div
                                        v-if="cfg.show_student_dni"
                                        class="mt-1.5"
                                    >
                                        <span
                                            class="inline-block rounded-full border bg-sky-50 px-4 py-0.5 font-mono text-xs font-black shadow-2xs sm:text-sm"
                                            :style="{
                                                color: cfg.primary_color,
                                                borderColor: cfg.accent_color,
                                            }"
                                        >
                                            D.N.I. N° {{ certificate.dni }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Cuerpo -->
                                <div
                                    class="mx-auto my-1 max-w-3xl font-serif text-xs leading-relaxed text-slate-700 sm:text-sm"
                                >
                                    {{ cfg.body_text }}
                                    <strong
                                        class="my-1.5 block font-serif text-base leading-snug font-black tracking-tight sm:text-xl md:text-2xl"
                                        :style="{ color: cfg.primary_color }"
                                    >
                                        "{{ certificate.course_title }}"
                                    </strong>
                                    <template v-if="cfg.show_dates">
                                        desarrollado
                                        <strong>{{
                                            certificate.date_range_formal ||
                                            formatSpanishDateRange(
                                                certificate.start_date,
                                                certificate.end_date,
                                            )
                                        }}</strong>
                                    </template>
                                    <template v-if="cfg.show_hours">
                                        {{ cfg.show_dates ? ', ' : '' }}con una
                                        carga lectiva de
                                        <strong>{{
                                            formatHours(certificate.hours)
                                        }}</strong>
                                    </template>
                                    <template v-if="cfg.honors_text">
                                        {{
                                            cfg.show_dates || cfg.show_hours
                                                ? ', '
                                                : ''
                                        }}{{ cfg.honors_text }}
                                    </template>
                                </div>

                                <!-- Métricas Acreditadas -->
                                <div
                                    v-if="
                                        (cfg.show_grade &&
                                            certificate.final_grade) ||
                                        (cfg.show_attendance &&
                                            certificate.attendance_percentage !=
                                                null)
                                    "
                                    class="mx-auto my-1.5 inline-flex flex-wrap items-center justify-center gap-2 rounded-full border border-emerald-400 bg-gradient-to-r from-amber-50 to-emerald-50 px-4 py-1 text-xs font-black text-slate-900 shadow-2xs sm:text-sm"
                                >
                                    <template
                                        v-if="
                                            cfg.show_grade &&
                                            certificate.final_grade
                                        "
                                    >
                                        <span class="font-serif text-slate-600"
                                            >Calificación:</span
                                        >
                                        <span
                                            class="text-sm font-black text-emerald-700 sm:text-base"
                                            >{{ certificate.final_grade }} /
                                            20.00</span
                                        >
                                    </template>
                                    <template
                                        v-if="
                                            cfg.show_attendance &&
                                            certificate.attendance_percentage !=
                                                null
                                        "
                                    >
                                        <span
                                            v-if="
                                                cfg.show_grade &&
                                                certificate.final_grade
                                            "
                                            class="text-slate-400"
                                            >•</span
                                        >
                                        <span class="font-serif text-slate-600"
                                            >Asistencia:</span
                                        >
                                        <span
                                            class="text-sm font-black text-[#1a6b8a]"
                                            >{{
                                                certificate.attendance_percentage
                                            }}%</span
                                        >
                                    </template>
                                </div>

                                <div
                                    class="my-1 pr-4 text-right font-serif text-[11px] font-bold text-slate-600 italic sm:pr-10 sm:text-xs"
                                >
                                    {{ cityIssuedDisplay }}
                                </div>

                                <!-- Firmas y Sellos -->
                                <div
                                    class="mt-2 grid grid-cols-1 gap-6 border-t border-slate-300 pt-3 text-xs sm:grid-cols-3 sm:items-end sm:gap-4"
                                >
                                    <div
                                        v-if="cfg.show_instructor_signature"
                                        class="relative flex flex-col items-center text-center"
                                    >
                                        <div
                                            v-if="cfg.show_stamps"
                                            class="-mb-3 flex size-16 items-center justify-center sm:size-20"
                                            v-html="DOCENTE_STAMP_SVG"
                                        ></div>
                                        <img
                                            v-if="cfg.instructor_signature_url"
                                            :src="cfg.instructor_signature_url"
                                            alt="Firma Docente"
                                            class="relative z-10 mb-1 max-h-12 max-w-36 object-contain"
                                        />
                                        <div
                                            class="w-full max-w-[14rem] border-t border-slate-800 pt-1 sm:max-w-[15rem]"
                                        >
                                            <div
                                                class="font-serif text-xs font-black text-slate-900 uppercase sm:text-sm"
                                            >
                                                {{ cfg.instructor_signer_name }}
                                            </div>
                                            <div
                                                class="font-serif text-[10px] text-slate-500 uppercase"
                                            >
                                                {{
                                                    cfg.instructor_signer_title
                                                }}
                                            </div>
                                        </div>
                                    </div>

                                    <div
                                        class="hidden items-center justify-center sm:flex"
                                    >
                                        <div
                                            v-if="cfg.show_gold_seal"
                                            class="size-16 [&>svg]:size-full"
                                            v-html="EMBLEM_SVG"
                                        ></div>
                                    </div>

                                    <div
                                        v-if="cfg.show_director_signature"
                                        class="relative flex flex-col items-center text-center"
                                    >
                                        <div
                                            v-if="cfg.show_stamps"
                                            class="-mb-3 flex size-16 items-center justify-center sm:size-20"
                                            v-html="DIRECCION_STAMP_SVG"
                                        ></div>
                                        <img
                                            v-if="cfg.director_signature_url"
                                            :src="cfg.director_signature_url"
                                            alt="Firma Dirección"
                                            class="relative z-10 mb-1 max-h-12 max-w-36 object-contain"
                                        />
                                        <div
                                            class="w-full max-w-[14rem] border-t border-slate-800 pt-1 sm:max-w-[15rem]"
                                        >
                                            <div
                                                class="font-serif text-xs font-black text-slate-900 uppercase sm:text-sm"
                                            >
                                                {{ cfg.director_signer_name }}
                                            </div>
                                            <div
                                                class="font-serif text-[10px] text-slate-500 uppercase"
                                            >
                                                {{ cfg.director_signer_title }}
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Metadatos Anverso -->
                                <div
                                    class="mt-2 flex flex-col items-center justify-between gap-1.5 border-t border-dashed border-slate-300 pt-2 text-center font-mono text-[10px] text-slate-500 sm:flex-row sm:text-left"
                                >
                                    <span
                                        >Cód. Verificación:
                                        <strong class="text-slate-900">{{
                                            certificate.certificate_code
                                        }}</strong></span
                                    >
                                    <span
                                        >Emisión:
                                        <strong>{{
                                            issuedDateDisplay
                                        }}</strong></span
                                    >
                                    <span
                                        class="truncate font-black"
                                        :style="{ color: cfg.primary_color }"
                                        >{{ cfg.footer_note }}</span
                                    >
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CARA 2: REVERSO -->
                    <div
                        v-if="
                            previewTab === 'reverso' ||
                            previewTab === 'completa'
                        "
                        class="flex w-full max-w-5xl flex-col items-center"
                    >
                        <div
                            v-if="previewTab === 'completa'"
                            class="mb-2 flex w-full items-center justify-between px-2 font-mono text-xs font-bold text-slate-400"
                        >
                            <span
                                class="flex items-center gap-1.5 text-amber-400"
                            >
                                <QrCode class="size-3.5" />
                                PÁGINA 2 DE 2: TEMARIO Y VERIFICACIÓN QR
                            </span>
                            <span
                                class="hidden font-sans text-slate-500 sm:inline"
                                >FORMATO OFICIAL A4 LANDSCAPE (297mm ×
                                210mm)</span
                            >
                        </div>

                        <div
                            class="relative flex min-h-0 w-full flex-col justify-between overflow-hidden rounded-xl bg-[#fefefc] p-4 pb-6 text-slate-950 shadow-[0_25px_60px_-15px_rgba(0,0,0,0.7)] select-text sm:p-8 sm:pb-9 md:aspect-[297/210] md:min-h-[680px] md:p-11 md:pb-11"
                            :style="{
                                border:
                                    cfg.border_style === 'minimal'
                                        ? '1.5px solid #cbd5e1'
                                        : `3px solid ${cfg.primary_color}`,
                            }"
                        >
                            <div
                                v-if="cfg.border_style === 'clasico'"
                                class="pointer-events-none absolute inset-2 z-10 rounded-lg border sm:inset-3"
                                :style="{ borderColor: cfg.accent_color }"
                            ></div>

                            <div
                                class="relative z-20 flex h-full flex-col justify-between text-left"
                            >
                                <div
                                    class="mb-3 flex items-center justify-between border-b-2 pb-2.5"
                                    :style="{ borderColor: cfg.primary_color }"
                                >
                                    <div>
                                        <div
                                            class="text-[10px] font-black tracking-wider uppercase"
                                            :style="{
                                                color: cfg.primary_color,
                                            }"
                                        >
                                            {{ cfg.institution_header }} • SIGC
                                        </div>
                                        <h3
                                            class="mt-0.5 font-serif text-base font-black text-slate-950 uppercase sm:text-xl"
                                        >
                                            Plan Curricular y Registro Oficial
                                        </h3>
                                        <p class="text-xs text-slate-600">
                                            Programa:
                                            <strong class="text-slate-900">{{
                                                certificate.course_title
                                            }}</strong>
                                            ({{ certificate.course_code }})
                                        </p>
                                    </div>
                                    <div
                                        class="hidden text-right font-mono text-[11px] text-slate-500 sm:block"
                                    >
                                        <div>
                                            Cód:
                                            <strong>{{
                                                certificate.certificate_code
                                            }}</strong>
                                        </div>
                                        <div v-if="cfg.show_hours">
                                            Horas:
                                            <strong
                                                >{{ certificate.hours }} hrs.
                                                lectivas</strong
                                            >
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="grid min-h-0 flex-1 grid-cols-1 gap-5 md:grid-cols-12"
                                >
                                    <div
                                        v-if="cfg.show_modules"
                                        class="flex flex-col justify-between space-y-2 md:col-span-7"
                                    >
                                        <div
                                            class="flex items-center justify-between border-b border-slate-200 pb-1 text-xs font-black tracking-wider uppercase"
                                            :style="{
                                                color: cfg.primary_color,
                                            }"
                                        >
                                            <span
                                                class="flex items-center gap-1.5"
                                            >
                                                <BookOpen class="size-3.5" />
                                                Módulos Académicos Acreditados
                                            </span>
                                            <span
                                                v-if="cfg.show_hours"
                                                class="font-mono text-[10px] text-slate-500"
                                                >{{ certificate.hours }} Horas
                                                Lectivas</span
                                            >
                                        </div>

                                        <div
                                            class="max-h-[300px] space-y-2 overflow-y-auto pr-1"
                                        >
                                            <div
                                                v-for="(
                                                    module, index
                                                ) in cfg.modules"
                                                :key="index"
                                                class="rounded-lg border border-l-4 border-slate-200 bg-slate-50 p-2.5"
                                                :style="{
                                                    borderLeftColor:
                                                        cfg.primary_color,
                                                }"
                                            >
                                                <div
                                                    class="flex items-center justify-between gap-2 text-xs font-bold text-slate-950"
                                                >
                                                    <span
                                                        class="text-[11px] font-black"
                                                        :style="{
                                                            color: cfg.primary_color,
                                                        }"
                                                        >{{
                                                            module.number
                                                        }}</span
                                                    >
                                                    <span
                                                        class="flex-1 truncate font-serif"
                                                        >{{
                                                            module.title
                                                        }}</span
                                                    >
                                                    <span
                                                        class="rounded border border-slate-200 bg-white px-2 py-0.5 font-mono text-[10px] text-slate-600"
                                                    >
                                                        {{ module.hours }}
                                                    </span>
                                                </div>
                                                <p
                                                    class="mt-1 text-[11px] leading-relaxed text-slate-600"
                                                >
                                                    {{ module.topics }}
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                    <div
                                        :class="[
                                            'flex flex-col justify-between space-y-3',
                                            cfg.show_modules
                                                ? 'md:col-span-5'
                                                : 'md:col-span-12',
                                        ]"
                                    >
                                        <div
                                            v-if="
                                                cfg.show_grade ||
                                                cfg.show_attendance
                                            "
                                            class="flex items-center justify-between rounded-xl border border-emerald-300 bg-emerald-50 p-3.5"
                                        >
                                            <div>
                                                <div
                                                    class="text-[10px] font-bold text-emerald-800 uppercase"
                                                >
                                                    Acreditación Académica
                                                </div>
                                                <div
                                                    v-if="cfg.show_grade"
                                                    class="text-2xl font-black text-emerald-950"
                                                >
                                                    {{
                                                        certificate.final_grade
                                                            ? `${certificate.final_grade} / 20.00`
                                                            : 'Reservada'
                                                    }}
                                                </div>
                                                <div
                                                    v-if="
                                                        cfg.show_attendance &&
                                                        certificate.attendance_percentage !=
                                                            null
                                                    "
                                                    class="text-[11px] font-bold text-emerald-800"
                                                >
                                                    Asistencia:
                                                    {{
                                                        certificate.attendance_percentage
                                                    }}%
                                                </div>
                                            </div>
                                            <Badge
                                                class="bg-emerald-700 px-2.5 py-1 text-xs font-black text-white"
                                            >
                                                ✓ APROBADO
                                            </Badge>
                                        </div>

                                        <div
                                            class="rounded-xl border border-slate-200 bg-slate-50 p-3"
                                        >
                                            <div
                                                class="text-[10px] font-bold text-slate-500 uppercase"
                                            >
                                                Docente / Ponente Responsable:
                                            </div>
                                            <div
                                                class="mt-0.5 text-xs font-black text-slate-950 uppercase"
                                            >
                                                {{ cfg.instructor_signer_name }}
                                            </div>
                                            <div
                                                class="text-[10px] text-slate-600"
                                            >
                                                {{
                                                    cfg.instructor_signer_title
                                                }}
                                            </div>
                                            <div
                                                class="mt-0.5 text-[9px] text-slate-500"
                                            >
                                                {{ cfg.institution_header }}
                                            </div>
                                        </div>

                                        <div
                                            v-if="cfg.show_qr"
                                            class="flex items-center gap-3 rounded-xl border-2 bg-white p-3"
                                            :style="{
                                                borderColor: cfg.primary_color,
                                            }"
                                        >
                                            <div
                                                class="flex size-20 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white p-1"
                                            >
                                                <div
                                                    v-html="certificate.qr_svg"
                                                    class="size-full [&>svg]:size-full"
                                                ></div>
                                            </div>
                                            <div
                                                class="min-w-0 flex-1 space-y-0.5"
                                            >
                                                <div
                                                    class="flex items-center gap-1 text-xs font-black uppercase"
                                                    :style="{
                                                        color: cfg.primary_color,
                                                    }"
                                                >
                                                    <QrCode
                                                        class="size-3.5 shrink-0"
                                                    />
                                                    <span
                                                        >Validación QR
                                                        Permanente</span
                                                    >
                                                </div>
                                                <p
                                                    class="text-[10px] leading-tight text-slate-600"
                                                >
                                                    Este código QR nunca caduca
                                                    y valida la firma
                                                    criptográfica en tiempo
                                                    real.
                                                </p>
                                                <a
                                                    :href="
                                                        certificate.verification_url
                                                    "
                                                    target="_blank"
                                                    class="inline-flex max-w-full items-center gap-1 truncate font-mono text-[9px] font-bold text-blue-700 hover:underline"
                                                >
                                                    <ExternalLink
                                                        class="size-2.5 shrink-0"
                                                    />
                                                    <span class="truncate">{{
                                                        certificate.verification_url
                                                    }}</span>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    v-if="
                                        cfg.show_hash &&
                                        certificate.certificate_hash
                                    "
                                    class="mt-2 rounded-lg border border-slate-200 bg-slate-50 p-2 font-mono text-[9px]"
                                >
                                    <div
                                        class="mb-0.5 flex items-center justify-between font-bold text-slate-600"
                                    >
                                        <span
                                            class="flex items-center gap-1"
                                            :style="{
                                                color: cfg.primary_color,
                                            }"
                                        >
                                            <ShieldCheck class="size-3" />
                                            Huella SHA-256:
                                        </span>
                                        <span class="text-[8px] text-slate-400"
                                            >Inmutable</span
                                        >
                                    </div>
                                    <div
                                        class="leading-tight font-semibold break-all text-slate-800 select-all"
                                    >
                                        {{ certificate.certificate_hash }}
                                    </div>
                                </div>

                                <div
                                    class="mt-2 flex items-center justify-between border-t border-dashed border-slate-300 pt-2 font-mono text-[10px] text-slate-500"
                                >
                                    <span
                                        >Certificado:
                                        <strong>{{
                                            certificate.certificate_code
                                        }}</strong></span
                                    >
                                    <span
                                        >Registro:
                                        <strong>{{
                                            issuedDateDisplay
                                        }}</strong></span
                                    >
                                    <span
                                        class="font-black"
                                        :style="{ color: cfg.primary_color }"
                                        >CUSCO, PERÚ • QR PERPETUO</span
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FOOTER ACCIONES -->
            <div
                class="flex shrink-0 flex-col items-center justify-between gap-3 border-t border-slate-800 bg-slate-900/95 px-4 py-3 select-none sm:flex-row sm:px-6"
            >
                <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="min-h-10 flex-1 cursor-pointer justify-center rounded-xl border-slate-700 bg-slate-800/80 text-xs font-bold text-slate-200 hover:bg-slate-700 sm:min-h-8 sm:flex-initial"
                        @click="
                            certificate &&
                            copyVerificationCode(certificate.certificate_code)
                        "
                    >
                        <Check
                            v-if="
                                copiedCodeMap[
                                    certificate?.certificate_code || ''
                                ]
                            "
                            class="mr-1 size-3.5 text-emerald-400"
                        />
                        <Copy v-else class="mr-1 size-3.5 text-slate-400" />
                        <span>{{
                            copiedCodeMap[certificate?.certificate_code || '']
                                ? '¡Código Copiado!'
                                : 'Copiar Código'
                        }}</span>
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="min-h-10 flex-1 cursor-pointer justify-center rounded-xl border-slate-700 bg-slate-800/80 text-xs font-bold text-slate-200 hover:bg-slate-700 sm:min-h-8 sm:flex-initial"
                        @click="
                            certificate &&
                            copyVerificationUrl(certificate.verification_url)
                        "
                    >
                        <Check
                            v-if="copiedUrl"
                            class="mr-1 size-3.5 text-emerald-400"
                        />
                        <Share2 v-else class="mr-1 size-3.5 text-slate-400" />
                        <span>{{
                            copiedUrl ? '¡Enlace Copiado!' : 'Copiar QR'
                        }}</span>
                    </Button>
                </div>

                <div
                    class="flex w-full flex-wrap items-center justify-end gap-2.5 sm:w-auto"
                >
                    <Button
                        variant="ghost"
                        size="sm"
                        class="cursor-pointer rounded-xl px-3 text-xs text-slate-400 hover:bg-slate-800 hover:text-white"
                        @click="emit('update:open', false)"
                    >
                        Cerrar
                    </Button>
                    <Button
                        size="sm"
                        class="min-h-10 w-full cursor-pointer justify-center rounded-xl bg-[#059669] px-4 py-2 text-xs font-black text-white shadow-md transition-all hover:bg-[#047857] sm:min-h-8 sm:w-auto"
                        @click="certificate && printCertificate(certificate)"
                    >
                        <Printer class="mr-1.5 size-3.5 text-emerald-200" />
                        <span>Imprimir / PDF (2 Páginas)</span>
                    </Button>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
