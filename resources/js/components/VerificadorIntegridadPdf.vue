<script setup lang="ts">
import { ref, watch } from 'vue';
import {
    AlertTriangle,
    CheckCircle2,
    FileCheck,
    KeyRound,
    Loader2,
    Search,
    ShieldCheck,
    UploadCloud,
    X,
} from '@lucide/vue';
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
import { firstErrorMessage, postJson } from '@/lib/http';
import { notify } from '@/lib/notify';

interface ServerIntegrityResult {
    exito: boolean;
    verificado: boolean;
    firma_valida: boolean;
    hash_coincide?: boolean;
    codigo_certificado?: string;
    hash_certificado?: string;
    nombre_estudiante?: string;
    codigo_curso?: string;
    titulo_curso?: string;
    issued_at?: string | null;
    mensaje: string;
}

const props = defineProps<{
    expectedHash?: string | null;
    certificateCode?: string | null;
}>();

const manualCode = ref(props.certificateCode || '');
const manualHash = ref(props.expectedHash || '');
const selectedFileName = ref<string | null>(null);
const fileBinarySha256 = ref<string | null>(null);
const isVerifying = ref(false);
const errorMsg = ref<string | null>(null);
const verificationResult = ref<ServerIntegrityResult | null>(null);

watch(
    () => props.certificateCode,
    (val) => {
        if (val) {
            manualCode.value = val;
        }
    },
);

watch(
    () => props.expectedHash,
    (val) => {
        if (val) {
            manualHash.value = val;
        }
    },
);

async function verifyAgainstServer() {
    const code = manualCode.value.trim();
    const hash = manualHash.value.trim();

    if (!code) {
        errorMsg.value =
            'Ingrese el código oficial del certificado (ej. CERT-2026-...) o seleccione el PDF emitido.';
        notify.warning('Código requerido', errorMsg.value, 2500);
        return;
    }

    isVerifying.value = true;
    errorMsg.value = null;
    verificationResult.value = null;

    try {
        const res = await postJson<ServerIntegrityResult>(
            '/api/certificados/verificar-integridad',
            {
                codigo_certificado: code,
                hash_certificado: hash || undefined,
            },
        );

        verificationResult.value = res.data;

        if (res.ok && res.data?.verificado) {
            notify.success(
                'Certificado Auténtico (HMAC)',
                res.data.mensaje,
                3200,
            );
        } else {
            const msg = firstErrorMessage(
                res.data,
                'No se pudo validar la autenticidad criptográfica del certificado.',
            );
            errorMsg.value = msg;
            notify.error('Verificación Fallida', msg, 3500);
        }
    } catch {
        errorMsg.value =
            'No se pudo conectar con el servidor oficial para verificar la firma.';
        notify.error('Error de conexión', errorMsg.value, 3000);
    } finally {
        isVerifying.value = false;
    }
}

async function handleFileChange(event: Event) {
    const input = event.target as HTMLInputElement;
    if (!input.files || input.files.length === 0) return;

    const file = input.files[0];
    if (file.type !== 'application/pdf' && !file.name.endsWith('.pdf')) {
        errorMsg.value = 'Por favor seleccione un archivo en formato PDF.';
        notify.warning(
            'Formato no válido',
            'Seleccione un archivo en formato PDF.',
            2500,
        );
        return;
    }

    selectedFileName.value = file.name;
    errorMsg.value = null;
    isVerifying.value = true;
    fileBinarySha256.value = null;
    verificationResult.value = null;

    try {
        const arrayBuffer = await file.arrayBuffer();
        const hashBuffer = await crypto.subtle.digest('SHA-256', arrayBuffer);
        const hashArray = Array.from(new Uint8Array(hashBuffer));
        fileBinarySha256.value = hashArray
            .map((b) => b.toString(16).padStart(2, '0'))
            .join('');

        // Extraer código oficial (CERT-...) y huella HMAC si están presentes en texto del PDF
        const textSample = new TextDecoder('latin1').decode(arrayBuffer);
        const codeMatch = textSample.match(/\b(CERT-[A-Z0-9-]{6,})\b/);
        const hashMatch = textSample.match(/\b([a-f0-9]{64})\b/i);

        if (codeMatch?.[1]) {
            manualCode.value = codeMatch[1];
        }
        if (hashMatch?.[1]) {
            manualHash.value = hashMatch[1].toLowerCase();
        }

        if (manualCode.value.trim()) {
            await verifyAgainstServer();
        } else {
            notify.info(
                'Huella del archivo calculada',
                'Si el PDF fue generado vía impresión del navegador con flujos comprimidos, ingrese también el Código de Registro impreso al pie para validar su firma HMAC.',
                4500,
            );
        }
    } catch {
        errorMsg.value =
            'No se pudo analizar criptográficamente el archivo PDF.';
        notify.error('Error de lectura', errorMsg.value, 3000);
    } finally {
        isVerifying.value = false;
    }
}

function resetVerification() {
    selectedFileName.value = null;
    fileBinarySha256.value = null;
    verificationResult.value = null;
    errorMsg.value = null;
}
</script>

<template>
    <Card
        class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50/50 shadow-sm dark:border-slate-800 dark:bg-slate-900/50"
    >
        <CardHeader class="border-b bg-white pb-3 dark:bg-slate-950">
            <div class="flex min-w-0 items-center gap-2">
                <div
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#1a6b8a] font-black text-white"
                >
                    <ShieldCheck class="size-4.5" />
                </div>
                <div class="min-w-0">
                    <CardTitle
                        class="text-sm font-black break-words text-slate-950 dark:text-white"
                    >
                        Verificación Criptográfica Oficial HMAC-SHA-256
                    </CardTitle>
                    <CardDescription
                        class="text-xs break-words text-slate-600 dark:text-slate-400"
                    >
                        Valida en tiempo real la autenticidad de la firma
                        institucional emitida por SIGC-MDSJ mediante código de
                        registro o archivo PDF.
                    </CardDescription>
                </div>
            </div>
        </CardHeader>

        <CardContent class="space-y-4 p-4 text-xs sm:p-5">
            <!-- Verificación por Código Oficial + Huella HMAC -->
            <form
                @submit.prevent="verifyAgainstServer"
                class="space-y-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950"
            >
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="min-w-0 space-y-1">
                        <Label for="verify-cert-code" class="text-xs font-bold">
                            Código Oficial de Certificado *
                        </Label>
                        <Input
                            id="verify-cert-code"
                            v-model="manualCode"
                            type="text"
                            placeholder="Ej: CERT-2026-UNSAAC-001-0001"
                            class="h-11 font-mono text-xs font-bold sm:h-10"
                        />
                    </div>
                    <div class="min-w-0 space-y-1">
                        <Label for="verify-cert-hash" class="text-xs font-bold">
                            Firma HMAC SHA-256 (opcional, 64 hex)
                        </Label>
                        <Input
                            id="verify-cert-hash"
                            v-model="manualHash"
                            type="text"
                            maxlength="64"
                            placeholder="Opcional: huella impresa en el reverso"
                            class="h-11 font-mono text-xs sm:h-10"
                        />
                    </div>
                </div>

                <Button
                    type="submit"
                    :disabled="isVerifying || !manualCode.trim()"
                    class="h-auto min-h-11 w-full cursor-pointer bg-[#1a6b8a] py-2.5 text-center text-xs font-black whitespace-normal text-white hover:bg-[#153542] sm:h-10 sm:w-auto"
                >
                    <Loader2
                        v-if="isVerifying"
                        class="mr-2 size-4 shrink-0 animate-spin"
                    />
                    <Search v-else class="mr-2 size-4 shrink-0" />
                    Validar Firma Oficial en Servidor
                </Button>
            </form>

            <!-- Carga / Extracción desde PDF -->
            <div
                v-if="!selectedFileName"
                class="relative space-y-2 rounded-xl border-2 border-dashed border-slate-300 p-6 text-center transition-colors hover:border-[#1a6b8a] hover:bg-sky-50/50 dark:border-slate-700 dark:hover:border-[#3484a5] dark:hover:bg-sky-950/20"
            >
                <input
                    type="file"
                    accept=".pdf,application/pdf"
                    aria-label="Seleccionar archivo PDF del certificado"
                    class="absolute inset-0 cursor-pointer opacity-0"
                    @change="handleFileChange"
                />
                <div
                    class="mx-auto flex size-10 items-center justify-center rounded-full bg-[#1a6b8a]/10 text-[#1a6b8a] dark:bg-[#1a6b8a]/30 dark:text-[#88c0d7]"
                >
                    <UploadCloud class="size-5" />
                </div>
                <div class="font-bold text-slate-800 dark:text-slate-200">
                    Opcional: arrastra tu diploma PDF para extraer código y
                    huella locales
                </div>
                <p class="text-[11px] text-slate-500">
                    La huella binaria local identifica tu copia PDF, mientras el
                    servidor valida la firma criptográfica inmutable
                    HMAC-SHA-256.
                </p>
            </div>

            <div
                v-else
                class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-950"
            >
                <div class="flex min-w-0 items-center gap-2">
                    <FileCheck
                        class="size-5 shrink-0 text-[#1a6b8a] dark:text-[#88c0d7]"
                    />
                    <div class="min-w-0">
                        <div
                            class="truncate font-bold text-slate-900 dark:text-white"
                        >
                            {{ selectedFileName }}
                        </div>
                        <div
                            v-if="fileBinarySha256"
                            class="truncate font-mono text-[10px] text-slate-500"
                        >
                            SHA-256 archivo: {{ fileBinarySha256 }}
                        </div>
                    </div>
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="min-h-11 min-w-11 shrink-0 p-0 sm:min-h-9 sm:min-w-9"
                    aria-label="Limpiar archivo PDF"
                    @click="resetVerification"
                >
                    <X class="size-4" />
                </Button>
            </div>

            <!-- Resultado de Verificación Oficial -->
            <div
                v-if="verificationResult && verificationResult.verificado"
                class="space-y-2 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-emerald-950 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-100"
            >
                <div class="flex items-start gap-2.5">
                    <CheckCircle2
                        class="mt-0.5 size-5 shrink-0 text-emerald-700 dark:text-emerald-400"
                    />
                    <div class="min-w-0 flex-1 space-y-1 break-words">
                        <div class="text-sm font-black">
                            Certificado Auténtico e Íntegro (HMAC-SHA-256
                            Verificado)
                        </div>
                        <p class="text-xs leading-relaxed">
                            {{ verificationResult.mensaje }}
                        </p>
                        <div
                            class="grid grid-cols-1 gap-1.5 pt-2 text-[11px] sm:grid-cols-2"
                        >
                            <div>
                                <span class="font-bold">Titular:</span>
                                {{ verificationResult.nombre_estudiante }}
                            </div>
                            <div>
                                <span class="font-bold">Emitido:</span>
                                {{ verificationResult.issued_at || 'Oficial' }}
                            </div>
                            <div class="sm:col-span-2">
                                <span class="font-bold">Capacitación:</span>
                                {{ verificationResult.titulo_curso }} ({{
                                    verificationResult.codigo_curso
                                }})
                            </div>
                        </div>
                        <div
                            v-if="verificationResult.hash_certificado"
                            class="mt-2 flex items-center gap-1.5 rounded bg-white/80 px-2.5 py-1.5 font-mono text-[10px] break-all dark:bg-slate-900/70"
                        >
                            <KeyRound
                                class="size-3.5 shrink-0 text-emerald-700"
                            />
                            <span>{{
                                verificationResult.hash_certificado
                            }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-else-if="
                    errorMsg ||
                    (verificationResult && !verificationResult.verificado)
                "
                class="flex items-start gap-2.5 rounded-xl border border-red-300 bg-red-50 p-4 text-red-950 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200"
            >
                <AlertTriangle
                    class="mt-0.5 size-5 shrink-0 text-red-600 dark:text-red-400"
                />
                <div class="min-w-0 flex-1 break-words">
                    <div class="text-sm font-black">Alerta de Verificación</div>
                    <p class="mt-0.5 text-xs break-words">
                        {{ errorMsg || verificationResult?.mensaje }}
                    </p>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
