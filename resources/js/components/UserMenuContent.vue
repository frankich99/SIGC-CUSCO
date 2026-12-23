<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    LogOut,
    Settings,
    ShieldCheck,
    Palette,
    ArrowUpCircle,
} from '@lucide/vue';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import UserInfo from '@/components/UserInfo.vue';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import type { User } from '@/types';

type Props = {
    user: User;
};

const handleLogout = () => {
    router.flushAll();
};

defineProps<Props>();
</script>

<template>
    <DropdownMenuLabel class="p-0 font-normal">
        <div
            class="flex min-w-0 items-center gap-2 px-1 py-1.5 text-left text-sm"
        >
            <UserInfo :user="user" :show-email="true" />
        </div>
    </DropdownMenuLabel>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem
            v-if="user.rol === 'superadmin' || user.rol === 'admin'"
            :as-child="true"
        >
            <Link
                class="flex w-full cursor-pointer items-center rounded-xl font-bold text-sky-950 dark:text-sky-200"
                href="/usuarios"
            >
                <ShieldCheck
                    class="mr-2 inline h-4 w-4 text-emerald-600 dark:text-emerald-400"
                />
                Usuarios y Roles
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem
            v-if="user.rol === 'participante' || user.rol === 'docente'"
            :as-child="true"
        >
            <Link
                class="flex w-full cursor-pointer items-center rounded-xl font-semibold text-[#153542] dark:text-sky-200"
                href="/settings/profile#solicitar-rol"
            >
                <ArrowUpCircle
                    class="mr-2 h-4 w-4 text-amber-600 dark:text-amber-400"
                />
                Solicitar cambio de rol
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem :as-child="true">
            <Link
                class="flex w-full cursor-pointer items-center rounded-xl"
                href="/settings/appearance"
                prefetch
            >
                <Palette
                    class="mr-2 h-4 w-4 text-[#3484a5] dark:text-[#badbe9]"
                />
                Apariencia e Identidad
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem :as-child="true">
            <Link
                class="flex w-full cursor-pointer items-center rounded-xl"
                :href="edit()"
                prefetch
            >
                <Settings
                    class="mr-2 h-4 w-4 text-slate-600 dark:text-slate-400"
                />
                Configuración
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem :as-child="true">
        <Link
            class="flex w-full cursor-pointer items-center rounded-xl text-destructive hover:bg-destructive/10 dark:text-red-400 dark:hover:text-red-300"
            method="post"
            :href="logout()"
            @click="handleLogout"
            as="button"
            data-test="logout-button"
        >
            <LogOut class="mr-2 h-4 w-4" />
            Cerrar sesión
        </Link>
    </DropdownMenuItem>
</template>
