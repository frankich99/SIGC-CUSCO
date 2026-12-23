<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { soloDigitos } from '@/lib/formateadores';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Configuración del perfil',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const emailInput = ref(user.value.email ?? '');
const dniInput = ref(user.value.dni ?? '');

watch(
    () => user.value.email,
    (nuevoCorreo) => {
        emailInput.value = nuevoCorreo ?? '';
    },
);

watch(
    () => user.value.dni,
    (nuevoDni) => {
        dniInput.value = nuevoDni ?? '';
    },
);

const correoModificado = computed(
    () =>
        emailInput.value.trim().toLowerCase() !==
        (user.value.email ?? '').trim().toLowerCase(),
);
</script>

<template>
    <Head title="Configuración del perfil" />

    <h1 class="sr-only">Configuración del perfil</h1>

    <div class="w-full min-w-0 space-y-8">
        <!-- Tarjeta de Datos del Perfil -->
        <div
            class="space-y-6 rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-7 dark:border-slate-800 dark:bg-slate-900"
        >
            <Heading
                variant="small"
                title="Información Personal"
                description="Actualiza tu nombre completo y dirección de correo electrónico institucional"
            />

            <Form
                v-bind="ProfileController.update.form()"
                class="space-y-6"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="name" class="text-xs font-bold"
                        >Nombre completo</Label
                    >
                    <Input
                        id="name"
                        class="h-10 text-xs font-semibold"
                        name="name"
                        :default-value="user.name"
                        required
                        autocomplete="name"
                        placeholder="Tu nombre completo"
                    />
                    <InputError class="mt-1" :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email" class="text-xs font-bold"
                        >Correo electrónico</Label
                    >
                    <Input
                        id="email"
                        type="email"
                        class="h-10 text-xs font-semibold"
                        name="email"
                        v-model="emailInput"
                        required
                        autocomplete="username"
                        placeholder="correo@ejemplo.com"
                    />
                    <p
                        v-if="page.props.mustVerifyEmail && correoModificado"
                        class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-[11px] font-medium text-amber-900 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-200"
                    >
                        Al cambiar tu correo electrónico deberás volver a
                        verificarlo antes de acceder a todas las funciones del
                        sistema.
                    </p>
                    <p
                        v-else-if="page.props.mustVerifyEmail"
                        class="text-[11px] text-slate-500 dark:text-slate-400"
                    >
                        Si cambias tu correo electrónico, será necesario volver
                        a verificarlo.
                    </p>
                    <InputError class="mt-1" :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="dni" class="text-xs font-bold"
                        >Documento Nacional de Identidad (DNI)</Label
                    >
                    <Input
                        id="dni"
                        type="text"
                        inputmode="numeric"
                        maxlength="8"
                        pattern="[0-9]{8}"
                        class="h-10 font-mono text-xs font-semibold"
                        name="dni"
                        :model-value="dniInput"
                        @update:model-value="
                            (val) => (dniInput = soloDigitos(String(val), 8))
                        "
                        placeholder="Ej: 71234567 (8 dígitos)"
                    />
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                        Al registrar tu DNI se vincularán automáticamente tus
                        matrículas, credenciales QR y certificados emitidos.
                    </p>
                    <InputError class="mt-1" :message="errors.dni" />
                </div>

                <div
                    v-if="page.props.mustVerifyEmail && !user.email_verified_at"
                >
                    <p class="-mt-4 text-xs text-muted-foreground">
                        Tu dirección de correo no está verificada.
                        <Link
                            :href="send()"
                            as="button"
                            class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                        >
                            Haz clic aquí para reenviar el correo de
                            verificación.
                        </Link>
                    </p>

                    <div
                        v-if="page.props.status === 'verification-link-sent'"
                        class="mt-2 text-xs font-medium text-emerald-600"
                    >
                        Se ha enviado un nuevo enlace de verificación a tu
                        dirección de correo.
                    </div>
                </div>

                <div class="flex items-center gap-4 pt-2">
                    <Button
                        :disabled="processing"
                        class="bg-[#3484a5] text-xs font-black text-white hover:bg-[#256883]"
                        data-test="update-profile-button"
                    >
                        Guardar cambios
                    </Button>
                </div>
            </Form>
        </div>

        <!-- Zona de Eliminación de Cuenta -->
        <div
            class="rounded-2xl border border-red-200/90 bg-white p-6 shadow-xs sm:p-7 dark:border-red-950/60 dark:bg-slate-900"
        >
            <DeleteUser />
        </div>
    </div>
</template>
