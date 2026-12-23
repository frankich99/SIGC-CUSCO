<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppHeader from '@/components/AppHeader.vue';
import AppShell from '@/components/AppShell.vue';
import PeruGeoBadge from '@/components/PeruGeoBadge.vue';
import { GraduationCap } from '@lucide/vue';
import GlobalToast from '@/components/GlobalToast.vue';
import LoginModal from '@/components/auth/LoginModal.vue';
import RegisterModal from '@/components/auth/RegisterModal.vue';
import { useBranding } from '@/composables/useBranding';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const { systemName, institutionName } = useBranding();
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
        <LoginModal />
        <RegisterModal />
    </AppShell>
</template>
