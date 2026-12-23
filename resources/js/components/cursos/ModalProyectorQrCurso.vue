<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Clock, Loader2, RefreshCw } from '@lucide/vue';

defineProps<{
    open: boolean;
    courseTitle: string;
    courseCode: string;
    selectedSession: number;
    currentTime: string;
    isLoadingQr: boolean;
    qrLoadError: string | null;
    sessionQrSvg: string;
    qrSecondsLeft: number | null;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="flex max-h-[92dvh] w-[95vw] flex-col gap-0 overflow-hidden rounded-3xl border border-sky-200 bg-white p-0 shadow-2xl sm:max-w-xl dark:bg-slate-950 [&_[data-slot=dialog-close]]:text-white/80 [&_[data-slot=dialog-close]]:hover:bg-white/15 [&_[data-slot=dialog-close]]:hover:text-white"
        >
            <div
                class="shrink-0 space-y-2 bg-[#153542] px-4 pt-9 pb-5 text-center text-white sm:p-6"
            >
                <div
                    class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-black tracking-wider text-amber-300 uppercase"
                >
                    <Clock class="size-3.5 shrink-0" />
                    Hora Oficial Cusco: {{ currentTime }}
                </div>

                <DialogTitle
                    class="text-lg font-black tracking-tight text-white sm:text-2xl"
                >
                    Asistencia en Vivo · Sesión {{ selectedSession }}
                </DialogTitle>

                <DialogDescription
                    class="mx-auto max-w-md text-xs break-words text-sky-200"
                >
                    {{ courseTitle }} ({{ courseCode }})
                </DialogDescription>
            </div>

            <div
                class="custom-scrollbar flex min-h-0 flex-1 flex-col items-center space-y-4 overflow-y-auto p-4 sm:p-6"
            >
                <div
                    v-if="isLoadingQr"
                    class="rounded-2xl border-4 border-[#3484a5]/30 bg-white p-4 shadow-md"
                >
                    <Loader2 class="size-8 animate-spin text-[#3484a5]" />
                </div>

                <div
                    v-else-if="qrLoadError && !sessionQrSvg"
                    class="max-w-sm rounded-2xl border border-red-200 bg-red-50 p-4 text-xs font-bold text-red-800 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300"
                >
                    {{ qrLoadError }}
                </div>

                <div
                    v-else-if="sessionQrSvg"
                    class="flex w-full max-w-[260px] justify-center rounded-2xl border-4 border-[#3484a5]/30 bg-white p-4 shadow-md [&>svg]:h-auto [&>svg]:w-full"
                    v-html="sessionQrSvg"
                ></div>

                <p
                    v-if="qrLoadError && sessionQrSvg"
                    class="text-[11px] font-bold text-amber-700"
                >
                    No se pudo renovar el QR; reintentando…
                </p>

                <div class="space-y-1 text-center">
                    <p
                        v-if="qrSecondsLeft !== null"
                        class="inline-flex items-center gap-1.5 rounded-2xl bg-red-50 px-3 py-1 text-xs font-black text-red-800 sm:rounded-full dark:bg-red-950/40 dark:text-red-300"
                    >
                        <RefreshCw class="size-3.5 shrink-0" />
                        Este QR se renueva solo · vence en
                        {{ Math.floor(qrSecondsLeft / 60) }}:{{
                            String(qrSecondsLeft % 60).padStart(2, '0')
                        }}
                    </p>

                    <p class="max-w-sm text-[11px] text-slate-500">
                        Escanea con tu cámara para confirmar tu asistencia desde
                        tu cuenta verificada. El enlace expira automáticamente y
                        se genera uno nuevo.
                    </p>
                </div>

                <Button
                    size="sm"
                    variant="outline"
                    class="min-h-10 w-full text-xs font-bold sm:min-h-8 sm:w-auto"
                    @click="emit('update:open', false)"
                >
                    Cerrar Proyector
                </Button>
            </div>
        </DialogContent>
    </Dialog>
</template>
