<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { LogIn } from '@lucide/vue';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import PasskeyVerify from '@/components/PasskeyVerify.vue';

defineOptions({
    layout: {
        title: 'Iniciar Sesión',
        description:
            'Ingresa tus credenciales para acceder a tu panel de capacitaciones',
    },
});

const props = defineProps<{
    status?: string;
    canResetPassword: boolean;
    emailInicial?: string | null;
}>();

const email = ref(props.emailInicial ?? '');
</script>

<template>
    <Head title="Iniciar sesión - SIGC-MDSJ" />

    <div
        v-if="status"
        class="mb-4 rounded-lg border border-sky-200 bg-sky-50 p-2.5 text-center text-xs font-bold text-sky-950"
    >
        {{ status }}
    </div>

    <PasskeyVerify />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-5"
    >
        <div class="grid gap-5">
            <div class="grid gap-1.5">
                <Label
                    for="email"
                    class="text-xs font-bold text-slate-800 dark:text-slate-200"
                >
                    Correo electrónico o DNI
                </Label>
                <Input
                    id="email"
                    v-model="email"
                    type="text"
                    name="email"
                    required
                    v-focus
                    autocomplete="username"
                    placeholder="correo@ejemplo.com o DNI"
                    class="text-xs font-medium text-slate-900 dark:text-slate-100"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-1.5">
                <div
                    class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1"
                >
                    <Label
                        for="password"
                        class="text-xs font-bold text-slate-800 dark:text-slate-200"
                    >
                        Contraseña
                    </Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-xs font-bold text-[#3484a5] hover:underline dark:text-[#88c0d7]"
                    >
                        ¿Olvidaste tu contraseña?
                    </TextLink>
                </div>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••"
                    class="text-xs text-slate-900 dark:text-slate-100"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="flex items-center justify-between">
                <Label
                    for="remember"
                    class="flex cursor-pointer items-center space-x-2 text-xs font-semibold text-slate-700 dark:text-slate-300"
                >
                    <Checkbox id="remember" name="remember" />
                    <span>Recordar mi sesión</span>
                </Label>
            </div>

            <Button
                type="submit"
                class="mt-2 h-10 w-full cursor-pointer bg-[#3484a5] text-xs font-bold text-white shadow-xs hover:bg-[#256883]"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                <LogIn v-else class="mr-1.5 size-4" />
                Ingresar al Sistema
            </Button>
        </div>

        <div
            class="border-t border-slate-100 pt-3 text-center text-xs font-medium text-slate-600 dark:border-slate-800 dark:text-slate-400"
        >
            ¿No tienes una cuenta aún?
            <TextLink
                :href="register()"
                class="ml-1 font-bold text-[#3484a5] hover:underline dark:text-[#88c0d7]"
            >
                Regístrate aquí
            </TextLink>
        </div>
    </Form>
</template>
