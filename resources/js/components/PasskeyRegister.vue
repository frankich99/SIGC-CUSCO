<script setup lang="ts">
import { usePasskeyRegister } from '@laravel/passkeys/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const emit = defineEmits<{
    success: [];
}>();

const getDefaultPasskeyName = () => {
    const ua = navigator.userAgent;

    const browser = [
        { pattern: /Edg|Edge/, name: 'Edge' },
        { pattern: /OPR|Opera|OPiOS/, name: 'Opera' },
        { pattern: /Firefox|FxiOS/, name: 'Firefox' },
        { pattern: /Chrome|CriOS/, name: 'Chrome' },
        { pattern: /Safari/, name: 'Safari' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    const os = [
        { pattern: /iPhone/, name: 'iPhone' },
        { pattern: /iPad|Macintosh(?=.*Mobile)/, name: 'iPad' },
        { pattern: /Android/, name: 'Android' },
        { pattern: /Mac/, name: 'Mac' },
        { pattern: /Windows/, name: 'Windows' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    return [browser, os].filter(Boolean).join(' en ') || '';
};

const name = ref(getDefaultPasskeyName());
const showForm = ref(false);

const { register, isLoading, error, isSupported } = usePasskeyRegister({
    onSuccess: () => {
        name.value = '';
        showForm.value = false;
        emit('success');
    },
});

const handleSubmit = async (event: Event) => {
    event.preventDefault();

    if (!name.value.trim()) {
        return;
    }

    await register(name.value);
};

const handleCancel = () => {
    showForm.value = false;
    name.value = '';
};
</script>

<template>
    <div v-if="!isSupported" class="text-sm text-muted-foreground">
        Las llaves de acceso no son compatibles con este navegador.
    </div>

    <Button
        v-else-if="!showForm"
        variant="outline"
        class="h-auto min-h-9 w-full py-2 whitespace-normal sm:w-auto"
        @click="showForm = true"
    >
        Agregar llave de acceso
    </Button>

    <form
        v-else
        @submit="handleSubmit"
        class="space-y-4 rounded-lg border border-border bg-muted/50 p-4"
    >
        <div class="grid gap-2">
            <Label for="passkey-name">Nombre de la llave de acceso</Label>
            <Input
                id="passkey-name"
                type="text"
                v-model="name"
                placeholder="p. ej., Mi Laptop, Celular Personal"
                class="mt-1 block w-full border-foreground/20"
                v-focus
            />
            <p class="text-xs text-muted-foreground">
                Un nombre claro te ayudará a identificar este dispositivo más
                adelante.
            </p>
        </div>

        <InputError v-if="error" :message="error" />

        <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
            <Button
                type="submit"
                class="h-auto min-h-9 w-full py-2 whitespace-normal sm:w-auto"
                :disabled="isLoading || !name.trim()"
            >
                {{ isLoading ? 'Registrando...' : 'Registrar llave de acceso' }}
            </Button>
            <Button
                type="button"
                variant="ghost"
                class="h-auto min-h-9 w-full py-2 whitespace-normal sm:w-auto"
                @click="handleCancel"
            >
                Cancelar
            </Button>
        </div>
    </form>
</template>
