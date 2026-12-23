<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import type { DestinoInscripcionCredencial } from '@/composables/usarModalCredencial';
import { copyToClipboard } from '@/lib/clipboard';
import { formatearNombrePersona } from '@/lib/formateadores';
import { Copy } from '@lucide/vue';

const props = defineProps<{
    open: boolean;
    courseTitle?: string;
    enrollment: DestinoInscripcionCredencial | null;
    isLoading?: boolean;
    qrSvg: string;
    qrCode?: string;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'copyCode', code: string): void;
}>();

function resolvedCode(): string {
    if (props.qrCode) return props.qrCode;
    if (props.enrollment?.codigo_credencial) {
        return props.enrollment.codigo_credencial;
    }
    if (props.enrollment?.curso_id) {
        return `INS-${props.enrollment.curso_id}-${props.enrollment.dni}`;
    }
    return '';
}

async function handleCopy(): Promise<void> {
    const code = resolvedCode();
    if (!code) return;
    await copyToClipboard(code, { fallbackTitle: 'Código de acreditación' });
    emit('copyCode', code);
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="w-[94vw] overflow-hidden rounded-3xl border border-slate-200 bg-white p-0 shadow-2xl sm:max-w-md dark:border-slate-800 dark:bg-slate-950"
        >
            <div class="space-y-1.5 bg-[#153542] p-6 text-center text-white">
                <span
                    class="inline-block rounded-full bg-white/20 px-3 py-0.5 text-[10px] font-black tracking-wider uppercase"
                >
                    SIGC-MDSJ • Acreditación Digital
                </span>

                <DialogTitle class="pt-1 text-lg font-black text-white">
                    Credencial Oficial de Alumno
                </DialogTitle>

                <DialogDescription
                    v-if="courseTitle"
                    class="line-clamp-1 text-xs text-sky-200"
                >
                    {{ courseTitle }}
                </DialogDescription>
                <DialogDescription v-else class="text-xs text-sky-200">
                    Presenta este código al ingresar a la clase para registrar
                    tu asistencia.
                </DialogDescription>
            </div>

            <div class="space-y-4 p-6 text-center">
                <div
                    class="mx-auto flex w-full max-w-[292px] flex-col items-center rounded-2xl border-2 border-dashed border-slate-200 bg-white p-4 shadow-inner dark:border-slate-700"
                >
                    <div
                        v-if="isLoading"
                        class="flex aspect-square w-full max-w-[260px] items-center justify-center text-xs font-bold text-slate-500"
                    >
                        Generando QR...
                    </div>

                    <div
                        v-else-if="qrSvg"
                        v-html="qrSvg"
                        class="flex w-full max-w-[260px] justify-center [&>svg]:h-auto [&>svg]:w-full"
                    />

                    <div
                        v-else
                        class="p-3 text-xs font-bold text-slate-600 dark:text-slate-400"
                    >
                        No se pudo generar el QR de la credencial.
                    </div>

                    <div
                        class="mt-2 font-mono text-xs font-black text-slate-900 dark:text-white"
                    >
                        {{ resolvedCode() }}
                    </div>
                </div>

                <div
                    class="space-y-1 text-xs text-slate-800 dark:text-slate-200"
                >
                    <div
                        class="text-base font-black text-slate-950 dark:text-white"
                    >
                        {{ formatearNombrePersona(enrollment, 'Participante') }}
                    </div>

                    <div>
                        DNI:
                        <strong class="font-mono text-sm">{{
                            enrollment?.dni
                        }}</strong>
                    </div>

                    <div
                        v-if="enrollment?.correo"
                        class="font-medium text-slate-500"
                    >
                        {{ enrollment?.correo }}
                    </div>
                </div>

                <div class="flex flex-col gap-2 border-t pt-2 sm:flex-row">
                    <Button
                        v-if="resolvedCode()"
                        type="button"
                        variant="secondary"
                        size="sm"
                        class="flex flex-1 items-center justify-center gap-1.5 border border-slate-200 text-xs font-bold dark:border-slate-800"
                        @click="handleCopy"
                    >
                        <Copy class="size-3.5 text-[#296d88]" />
                        <span>Copiar Código</span>
                    </Button>

                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="flex-1 text-xs font-bold"
                        @click="emit('update:open', false)"
                    >
                        Cerrar Credencial
                    </Button>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
