<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Eye, EyeOff, LockKeyhole, RefreshCw } from '@lucide/vue';
import { nextTick, ref, useTemplateRef } from 'vue';
import AlertError from '@/components/AlertError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { regenerateRecoveryCodes } from '@/routes/two-factor';

const { recoveryCodesList, fetchRecoveryCodes, errors } = useTwoFactorAuth();
const isRecoveryCodesVisible = ref<boolean>(false);
const recoveryCodeSectionRef = useTemplateRef('recoveryCodeSectionRef');

const toggleRecoveryCodesVisibility = async () => {
    if (!isRecoveryCodesVisible.value && !recoveryCodesList.value.length) {
        await fetchRecoveryCodes();
    }

    isRecoveryCodesVisible.value = !isRecoveryCodesVisible.value;

    if (isRecoveryCodesVisible.value) {
        await nextTick();
        recoveryCodeSectionRef.value?.scrollIntoView({ behavior: 'smooth' });
    }
};
</script>

<template>
    <Card class="w-full">
        <CardHeader class="px-4 sm:px-6">
            <CardTitle class="flex gap-3">
                <LockKeyhole class="size-4 shrink-0" />Códigos de recuperación
                2FA
            </CardTitle>
            <CardDescription>
                Los códigos de recuperación te permiten acceder a tu cuenta si
                pierdes tu dispositivo móvil. Guárdalos en un lugar seguro.
            </CardDescription>
        </CardHeader>
        <CardContent class="px-4 sm:px-6">
            <div
                class="flex flex-col gap-3 select-none sm:flex-row sm:items-center sm:justify-between"
            >
                <Button
                    type="button"
                    @click="toggleRecoveryCodesVisibility"
                    class="h-auto min-h-9 w-full max-w-full py-2 text-xs whitespace-normal sm:w-fit sm:text-sm"
                >
                    <component
                        :is="isRecoveryCodesVisible ? EyeOff : Eye"
                        class="size-4 shrink-0"
                    />
                    {{ isRecoveryCodesVisible ? 'Ocultar' : 'Ver' }} códigos de
                    recuperación
                </Button>

                <Form
                    v-if="isRecoveryCodesVisible && recoveryCodesList.length"
                    v-bind="regenerateRecoveryCodes.form()"
                    method="post"
                    :options="{ preserveScroll: true }"
                    class="w-full sm:w-auto"
                    @success="fetchRecoveryCodes"
                    #default="{ processing }"
                >
                    <Button
                        variant="secondary"
                        type="submit"
                        class="w-full sm:w-auto"
                        :disabled="processing"
                    >
                        <RefreshCw class="shrink-0" /> Regenerar códigos
                    </Button>
                </Form>
            </div>
            <div v-if="isRecoveryCodesVisible" class="relative overflow-hidden">
                <div v-if="errors?.length" class="mt-6">
                    <AlertError :errors="errors" />
                </div>
                <div v-else class="mt-3 space-y-3">
                    <div
                        ref="recoveryCodeSectionRef"
                        class="grid gap-1 rounded-lg bg-muted p-3 font-mono text-xs break-all sm:p-4 sm:text-sm"
                    >
                        <div v-if="!recoveryCodesList.length" class="space-y-2">
                            <div
                                v-for="n in 8"
                                :key="n"
                                class="h-4 animate-pulse rounded bg-muted-foreground/20"
                            ></div>
                        </div>
                        <div
                            v-else
                            v-for="(code, index) in recoveryCodesList"
                            :key="index"
                        >
                            {{ code }}
                        </div>
                    </div>
                    <p class="text-xs text-muted-foreground select-none">
                        Cada código de recuperación se puede utilizar una sola
                        vez para acceder a tu cuenta. Si necesitas más códigos,
                        haz clic en
                        <span class="font-bold">Regenerar códigos</span> arriba.
                    </p>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
