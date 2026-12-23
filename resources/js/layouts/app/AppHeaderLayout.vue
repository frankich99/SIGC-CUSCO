<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { GraduationCap } from '@lucide/vue';
import { computed, defineAsyncComponent, ref, watch } from 'vue';
import AppContent from '@/components/AppContent.vue';
import AppHeader from '@/components/AppHeader.vue';
import AppShell from '@/components/AppShell.vue';
import GlobalToast from '@/components/GlobalToast.vue';
import PeruGeoBadge from '@/components/PeruGeoBadge.vue';
import { useAuthModal, useAuthModalHost } from '@/composables/useAuthModal';
import { useBranding } from '@/composables/useBranding';
import type { BreadcrumbItem } from '@/types';

const LoginModal = defineAsyncComponent(
    () => import('@/components/auth/LoginModal.vue'),
);
const RegisterModal = defineAsyncComponent(
    () => import('@/components/auth/RegisterModal.vue'),
);

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const { systemName, institutionName } = useBranding();

const page = usePage();
const authUser = computed(() => page.props.auth?.user);
const { isLoginModalOpen, isRegisterModalOpen } = useAuthModal();
const hasOpenedLogin = ref(isLoginModalOpen.value);
const hasOpenedRegister = ref(isRegisterModalOpen.value);

useAuthModalHost(() => !authUser.value);

watch(isLoginModalOpen, (open) => {
    if (open) {
        hasOpenedLogin.value = true;
    }
});

watch(isRegisterModalOpen, (open) => {
    if (open) {
        hasOpenedRegister.value = true;
    }
});
</script>

<template>
    <AppShell variant="header">
        <AppHeader :breadcrumbs="breadcrumbs" />
        <AppContent variant="header" class="min-h-[calc(100vh-8.5rem)]">
            <slot />
        </AppContent>

        <!-- PIE DE PÁGINA INSTITUCIONAL CON GEOLOCALIZACIÓN Y HORA PERÚ -->
        <footer
            class="mt-auto border-t border-slate-200/90 bg-white/90 py-4 text-xs text-slate-600 dark:border-slate-800 dark:bg-slate-950/90 dark:text-slate-400"
        >
            <div
                class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 sm:px-6 lg:flex-row lg:px-8"
            >
                <div
                    class="flex flex-wrap items-center justify-center gap-2 text-center font-bold text-slate-900 dark:text-slate-200"
                >
                    <GraduationCap
                        class="size-4 shrink-0 text-[#3484a5] dark:text-[#88c0d7]"
                    />
                    <span>{{ systemName }}</span>
                    <span class="font-normal text-slate-400 dark:text-slate-600"
                        >•</span
                    >
                    <span
                        class="text-xs font-semibold text-slate-600 dark:text-slate-400"
                        >{{ institutionName }}</span
                    >
                </div>
                <div class="flex max-w-full shrink-0 items-center">
                    <PeruGeoBadge />
                </div>
            </div>
        </footer>

        <GlobalToast />
        <LoginModal v-if="!authUser && (isLoginModalOpen || hasOpenedLogin)" />
        <RegisterModal
            v-if="!authUser && (isRegisterModalOpen || hasOpenedRegister)"
        />
    </AppShell>
</template>
