<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { GraduationCap, Send, ShieldCheck } from '@lucide/vue';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { notify } from '@/lib/notify';

const props = defineProps<{
    open: boolean;
    rolActual: string;
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const opcionesRol = computed(() => {
    const lista: Array<{
        valor: 'docente' | 'admin';
        etiqueta: string;
        descripcion: string;
    }> = [];

    if (props.rolActual === 'participante') {
        lista.push({
            valor: 'docente',
            etiqueta: 'Docente / Instructor',
            descripcion:
                'Permite gestionar capacitaciones asignadas, proyectar QR de asistencia, registrar notas y emitir certificados.',
        });
    }

    if (props.rolActual === 'participante' || props.rolActual === 'docente') {
        lista.push({
            valor: 'admin',
            etiqueta: 'Administrador',
            descripcion:
                'Permite crear cursos, administrar inscripciones, reabrir actas y gestionar docentes y participantes.',
        });
    }

    return lista;
});

const formulario = useForm({
    rol_solicitado: (props.rolActual === 'docente' ? 'admin' : 'docente') as
        | 'docente'
        | 'admin',
    referencia: '',
    motivo: '',
});

watch(
    () => props.open,
    (abierto) => {
        if (abierto) {
            formulario.clearErrors();
            formulario.rol_solicitado =
                props.rolActual === 'docente' ? 'admin' : 'docente';
        }
    },
);

function enviarSolicitud(): void {
    formulario.post('/solicitudes-rol', {
        preserveScroll: true,
        onSuccess: (pagina) => {
            const flash = pagina.props.flash as
                | Record<string, string | null>
                | undefined;
            formulario.reset('referencia', 'motivo');
            emit('update:open', false);
            notify.success(
                'Solicitud enviada',
                flash?.success ||
                    'Tu solicitud fue enviada al Super Administrador para su revisión.',
            );
        },
        onError: (errores) => {
            const mensaje = Object.values(errores)[0];
            if (mensaje) {
                notify.error('No se pudo enviar', String(mensaje));
            }
        },
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="(val) => emit('update:open', val)">
        <DialogContent
            class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 sm:max-w-lg dark:border-slate-800 dark:bg-slate-950"
        >
            <DialogHeader class="space-y-1">
                <DialogTitle
                    class="flex items-center gap-2 text-base font-black text-slate-950 dark:text-white"
                >
                    <ShieldCheck
                        class="size-5 shrink-0 text-[#3484a5] dark:text-[#88c0d7]"
                    />
                    Solicitar Ascenso de Rol
                </DialogTitle>
                <DialogDescription
                    class="text-xs font-medium text-slate-600 dark:text-slate-400"
                >
                    El Super Administrador recibirá tu solicitud por correo
                    institucional y evaluará otorgarte los permisos solicitados.
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="enviarSolicitud">
                <div class="space-y-2">
                    <Label
                        class="text-xs font-black text-slate-800 dark:text-slate-200"
                    >
                        ¿Qué rol deseas solicitar?
                    </Label>
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <button
                            v-for="opcion in opcionesRol"
                            :key="opcion.valor"
                            type="button"
                            class="flex cursor-pointer flex-col items-start gap-1 rounded-xl border p-3 text-left transition-all"
                            :class="
                                formulario.rol_solicitado === opcion.valor
                                    ? 'border-[#3484a5] bg-sky-50/80 ring-2 ring-[#3484a5]/25 dark:border-[#3484a5] dark:bg-[#153542]/40'
                                    : 'border-slate-200 bg-white hover:border-slate-300 dark:border-slate-800 dark:bg-slate-900'
                            "
                            @click="formulario.rol_solicitado = opcion.valor"
                        >
                            <div class="flex items-center gap-1.5">
                                <GraduationCap
                                    v-if="opcion.valor === 'docente'"
                                    class="size-4 text-amber-600 dark:text-amber-400"
                                />
                                <ShieldCheck
                                    v-else
                                    class="size-4 text-[#296d88] dark:text-[#88c0d7]"
                                />
                                <span
                                    class="text-xs font-black text-slate-900 dark:text-white"
                                >
                                    {{ opcion.etiqueta }}
                                </span>
                            </div>
                            <span
                                class="text-[11px] leading-snug text-slate-600 dark:text-slate-400"
                            >
                                {{ opcion.descripcion }}
                            </span>
                        </button>
                    </div>
                    <InputError :message="formulario.errors.rol_solicitado" />
                </div>

                <div class="space-y-1.5">
                    <Label
                        for="solicitud-referencia"
                        class="text-xs font-bold text-slate-800 dark:text-slate-200"
                    >
                        Unidad orgánica / Cargo / Referencia (opcional)
                    </Label>
                    <Input
                        id="solicitud-referencia"
                        v-model="formulario.referencia"
                        type="text"
                        maxlength="180"
                        placeholder="Ej: OTI - Especialista en Sistemas"
                        class="h-10 text-xs font-medium"
                    />
                    <InputError :message="formulario.errors.referencia" />
                </div>

                <div class="space-y-1.5">
                    <Label
                        for="solicitud-motivo"
                        class="text-xs font-bold text-slate-800 dark:text-slate-200"
                    >
                        Justificación de la solicitud *
                    </Label>
                    <textarea
                        id="solicitud-motivo"
                        v-model="formulario.motivo"
                        rows="4"
                        maxlength="1000"
                        required
                        placeholder="Explica brevemente por qué necesitas este rol (ej. capacitaciones que dictarás o funciones administrativas asignadas)..."
                        class="w-full rounded-xl border border-input bg-transparent px-3 py-2 text-xs font-medium shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                    <div
                        class="flex items-center justify-between text-[11px] text-slate-500"
                    >
                        <span>Mínimo 15 caracteres</span>
                        <span>{{ formulario.motivo.length }}/1000</span>
                    </div>
                    <InputError :message="formulario.errors.motivo" />
                </div>

                <DialogFooter class="flex gap-2 pt-2 sm:justify-end">
                    <Button
                        type="button"
                        variant="ghost"
                        class="min-h-10 cursor-pointer rounded-xl text-xs font-bold sm:min-h-9"
                        :disabled="formulario.processing"
                        @click="emit('update:open', false)"
                    >
                        Cancelar
                    </Button>
                    <Button
                        type="submit"
                        class="min-h-10 cursor-pointer rounded-xl bg-[#3484a5] px-4 text-xs font-extrabold text-white shadow-xs hover:bg-[#153542] sm:min-h-9"
                        :disabled="
                            formulario.processing ||
                            formulario.motivo.trim().length < 15
                        "
                    >
                        <Spinner v-if="formulario.processing" />
                        <Send v-else class="mr-1.5 size-3.5" />
                        <span>{{
                            formulario.processing
                                ? 'Enviando...'
                                : 'Enviar solicitud'
                        }}</span>
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
