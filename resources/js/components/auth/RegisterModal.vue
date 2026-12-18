<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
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
import {
    UserPlus,
    Loader2,
    AlertCircle,
    ShieldCheck,
    Eye,
    EyeOff,
} from '@lucide/vue';
import { BOTONES_TEMA, MODAL_TEMA } from '@/lib/tema';
import { useAuthModal } from '@/composables/useAuthModal';
import { notify } from '@/lib/notify';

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

const { isRegisterModalOpen, switchToLogin: composableSwitchToLogin } =
    useAuthModal();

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

const showPassword = ref(false);
const showConfirmPassword = ref(false);

const form = useForm({
    name: '',
    email: '',
    dni: '',
    password: '',
    password_confirmation: '',
});

function handleSwitchToLogin() {
    emit('switchToLogin');
    composableSwitchToLogin();
}

function submitRegister() {
    form.post('/register', {
        onSuccess: () => {
            isOpen.value = false;
            form.reset('password', 'password_confirmation');
            notify.success(
                '¡Registro Exitoso!',
                'Bienvenido a la plataforma SIGC-MDSJ.',
                2000,
            );
            router.visit('/panel');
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
                                loading="eager"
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
                class="custom-scrollbar flex-1 overflow-y-auto overscroll-contain px-5 pb-5 sm:px-6 sm:pb-6"
            >
                <form @submit.prevent="submitRegister" class="space-y-3 py-1">
                    <!-- Validation error alert -->
                    <div
                        v-if="Object.keys(form.errors).length > 0"
                        class="flex items-center gap-2 rounded-lg border border-red-300 bg-red-50 p-2.5 text-xs font-bold text-red-900 dark:border-red-900 dark:bg-red-950/60 dark:text-red-200"
                    >
                        <AlertCircle
                            class="size-4 shrink-0 text-red-600 dark:text-red-400"
                        />
                        <span>{{ Object.values(form.errors)[0] }}</span>
                    </div>

                    <div class="space-y-1">
                        <Label
                            for="register-modal-name"
                            class="text-xs font-bold text-slate-900 dark:text-white"
                        >
                            Nombre Completo
                        </Label>
                        <Input
                            id="register-modal-name"
                            v-model="form.name"
                            type="text"
                            placeholder="Nombres y Apellidos"
                            class="h-9 text-xs font-medium"
                            required
                            autofocus
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <div class="space-y-1">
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
                                placeholder="correo@ejemplo.com"
                                class="h-9 text-xs font-medium"
                                required
                            />
                        </div>

                        <div class="space-y-1">
                            <Label
                                for="register-modal-dni"
                                class="text-xs font-bold text-slate-900 dark:text-white"
                            >
                                DNI (opcional)
                            </Label>
                            <Input
                                id="register-modal-dni"
                                :model-value="form.dni"
                                @update:model-value="
                                    (val) =>
                                        (form.dni = String(val)
                                            .replace(/\D/g, '')
                                            .slice(0, 8))
                                "
                                type="text"
                                inputmode="numeric"
                                maxlength="8"
                                placeholder="8 dígitos (para QR)"
                                class="h-9 font-mono text-xs font-medium"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <div class="space-y-1">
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
                                    placeholder="Mín. 8 caracteres"
                                    class="h-9 pr-8 text-xs font-medium"
                                    required
                                />
                                <button
                                    type="button"
                                    class="absolute top-1/2 right-2 -translate-y-1/2 cursor-pointer p-0.5 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200"
                                    tabindex="-1"
                                    :title="showPassword ? 'Ocultar' : 'Ver'"
                                    @click="showPassword = !showPassword"
                                >
                                    <EyeOff
                                        v-if="showPassword"
                                        class="size-3.5"
                                    />
                                    <Eye v-else class="size-3.5" />
                                </button>
                            </div>
                        </div>

                        <div class="space-y-1">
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
                                    placeholder="Repetir clave"
                                    class="h-9 pr-8 text-xs font-medium"
                                    required
                                />
                                <button
                                    type="button"
                                    class="absolute top-1/2 right-2 -translate-y-1/2 cursor-pointer p-0.5 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200"
                                    tabindex="-1"
                                    :title="
                                        showConfirmPassword ? 'Ocultar' : 'Ver'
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
                        </div>
                    </div>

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
