<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, defineAsyncComponent, ref, watch } from 'vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import GlobalToast from '@/components/GlobalToast.vue';
import { useAuthModal, useAuthModalHost } from '@/composables/useAuthModal';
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
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="min-w-0 overflow-x-clip">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <slot />
        </AppContent>
        <GlobalToast />
        <LoginModal v-if="!authUser && (isLoginModalOpen || hasOpenedLogin)" />
        <RegisterModal
            v-if="!authUser && (isRegisterModalOpen || hasOpenedRegister)"
        />
    </AppShell>
</template>
