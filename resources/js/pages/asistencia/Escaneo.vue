<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { notify } from '@/lib/notify';
import {
    ArrowLeft,
    CheckCircle2,
    Clock3,
    Loader2,
    QrCode,
    ShieldCheck,
} from '@lucide/vue';

const props = defineProps<{
    curso: {
        id: number;
        codigo: string;
        titulo: string;
    };
    sesion: number;
    inscripcion: {
        id: number;
        nombre_completo: string;
        sesiones_asistidas: number;
    };
}>();
const course = props.curso;
const session = props.sesion;
const enrollment = props.inscripcion;

const processing = ref(false);
const completed = ref(false);

function registerAttendance(): void {
    if (processing.value || completed.value) {
        return;
    }

    processing.value = true;
    router.post(
        window.location.href,
        {},
        {
            preserveScroll: true,
            onSuccess: (page) => {
                const flash = page.props.flash as
                    | Record<string, string | null>
                    | undefined;
                if (flash?.error) {
                    notify.error('No se pudo registrar', flash.error);
                    return;
                }
                if (flash?.warning) {
                    notify.warning('Atención', flash.warning);
                    return;
                }
                completed.value = true;
                if (flash?.success) {
                    notify.success('Asistencia registrada', flash.success);
                }
            },
            onError: (errors) => {
                const msg =
                    Object.values(errors)[0] ||
                    'No se pudo registrar la asistencia. Intenta nuevamente.';
                notify.error('Error al registrar', String(msg));
            },
            onFinish: () => {
                processing.value = false;
            },
        },
    );
}
</script>

<template>
    <AppLayout>
        <Head title="Registrar asistencia" />

        <div
            class="mx-auto w-full max-w-7xl min-w-0 px-4 py-6 sm:px-6 sm:py-8 lg:px-8"
        >
            <Card
                class="mx-auto max-w-xl gap-0 overflow-hidden border-[#3484a5]/20 py-0 shadow-lg dark:border-[#3484a5]/40"
            >
                <CardHeader class="bg-[#153542] px-5 py-5 text-white sm:px-6">
                    <div class="flex items-center gap-3">
                        <div
                            class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white/10"
                        >
                            <QrCode class="size-6 text-amber-300" />
                        </div>
                        <div class="min-w-0">
                            <CardTitle class="text-xl"
                                >Asistencia digital</CardTitle
                            >
                            <CardDescription class="break-words text-sky-200">
                                {{ course.codigo }} · Sesión {{ session }}
                            </CardDescription>
                        </div>
                    </div>
                </CardHeader>

                <CardContent class="space-y-6 p-5 sm:p-8">
                    <div class="space-y-1 text-center">
                        <p
                            class="text-xs font-black tracking-wider break-words text-[#3484a5] uppercase dark:text-[#badbe9]"
                        >
                            {{ course.titulo }}
                        </p>
                        <h1
                            class="text-xl font-black break-words text-slate-950 sm:text-2xl dark:text-white"
                        >
                            {{ enrollment.nombre_completo }}
                        </h1>
                        <p class="text-sm text-slate-600 dark:text-slate-400">
                            Confirma tu presencia en esta sesión desde tu cuenta
                            verificada.
                        </p>
                    </div>

                    <div
                        class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-200"
                    >
                        <ShieldCheck class="mt-0.5 size-5 shrink-0" />
                        <p class="text-sm leading-relaxed">
                            El enlace QR está firmado, vinculado a este curso y
                            expira automáticamente.
                        </p>
                    </div>

                    <div v-if="completed" class="space-y-4 text-center">
                        <CheckCircle2
                            class="mx-auto size-14 text-emerald-600"
                        />
                        <div>
                            <h2
                                class="text-lg font-black text-slate-950 dark:text-white"
                            >
                                Asistencia registrada
                            </h2>
                            <p
                                class="mt-1 text-sm text-slate-600 dark:text-slate-400"
                            >
                                Tu asistencia para la sesión {{ session }} fue
                                guardada correctamente.
                            </p>
                        </div>
                        <div
                            class="flex flex-col justify-center gap-2 pt-2 sm:flex-row"
                        >
                            <Button
                                as-child
                                variant="outline"
                                class="min-h-11 text-xs font-bold sm:min-h-10"
                            >
                                <Link :href="`/cursos/${course.id}`">
                                    <ArrowLeft class="mr-1.5 size-3.5" />
                                    Volver al curso
                                </Link>
                            </Button>
                            <Button
                                as-child
                                class="min-h-11 bg-[#3484a5] text-xs font-bold text-white hover:bg-[#153542] sm:min-h-10"
                            >
                                <Link href="/panel">Ir al panel</Link>
                            </Button>
                        </div>
                    </div>

                    <Button
                        v-else
                        type="button"
                        class="h-12 w-full bg-[#3484a5] text-sm font-black text-white hover:bg-[#153542]"
                        :disabled="processing"
                        @click="registerAttendance"
                    >
                        <Loader2
                            v-if="processing"
                            class="mr-2 size-4 animate-spin"
                        />
                        <CheckCircle2
                            v-else
                            class="mr-2 size-4 text-amber-300"
                        />
                        {{
                            processing
                                ? 'Guardando asistencia...'
                                : 'Confirmar mi asistencia'
                        }}
                    </Button>

                    <div
                        class="flex items-center justify-center gap-2 text-xs text-slate-500 dark:text-slate-400"
                    >
                        <Clock3 class="size-3.5 shrink-0" />
                        <span>Solo se puede registrar una vez por sesión.</span>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
