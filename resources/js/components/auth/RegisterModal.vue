<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Eye, EyeOff, Loader2, UserPlus } from '@lucide/vue';
import { soloDigitos } from '@/lib/formateadores';
import { consultarDniConCache } from '@/lib/dniCache';
import { BOTONES_TEMA, MODAL_TEMA } from '@/lib/tema';
import { useAuthModal } from '@/composables/useAuthModal';
import { notify } from '@/lib/notify';
import { store as registerStore } from '@/routes/register';

const props = withDefaults(
    defineProps<{
        open?: boolean | null;
    }>(),
    {
        open: null,
    },
);

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
    (e: 'switchToLogin'): void;
}>();

const page = usePage();
const politicaContrasena = computed(() => {
    const politica = page.props.politica_contrasena;
    return typeof politica === 'string' && politica.trim()
        ? politica
        : 'Mín. 8 caracteres';
});

const { isRegisterModalOpen, switchToLogin: composableSwitchToLogin } =
    useAuthModal();

let dniAbortController: AbortController | null = null;

function cancelarAutocompletadoDni(): void {
    if (dniAbortController !== null) {
        dniAbortController.abort();
        dniAbortController = null;
    }
}

onUnmounted(() => {
    cancelarAutocompletadoDni();
});

watch(
    () => props.open,
    (val) => {
        if (typeof val === 'boolean') {
            isRegisterModalOpen.value = val;
        }
    },
    { immediate: true },
);

// Control reactivo bidireccional del estado abierto
const isOpen = computed({
    get: () => isRegisterModalOpen.value,
    set: (val: boolean) => {
        isRegisterModalOpen.value = val;
        emit('update:open', val);
    },
});

watch(isOpen, (abierto) => {
    if (!abierto) {
        cancelarAutocompletadoDni();
    }
});

const showPassword = ref(false);
const showConfirmPassword = ref(false);

const form = useForm({
    name: '',
    paterno: '',
    materno: '',
    email: '',
    dni: '',
    password: '',
    password_confirmation: '',
});

function handleSwitchToLogin() {
    emit('switchToLogin');
    composableSwitchToLogin();
}

async function autocompletarPorDni(dniLimpio: string): Promise<void> {
    if (
        form.name.trim() !== '' &&
        form.paterno.trim() !== '' &&
        form.materno.trim() !== ''
    ) {
        return;
    }

    cancelarAutocompletadoDni();
    const controller = new AbortController();
    dniAbortController = controller;

    try {
        const resultado = await consultarDniConCache(
            dniLimpio,
            controller.signal,
        );
        if (
            controller.signal.aborted ||
            form.dni !== dniLimpio ||
            !resultado.exito ||
            !resultado.datos
        ) {
            return;
        }

        if (!form.name.trim() && resultado.datos.nombres) {
            form.name = resultado.datos.nombres;
            form.clearErrors('name');
        }
        if (!form.paterno.trim() && resultado.datos.paterno) {
            form.paterno = resultado.datos.paterno;
            form.clearErrors('paterno');
        }
        if (!form.materno.trim() && resultado.datos.materno) {
            form.materno = resultado.datos.materno;
            form.clearErrors('materno');
        }
    } catch {
        // Silencioso para no bloquear el registro si RENIEC no está disponible
    } finally {
        if (dniAbortController === controller) {
            dniAbortController = null;
        }
    }
}

function actualizarDniRegistro(valor: string | number): void {
    const limpio = soloDigitos(String(valor), 8);
    form.dni = limpio;
    form.clearErrors('dni');

    if (limpio.length === 8) {
        void autocompletarPorDni(limpio);
    } else {
        cancelarAutocompletadoDni();
    }
}

function submitRegister(): void {
    if (form.processing) {
        return;
    }

    cancelarAutocompletadoDni();

    form.post(registerStore.url(), {
        onSuccess: () => {
            isOpen.value = false;
            form.reset('password', 'password_confirmation');
            notify.success(
                '¡Registro Exitoso!',
                'Revisa tu correo electrónico para verificar tu cuenta.',
                5000,
            );
        },
        onError: () => {
            const firstErr =
                Object.values(form.errors)[0] ||
                'Por favor verifique los datos del formulario.';
            notify.error('Error al registrarse', firstErr, 3000);
        },
    });
}
</script>

<template>
    <Dialog :open="isOpen" @update:open="isOpen = $event">
        <DialogContent :class="MODAL_TEMA.dialogoAutenticacion">
            <!-- Header Superior del Modal (FIJO) -->
            <div class="shrink-0 p-5 pr-12 pb-2 sm:p-6">
                <DialogHeader class="space-y-1 text-left">
                    <div
                        class="flex items-center gap-2 text-[11px] font-black tracking-wider text-[#3484a5] uppercase dark:text-[#badbe9]"
                    >
                        <picture class="size-4.5 shrink-0">
                            <source
                                srcset="/images/mdsj/escudo_sm.webp"
                                type="image/webp"
                            />
                            <img
                                src="/images/mdsj/escudo_sm.png"
                                alt="MDSJ"
                                class="size-4.5 object-contain"
                                width="18"
                                height="18"
                                loading="lazy"
                            />
                        </picture>
                        <span>MDSJ • Registro Oficial</span>
                    </div>
                    <DialogTitle
                        class="text-lg font-black text-slate-950 dark:text-white"
                    >
                        Crear Cuenta
                    </DialogTitle>
                    <DialogDescription
                        class="text-xs text-slate-600 dark:text-slate-400"
                    >
                        Regístrate para inscribirte en capacitaciones y acceder
                        a tus certificados.
                    </DialogDescription>
                </DialogHeader>
            </div>

            <!-- Cuerpo del Formulario con scrollbar sutil redondeado -->
            <div
                class="custom-scrollbar min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 pb-5 sm:px-6 sm:pb-6"
            >
                <form @submit.prevent="submitRegister" class="space-y-3 py-1">
                    <div class="space-y-1">
                        <Label
                            for="register-modal-name"
                            class="text-xs font-bold text-slate-900 dark:text-white"
                        >
                            Nombres
                        </Label>
                        <Input
                            id="register-modal-name"
                            v-model="form.name"
                            type="text"
                            autocomplete="given-name"
                            placeholder="Nombres"
                            class="h-9 text-xs font-medium"
                            required
                            autofocus
                            @update:model-value="form.clearErrors('name')"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div
                        class="grid grid-cols-1 items-start gap-2.5 sm:grid-cols-2"
                    >
                        <div class="grid content-start gap-1">
                            <Label
                                for="register-modal-paterno"
                                class="text-xs leading-snug font-bold text-slate-900 dark:text-white"
                            >
                                Apellido paterno (opcional)
                            </Label>
                            <Input
                                id="register-modal-paterno"
                                v-model="form.paterno"
                                type="text"
                                autocomplete="family-name"
                                placeholder="Ej: Quispe"
                                class="h-9 text-xs font-medium"
                                @update:model-value="
                                    form.clearErrors('paterno')
                                "
                            />
                            <InputError :message="form.errors.paterno" />
                        </div>

                        <div class="grid content-start gap-1">
                            <Label
                                for="register-modal-materno"
                                class="text-xs leading-snug font-bold text-slate-900 dark:text-white"
                            >
                                Apellido materno (opcional)
                            </Label>
                            <Input
                                id="register-modal-materno"
                                v-model="form.materno"
                                type="text"
                                autocomplete="additional-name"
                                placeholder="Ej: Condori"
                                class="h-9 text-xs font-medium"
                                @update:model-value="
                                    form.clearErrors('materno')
                                "
                            />
                            <InputError :message="form.errors.materno" />
                        </div>
                    </div>

                    <div
                        class="grid grid-cols-1 items-start gap-2.5 sm:grid-cols-2"
                    >
                        <div class="grid content-start gap-1">
                            <Label
                                for="register-modal-email"
                                class="text-xs font-bold text-slate-900 dark:text-white"
                            >
                                Correo Electrónico
                            </Label>
                            <Input
                                id="register-modal-email"
                                v-model="form.email"
                                type="email"
                                autocomplete="email"
                                placeholder="correo@ejemplo.com"
                                class="h-9 text-xs font-medium"
                                required
                                @update:model-value="form.clearErrors('email')"
                            />
                            <InputError :message="form.errors.email" />
                        </div>

                        <div class="grid content-start gap-1">
                            <Label
                                for="register-modal-dni"
                                class="text-xs font-bold text-slate-900 dark:text-white"
                            >
                                DNI (opcional)
                            </Label>
                            <Input
                                id="register-modal-dni"
                                :model-value="form.dni"
                                @update:model-value="actualizarDniRegistro"
                                type="text"
                                inputmode="numeric"
                                maxlength="8"
                                pattern="[0-9]{8}"
                                placeholder="8 dígitos (para QR)"
                                class="h-9 font-mono text-xs font-medium"
                            />
                            <InputError :message="form.errors.dni" />
                        </div>
                    </div>

                    <div
                        class="grid grid-cols-1 items-start gap-2.5 sm:grid-cols-2"
                    >
                        <div class="grid content-start gap-1">
                            <Label
                                for="register-modal-password"
                                class="text-xs font-bold text-slate-900 dark:text-white"
                            >
                                Contraseña
                            </Label>
                            <div class="relative">
                                <Input
                                    id="register-modal-password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    autocomplete="new-password"
                                    placeholder="••••••••"
                                    class="h-9 pr-8 text-xs font-medium"
                                    required
                                    @update:model-value="
                                        form.clearErrors('password')
                                    "
                                />
                                <button
                                    type="button"
                                    class="absolute top-1/2 right-2 -translate-y-1/2 cursor-pointer p-0.5 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200"
                                    tabindex="-1"
                                    :aria-label="
                                        showPassword
                                            ? 'Ocultar contraseña'
                                            : 'Mostrar contraseña'
                                    "
                                    :title="
                                        showPassword
                                            ? 'Ocultar contraseña'
                                            : 'Mostrar contraseña'
                                    "
                                    @click="showPassword = !showPassword"
                                >
                                    <EyeOff
                                        v-if="showPassword"
                                        class="size-3.5"
                                    />
                                    <Eye v-else class="size-3.5" />
                                </button>
                            </div>
                            <InputError :message="form.errors.password" />
                        </div>

                        <div class="grid content-start gap-1">
                            <Label
                                for="register-modal-password-conf"
                                class="text-xs font-bold text-slate-900 dark:text-white"
                            >
                                Confirmar
                            </Label>
                            <div class="relative">
                                <Input
                                    id="register-modal-password-conf"
                                    v-model="form.password_confirmation"
                                    :type="
                                        showConfirmPassword
                                            ? 'text'
                                            : 'password'
                                    "
                                    autocomplete="new-password"
                                    placeholder="Repetir clave"
                                    class="h-9 pr-8 text-xs font-medium"
                                    required
                                    @update:model-value="
                                        form.clearErrors(
                                            'password_confirmation',
                                        )
                                    "
                                />
                                <button
                                    type="button"
                                    class="absolute top-1/2 right-2 -translate-y-1/2 cursor-pointer p-0.5 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200"
                                    tabindex="-1"
                                    :aria-label="
                                        showConfirmPassword
                                            ? 'Ocultar confirmación de contraseña'
                                            : 'Mostrar confirmación de contraseña'
                                    "
                                    :title="
                                        showConfirmPassword
                                            ? 'Ocultar confirmación de contraseña'
                                            : 'Mostrar confirmación de contraseña'
                                    "
                                    @click="
                                        showConfirmPassword =
                                            !showConfirmPassword
                                    "
                                >
                                    <EyeOff
                                        v-if="showConfirmPassword"
                                        class="size-3.5"
                                    />
                                    <Eye v-else class="size-3.5" />
                                </button>
                            </div>
                            <InputError
                                :message="form.errors.password_confirmation"
                            />
                        </div>
                    </div>

                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        {{ politicaContrasena }}
                    </p>

                    <Button
                        type="submit"
                        :class="[
                            'mt-1 h-9.5 w-full text-xs',
                            BOTONES_TEMA.primario,
                        ]"
                        :disabled="form.processing"
                    >
                        <Loader2
                            v-if="form.processing"
                            class="mr-1.5 size-3.5 animate-spin"
                        />
                        <UserPlus v-else class="mr-1.5 size-3.5" />
                        Registrar Cuenta
                    </Button>

                    <div
                        class="border-t border-slate-200 pt-2.5 text-center text-xs text-slate-600 dark:border-slate-800 dark:text-slate-400"
                    >
                        ¿Ya tienes una cuenta registrada?
                        <button
                            type="button"
                            class="ml-1 cursor-pointer font-black text-[#3484a5] hover:underline dark:text-[#badbe9]"
                            @click="handleSwitchToLogin"
                        >
                            Inicia sesión aquí
                        </button>
                    </div>
                </form>
            </div>
        </DialogContent>
    </Dialog>
</template>
