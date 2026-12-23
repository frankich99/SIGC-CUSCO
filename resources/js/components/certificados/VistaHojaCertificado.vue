<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue';
import { Award, ExternalLink, QrCode, ShieldCheck } from '@lucide/vue';
import {
    buildCornerFlourishSvg,
    buildCorporativoFrameSvg,
    buildCorporativoShieldSvg,
    buildDiplomadoFrameSvg,
    buildDireccionStampSvg,
    buildDocenteStampSvg,
    buildEmblemSvg,
    buildGoldMedalSvg,
    buildScallopedGoldSealSvg,
    buildVanguardiaFrameSvg,
    type RegistroCertificado,
    formatearFechaEspanol,
    formatearRangoFechasEspanol,
    resolverConfiguracionCertificado,
} from '@/lib/plantillaCertificado';
import { formatearHoras } from '@/lib/formateadores';

const BASE_WIDTH = 1123;
const BASE_HEIGHT = 794;

const props = withDefaults(
    defineProps<{
        certificate: RegistroCertificado;
        face?: 'anverso' | 'reverso' | 'completa';
        zoomScale?: number;
        maxHeight?: number;
        showFaceLabel?: boolean;
    }>(),
    {
        face: 'anverso',
        zoomScale: 100,
        maxHeight: 0,
        showFaceLabel: false,
    },
);

const svgUid = useId().replace(/[^a-zA-Z0-9_-]/g, '');
const wrapperRef = ref<HTMLElement | null>(null);
const measuredWidth = ref<number>(
    typeof window !== 'undefined'
        ? Math.min(920, Math.max(220, window.innerWidth - 64))
        : 920,
);
let observer: ResizeObserver | null = null;

function updateWidth(): void {
    if (!wrapperRef.value) {
        return;
    }
    const scrollParent = wrapperRef.value.closest(
        '.overflow-x-auto',
    ) as HTMLElement | null;
    if (scrollParent && typeof window !== 'undefined') {
        const style = window.getComputedStyle(scrollParent);
        const padX =
            (parseFloat(style.paddingLeft) || 0) +
            (parseFloat(style.paddingRight) || 0);
        const availableWidth = Math.min(
            BASE_WIDTH,
            Math.max(0, scrollParent.clientWidth - padX),
        );
        if (availableWidth > 0) {
            measuredWidth.value = availableWidth;
            return;
        }
    }
    const nextWidth = wrapperRef.value.clientWidth;
    if (nextWidth > 0) {
        measuredWidth.value = nextWidth;
    }
}

onMounted(() => {
    updateWidth();
    if (typeof ResizeObserver !== 'undefined' && wrapperRef.value) {
        observer = new ResizeObserver(() => updateWidth());
        observer.observe(wrapperRef.value);
        const scrollParent = wrapperRef.value.closest(
            '.overflow-x-auto',
        ) as HTMLElement | null;
        if (scrollParent) {
            observer.observe(scrollParent);
        }
    }
});

onBeforeUnmount(() => {
    observer?.disconnect();
    observer = null;
});

watch(
    () => props.face,
    () => {
        updateWidth();
    },
);

const scaleFactor = computed(() => {
    const baseWidthFit = measuredWidth.value / BASE_WIDTH;
    const baseHeightFit =
        props.maxHeight && props.maxHeight > 0
            ? props.maxHeight / BASE_HEIGHT
            : 1;
    const baseFit = Math.min(1, baseWidthFit, baseHeightFit);
    return Math.max(0.18, baseFit * (props.zoomScale / 100));
});

const scaledWidthPx = computed(() =>
    Math.round(BASE_WIDTH * scaleFactor.value),
);
const scaledHeightPx = computed(() =>
    Math.round(BASE_HEIGHT * scaleFactor.value),
);

const cfg = computed(() => resolverConfiguracionCertificado(props.certificate));
const mode = computed(() => cfg.value.estilo_borde);

const sheetBackground = computed(() => {
    if (mode.value === 'clasico') {
        return '#fffdf7';
    }
    if (mode.value === 'minimal') {
        return '#fcfcfd';
    }
    return '#ffffff';
});

const issuedDateDisplay = computed(() => {
    if (cfg.value.fecha_emision_manual) {
        return formatearFechaEspanol(cfg.value.fecha_emision_manual);
    }
    return (
        props.certificate.fecha_emision_formal ||
        formatearFechaEspanol(
            props.certificate.certificado_emitido_en ||
                props.certificate.fecha_fin,
        )
    );
});

const cityIssuedDisplay = computed(
    () =>
        props.certificate.ciudad_fecha_formal ||
        `${cfg.value.ciudad_emision || 'Cusco'}, ${issuedDateDisplay.value}`,
);

const dateRangeDisplay = computed(
    () =>
        props.certificate.rango_fechas_formal ||
        formatearRangoFechasEspanol(
            props.certificate.fecha_inicio,
            props.certificate.fecha_fin,
        ),
);

const parsedGrade = computed(() => {
    if (
        props.certificate.nota_final === null ||
        props.certificate.nota_final === undefined
    ) {
        return Number.NaN;
    }
    return parseFloat(String(props.certificate.nota_final));
});

const hasPublicGrade = computed(
    () => cfg.value.mostrar_nota && Number.isFinite(parsedGrade.value),
);

const gradeHonorText = computed(() => {
    if (!hasPublicGrade.value) {
        return 'Aprobado';
    }
    return (
        props.certificate.nota_final_texto ||
        (parsedGrade.value >= 18 ? 'Excelencia Académica' : 'Aprobado')
    );
});

const hasAttendance = computed(
    () =>
        cfg.value.mostrar_asistencia &&
        props.certificate.porcentaje_asistencia !== null &&
        props.certificate.porcentaje_asistencia !== undefined,
);

const cornerSvg = computed(() =>
    buildCornerFlourishSvg(cfg.value.color_primario, cfg.value.color_acento),
);
const diplomadoFrameFrontSvg = computed(() =>
    buildDiplomadoFrameSvg(
        cfg.value.color_primario,
        cfg.value.color_acento,
        `${svgUid}-dip-f`,
        cfg.value.mostrar_marca_agua,
    ),
);
const diplomadoFrameBackSvg = computed(() =>
    buildDiplomadoFrameSvg(
        cfg.value.color_primario,
        cfg.value.color_acento,
        `${svgUid}-dip-b`,
        cfg.value.mostrar_marca_agua,
    ),
);
const corporativoFrameFrontSvg = computed(() =>
    buildCorporativoFrameSvg(
        cfg.value.color_primario,
        cfg.value.color_acento,
        `${svgUid}-corp-f`,
        cfg.value.mostrar_marca_agua,
    ),
);
const corporativoFrameBackSvg = computed(() =>
    buildCorporativoFrameSvg(
        cfg.value.color_primario,
        cfg.value.color_acento,
        `${svgUid}-corp-b`,
        cfg.value.mostrar_marca_agua,
        false,
    ),
);
const corporativoShieldSvg = computed(() =>
    buildCorporativoShieldSvg(
        cfg.value.color_primario,
        cfg.value.color_acento,
        props.certificate.titulo_curso,
        cfg.value.etiqueta_documento,
        `${svgUid}-shield`,
    ),
);
const vanguardiaFrameFrontSvg = computed(() =>
    buildVanguardiaFrameSvg(
        cfg.value.color_primario,
        cfg.value.color_acento,
        `${svgUid}-vang-f`,
        cfg.value.mostrar_marca_agua,
    ),
);
const vanguardiaFrameBackSvg = computed(() =>
    buildVanguardiaFrameSvg(
        cfg.value.color_primario,
        cfg.value.color_acento,
        `${svgUid}-vang-b`,
        cfg.value.mostrar_marca_agua,
    ),
);
const usesSvgFrame = computed(
    () =>
        mode.value === 'diplomado' ||
        mode.value === 'corporativo' ||
        mode.value === 'vanguardia',
);
const goldMedalSvg = computed(() =>
    mode.value === 'diplomado'
        ? buildScallopedGoldSealSvg(
              cfg.value.color_primario,
              cfg.value.color_acento,
              svgUid,
          )
        : buildGoldMedalSvg(
              cfg.value.color_primario,
              cfg.value.color_acento,
              svgUid,
          ),
);
const centerEmblemSvg = computed(() =>
    buildEmblemSvg(cfg.value.color_primario, cfg.value.color_acento),
);
const docenteStampSvg = computed(() =>
    buildDocenteStampSvg(cfg.value.color_primario, `${svgUid}-doc`),
);
const direccionStampSvg = computed(() =>
    buildDireccionStampSvg(cfg.value.color_primario, `${svgUid}-dir`),
);

const showCenterEmblem = computed(
    () =>
        !usesSvgFrame.value &&
        cfg.value.mostrar_sello_oro &&
        cfg.value.mostrar_firma_docente &&
        cfg.value.mostrar_firma_director,
);

const denseModules = computed(() => cfg.value.modulos.length > 5);
const ultraDenseModules = computed(() => cfg.value.modulos.length > 10);
const diplomadoModuleColumns = computed(() => {
    const list = cfg.value.modulos;
    const mid = Math.ceil(list.length / 2);
    return [
        { startIndex: 0, items: list.slice(0, mid) },
        { startIndex: mid, items: list.slice(mid) },
    ];
});
</script>

<template>
    <div ref="wrapperRef" class="flex w-full min-w-0 flex-col gap-6">
        <!-- PÁGINA 1: ANVERSO -->
        <div
            v-if="face === 'anverso' || face === 'completa'"
            class="mx-auto flex w-fit flex-col items-center"
        >
            <div
                v-if="showFaceLabel || face === 'completa'"
                class="mb-2 flex items-center justify-between gap-4 font-mono text-[11px] font-bold text-slate-500 dark:text-slate-400"
                :style="{ width: `${scaledWidthPx}px` }"
            >
                <span
                    class="flex items-center gap-1.5 text-[#3484a5] dark:text-amber-300"
                >
                    <Award class="size-3.5" />
                    ANVERSO OFICIAL (A4 LANDSCAPE)
                </span>
                <span class="hidden sm:inline">297 mm × 210 mm</span>
            </div>

            <div
                class="overflow-hidden rounded-lg shadow-[0_18px_45px_-14px_rgba(15,23,42,0.45)] ring-1 ring-slate-900/10"
                :style="{
                    width: `${scaledWidthPx}px`,
                    height: `${scaledHeightPx}px`,
                }"
            >
                <div
                    class="relative flex flex-col justify-between overflow-hidden select-text"
                    :style="{
                        width: `${BASE_WIDTH}px`,
                        height: `${BASE_HEIGHT}px`,
                        transform: `scale(${scaleFactor})`,
                        transformOrigin: 'top left',
                        backgroundColor: sheetBackground,
                        color: '#0f172a',
                        padding:
                            mode === 'moderno'
                                ? '45px 56px 38px 84px'
                                : mode === 'diplomado'
                                  ? '58px 74px 48px 74px'
                                  : mode === 'corporativo'
                                    ? '42px 42px 38px 52px'
                                    : mode === 'vanguardia'
                                      ? '48px 72px 34px 72px'
                                      : '45px 60px 38px 60px',
                        fontFamily:
                            '\'Instrument Sans\', \'Inter\', \'Segoe UI\', system-ui, sans-serif',
                    }"
                >
                    <!-- MARCO CLÁSICO DIPLOMÁTICO -->
                    <template v-if="mode === 'clasico'">
                        <div
                            class="pointer-events-none absolute z-[4]"
                            :style="{
                                inset: '20px',
                                border: `2px solid ${cfg.color_primario}`,
                            }"
                        />
                        <div
                            class="pointer-events-none absolute z-[4]"
                            :style="{
                                inset: '28px',
                                border: `1px solid ${cfg.color_acento}`,
                            }"
                        />
                        <div
                            class="pointer-events-none absolute z-[5]"
                            style="top: 18px; left: 18px"
                            v-html="cornerSvg"
                        />
                        <div
                            class="pointer-events-none absolute z-[5]"
                            style="
                                top: 18px;
                                right: 18px;
                                transform: scaleX(-1);
                            "
                            v-html="cornerSvg"
                        />
                        <div
                            class="pointer-events-none absolute z-[5]"
                            style="
                                bottom: 18px;
                                left: 18px;
                                transform: scaleY(-1);
                            "
                            v-html="cornerSvg"
                        />
                        <div
                            class="pointer-events-none absolute z-[5]"
                            style="
                                bottom: 18px;
                                right: 18px;
                                transform: scale(-1);
                            "
                            v-html="cornerSvg"
                        />
                    </template>

                    <!-- MARCO MODERNO EJECUTIVO -->
                    <template v-else-if="mode === 'moderno'">
                        <div
                            class="pointer-events-none absolute inset-y-0 left-0 z-[4]"
                            :style="{
                                width: '46px',
                                backgroundColor: cfg.color_primario,
                            }"
                        />
                        <div
                            class="pointer-events-none absolute inset-y-0 z-[4]"
                            :style="{
                                left: '46px',
                                width: '7px',
                                backgroundColor: cfg.color_acento,
                            }"
                        />
                        <div
                            class="pointer-events-none absolute z-[4]"
                            style="
                                top: 18px;
                                right: 18px;
                                bottom: 18px;
                                left: 60px;
                                border: 1px solid rgba(15, 23, 42, 0.12);
                            "
                        />
                    </template>

                    <!-- MARCO DIPLOMADO DIAGONAL -->
                    <template v-else-if="mode === 'diplomado'">
                        <div
                            class="pointer-events-none absolute inset-0 z-[1]"
                            v-html="diplomadoFrameFrontSvg"
                        />
                    </template>

                    <!-- MARCO CORPORATIVO ASIMÉTRICO -->
                    <template v-else-if="mode === 'corporativo'">
                        <div
                            class="pointer-events-none absolute inset-0 z-[1]"
                            v-html="corporativoFrameFrontSvg"
                        />
                    </template>

                    <!-- MARCO GEOMÉTRICO VANGUARDIA -->
                    <template v-else-if="mode === 'vanguardia'">
                        <div
                            class="pointer-events-none absolute inset-0 z-[1]"
                            v-html="vanguardiaFrameFrontSvg"
                        />
                    </template>

                    <!-- MARCO MINIMALISTA EDITORIAL -->
                    <template v-else>
                        <div
                            class="pointer-events-none absolute z-[4]"
                            style="inset: 24px; border: 1px solid #cbd5e1"
                        />
                    </template>

                    <!-- MARCA DE AGUA / FONDO -->
                    <div
                        v-if="
                            cfg.mostrar_marca_agua &&
                            (cfg.url_fondo || !usesSvgFrame)
                        "
                        class="pointer-events-none absolute inset-0 z-[2] flex items-center justify-center select-none"
                    >
                        <img
                            v-if="cfg.url_fondo"
                            :src="cfg.url_fondo"
                            alt="Fondo personalizado"
                            class="size-full object-cover opacity-[0.10]"
                        />
                        <img
                            v-else-if="cfg.url_logo"
                            :src="cfg.url_logo"
                            alt="Marca institucional"
                            class="w-[460px] object-contain opacity-[0.045]"
                            :style="
                                mode === 'moderno'
                                    ? { transform: 'translateX(35px)' }
                                    : undefined
                            "
                        />
                    </div>

                    <!-- CONTENIDO ANVERSO: DIPLOMADO DIAGONAL -->
                    <div
                        v-if="mode === 'diplomado'"
                        class="relative z-[6] flex h-full flex-col justify-between text-center"
                    >
                        <!-- CABECERA DIPLOMADO -->
                        <div
                            class="flex items-center justify-between gap-4 border-b border-slate-200 pb-2"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <img
                                    v-if="
                                        cfg.mostrar_logo_institucion &&
                                        cfg.url_logo
                                    "
                                    :src="cfg.url_logo"
                                    alt="Logo Institucional"
                                    class="max-h-[54px] max-w-[72px] object-contain"
                                />
                                <div class="min-w-0 text-left">
                                    <div
                                        class="text-[14.5px] leading-tight font-extrabold tracking-[0.04em] text-slate-900 uppercase"
                                    >
                                        {{ cfg.encabezado_institucion }}
                                    </div>
                                    <div
                                        v-if="cfg.subencabezado_institucion"
                                        class="mt-0.5 text-[9.5px] font-bold tracking-[0.06em] uppercase"
                                        :style="{ color: cfg.color_primario }"
                                    >
                                        {{ cfg.subencabezado_institucion }}
                                    </div>
                                </div>
                            </div>

                            <div
                                class="shrink-0 border border-slate-300 bg-slate-50 px-2.5 py-1 text-right"
                            >
                                <span
                                    class="block text-[7.5px] font-extrabold tracking-wider text-slate-500 uppercase"
                                    >REGISTRO OFICIAL</span
                                >
                                <span
                                    class="block font-mono text-[10.5px] font-extrabold"
                                    :style="{ color: cfg.color_primario }"
                                    >{{ certificate.codigo_certificado }}</span
                                >
                            </div>
                        </div>

                        <!-- OTORGANTE -->
                        <div
                            class="mt-1 text-[11px] font-semibold tracking-[0.08em] text-slate-700 uppercase"
                        >
                            {{ cfg.encabezado_institucion }}, OTORGA EL
                            PRESENTE:
                        </div>

                        <!-- TÍTULO + SELLO FESTONEADO -->
                        <div
                            class="relative my-0.5 flex min-h-[82px] items-center justify-center"
                        >
                            <div class="px-24 text-center">
                                <h2
                                    class="leading-none font-extrabold tracking-[0.10em] uppercase"
                                    :style="{
                                        fontFamily:
                                            '\'Georgia\', \'Times New Roman\', serif',
                                        fontSize: '46px',
                                        color: cfg.color_primario,
                                    }"
                                >
                                    {{ cfg.etiqueta_documento }}
                                </h2>
                                <p
                                    v-if="cfg.texto_subtitulo"
                                    class="mt-1 text-[10.5px] tracking-wide text-slate-600"
                                >
                                    {{ cfg.texto_subtitulo }}
                                </p>
                            </div>

                            <div
                                v-if="cfg.mostrar_sello_oro"
                                class="absolute top-1/2 right-2.5 size-[92px] -translate-y-1/2 [&>svg]:size-full"
                                v-html="goldMedalSvg"
                            />
                        </div>

                        <!-- PARTICIPANTE -->
                        <div class="my-0.5">
                            <div
                                class="inline-block border-b-2 border-slate-900 px-6 pb-1 text-[24px] font-black tracking-[0.03em] text-slate-950 uppercase"
                            >
                                A: {{ certificate.nombre_estudiante }}
                            </div>

                            <div
                                v-if="cfg.mostrar_dni_alumno"
                                class="mt-1.5 text-[10.5px] font-bold tracking-[0.12em] uppercase"
                                :style="{ color: cfg.color_primario }"
                            >
                                Documento Nacional de Identidad N°
                                {{ certificate.dni }}
                            </div>
                        </div>

                        <!-- CUERPO DEL DIPLOMADO -->
                        <div
                            class="mx-auto max-w-[820px] text-[12.8px] leading-relaxed text-slate-800"
                        >
                            <span>{{ cfg.texto_cuerpo }}</span>
                            <strong class="font-black text-slate-950 uppercase">
                                “{{ certificate.titulo_curso }}”</strong
                            ><template v-if="cfg.mostrar_fechas"
                                >, desarrollado
                                <strong class="text-slate-900">{{
                                    dateRangeDisplay
                                }}</strong></template
                            ><template v-if="cfg.mostrar_horas"
                                >, con una duración de
                                <strong class="text-slate-900">{{
                                    formatearHoras(certificate.horas)
                                }}</strong></template
                            ><template v-if="cfg.texto_mencion"
                                >, {{ cfg.texto_mencion }}</template
                            >.

                            <div
                                v-if="hasPublicGrade || hasAttendance"
                                class="mt-2 inline-flex items-center gap-3 border-y border-slate-300 px-4 py-1 text-[11px] text-slate-800"
                            >
                                <span v-if="hasPublicGrade">
                                    Calificación:
                                    <strong
                                        :style="{ color: cfg.color_primario }"
                                    >
                                        {{ certificate.nota_final }} / 20.00
                                    </strong>
                                    ({{ gradeHonorText }})
                                </span>
                                <span
                                    v-if="hasPublicGrade && hasAttendance"
                                    class="font-bold"
                                    :style="{ color: cfg.color_acento }"
                                >
                                    |
                                </span>
                                <span v-if="hasAttendance">
                                    Asistencia Acreditada:
                                    <strong
                                        :style="{ color: cfg.color_primario }"
                                    >
                                        {{ certificate.porcentaje_asistencia }}%
                                    </strong>
                                </span>
                            </div>
                        </div>

                        <!-- FECHA Y CIUDAD DERECHA -->
                        <div
                            class="pr-14 text-right text-[12px] font-extrabold text-slate-900"
                        >
                            {{ cityIssuedDisplay }}
                        </div>

                        <!-- FIRMAS CON SELLOS AL COSTADO IZQUIERDO (SIN SUPERPOSICIÓN) -->
                        <div
                            class="flex min-h-[76px] items-end justify-around gap-8 px-6"
                        >
                            <div
                                v-if="cfg.mostrar_firma_docente"
                                class="flex items-end gap-2.5"
                            >
                                <div
                                    v-if="cfg.mostrar_sellos"
                                    class="mb-1 size-[76px] shrink-0 [&>svg]:size-full"
                                    v-html="docenteStampSvg"
                                />
                                <div class="w-[216px] text-center">
                                    <div
                                        class="mb-0.5 flex h-[46px] items-end justify-center"
                                    >
                                        <img
                                            v-if="cfg.url_firma_docente"
                                            :src="cfg.url_firma_docente"
                                            alt="Firma del ponente"
                                            class="max-h-[44px] max-w-[156px] object-contain"
                                        />
                                    </div>
                                    <div class="border-t border-slate-800 pt-1">
                                        <div
                                            class="text-[11px] font-extrabold tracking-wide text-slate-950 uppercase"
                                        >
                                            {{ cfg.nombre_firmante_docente }}
                                        </div>
                                        <div
                                            class="text-[9px] font-semibold tracking-wider text-slate-600 uppercase"
                                        >
                                            {{ cfg.cargo_firmante_docente }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div
                                v-if="cfg.mostrar_firma_director"
                                class="flex items-end gap-2.5"
                            >
                                <div
                                    v-if="cfg.mostrar_sellos"
                                    class="mb-1 size-[76px] shrink-0 [&>svg]:size-full"
                                    v-html="direccionStampSvg"
                                />
                                <div class="w-[216px] text-center">
                                    <div
                                        class="mb-0.5 flex h-[46px] items-end justify-center"
                                    >
                                        <img
                                            v-if="cfg.url_firma_director"
                                            :src="cfg.url_firma_director"
                                            alt="Firma de dirección"
                                            class="max-h-[44px] max-w-[156px] object-contain"
                                        />
                                    </div>
                                    <div class="border-t border-slate-800 pt-1">
                                        <div
                                            class="text-[11px] font-extrabold tracking-wide text-slate-950 uppercase"
                                        >
                                            {{ cfg.nombre_firmante_director }}
                                        </div>
                                        <div
                                            class="text-[9px] font-semibold tracking-wider text-slate-600 uppercase"
                                        >
                                            {{ cfg.cargo_firmante_director }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- PIE ANVERSO DIPLOMADO -->
                        <div
                            class="flex items-center justify-between border-t border-slate-200 pt-1.5 text-[9px] text-slate-500"
                        >
                            <span>
                                Registro:
                                <strong
                                    class="font-mono"
                                    :style="{ color: cfg.color_primario }"
                                    >{{
                                        certificate.codigo_certificado
                                    }}</strong
                                >
                            </span>
                            <span>
                                Emisión:
                                <strong class="text-slate-700">{{
                                    issuedDateDisplay
                                }}</strong>
                            </span>
                            <span class="truncate font-semibold">{{
                                cfg.nota_pie
                            }}</span>
                        </div>
                    </div>

                    <!-- CONTENIDO ANVERSO: CORPORATIVO ASIMÉTRICO -->
                    <div
                        v-else-if="mode === 'corporativo'"
                        class="relative z-[6] grid h-full gap-[28px]"
                        style="grid-template-columns: 1fr 224px"
                    >
                        <div
                            class="flex flex-col justify-between pr-1 text-center"
                        >
                            <div
                                class="flex items-center gap-3.5 border-b border-slate-200 pb-1.5 text-left"
                            >
                                <img
                                    v-if="
                                        cfg.mostrar_logo_institucion &&
                                        cfg.url_logo
                                    "
                                    :src="cfg.url_logo"
                                    alt="Logo Institucional"
                                    class="max-h-[48px] max-w-[68px] object-contain"
                                />
                                <div class="min-w-0">
                                    <div
                                        class="text-[13.5px] leading-tight font-extrabold tracking-[0.04em] text-slate-900 uppercase"
                                    >
                                        {{ cfg.encabezado_institucion }}
                                    </div>
                                    <div
                                        v-if="cfg.subencabezado_institucion"
                                        class="mt-0.5 text-[9.5px] font-semibold tracking-[0.05em] text-slate-500 uppercase"
                                    >
                                        {{ cfg.subencabezado_institucion }}
                                    </div>
                                </div>
                            </div>

                            <div>
                                <h2
                                    class="leading-none font-black tracking-[0.08em] uppercase"
                                    :style="{
                                        fontSize: '40px',
                                        color: cfg.color_primario,
                                    }"
                                >
                                    {{ cfg.etiqueta_documento }}
                                </h2>
                                <p
                                    class="mt-1 text-[12px] font-semibold text-slate-700"
                                >
                                    {{ cfg.encabezado_institucion }} certifica
                                    que:
                                </p>
                            </div>

                            <div>
                                <div
                                    class="my-1 text-[25px] font-black tracking-[0.03em] text-slate-950 uppercase"
                                >
                                    {{ certificate.nombre_estudiante }}
                                </div>
                                <p
                                    v-if="cfg.texto_subtitulo"
                                    class="text-[11px] text-slate-600"
                                >
                                    {{ cfg.texto_subtitulo }}
                                </p>
                            </div>

                            <div
                                class="mx-auto max-w-[720px] text-[12px] leading-relaxed text-slate-700"
                            >
                                <div>{{ cfg.texto_cuerpo }}</div>
                                <strong
                                    class="my-1 block text-[19px] font-black tracking-tight text-slate-950 uppercase"
                                >
                                    {{ certificate.titulo_curso }}
                                </strong>
                                <div class="text-slate-600">
                                    <template v-if="cfg.mostrar_fechas">
                                        desarrollado
                                        <strong class="text-slate-900">{{
                                            dateRangeDisplay
                                        }}</strong>
                                    </template>
                                    <template v-if="cfg.mostrar_horas">
                                        {{ cfg.mostrar_fechas ? ', ' : '' }}con
                                        una duración de
                                        <strong class="text-slate-900">{{
                                            formatearHoras(certificate.horas)
                                        }}</strong>
                                    </template>
                                    <template v-if="cfg.texto_mencion">
                                        {{
                                            cfg.mostrar_fechas ||
                                            cfg.mostrar_horas
                                                ? ', '
                                                : ''
                                        }}{{ cfg.texto_mencion }}
                                    </template>
                                </div>

                                <div
                                    v-if="hasPublicGrade || hasAttendance"
                                    class="mt-2 inline-flex items-center gap-3 border-y border-slate-300 px-4 py-1 text-[11px] text-slate-800"
                                >
                                    <span v-if="hasPublicGrade">
                                        Calificación:
                                        <strong
                                            :style="{
                                                color: cfg.color_primario,
                                            }"
                                        >
                                            {{ certificate.nota_final }} / 20.00
                                        </strong>
                                    </span>
                                    <span
                                        v-if="hasPublicGrade && hasAttendance"
                                        class="font-bold"
                                        :style="{ color: cfg.color_acento }"
                                        >|</span
                                    >
                                    <span v-if="hasAttendance">
                                        Asistencia:
                                        <strong
                                            :style="{
                                                color: cfg.color_primario,
                                            }"
                                            >{{
                                                certificate.porcentaje_asistencia
                                            }}%</strong
                                        >
                                    </span>
                                </div>

                                <div
                                    class="mt-1.5 text-[11px] leading-snug text-slate-700"
                                >
                                    <div>
                                        Código del certificado:
                                        <strong
                                            class="font-mono text-slate-950"
                                            >{{
                                                certificate.codigo_certificado
                                            }}</strong
                                        >
                                    </div>
                                    <div>
                                        Fecha de emisión:
                                        <strong class="text-slate-950">{{
                                            issuedDateDisplay
                                        }}</strong>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="flex min-h-[72px] items-end justify-around gap-6 px-4"
                            >
                                <div
                                    v-if="cfg.mostrar_firma_docente"
                                    class="flex items-end gap-2.5"
                                >
                                    <div
                                        v-if="cfg.mostrar_sellos"
                                        class="mb-1 size-[74px] shrink-0 [&>svg]:size-full"
                                        v-html="docenteStampSvg"
                                    />
                                    <div class="w-[210px] text-center">
                                        <div
                                            class="mb-0.5 flex h-[44px] items-end justify-center"
                                        >
                                            <img
                                                v-if="cfg.url_firma_docente"
                                                :src="cfg.url_firma_docente"
                                                alt="Firma del ponente"
                                                class="max-h-[42px] max-w-[150px] object-contain"
                                            />
                                        </div>
                                        <div
                                            class="border-t border-slate-700 pt-1"
                                        >
                                            <div
                                                class="text-[11px] font-extrabold tracking-wide text-slate-950 uppercase"
                                            >
                                                {{
                                                    cfg.nombre_firmante_docente
                                                }}
                                            </div>
                                            <div
                                                class="text-[9px] font-semibold tracking-wider text-slate-600 uppercase"
                                            >
                                                {{ cfg.cargo_firmante_docente }}
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    v-if="cfg.mostrar_firma_director"
                                    class="flex items-end gap-2.5"
                                >
                                    <div
                                        v-if="cfg.mostrar_sellos"
                                        class="mb-1 size-[74px] shrink-0 [&>svg]:size-full"
                                        v-html="direccionStampSvg"
                                    />
                                    <div class="w-[210px] text-center">
                                        <div
                                            class="mb-0.5 flex h-[44px] items-end justify-center"
                                        >
                                            <img
                                                v-if="cfg.url_firma_director"
                                                :src="cfg.url_firma_director"
                                                alt="Firma de dirección"
                                                class="max-h-[42px] max-w-[150px] object-contain"
                                            />
                                        </div>
                                        <div
                                            class="border-t border-slate-700 pt-1"
                                        >
                                            <div
                                                class="text-[11px] font-extrabold tracking-wide text-slate-950 uppercase"
                                            >
                                                {{
                                                    cfg.nombre_firmante_director
                                                }}
                                            </div>
                                            <div
                                                class="text-[9px] font-semibold tracking-wider text-slate-600 uppercase"
                                            >
                                                {{
                                                    cfg.cargo_firmante_director
                                                }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="border-t border-slate-200 pt-1.5 text-[8.5px] text-slate-500"
                            >
                                {{ cfg.nota_pie }}
                            </div>
                        </div>

                        <!-- BANDA LATERAL DERECHA: IDENTIFICACIÓN + ESCUDO + QR -->
                        <div
                            class="flex flex-col items-center justify-between px-1 py-1.5 text-center"
                        >
                            <div
                                class="w-full rounded-[9px] border border-slate-700 bg-white/95 px-3 py-2 text-left shadow-2xs"
                            >
                                <div
                                    class="mb-1.5 border-b border-slate-300 pb-1 text-center text-[9.5px] font-black tracking-wide text-slate-950 uppercase"
                                >
                                    IDENTIFICACIÓN DEL TITULAR
                                </div>
                                <div
                                    class="text-[9px] leading-snug text-slate-800"
                                >
                                    <strong class="text-slate-950"
                                        >NOMBRE:</strong
                                    >
                                    {{ certificate.nombre_estudiante }}
                                </div>
                                <div
                                    v-if="cfg.mostrar_dni_alumno"
                                    class="mt-0.5 text-[9px] leading-snug text-slate-800"
                                >
                                    <strong class="text-slate-950">DNI:</strong>
                                    {{ certificate.dni }}
                                </div>
                                <div
                                    v-if="hasPublicGrade"
                                    class="mt-0.5 text-[9px] leading-snug text-slate-800"
                                >
                                    <strong class="text-slate-950"
                                        >NOTA:</strong
                                    >
                                    {{ certificate.nota_final }} / 20.00
                                </div>
                            </div>

                            <div
                                v-if="cfg.mostrar_sello_oro"
                                class="flex items-center justify-center [&>svg]:h-[206px] [&>svg]:w-[176px]"
                                v-html="corporativoShieldSvg"
                            />

                            <div
                                v-if="cfg.mostrar_qr"
                                class="flex flex-col items-center gap-1"
                            >
                                <div
                                    class="text-[9.5px] font-extrabold text-slate-900"
                                >
                                    Verificable en:
                                </div>
                                <div
                                    class="size-[110px] rounded-md border border-slate-300 bg-white p-1 [&>svg]:size-full"
                                    v-html="certificate.qr_svg"
                                />
                                <a
                                    :href="certificate.url_verificacion"
                                    target="_blank"
                                    class="max-w-[208px] font-mono text-[7px] break-all text-slate-500 hover:underline"
                                >
                                    {{ certificate.url_verificacion }}
                                </a>
                            </div>
                            <div
                                v-else
                                class="font-mono text-[9.5px] font-bold text-slate-800"
                            >
                                {{ certificate.codigo_certificado }}
                            </div>
                        </div>
                    </div>

                    <!-- CONTENIDO ANVERSO: GEOMÉTRICO VANGUARDIA (CON QR INTEGRADO) -->
                    <div
                        v-else-if="mode === 'vanguardia'"
                        class="relative z-[6] flex h-full flex-col justify-between text-center"
                    >
                        <div
                            class="grid items-center"
                            style="grid-template-columns: 110px 1fr 110px"
                        >
                            <div class="flex justify-start">
                                <div
                                    v-if="cfg.mostrar_sello_oro"
                                    class="size-[76px] [&>svg]:size-full"
                                    v-html="goldMedalSvg"
                                />
                            </div>

                            <div class="text-center">
                                <img
                                    v-if="
                                        cfg.mostrar_logo_institucion &&
                                        cfg.url_logo
                                    "
                                    :src="cfg.url_logo"
                                    alt="Logo Institucional"
                                    class="mx-auto mb-1 max-h-[48px] max-w-[110px] object-contain"
                                />
                                <div
                                    class="text-[13px] font-extrabold tracking-[0.04em] text-slate-900 uppercase"
                                >
                                    {{ cfg.encabezado_institucion }}
                                </div>
                                <div
                                    v-if="cfg.subencabezado_institucion"
                                    class="mt-0.5 text-[9.5px] font-semibold tracking-[0.06em] text-slate-500 uppercase"
                                >
                                    {{ cfg.subencabezado_institucion }}
                                </div>
                            </div>

                            <div />
                        </div>

                        <div>
                            <h2
                                class="text-[33px] leading-tight font-extrabold tracking-tight"
                                :style="{ color: cfg.color_primario }"
                            >
                                {{ cfg.etiqueta_documento }}
                            </h2>
                            <div
                                class="mt-0.5 text-[12px] font-semibold text-slate-700"
                            >
                                {{ cfg.encabezado_institucion }} concede el
                                presente a:
                            </div>
                        </div>

                        <div>
                            <div
                                class="inline-block border-b-2 px-8 py-1 text-[25px] font-extrabold tracking-[0.03em] text-slate-950 uppercase"
                                :style="{ borderColor: cfg.color_primario }"
                            >
                                {{ certificate.nombre_estudiante }}
                            </div>
                            <div
                                v-if="cfg.mostrar_dni_alumno"
                                class="mt-1.5 text-[10.5px] font-bold tracking-[0.12em] uppercase"
                                :style="{ color: cfg.color_primario }"
                            >
                                Documento Nacional de Identidad N°
                                {{ certificate.dni }}
                            </div>
                        </div>

                        <div
                            class="mx-auto max-w-[780px] text-[12px] leading-relaxed text-slate-800"
                        >
                            <div
                                v-if="cfg.texto_subtitulo"
                                class="text-[11.5px] text-slate-700"
                            >
                                {{ cfg.texto_subtitulo }}
                            </div>
                            <strong
                                class="my-1 block text-[21px] leading-snug font-extrabold"
                                :style="{ color: cfg.color_primario }"
                            >
                                {{ certificate.titulo_curso }}
                            </strong>
                            <div>
                                {{ cfg.texto_cuerpo
                                }}<template v-if="cfg.mostrar_fechas">
                                    desarrollado
                                    <strong class="text-slate-900">{{
                                        dateRangeDisplay
                                    }}</strong></template
                                ><template v-if="cfg.mostrar_horas"
                                    >{{ cfg.mostrar_fechas ? ', ' : '' }}con una
                                    duración de
                                    <strong class="text-slate-900">{{
                                        formatearHoras(certificate.horas)
                                    }}</strong></template
                                ><template v-if="cfg.texto_mencion"
                                    >, {{ cfg.texto_mencion }}</template
                                >.
                            </div>

                            <div
                                v-if="hasPublicGrade || hasAttendance"
                                class="mt-2 inline-flex items-center gap-3 border-y border-slate-300 px-4 py-1 text-[11px] text-slate-800"
                            >
                                <span v-if="hasPublicGrade">
                                    Calificación:
                                    <strong
                                        :style="{ color: cfg.color_primario }"
                                    >
                                        {{ certificate.nota_final }} / 20.00
                                    </strong>
                                    ({{ gradeHonorText }})
                                </span>
                                <span
                                    v-if="hasPublicGrade && hasAttendance"
                                    class="font-bold"
                                    :style="{ color: cfg.color_acento }"
                                    >|</span
                                >
                                <span v-if="hasAttendance">
                                    Asistencia Acreditada:
                                    <strong
                                        :style="{ color: cfg.color_primario }"
                                        >{{
                                            certificate.porcentaje_asistencia
                                        }}%</strong
                                    >
                                </span>
                            </div>
                        </div>

                        <!-- FIRMAS LIMPIAS -->
                        <div
                            class="flex min-h-[66px] items-end justify-around gap-8 px-10"
                        >
                            <div
                                v-if="cfg.mostrar_firma_docente"
                                class="relative w-[226px] text-center"
                            >
                                <div
                                    class="relative mb-0.5 flex h-[44px] items-end justify-center"
                                >
                                    <div
                                        v-if="cfg.mostrar_sellos"
                                        class="pointer-events-none absolute right-1 bottom-0.5 z-[1] size-[72px] opacity-75 [&>svg]:size-full"
                                        v-html="docenteStampSvg"
                                    />
                                    <img
                                        v-if="cfg.url_firma_docente"
                                        :src="cfg.url_firma_docente"
                                        alt="Firma del ponente"
                                        class="relative z-[2] max-h-[42px] max-w-[150px] object-contain"
                                    />
                                </div>
                                <div class="border-t border-slate-700 pt-1">
                                    <div
                                        class="text-[11px] font-extrabold tracking-wide text-slate-950 uppercase"
                                    >
                                        {{ cfg.nombre_firmante_docente }}
                                    </div>
                                    <div
                                        class="text-[9px] font-semibold tracking-wider text-slate-600 uppercase"
                                    >
                                        {{ cfg.cargo_firmante_docente }}
                                    </div>
                                </div>
                            </div>

                            <div
                                v-if="cfg.mostrar_firma_director"
                                class="relative w-[226px] text-center"
                            >
                                <div
                                    class="relative mb-0.5 flex h-[44px] items-end justify-center"
                                >
                                    <div
                                        v-if="cfg.mostrar_sellos"
                                        class="pointer-events-none absolute right-1 bottom-0.5 z-[1] size-[72px] opacity-75 [&>svg]:size-full"
                                        v-html="direccionStampSvg"
                                    />
                                    <img
                                        v-if="cfg.url_firma_director"
                                        :src="cfg.url_firma_director"
                                        alt="Firma de dirección"
                                        class="relative z-[2] max-h-[42px] max-w-[150px] object-contain"
                                    />
                                </div>
                                <div class="border-t border-slate-700 pt-1">
                                    <div
                                        class="text-[11px] font-extrabold tracking-wide text-slate-950 uppercase"
                                    >
                                        {{ cfg.nombre_firmante_director }}
                                    </div>
                                    <div
                                        class="text-[9px] font-semibold tracking-wider text-slate-600 uppercase"
                                    >
                                        {{ cfg.cargo_firmante_director }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- BARRA INFERIOR CON QR INTEGRADO (DESPEJADA DE ESQUINA IZQUIERDA) -->
                        <div
                            class="flex items-end justify-between gap-4 pr-1 pl-[162px]"
                        >
                            <div
                                class="text-left text-[11px] leading-snug text-slate-900"
                            >
                                <div class="font-extrabold">
                                    {{ cityIssuedDisplay }}
                                </div>
                                <div>
                                    Código:
                                    <strong
                                        class="font-mono"
                                        :style="{ color: cfg.color_primario }"
                                        >{{
                                            certificate.codigo_certificado
                                        }}</strong
                                    >
                                </div>
                                <div class="text-[8px] text-slate-500">
                                    {{ cfg.nota_pie }}
                                </div>
                            </div>

                            <div
                                v-if="cfg.mostrar_qr"
                                class="flex shrink-0 items-center gap-2.5 rounded-lg border-[1.5px] bg-white px-2.5 py-1.5 shadow-2xs"
                                :style="{ borderColor: cfg.color_primario }"
                            >
                                <div
                                    class="size-[68px] shrink-0 [&>svg]:size-full"
                                    v-html="certificate.qr_svg"
                                />
                                <div
                                    class="text-left text-[8px] leading-tight text-slate-700"
                                >
                                    <div
                                        class="text-[8.8px] font-black uppercase"
                                        :style="{ color: cfg.color_primario }"
                                    >
                                        VERIFICACIÓN QR
                                    </div>
                                    <div>Escanea para validar autenticidad</div>
                                    <div
                                        class="font-mono font-bold text-slate-950"
                                    >
                                        {{ certificate.codigo_certificado }}
                                    </div>
                                    <a
                                        :href="certificate.url_verificacion"
                                        target="_blank"
                                        class="mt-0.5 block max-w-[145px] font-mono text-[6.5px] break-all text-slate-500 hover:underline"
                                    >
                                        {{ certificate.url_verificacion }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CONTENIDO ANVERSO (MODOS CLÁSICO / MODERNO / MINIMAL) -->
                    <div
                        v-else
                        class="relative z-[6] flex h-full flex-col justify-between"
                        :class="
                            mode === 'moderno' ? 'text-left' : 'text-center'
                        "
                    >
                        <!-- CABECERA -->
                        <div
                            v-if="mode === 'moderno'"
                            class="flex items-center justify-between border-b border-slate-200 pb-3"
                        >
                            <div class="flex items-center gap-4">
                                <img
                                    v-if="
                                        cfg.mostrar_logo_institucion &&
                                        cfg.url_logo
                                    "
                                    :src="cfg.url_logo"
                                    alt="Logo Institucional"
                                    class="h-[64px] w-auto max-w-[82px] object-contain"
                                />
                                <div>
                                    <div
                                        class="text-[16px] font-extrabold tracking-wide text-slate-900 uppercase"
                                    >
                                        {{ cfg.encabezado_institucion }}
                                    </div>
                                    <div
                                        v-if="cfg.subencabezado_institucion"
                                        class="mt-0.5 text-[11px] font-semibold tracking-wider uppercase"
                                        :style="{ color: cfg.color_primario }"
                                    >
                                        {{ cfg.subencabezado_institucion }}
                                    </div>
                                </div>
                            </div>

                            <div
                                v-if="cfg.mostrar_sello_oro"
                                class="size-[76px] shrink-0 [&>svg]:size-full"
                                v-html="goldMedalSvg"
                            />
                        </div>

                        <div
                            v-else
                            class="flex items-center justify-between gap-4 pb-1"
                        >
                            <div
                                class="flex h-[70px] w-[88px] shrink-0 items-center justify-center"
                            >
                                <img
                                    v-if="
                                        cfg.mostrar_logo_institucion &&
                                        cfg.url_logo
                                    "
                                    :src="cfg.url_logo"
                                    alt="Logo Institucional"
                                    class="max-h-[66px] max-w-[82px] object-contain"
                                />
                            </div>

                            <div class="min-w-0 flex-1 px-4 text-center">
                                <div
                                    class="text-[17px] leading-tight font-extrabold tracking-[0.06em] text-slate-900 uppercase"
                                >
                                    {{ cfg.encabezado_institucion }}
                                </div>
                                <div
                                    v-if="cfg.subencabezado_institucion"
                                    class="mt-1 text-[10.5px] font-semibold tracking-[0.08em] text-slate-600 uppercase"
                                >
                                    {{ cfg.subencabezado_institucion }}
                                </div>
                            </div>

                            <div
                                class="flex h-[70px] w-[88px] shrink-0 items-center justify-center"
                            >
                                <div
                                    v-if="cfg.mostrar_sello_oro"
                                    class="size-[76px] [&>svg]:size-full"
                                    v-html="goldMedalSvg"
                                />
                            </div>
                        </div>

                        <!-- TÍTULO PRINCIPAL -->
                        <div class="my-1">
                            <h2
                                class="leading-none font-black uppercase"
                                :style="{
                                    fontFamily:
                                        mode === 'moderno'
                                            ? '\'Instrument Sans\', sans-serif'
                                            : '\'Georgia\', \'Times New Roman\', serif',
                                    fontSize:
                                        mode === 'moderno'
                                            ? '38px'
                                            : mode === 'minimal'
                                              ? '36px'
                                              : '42px',
                                    letterSpacing:
                                        mode === 'moderno'
                                            ? '-0.02em'
                                            : '0.16em',
                                    color:
                                        mode === 'minimal'
                                            ? '#0f172a'
                                            : cfg.color_primario,
                                }"
                            >
                                {{ cfg.etiqueta_documento }}
                            </h2>

                            <div
                                class="h-[2.5px]"
                                :class="
                                    mode === 'moderno' ? 'my-2' : 'mx-auto my-2'
                                "
                                :style="{
                                    width: mode === 'moderno' ? '68px' : '96px',
                                    backgroundColor: cfg.color_acento,
                                }"
                            />

                            <p
                                v-if="cfg.texto_subtitulo"
                                class="text-[11.5px] text-slate-600"
                                :class="mode === 'moderno' ? '' : 'italic'"
                            >
                                {{ cfg.texto_subtitulo }}
                            </p>
                        </div>

                        <!-- PARTICIPANTE -->
                        <div class="my-1">
                            <p
                                class="text-[11.5px] tracking-wide text-slate-600"
                                :class="mode === 'moderno' ? '' : 'italic'"
                            >
                                Otorgado en reconocimiento académico a:
                            </p>

                            <div
                                class="mt-1 inline-block border-b-[2px] text-[28px] font-bold tracking-[0.04em] text-slate-950 uppercase"
                                :style="{
                                    fontFamily:
                                        '\'Georgia\', \'Times New Roman\', serif',
                                    padding:
                                        mode === 'moderno'
                                            ? '4px 0'
                                            : '4px 32px',
                                    borderColor:
                                        mode === 'minimal'
                                            ? cfg.color_acento
                                            : cfg.color_primario,
                                }"
                            >
                                {{ certificate.nombre_estudiante }}
                            </div>

                            <div
                                v-if="cfg.mostrar_dni_alumno"
                                class="mt-2 text-[11px] font-bold tracking-[0.14em] uppercase"
                                :style="{ color: cfg.color_primario }"
                            >
                                Documento Nacional de Identidad N°
                                {{ certificate.dni }}
                            </div>
                        </div>

                        <!-- CUERPO Y ACREDITACIÓN -->
                        <div
                            class="text-[13px] leading-relaxed text-slate-700"
                            :class="
                                mode === 'moderno'
                                    ? 'max-w-full'
                                    : 'mx-auto max-w-[880px]'
                            "
                        >
                            <span>{{ cfg.texto_cuerpo }}</span>
                            <strong
                                class="my-1.5 block text-[19px] leading-snug font-extrabold tracking-tight"
                                :style="{
                                    fontFamily:
                                        mode === 'moderno'
                                            ? '\'Instrument Sans\', sans-serif'
                                            : '\'Georgia\', serif',
                                    color: cfg.color_primario,
                                }"
                            >
                                "{{ certificate.titulo_curso }}"
                            </strong>

                            <div class="text-[12px] text-slate-600">
                                <template v-if="cfg.mostrar_fechas">
                                    desarrollado
                                    <strong class="text-slate-900">{{
                                        dateRangeDisplay
                                    }}</strong>
                                </template>
                                <template v-if="cfg.mostrar_horas">
                                    {{ cfg.mostrar_fechas ? ', ' : '' }}con una
                                    duración lectiva de
                                    <strong class="text-slate-900">{{
                                        formatearHoras(certificate.horas)
                                    }}</strong>
                                </template>
                                <template v-if="cfg.texto_mencion">
                                    {{
                                        cfg.mostrar_fechas || cfg.mostrar_horas
                                            ? ', '
                                            : ''
                                    }}{{ cfg.texto_mencion }}
                                </template>
                            </div>

                            <div
                                v-if="hasPublicGrade || hasAttendance"
                                class="mt-2.5 inline-flex items-center gap-3 border-y border-slate-300 px-4 py-1 text-[11.5px] text-slate-800"
                            >
                                <span v-if="hasPublicGrade">
                                    Calificación:
                                    <strong
                                        :style="{ color: cfg.color_primario }"
                                    >
                                        {{ certificate.nota_final }} / 20.00
                                    </strong>
                                    ({{ gradeHonorText }})
                                </span>
                                <span
                                    v-if="hasPublicGrade && hasAttendance"
                                    class="font-bold"
                                    :style="{ color: cfg.color_acento }"
                                >
                                    |
                                </span>
                                <span v-if="hasAttendance">
                                    Asistencia Acreditada:
                                    <strong
                                        :style="{ color: cfg.color_primario }"
                                    >
                                        {{ certificate.porcentaje_asistencia }}%
                                    </strong>
                                </span>
                            </div>
                        </div>

                        <!-- FECHA Y CIUDAD -->
                        <div
                            class="text-[11.5px] font-semibold text-slate-600 italic"
                            :class="
                                mode === 'moderno'
                                    ? 'text-left'
                                    : 'pr-10 text-right'
                            "
                        >
                            {{ cityIssuedDisplay }}
                        </div>

                        <!-- FIRMAS -->
                        <div
                            class="flex min-h-[78px] items-end gap-8"
                            :class="
                                mode === 'moderno'
                                    ? 'justify-start'
                                    : 'justify-around px-6'
                            "
                        >
                            <div
                                v-if="cfg.mostrar_firma_docente"
                                class="relative w-[240px] text-center"
                            >
                                <div
                                    class="relative flex h-[48px] items-end justify-center"
                                >
                                    <div
                                        v-if="cfg.mostrar_sellos"
                                        class="pointer-events-none absolute right-2 -bottom-2 z-[1]"
                                        v-html="docenteStampSvg"
                                    />
                                    <img
                                        v-if="cfg.url_firma_docente"
                                        :src="cfg.url_firma_docente"
                                        alt="Firma del ponente"
                                        class="relative z-[2] max-h-[44px] max-w-[156px] object-contain"
                                    />
                                </div>
                                <div
                                    class="relative z-[3] border-t border-slate-600 pt-1.5"
                                >
                                    <div
                                        class="text-[11.5px] font-extrabold tracking-wide text-slate-950 uppercase"
                                    >
                                        {{ cfg.nombre_firmante_docente }}
                                    </div>
                                    <div
                                        class="text-[9.5px] font-semibold tracking-wider text-slate-600 uppercase"
                                    >
                                        {{ cfg.cargo_firmante_docente }}
                                    </div>
                                </div>
                            </div>

                            <div
                                v-if="showCenterEmblem"
                                class="flex items-center justify-center pb-1 [&>svg]:size-[64px]"
                                v-html="centerEmblemSvg"
                            />

                            <div
                                v-if="cfg.mostrar_firma_director"
                                class="relative w-[240px] text-center"
                            >
                                <div
                                    class="relative flex h-[48px] items-end justify-center"
                                >
                                    <div
                                        v-if="cfg.mostrar_sellos"
                                        class="pointer-events-none absolute right-2 -bottom-2 z-[1]"
                                        v-html="direccionStampSvg"
                                    />
                                    <img
                                        v-if="cfg.url_firma_director"
                                        :src="cfg.url_firma_director"
                                        alt="Firma de dirección"
                                        class="relative z-[2] max-h-[44px] max-w-[156px] object-contain"
                                    />
                                </div>
                                <div
                                    class="relative z-[3] border-t border-slate-600 pt-1.5"
                                >
                                    <div
                                        class="text-[11.5px] font-extrabold tracking-wide text-slate-950 uppercase"
                                    >
                                        {{ cfg.nombre_firmante_director }}
                                    </div>
                                    <div
                                        class="text-[9.5px] font-semibold tracking-wider text-slate-600 uppercase"
                                    >
                                        {{ cfg.cargo_firmante_director }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- PIE ANVERSO -->
                        <div
                            class="flex items-center justify-between border-t border-slate-200 pt-2 text-[9.5px] text-slate-500"
                        >
                            <span>
                                Registro:
                                <strong
                                    class="font-mono"
                                    :style="{ color: cfg.color_primario }"
                                    >{{
                                        certificate.codigo_certificado
                                    }}</strong
                                >
                            </span>
                            <span>
                                Emisión:
                                <strong class="text-slate-700">{{
                                    issuedDateDisplay
                                }}</strong>
                            </span>
                            <span class="truncate font-semibold">{{
                                cfg.nota_pie
                            }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- PÁGINA 2: REVERSO -->
        <div
            v-if="face === 'reverso' || face === 'completa'"
            class="mx-auto flex w-fit flex-col items-center"
        >
            <div
                v-if="showFaceLabel || face === 'completa'"
                class="mb-2 flex items-center justify-between gap-4 font-mono text-[11px] font-bold text-slate-500 dark:text-slate-400"
                :style="{ width: `${scaledWidthPx}px` }"
            >
                <span
                    class="flex items-center gap-1.5 text-[#3484a5] dark:text-amber-300"
                >
                    <QrCode class="size-3.5" />
                    REVERSO: PLAN CURRICULAR Y VALIDACIÓN QR
                </span>
                <span class="hidden sm:inline">297 mm × 210 mm</span>
            </div>

            <div
                class="overflow-hidden rounded-lg shadow-[0_18px_45px_-14px_rgba(15,23,42,0.45)] ring-1 ring-slate-900/10"
                :style="{
                    width: `${scaledWidthPx}px`,
                    height: `${scaledHeightPx}px`,
                }"
            >
                <div
                    class="relative flex flex-col justify-between overflow-hidden select-text"
                    :style="{
                        width: `${BASE_WIDTH}px`,
                        height: `${BASE_HEIGHT}px`,
                        transform: `scale(${scaleFactor})`,
                        transformOrigin: 'top left',
                        backgroundColor: sheetBackground,
                        color: '#0f172a',
                        padding:
                            mode === 'moderno'
                                ? '45px 56px 38px 84px'
                                : mode === 'diplomado'
                                  ? '58px 74px 48px 74px'
                                  : mode === 'corporativo'
                                    ? '42px 42px 38px 52px'
                                    : mode === 'vanguardia'
                                      ? '48px 72px 34px 72px'
                                      : '45px 60px 38px 60px',
                        fontFamily:
                            '\'Instrument Sans\', \'Inter\', \'Segoe UI\', system-ui, sans-serif',
                    }"
                >
                    <!-- MARCOS REVERSO -->
                    <template v-if="mode === 'clasico'">
                        <div
                            class="pointer-events-none absolute z-[4]"
                            :style="{
                                inset: '20px',
                                border: `2px solid ${cfg.color_primario}`,
                            }"
                        />
                        <div
                            class="pointer-events-none absolute z-[4]"
                            :style="{
                                inset: '28px',
                                border: `1px solid ${cfg.color_acento}`,
                            }"
                        />
                    </template>
                    <template v-else-if="mode === 'moderno'">
                        <div
                            class="pointer-events-none absolute inset-y-0 left-0 z-[4]"
                            :style="{
                                width: '46px',
                                backgroundColor: cfg.color_primario,
                            }"
                        />
                        <div
                            class="pointer-events-none absolute inset-y-0 z-[4]"
                            :style="{
                                left: '46px',
                                width: '7px',
                                backgroundColor: cfg.color_acento,
                            }"
                        />
                        <div
                            class="pointer-events-none absolute z-[4]"
                            style="
                                top: 18px;
                                right: 18px;
                                bottom: 18px;
                                left: 60px;
                                border: 1px solid rgba(15, 23, 42, 0.12);
                            "
                        />
                    </template>
                    <template v-else-if="mode === 'diplomado'">
                        <div
                            class="pointer-events-none absolute inset-0 z-[1]"
                            v-html="diplomadoFrameBackSvg"
                        />
                    </template>
                    <template v-else-if="mode === 'corporativo'">
                        <div
                            class="pointer-events-none absolute inset-0 z-[1]"
                            v-html="corporativoFrameBackSvg"
                        />
                    </template>
                    <template v-else-if="mode === 'vanguardia'">
                        <div
                            class="pointer-events-none absolute inset-0 z-[1]"
                            v-html="vanguardiaFrameBackSvg"
                        />
                    </template>
                    <template v-else>
                        <div
                            class="pointer-events-none absolute z-[4]"
                            style="inset: 24px; border: 1px solid #cbd5e1"
                        />
                    </template>

                    <!-- CONTENIDO REVERSO: DIPLOMADO DIAGONAL -->
                    <div
                        v-if="mode === 'diplomado'"
                        class="relative z-[6] flex h-full flex-col justify-between text-left"
                    >
                        <div
                            class="mb-2 flex items-center justify-between gap-4 border-b border-slate-200 pb-2"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <img
                                    v-if="
                                        cfg.mostrar_logo_institucion &&
                                        cfg.url_logo
                                    "
                                    :src="cfg.url_logo"
                                    alt="Logo Institucional"
                                    class="max-h-[50px] max-w-[68px] object-contain"
                                />
                                <div class="min-w-0">
                                    <div
                                        class="text-[14px] leading-tight font-extrabold tracking-[0.04em] text-slate-900 uppercase"
                                    >
                                        {{ cfg.encabezado_institucion }}
                                    </div>
                                    <div
                                        class="mt-0.5 truncate text-[10.5px] font-bold"
                                        :style="{ color: cfg.color_primario }"
                                    >
                                        {{ certificate.titulo_curso }} ({{
                                            certificate.codigo_curso
                                        }})
                                    </div>
                                </div>
                            </div>

                            <div
                                class="shrink-0 border border-slate-300 bg-slate-50 px-2.5 py-1 text-right"
                            >
                                <span
                                    class="block text-[7.5px] font-extrabold tracking-wider text-slate-500 uppercase"
                                    >PLAN CURRICULAR</span
                                >
                                <span
                                    class="block font-mono text-[10.5px] font-extrabold"
                                    :style="{ color: cfg.color_primario }"
                                    >{{
                                        cfg.mostrar_horas
                                            ? `${certificate.horas} HRS.`
                                            : certificate.codigo_certificado
                                    }}</span
                                >
                            </div>
                        </div>

                        <div
                            class="grid min-h-0 flex-1 items-stretch gap-5"
                            :style="{
                                gridTemplateColumns: cfg.mostrar_modulos
                                    ? '2.05fr 0.95fr'
                                    : '1fr',
                            }"
                        >
                            <!-- 2 COLUMNAS DE MÓDULOS -->
                            <div v-if="cfg.mostrar_modulos" class="min-w-0">
                                <div
                                    v-if="cfg.modulos.length === 0"
                                    class="border border-dashed border-slate-300 p-5 text-center text-[11px] text-slate-500"
                                >
                                    Programa académico desarrollado y evaluado
                                    conforme al plan institucional vigente.
                                </div>
                                <template v-else>
                                    <div
                                        class="text-[10.5px] font-black tracking-[0.06em] uppercase"
                                        :class="
                                            ultraDenseModules
                                                ? 'mb-1.5'
                                                : 'mb-2.5'
                                        "
                                        :style="{ color: cfg.color_primario }"
                                    >
                                        CONTENIDO TEMÁTICO DESARROLLADO
                                    </div>
                                    <div
                                        class="grid grid-cols-2 items-start gap-x-5"
                                    >
                                        <div
                                            v-for="(
                                                col, cIdx
                                            ) in diplomadoModuleColumns"
                                            :key="cIdx"
                                            class="flex flex-col"
                                            :class="
                                                ultraDenseModules
                                                    ? 'gap-1.5'
                                                    : 'gap-2.5'
                                            "
                                        >
                                            <div
                                                v-for="(mod, idx) in col.items"
                                                :key="idx"
                                                :class="
                                                    ultraDenseModules
                                                        ? 'text-[9px] leading-tight'
                                                        : 'text-[10px] leading-snug'
                                                "
                                            >
                                                <div
                                                    class="flex items-center gap-1.5 text-[10px] font-extrabold tracking-wide uppercase"
                                                    :style="{
                                                        color: cfg.color_primario,
                                                    }"
                                                >
                                                    <span
                                                        class="text-[8px] leading-none"
                                                        :style="{
                                                            color: cfg.color_acento,
                                                        }"
                                                        >■</span
                                                    >
                                                    <span>{{
                                                        mod.numero ||
                                                        `MÓDULO ${col.startIndex + idx + 1}`
                                                    }}</span>
                                                    <span
                                                        v-if="
                                                            cfg.mostrar_horas &&
                                                            mod.horas
                                                        "
                                                        class="text-[8.5px] font-bold text-slate-500"
                                                    >
                                                        ({{ mod.horas }})
                                                    </span>
                                                </div>
                                                <div
                                                    class="pl-3.5 font-semibold text-slate-900"
                                                >
                                                    {{ mod.titulo }}
                                                </div>
                                                <div
                                                    v-if="mod.temas"
                                                    class="pl-3.5 text-[8.5px] text-slate-600"
                                                >
                                                    {{ mod.temas }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- LATERAL DERECHO: DOCENTES + TABLA NOTA + QR -->
                            <div
                                class="flex flex-col justify-between gap-3 border-l border-slate-200 pl-5"
                            >
                                <div>
                                    <div
                                        class="mb-1.5 text-[11px] font-black tracking-wider text-slate-950 uppercase"
                                    >
                                        DOCENTES:
                                    </div>
                                    <div
                                        class="flex items-start gap-1.5 text-[10px] font-extrabold text-slate-950 uppercase"
                                    >
                                        <span
                                            class="mt-0.5 text-[8px]"
                                            :style="{ color: cfg.color_acento }"
                                            >■</span
                                        >
                                        <span>{{
                                            cfg.nombre_firmante_docente
                                        }}</span>
                                    </div>
                                    <div
                                        class="mt-0.5 pl-3.5 text-[9px] text-slate-600"
                                    >
                                        {{ cfg.cargo_firmante_docente }}
                                    </div>
                                </div>

                                <div
                                    v-if="hasPublicGrade || hasAttendance"
                                    class="w-full border-[1.5px] border-slate-900 bg-white"
                                >
                                    <div
                                        class="border-b-[1.5px] border-slate-900 bg-slate-50 px-2 py-1 text-center text-[11px] font-black tracking-wider text-slate-950 uppercase"
                                    >
                                        {{
                                            certificate.estado === 'aprobado'
                                                ? 'APROBADO'
                                                : certificate.estado.toUpperCase()
                                        }}
                                    </div>
                                    <div
                                        class="grid grid-cols-2 divide-x-[1.5px] divide-slate-900 text-center text-[11.5px] font-black text-slate-950"
                                    >
                                        <div class="px-2 py-1">
                                            {{
                                                hasPublicGrade
                                                    ? 'NOTA'
                                                    : 'ASISTENCIA'
                                            }}
                                        </div>
                                        <div class="px-2 py-1">
                                            {{
                                                hasPublicGrade
                                                    ? certificate.nota_final
                                                    : `${certificate.porcentaje_asistencia}%`
                                            }}
                                        </div>
                                    </div>
                                    <div
                                        v-if="hasPublicGrade && hasAttendance"
                                        class="border-t border-slate-300 px-2 py-0.5 text-center text-[9px] font-bold text-slate-600"
                                    >
                                        ASISTENCIA ACREDITADA:
                                        <strong class="text-slate-900"
                                            >{{
                                                certificate.porcentaje_asistencia
                                            }}%</strong
                                        >
                                    </div>
                                </div>

                                <div
                                    class="flex flex-col items-center gap-1 text-center"
                                >
                                    <template v-if="cfg.mostrar_qr">
                                        <div
                                            class="size-[118px] border border-slate-300 bg-white p-1 [&>svg]:size-full"
                                            v-html="certificate.qr_svg"
                                        />
                                    </template>
                                    <div
                                        class="font-mono text-[10.5px] font-black tracking-wide text-slate-950"
                                    >
                                        CÓDIGO:
                                        {{ certificate.codigo_certificado }}
                                    </div>
                                    <div
                                        class="text-[10px] font-semibold text-slate-700"
                                    >
                                        {{ cityIssuedDisplay }}
                                    </div>
                                    <a
                                        v-if="cfg.mostrar_qr"
                                        :href="certificate.url_verificacion"
                                        target="_blank"
                                        class="max-w-[230px] font-mono text-[7px] break-all text-slate-500 hover:underline"
                                    >
                                        {{ certificate.url_verificacion }}
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- PIE CRYPTO REVERSO -->
                        <div
                            class="mt-1.5 flex items-center justify-between gap-4 border-t border-slate-300 pt-1.5 text-[8.5px] text-slate-600"
                        >
                            <div
                                v-if="
                                    cfg.mostrar_hash &&
                                    certificate.hash_certificado
                                "
                                class="min-w-0 flex-1 truncate font-mono"
                            >
                                <strong class="font-sans text-slate-900"
                                    >HMAC-SHA-256:</strong
                                >
                                {{ certificate.hash_certificado }}
                            </div>
                            <div v-else class="font-bold text-slate-700">
                                {{ cfg.nota_pie }}
                            </div>

                            <div class="shrink-0 text-right">
                                <template v-if="cfg.mostrar_dni_alumno"
                                    >DNI:
                                    <strong class="font-mono">{{
                                        certificate.dni
                                    }}</strong>
                                    · </template
                                >Acta: <strong>{{ issuedDateDisplay }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- CONTENIDO REVERSO (MODOS CLÁSICO / MODERNO / MINIMAL) -->
                    <div
                        v-else
                        class="relative z-[6] flex h-full flex-col justify-between text-left"
                    >
                        <!-- CABECERA REVERSO -->
                        <div
                            class="mb-3 flex items-end justify-between border-b-2 pb-2.5"
                            :class="mode === 'vanguardia' ? 'pr-[168px]' : ''"
                            :style="{ borderColor: cfg.color_primario }"
                        >
                            <div>
                                <div
                                    class="text-[10.5px] font-bold tracking-[0.08em] uppercase"
                                    :style="{ color: cfg.color_primario }"
                                >
                                    {{ cfg.encabezado_institucion }}
                                </div>
                                <h3
                                    class="mt-0.5 text-[18px] font-extrabold text-slate-950"
                                    :style="{
                                        fontFamily:
                                            mode === 'moderno'
                                                ? '\'Instrument Sans\', sans-serif'
                                                : '\'Georgia\', serif',
                                    }"
                                >
                                    Plan Curricular y Verificación Oficial
                                </h3>
                                <p class="text-[11px] text-slate-600">
                                    Programa:
                                    <strong class="text-slate-900">{{
                                        certificate.titulo_curso
                                    }}</strong>
                                    ({{ certificate.codigo_curso }})
                                </p>
                            </div>
                            <div
                                class="text-right text-[10.5px] text-slate-600"
                            >
                                <div>
                                    Registro N°
                                    <strong
                                        class="font-mono"
                                        :style="{ color: cfg.color_primario }"
                                        >{{
                                            certificate.codigo_certificado
                                        }}</strong
                                    >
                                </div>
                                <div v-if="cfg.mostrar_horas">
                                    Carga Lectiva:
                                    <strong>{{
                                        formatearHoras(certificate.horas)
                                    }}</strong>
                                </div>
                            </div>
                        </div>

                        <!-- CUERPO REVERSO -->
                        <div
                            class="grid min-h-0 flex-1"
                            :class="
                                mode === 'corporativo' ? 'gap-[28px]' : 'gap-5'
                            "
                            :style="{
                                gridTemplateColumns: cfg.mostrar_modulos
                                    ? mode === 'corporativo'
                                        ? '1fr 224px'
                                        : '1.45fr 1fr'
                                    : '1fr',
                            }"
                        >
                            <!-- TABLA CURRICULAR -->
                            <div
                                v-if="cfg.mostrar_modulos"
                                class="flex min-h-0 flex-col"
                            >
                                <div
                                    class="mb-2 flex items-center justify-between text-[11px] font-extrabold tracking-wider uppercase"
                                    :style="{ color: cfg.color_primario }"
                                >
                                    <span>Estructura Curricular y Temario</span>
                                    <span
                                        v-if="cfg.mostrar_horas"
                                        class="text-slate-500"
                                    >
                                        {{ certificate.horas }} hrs.
                                    </span>
                                </div>

                                <div
                                    class="flex-1 overflow-hidden border border-slate-300 bg-white"
                                >
                                    <table class="w-full border-collapse">
                                        <thead>
                                            <tr
                                                class="border-b-2 bg-slate-50 text-[9.5px] font-extrabold text-slate-900 uppercase"
                                                :style="{
                                                    borderColor:
                                                        cfg.color_primario,
                                                }"
                                            >
                                                <th
                                                    class="w-[88px] px-2.5 py-2 text-left"
                                                >
                                                    Unidad
                                                </th>
                                                <th
                                                    class="px-2.5 py-2 text-left"
                                                >
                                                    Competencias y Contenido
                                                </th>
                                                <th
                                                    class="w-[74px] px-2.5 py-2 text-right"
                                                >
                                                    Carga
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody
                                            class="divide-y divide-slate-200"
                                        >
                                            <tr v-if="cfg.modulos.length === 0">
                                                <td
                                                    colspan="3"
                                                    class="px-3 py-5 text-center text-[11px] text-slate-500"
                                                >
                                                    Programa académico
                                                    desarrollado y evaluado
                                                    conforme al plan
                                                    institucional vigente.
                                                </td>
                                            </tr>
                                            <tr
                                                v-for="(
                                                    mod, idx
                                                ) in cfg.modulos"
                                                :key="idx"
                                            >
                                                <td
                                                    class="px-2.5 align-top text-[10px] font-extrabold whitespace-nowrap"
                                                    :class="
                                                        denseModules
                                                            ? 'py-1.5'
                                                            : 'py-2'
                                                    "
                                                    :style="{
                                                        color: cfg.color_primario,
                                                    }"
                                                >
                                                    {{ mod.numero }}
                                                </td>
                                                <td
                                                    class="px-2.5 align-top"
                                                    :class="
                                                        denseModules
                                                            ? 'py-1.5'
                                                            : 'py-2'
                                                    "
                                                >
                                                    <div
                                                        class="leading-tight font-bold text-slate-900"
                                                        :class="
                                                            denseModules
                                                                ? 'text-[10px]'
                                                                : 'text-[11px]'
                                                        "
                                                    >
                                                        {{ mod.titulo }}
                                                    </div>
                                                    <div
                                                        class="mt-0.5 leading-snug text-slate-600"
                                                        :class="
                                                            denseModules
                                                                ? 'text-[8.5px]'
                                                                : 'text-[9.5px]'
                                                        "
                                                    >
                                                        {{ mod.temas }}
                                                    </div>
                                                </td>
                                                <td
                                                    class="px-2.5 text-right align-top text-[10px] font-bold whitespace-nowrap text-slate-800"
                                                    :class="
                                                        denseModules
                                                            ? 'py-1.5'
                                                            : 'py-2'
                                                    "
                                                >
                                                    {{ mod.horas }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- PANEL LATERAL DERECHO: ACREDITACIÓN + DOCENTE + QR -->
                            <div class="flex flex-col justify-between gap-3">
                                <div
                                    v-if="hasPublicGrade || hasAttendance"
                                    class="border border-t-[3px] border-slate-300 bg-slate-50 px-3.5 py-2.5"
                                    :style="{
                                        borderTopColor: cfg.color_primario,
                                    }"
                                >
                                    <div
                                        class="mb-1.5 flex items-center justify-between"
                                    >
                                        <span
                                            class="text-[9.5px] font-extrabold tracking-wider text-slate-600 uppercase"
                                        >
                                            Acreditación Académica
                                        </span>
                                        <span
                                            class="px-2 py-0.5 text-[9.5px] font-extrabold tracking-wider text-white uppercase"
                                            :style="{
                                                backgroundColor:
                                                    cfg.color_primario,
                                            }"
                                        >
                                            {{
                                                certificate.estado ===
                                                'aprobado'
                                                    ? 'APROBADO'
                                                    : certificate.estado.toUpperCase()
                                            }}
                                        </span>
                                    </div>
                                    <div
                                        class="flex items-end justify-between gap-2"
                                    >
                                        <div v-if="hasPublicGrade">
                                            <div
                                                class="text-[24px] leading-none font-black text-slate-950"
                                            >
                                                {{ certificate.nota_final }}
                                                <span
                                                    class="text-[12px] font-semibold text-slate-500"
                                                    >/ 20.00</span
                                                >
                                            </div>
                                            <div
                                                class="mt-1 text-[10px] font-bold"
                                                :style="{
                                                    color: cfg.color_primario,
                                                }"
                                            >
                                                {{ gradeHonorText }}
                                            </div>
                                        </div>
                                        <div v-else>
                                            <div
                                                class="text-[24px] leading-none font-black text-slate-950"
                                            >
                                                {{
                                                    certificate.porcentaje_asistencia
                                                }}%
                                            </div>
                                            <div
                                                class="mt-1 text-[10px] font-bold"
                                                :style="{
                                                    color: cfg.color_primario,
                                                }"
                                            >
                                                Asistencia Acreditada
                                            </div>
                                        </div>

                                        <div
                                            v-if="
                                                hasPublicGrade && hasAttendance
                                            "
                                            class="text-right text-[10px] text-slate-600"
                                        >
                                            <span>Asistencia</span>
                                            <strong
                                                class="block text-[15px] text-slate-900"
                                            >
                                                {{
                                                    certificate.porcentaje_asistencia
                                                }}%
                                            </strong>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="border border-slate-200 bg-white px-3.5 py-2.5"
                                >
                                    <div
                                        class="text-[9px] font-bold tracking-wider text-slate-500 uppercase"
                                    >
                                        Ponente / Docente Responsable
                                    </div>
                                    <div
                                        class="mt-0.5 text-[12px] font-extrabold text-slate-950 uppercase"
                                    >
                                        {{ cfg.nombre_firmante_docente }}
                                    </div>
                                    <div class="text-[10px] text-slate-600">
                                        {{ cfg.cargo_firmante_docente }} ·
                                        {{ cfg.encabezado_institucion }}
                                    </div>
                                </div>

                                <div
                                    v-if="cfg.mostrar_qr"
                                    class="flex items-center border-[1.5px] bg-white"
                                    :class="
                                        mode === 'corporativo'
                                            ? 'gap-2 p-2'
                                            : 'gap-3 p-2.5'
                                    "
                                    :style="{ borderColor: cfg.color_primario }"
                                >
                                    <div
                                        class="shrink-0 border border-slate-200 bg-white p-1 [&>svg]:size-full"
                                        :class="
                                            mode === 'corporativo'
                                                ? 'size-[68px]'
                                                : 'size-[92px]'
                                        "
                                        v-html="certificate.qr_svg"
                                    />
                                    <div class="min-w-0 flex-1">
                                        <div
                                            class="flex items-center gap-1 text-[10px] font-extrabold tracking-wide uppercase"
                                            :style="{
                                                color: cfg.color_primario,
                                            }"
                                        >
                                            <QrCode class="size-3.5 shrink-0" />
                                            <span>Verificación Permanente</span>
                                        </div>
                                        <p
                                            class="mt-0.5 text-[8.5px] leading-snug text-slate-600"
                                        >
                                            Escanee para validar la firma
                                            criptográfica en línea sin fecha de
                                            caducidad.
                                        </p>
                                        <a
                                            :href="certificate.url_verificacion"
                                            target="_blank"
                                            class="mt-1 flex items-center gap-1 bg-slate-100 px-1.5 py-1 font-mono text-[8px] font-bold break-all text-slate-800 hover:underline"
                                        >
                                            <ExternalLink
                                                class="size-2.5 shrink-0"
                                            />
                                            <span class="truncate">{{
                                                certificate.url_verificacion
                                            }}</span>
                                        </a>
                                        <div
                                            class="mt-1 text-[8.5px] text-slate-600"
                                        >
                                            Registro:
                                            <strong
                                                class="font-mono text-slate-900"
                                                >{{
                                                    certificate.codigo_certificado
                                                }}</strong
                                            >
                                            <template
                                                v-if="cfg.mostrar_dni_alumno"
                                            >
                                                · DNI:
                                                <strong
                                                    class="font-mono text-slate-900"
                                                    >{{
                                                        certificate.dni
                                                    }}</strong
                                                >
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- PIE CRYPTO REVERSO -->
                        <div
                            class="mt-2 flex items-center justify-between gap-4 border-t border-slate-300 pt-2 text-[9px] text-slate-600"
                            :class="[
                                mode === 'vanguardia' ? 'pl-[162px]' : '',
                                mode === 'corporativo' ? 'pr-[252px]' : '',
                            ]"
                        >
                            <div
                                v-if="
                                    cfg.mostrar_hash &&
                                    certificate.hash_certificado
                                "
                                class="min-w-0 flex-1"
                            >
                                <div
                                    class="flex items-center gap-1 font-bold text-slate-900"
                                >
                                    <ShieldCheck
                                        class="size-3 shrink-0"
                                        :style="{ color: cfg.color_primario }"
                                    />
                                    <span
                                        >Huella Criptográfica
                                        HMAC-SHA-256:</span
                                    >
                                </div>
                                <div
                                    class="font-mono text-[8px] break-all text-slate-600 select-all"
                                >
                                    {{ certificate.hash_certificado }}
                                </div>
                            </div>
                            <div v-else class="font-bold text-slate-700">
                                {{ cfg.nota_pie }}
                            </div>

                            <div class="shrink-0 text-right">
                                Acta: <strong>{{ issuedDateDisplay }}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
