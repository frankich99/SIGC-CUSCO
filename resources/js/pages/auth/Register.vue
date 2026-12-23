<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { soloDigitos } from '@/lib/formateadores';
import { UserPlus } from '@lucide/vue';
import { login } from '@/routes';
import { store } from '@/routes/register';

const props = defineProps<{
    passwordRules: string;
    emailInicial?: string | null;
    dniInicial?: string | null;
}>();

defineOptions({
    layout: {
        title: 'Crear una Cuenta',
        description:
            'Ingresa tus datos a continuación para registrarte en el sistema de capacitaciones',
    },
});

const page = usePage();
const email = ref(props.emailInicial ?? '');
const dni = ref(props.dniInicial ? soloDigitos(props.dniInicial, 8) : '');
const politicaContrasena = computed(() => {
    const politica = page.props.politica_contrasena;
    return typeof politica === 'string' && politica.trim()
        ? politica
        : 'Mínimo 8 caracteres';
});
</script>

<template>
    <div>
        <Head title="Registro de Usuario - SIGC-MDSJ" />

        <Form
            v-bind="store.form()"
            :reset-on-success="['password', 'password_confirmation']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-4"
        >
            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label
                        for="name"
                        class="text-xs font-bold text-slate-800 dark:text-slate-200"
                    >
                        Nombres
                    </Label>
                    <Input
                        id="name"
                        type="text"
                        required
                        v-focus
                        autocomplete="given-name"
                        name="name"
                        placeholder="Nombres"
                        class="text-xs font-medium text-slate-900 dark:text-slate-100"
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid grid-cols-1 items-start gap-3 sm:grid-cols-2">
                    <div class="grid content-start gap-1.5">
                        <Label
                            for="paterno"
                            class="text-xs leading-snug font-bold text-slate-800 dark:text-slate-200"
                        >
                            Apellido paterno (opcional)
                        </Label>
                        <Input
                            id="paterno"
                            type="text"
                            autocomplete="family-name"
                            name="paterno"
                            placeholder="Ej: Quispe"
                            class="text-xs font-medium text-slate-900 dark:text-slate-100"
                        />
                        <InputError :message="errors.paterno" />
                    </div>

                    <div class="grid content-start gap-1.5">
                        <Label
                            for="materno"
                            class="text-xs leading-snug font-bold text-slate-800 dark:text-slate-200"
                        >
                            Apellido materno (opcional)
                        </Label>
                        <Input
                            id="materno"
                            type="text"
                            autocomplete="additional-name"
                            name="materno"
                            placeholder="Ej: Condori"
                            class="text-xs font-medium text-slate-900 dark:text-slate-100"
                        />
                        <InputError :message="errors.materno" />
                    </div>
                </div>

                <div class="grid gap-1.5">
                    <Label
                        for="email"
                        class="text-xs font-bold text-slate-800 dark:text-slate-200"
                    >
                        Correo electrónico
                    </Label>
                    <Input
                        id="email"
                        v-model="email"
                        type="email"
                        required
                        autocomplete="email"
                        name="email"
                        placeholder="correo@ejemplo.com"
                        class="text-xs font-medium text-slate-900 dark:text-slate-100"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-1.5">
                    <Label
                        for="dni"
                        class="text-xs font-bold text-slate-800 dark:text-slate-200"
                    >
                        DNI (8 dígitos · opcional)
                    </Label>
                    <Input
                        id="dni"
                        :model-value="dni"
                        @update:model-value="
                            (val) => (dni = soloDigitos(String(val), 8))
                        "
                        type="text"
                        inputmode="numeric"
                        maxlength="8"
                        pattern="[0-9]{8}"
                        name="dni"
                        placeholder="Para vincular tu credencial QR y diplomas"
                        class="font-mono text-xs font-medium text-slate-900 dark:text-slate-100"
                    />
                    <InputError :message="errors.dni" />
                </div>

                <div class="grid gap-1.5">
                    <div
                        class="grid grid-cols-1 items-start gap-3 sm:grid-cols-2"
                    >
                        <div class="grid content-start gap-1.5">
                            <Label
                                for="password"
                                class="text-xs font-bold text-slate-800 dark:text-slate-200"
                            >
                                Contraseña
                            </Label>
                            <PasswordInput
                                id="password"
                                required
                                autocomplete="new-password"
                                name="password"
                                placeholder="••••••••"
                                :passwordrules="passwordRules"
                                class="text-xs text-slate-900 dark:text-slate-100"
                            />
                            <InputError :message="errors.password" />
                        </div>

                        <div class="grid content-start gap-1.5">
                            <Label
                                for="password_confirmation"
                                class="text-xs font-bold text-slate-800 dark:text-slate-200"
                            >
                                Confirmar
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                required
                                autocomplete="new-password"
                                name="password_confirmation"
                                placeholder="••••••••"
                                :passwordrules="passwordRules"
                                class="text-xs text-slate-900 dark:text-slate-100"
                            />
                            <InputError
                                :message="errors.password_confirmation"
                            />
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        {{ politicaContrasena }}
                    </p>
                </div>

                <Button
                    type="submit"
                    class="mt-2 h-10 w-full cursor-pointer bg-[#3484a5] text-xs font-bold text-white shadow-xs hover:bg-[#256883]"
                    :disabled="processing"
                    data-test="register-user-button"
                >
                    <Spinner v-if="processing" />
                    <UserPlus v-else class="mr-1.5 size-4" />
                    Registrar Cuenta
                </Button>
            </div>

            <div
                class="border-t border-slate-100 pt-3 text-center text-xs font-medium text-slate-600 dark:border-slate-800 dark:text-slate-400"
            >
                ¿Ya tienes una cuenta registrada?
                <TextLink
                    :href="login()"
                    class="ml-1 font-bold text-[#3484a5] hover:underline dark:text-[#88c0d7]"
                >
                    Inicia sesión aquí
                </TextLink>
            </div>
        </Form>
    </div>
</template>
