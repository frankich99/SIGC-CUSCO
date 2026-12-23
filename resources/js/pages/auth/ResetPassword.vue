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
import { login } from '@/routes';
import { request, update } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Restablecer contraseña',
        description: 'Por favor, ingresa tu nueva contraseña a continuación',
    },
});

const props = defineProps<{
    token: string;
    email: string | null;
    passwordRules: string;
}>();

const page = usePage();
const inputEmail = ref(props.email ?? '');
const politicaContrasena = computed(() => {
    const politica = page.props.politica_contrasena;
    return typeof politica === 'string' && politica.trim()
        ? politica
        : 'Mínimo 8 caracteres';
});
</script>

<template>
    <div>
        <Head title="Restablecer contraseña" />

        <Form
            v-bind="update.form()"
            :transform="(data) => ({ ...data, token, email: inputEmail })"
            :reset-on-success="['password', 'password_confirmation']"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-5">
                <div class="grid gap-2">
                    <Label for="email">Correo electrónico</Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        required
                        autocomplete="email"
                        v-model="inputEmail"
                        class="mt-1 block w-full"
                        :readonly="Boolean(props.email)"
                    />
                    <InputError :message="errors.email" class="mt-1" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Nueva contraseña</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        required
                        autocomplete="new-password"
                        class="mt-1 block w-full"
                        autofocus
                        placeholder="Nueva contraseña"
                        :passwordrules="passwordRules"
                    />
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        {{ politicaContrasena }}
                    </p>
                    <InputError :message="errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation"
                        >Confirmar nueva contraseña</Label
                    >
                    <PasswordInput
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        class="mt-1 block w-full"
                        placeholder="Confirmar contraseña"
                        :passwordrules="passwordRules"
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>

                <Button
                    type="submit"
                    class="mt-2 w-full"
                    :disabled="processing"
                    data-test="reset-password-button"
                >
                    <Spinner v-if="processing" />
                    Restablecer contraseña
                </Button>

                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs font-medium text-slate-600 dark:border-slate-800 dark:text-slate-400"
                >
                    <TextLink
                        :href="request()"
                        class="font-bold text-[#3484a5] hover:underline dark:text-[#88c0d7]"
                    >
                        Solicitar nuevo enlace
                    </TextLink>
                    <TextLink
                        :href="login()"
                        class="font-bold text-[#3484a5] hover:underline dark:text-[#88c0d7]"
                    >
                        Volver a iniciar sesión
                    </TextLink>
                </div>
            </div>
        </Form>
    </div>
</template>
