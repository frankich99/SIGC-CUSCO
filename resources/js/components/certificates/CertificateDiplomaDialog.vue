<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import {
    Award,
    Check,
    CheckCircle2,
    Copy,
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
import CertificateSheetView from '@/components/certificates/CertificateSheetView.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    type CertificateRecord,
    printCertificate,
    resolveCertificateConfig,
} from '@/lib/certificateTemplate';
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
const canvasContainerRef = ref<HTMLElement | null>(null);
const measuredCanvasHeight = ref<number>(0);
let canvasObserver: ResizeObserver | null = null;

function syncCanvasHeight(): void {
    if (!canvasContainerRef.value) {
        return;
    }
    const nextHeight = canvasContainerRef.value.clientHeight;
    if (nextHeight > 0) {
        measuredCanvasHeight.value = nextHeight;
    }
}

function attachCanvasObserver(): void {
    canvasObserver?.disconnect();
    canvasObserver = null;
    if (typeof ResizeObserver !== 'undefined' && canvasContainerRef.value) {
        syncCanvasHeight();
        canvasObserver = new ResizeObserver(() => syncCanvasHeight());
        canvasObserver.observe(canvasContainerRef.value);
    }
}

onBeforeUnmount(() => {
    canvasObserver?.disconnect();
    canvasObserver = null;
});

const viewportSheetMaxHeight = computed(() => {
    if (previewTab.value === 'completa' || measuredCanvasHeight.value <= 0) {
        return 0;
    }
    const reservedSpace = props.verifiedByQr ? 92 : 44;
    return Math.max(260, measuredCanvasHeight.value - reservedSpace);
});

const cfg = computed(() =>
    props.certificate ? resolveCertificateConfig(props.certificate) : null,
);

watch(
    () => props.open,
    async (isOpen) => {
        if (isOpen) {
            previewTab.value = 'anverso';
            zoomScale.value = 100;
            await nextTick();
            attachCanvasObserver();
        } else {
            canvasObserver?.disconnect();
            canvasObserver = null;
        }
    },
);

function zoomIn(): void {
    if (zoomScale.value < 130) {
        zoomScale.value += 15;
    }
}

function zoomOut(): void {
    if (zoomScale.value > 70) {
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
                Diploma Oficial de Capacitación - SIGC
            </DialogTitle>
            <DialogDescription class="sr-only">
                Vista previa oficial del certificado emitido, con anverso,
                reverso y verificación por código QR.
            </DialogDescription>

            <!-- BARRA SUPERIOR DEL VISOR -->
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
                                'SIGC • Capacitación Oficial'
                            }}</span>
                            <span class="text-slate-600">•</span>
                            <span class="font-mono font-bold text-amber-400">{{
                                certificate?.certificate_code
                            }}</span>
                        </div>
                    </div>
                </div>

                <!-- SELECTOR DE CARA -->
                <div
                    class="flex items-center rounded-xl border border-slate-800 bg-slate-950 p-1 shadow-inner"
                >
                    <button
                        type="button"
                        @click="previewTab = 'anverso'"
                        class="flex min-h-9 cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold transition-all sm:min-h-8"
                        :class="
                            previewTab === 'anverso'
                                ? 'text-white shadow-xs'
                                : 'text-slate-400 hover:bg-slate-900 hover:text-white'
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
                        <span>Anverso</span>
                    </button>
                    <button
                        type="button"
                        @click="previewTab = 'reverso'"
                        class="flex min-h-9 cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold transition-all sm:min-h-8"
                        :class="
                            previewTab === 'reverso'
                                ? 'text-white shadow-xs'
                                : 'text-slate-400 hover:bg-slate-900 hover:text-white'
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
                        <QrCode class="size-3.5 text-sky-300" />
                        <span>Reverso y QR</span>
                    </button>
                    <button
                        type="button"
                        @click="previewTab = 'completa'"
                        class="flex min-h-9 cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold transition-all sm:min-h-8"
                        :class="
                            previewTab === 'completa'
                                ? 'text-white shadow-xs'
                                : 'text-slate-400 hover:bg-slate-900 hover:text-white'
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
                        <span class="sm:hidden">Ambas</span>
                        <span class="hidden sm:inline"
                            >Ambas Caras (2 Páginas)</span
                        >
                    </button>
                </div>

                <!-- ZOOM Y PDF -->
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
                        <span>Imprimir / PDF</span>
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

            <!-- LIENZO A4 ADAPTATIVO 1:1 -->
            <div
                v-if="certificate"
                ref="canvasContainerRef"
                class="relative flex min-h-0 flex-1 flex-col items-center justify-start space-y-5 overflow-x-auto overflow-y-auto bg-zinc-950 p-3 sm:p-5 lg:p-6"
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
                        <span>
                            Verificación Criptográfica Exitosa: El certificado
                            digital coincide con los registros inmutables y no
                            caduca.
                        </span>
                    </div>
                    <Badge
                        variant="outline"
                        class="border-emerald-600 bg-emerald-900/40 font-mono text-emerald-300"
                    >
                        VALIDADO
                    </Badge>
                </div>

                <div class="flex w-full max-w-[1123px] justify-center">
                    <CertificateSheetView
                        :certificate="certificate"
                        :face="previewTab"
                        :zoom-scale="zoomScale"
                        :max-height="viewportSheetMaxHeight"
                        :show-face-label="previewTab === 'completa'"
                    />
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
