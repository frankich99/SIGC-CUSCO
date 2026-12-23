<script setup lang="ts">
import { ref, computed, watch, onUnmounted } from 'vue';
import { activeToasts, removeToast, type ActiveToast } from '@/lib/notify';
import {
    CheckCircle2,
    XCircle,
    AlertTriangle,
    Info,
    HelpCircle,
    X,
    Clock,
    Pause,
} from '@lucide/vue';

// Obtener estrictamente una única notificación activa (la más reciente)
const currentToast = computed<ActiveToast | null>(() => {
    const list = activeToasts.value.filter(
        (t) => !t.position || t.position === 'top-end',
    );
    return list.length > 0 ? list[list.length - 1] : null;
});

const remainingMs = ref<number>(0);
const totalDuration = ref<number>(0);
const isPaused = ref<boolean>(false);
let timerInterval: ReturnType<typeof setInterval> | null = null;
let lastTick: number = 0;

function stopTimer() {
    if (timerInterval) {
        clearInterval(timerInterval);
        timerInterval = null;
    }
}

function startTimer(duration: number) {
    stopTimer();
    if (!duration || duration <= 0) {
        totalDuration.value = 0;
        remainingMs.value = 0;
        return;
    }

    totalDuration.value = duration;
    remainingMs.value = duration;
    isPaused.value = false;
    lastTick = Date.now();

    timerInterval = setInterval(() => {
        if (isPaused.value) {
            lastTick = Date.now();
            return;
        }

        const now = Date.now();
        const elapsed = now - lastTick;
        lastTick = now;
        remainingMs.value = Math.max(0, remainingMs.value - elapsed);

        if (remainingMs.value <= 0) {
            stopTimer();
            if (currentToast.value) {
                removeToast(currentToast.value.id);
            }
        }
    }, 40);
}

function pauseTimer() {
    isPaused.value = true;
}

function resumeTimer() {
    lastTick = Date.now();
    isPaused.value = false;
}

watch(
    () => currentToast.value?.id,
    (newId) => {
        if (newId && currentToast.value) {
            startTimer(currentToast.value.timer);
        } else {
            stopTimer();
        }
    },
    { immediate: true },
);

onUnmounted(() => {
    stopTimer();
});

const progressPercent = computed(() => {
    if (totalDuration.value <= 0) return 0;
    return Math.max(
        0,
        Math.min(100, (remainingMs.value / totalDuration.value) * 100),
    );
});

const secondsLeft = computed(() => {
    return Math.max(1, Math.ceil(remainingMs.value / 1000));
});

function accentBorder(icon: string) {
    switch (icon) {
        case 'success':
            return 'border-l-4 border-l-emerald-500';
        case 'error':
            return 'border-l-4 border-l-red-600';
        case 'warning':
            return 'border-l-4 border-l-amber-500';
        case 'info':
            return 'border-l-4 border-l-sky-500';
        default:
            return 'border-l-4 border-l-slate-500';
    }
}

function progressBarColor(icon: string) {
    switch (icon) {
        case 'success':
            return 'bg-emerald-500';
        case 'error':
            return 'bg-red-600';
        case 'warning':
            return 'bg-amber-500';
        case 'info':
            return 'bg-sky-500';
        default:
            return 'bg-slate-500';
    }
}
</script>

<template>
    <!-- CONTENEDOR FLOTANTE TOP-END: EXACTAMENTE UNA NOTIFICACIÓN ACTIVA -->
    <div
        aria-live="polite"
        class="pointer-events-none fixed top-2.5 right-2.5 z-[99999] flex max-w-[calc(100vw-1.25rem)] flex-col items-end overflow-hidden sm:top-4 sm:right-4"
    >
        <Transition
            enter-active-class="transform ease-out duration-300 transition"
            enter-from-class="-translate-y-3 opacity-0 scale-95"
            enter-to-class="translate-y-0 opacity-100 scale-100"
            leave-active-class="transition ease-in duration-200"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="-translate-y-3 opacity-0 scale-95"
        >
            <div
                v-if="currentToast"
                :key="currentToast.id"
                role="status"
                class="group pointer-events-auto relative flex w-[min(22rem,calc(100vw-1.5rem))] max-w-full items-start gap-2.5 overflow-hidden rounded-xl border border-slate-200 bg-white/95 px-3.5 py-3 text-left shadow-xl backdrop-blur-md transition-all dark:border-slate-800 dark:bg-slate-900/95"
                :class="accentBorder(currentToast.icon)"
                @mouseenter="pauseTimer"
                @mouseleave="resumeTimer"
            >
                <!-- ICONO COMPACTO ESTILO SWEETALERT2 -->
                <div class="mt-0.5 shrink-0">
                    <!-- Success -->
                    <div
                        v-if="currentToast.icon === 'success'"
                        class="flex size-6 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 shadow-xs ring-2 ring-emerald-500/20 dark:bg-emerald-950/80 dark:text-emerald-400"
                    >
                        <CheckCircle2 class="size-3.5 stroke-[2.8]" />
                    </div>

                    <!-- Error -->
                    <div
                        v-else-if="currentToast.icon === 'error'"
                        class="flex size-6 items-center justify-center rounded-full bg-red-100 text-red-600 shadow-xs ring-2 ring-red-500/20 dark:bg-red-950/80 dark:text-red-400"
                    >
                        <XCircle class="size-3.5 stroke-[2.8]" />
                    </div>

                    <!-- Warning -->
                    <div
                        v-else-if="currentToast.icon === 'warning'"
                        class="flex size-6 items-center justify-center rounded-full bg-amber-100 text-amber-600 shadow-xs ring-2 ring-amber-500/20 dark:bg-amber-950/80 dark:text-amber-400"
                    >
                        <AlertTriangle class="size-3.5 stroke-[2.8]" />
                    </div>

                    <!-- Info -->
                    <div
                        v-else-if="currentToast.icon === 'info'"
                        class="flex size-6 items-center justify-center rounded-full bg-sky-100 text-sky-600 shadow-xs ring-2 ring-sky-500/20 dark:bg-sky-950/80 dark:text-sky-400"
                    >
                        <Info class="size-3.5 stroke-[2.8]" />
                    </div>

                    <!-- Question / Default -->
                    <div
                        v-else
                        class="flex size-6 items-center justify-center rounded-full bg-slate-100 text-slate-700 ring-2 ring-slate-400/20 dark:bg-slate-800 dark:text-slate-300"
                    >
                        <HelpCircle class="size-3.5 stroke-[2.8]" />
                    </div>
                </div>

                <!-- CONTENIDO DEL TOAST: COMPACTO, LEGIBLE Y ELEGANTE -->
                <div class="min-w-0 flex-1 pr-1">
                    <p
                        class="text-xs leading-tight font-black break-words text-slate-900 dark:text-white"
                    >
                        {{ currentToast.title }}
                    </p>
                    <p
                        v-if="currentToast.text"
                        class="mt-0.5 text-[11px] leading-snug font-medium break-words text-slate-600 dark:text-slate-400"
                    >
                        {{ currentToast.text }}
                    </p>
                </div>

                <!-- ACCIONES DE CABECERA: TEMPORIZADOR VISIBLE + BOTÓN CERRAR -->
                <div class="ml-1 flex shrink-0 items-center gap-1.5">
                    <!-- Indicador visible del temporizador -->
                    <div
                        v-if="currentToast.timer > 0"
                        class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 font-mono text-[10px] font-bold transition-all select-none"
                        :class="
                            isPaused
                                ? 'bg-amber-100 text-amber-800 ring-1 ring-amber-400/40 dark:bg-amber-950/80 dark:text-amber-300'
                                : 'bg-slate-100 text-slate-500 dark:bg-slate-800/80 dark:text-slate-400'
                        "
                        :title="
                            isPaused
                                ? 'Temporizador en pausa (mouse encima)'
                                : `Cierre automático en ${secondsLeft}s`
                        "
                    >
                        <Pause
                            v-if="isPaused"
                            class="size-2.5 animate-pulse text-amber-600 dark:text-amber-400"
                        />
                        <Clock v-else class="size-2.5 text-slate-400" />
                        <span>{{
                            isPaused ? 'Pausa' : `${secondsLeft}s`
                        }}</span>
                    </div>

                    <!-- Botón cerrar discreto -->
                    <button
                        type="button"
                        aria-label="Cerrar notificación"
                        class="cursor-pointer rounded-md p-1 text-slate-400 transition-colors hover:text-slate-700 dark:hover:text-slate-200"
                        title="Cerrar notificación"
                        @click="removeToast(currentToast.id)"
                    >
                        <X class="size-3.5" />
                    </button>
                </div>

                <!-- LÍNEA DE TIEMPO / BARRA DE PROGRESO INFERIOR -->
                <div
                    v-if="
                        currentToast.timerProgressBar && currentToast.timer > 0
                    "
                    class="absolute right-0 bottom-0 left-0 h-[3.5px] overflow-hidden bg-slate-100 dark:bg-slate-800"
                >
                    <div
                        class="h-full origin-left transition-[width] duration-75 ease-linear"
                        :class="progressBarColor(currentToast.icon)"
                        :style="{ width: `${progressPercent}%` }"
                    />
                </div>
            </div>
        </Transition>
    </div>
</template>
