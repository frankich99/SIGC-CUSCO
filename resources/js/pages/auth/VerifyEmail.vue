<script setup lang="ts">
import { Form, Head, router, useForm } from '@inertiajs/vue3';
import { MailWarning, ShieldCheck } from '@lucide/vue';
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { code, send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'Verificación de correo',
        description:
            'Ingresa el código de 6 dígitos que enviamos a tu correo electrónico para activar tu cuenta.',
    },
});

const props = defineProps<{
    status?: string;
    correoUsuario?: string | null;
    errorEnvioCorreo?: string | null;
    modoRegistroPendiente?: boolean;
}>();

const COOLDOWN_REENVIO_SEGUNDOS = 45;

const inputCodigoRef = ref<{ $el?: HTMLElement | null } | null>(null);
const reenviandoPendiente = ref(false);
const cancelandoPendiente = ref(false);
const segundosEspera = ref(
    props.status === 'verification-link-sent' ? COOLDOWN_REENVIO_SEGUNDOS : 0,
);
let intervaloEspera: ReturnType<typeof setInterval> | null = null;

function limpiarTemporizadorEspera(): void {
    if (intervaloEspera !== null) {
        clearInterval(intervaloEspera);
        intervaloEspera = null;
    }
}

function iniciarTemporizadorReenvio(
    segundos = COOLDOWN_REENVIO_SEGUNDOS,
): void {
    limpiarTemporizadorEspera();
    segundosEspera.value = segundos;

    if (typeof window === 'undefined' || segundos <= 0) {
        return;
    }

    intervaloEspera = setInterval(() => {
        if (segundosEspera.value <= 1) {
            segundosEspera.value = 0;
            limpiarTemporizadorEspera();
        } else {
            segundosEspera.value -= 1;
        }
    }, 1000);
}

onMounted(() => {
    if (segundosEspera.value > 0) {
        iniciarTemporizadorReenvio(segundosEspera.value);
    }
});

watch(
    () => props.status,
    (nuevoEstado) => {
        if (nuevoEstado === 'verification-link-sent') {
            iniciarTemporizadorReenvio();
        }
    },
);

onUnmounted(() => {
    limpiarTemporizadorEspera();
});

const formularioCodigo = useForm({
    codigo: '',
});

function normalizarCodigo(evento: Event): void {
    const input = evento.target as HTMLInputElement;
    const soloDigitos = input.value.replace(/\D/g, '').slice(0, 6);
    const cambio = soloDigitos !== formularioCodigo.codigo;
    input.value = soloDigitos;
    formularioCodigo.codigo = soloDigitos;
    formularioCodigo.clearErrors('codigo');

    if (cambio && soloDigitos.length === 6 && !formularioCodigo.processing) {
        enviarCodigo();
    }
}

function enviarCodigo(): void {
    if (formularioCodigo.processing || formularioCodigo.codigo.length !== 6) {
        return;
    }

    const destino = props.modoRegistroPendiente
        ? '/registro/verificar'
        : code.url();

    formularioCodigo.post(destino, {
        preserveScroll: true,
        onError: () => {
            formularioCodigo.codigo = '';
            void nextTick(() => {
                if (inputCodigoRef.value?.$el instanceof HTMLElement) {
                    inputCodigoRef.value.$el.focus();
                    return;
                }
                document.getElementById('codigo')?.focus();
            });
        },
    });
}

function reenviarCodigoPendiente(): void {
    if (reenviandoPendiente.value || segundosEspera.value > 0) {
        return;
    }

    reenviandoPendiente.value = true;
    iniciarTemporizadorReenvio();
    router.post(
        '/registro/verificar/reenviar',
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                reenviandoPendiente.value = false;
            },
        },
    );
}

function cancelarRegistroPendiente(): void {
    if (cancelandoPendiente.value) {
        return;
    }

    cancelandoPendiente.value = true;
    router.post(
        '/registro/verificar/cancelar',
        {},
        {
            onFinish: () => {
                cancelandoPendiente.value = false;
            },
        },
    );
}
</script>

<template>
    <div class="space-y-5">
        <Head title="Verificación de correo" />

        <p
            v-if="correoUsuario"
            class="text-center text-xs font-medium break-all text-slate-600 dark:text-slate-400"
        >
            Correo destinatario:
            <span class="font-bold text-slate-900 dark:text-slate-100">{{
                correoUsuario
            }}</span>
        </p>

        <div
            v-if="errorEnvioCorreo"
            role="alert"
            class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-3 text-left text-xs font-medium text-rose-900 dark:border-rose-900/70 dark:bg-rose-950/40 dark:text-rose-200"
        >
            <MailWarning
                class="mt-0.5 size-4 shrink-0 text-rose-600 dark:text-rose-400"
            />
            <span>{{ errorEnvioCorreo }}</span>
        </div>

        <div
            v-else-if="status === 'verification-link-sent'"
            class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-center text-xs font-semibold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300"
        >
            Se ha enviado un nuevo código de verificación de 6 dígitos a tu
            correo electrónico.
        </div>

        <form class="space-y-4" @submit.prevent="enviarCodigo">
            <div class="space-y-2">
                <Label
                    for="codigo"
                    class="block text-center text-xs font-bold text-slate-800 dark:text-slate-200"
                >
                    Código de verificación (6 dígitos)
                </Label>
                <Input
                    id="codigo"
                    ref="inputCodigoRef"
                    name="codigo"
                    type="text"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="6"
                    placeholder="000000"
                    autofocus
                    required
                    :model-value="formularioCodigo.codigo"
                    @input="normalizarCodigo"
                    class="h-12 text-center font-mono text-2xl font-black tracking-[0.45em] placeholder:tracking-[0.35em] placeholder:text-slate-300 dark:placeholder:text-slate-600"
                />
                <InputError
                    :message="formularioCodigo.errors.codigo"
                    class="text-center"
                />
            </div>

            <Button
                type="submit"
                class="h-auto min-h-10 w-full bg-[#296d88] py-2 font-bold whitespace-normal text-white hover:bg-[#1f556b]"
                :disabled="
                    formularioCodigo.processing ||
                    formularioCodigo.codigo.length !== 6
                "
            >
                <Spinner v-if="formularioCodigo.processing" />
                <ShieldCheck v-else class="mr-1.5 size-4 shrink-0" />
                Verificar código
            </Button>
        </form>

        <div
            v-if="modoRegistroPendiente"
            class="space-y-4 border-t border-slate-200 pt-4 text-center dark:border-slate-800"
        >
            <Button
                type="button"
                :disabled="reenviandoPendiente || segundosEspera > 0"
                variant="secondary"
                class="h-auto min-h-9 w-full py-2 text-xs whitespace-normal sm:text-sm"
                @click="reenviarCodigoPendiente"
            >
                <Spinner v-if="reenviandoPendiente" />
                {{
                    segundosEspera > 0
                        ? `Reenviar código (${segundosEspera}s)`
                        : 'Reenviar código de verificación'
                }}
            </Button>

            <button
                type="button"
                :disabled="cancelandoPendiente"
                class="mx-auto block cursor-pointer text-sm font-medium text-slate-600 underline underline-offset-4 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-200"
                @click="cancelarRegistroPendiente"
            >
                Cancelar y usar otro correo
            </button>
        </div>

        <Form
            v-else
            v-bind="send.form()"
            class="space-y-4 border-t border-slate-200 pt-4 text-center dark:border-slate-800"
            @start="iniciarTemporizadorReenvio()"
            v-slot="{ processing }"
        >
            <Button
                type="submit"
                :disabled="processing || segundosEspera > 0"
                variant="secondary"
                class="h-auto min-h-9 w-full py-2 text-xs whitespace-normal sm:text-sm"
            >
                <Spinner v-if="processing" />
                {{
                    segundosEspera > 0
                        ? `Reenviar código (${segundosEspera}s)`
                        : 'Reenviar código de verificación'
                }}
            </Button>

            <TextLink
                :href="logout()"
                as="button"
                class="mx-auto block text-sm"
                @click="router.flushAll()"
            >
                Cerrar sesión
            </TextLink>
        </Form>
    </div>
</template>
