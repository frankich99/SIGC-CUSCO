<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Award,
    Calendar,
    FolderGit2,
    Globe,
    GraduationCap,
    LayoutGrid,
    ShieldCheck,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { panel } from '@/routes';
import type { NavItem } from '@/types';

const page = usePage();
const user = computed(() => (page.props.auth as any)?.user);

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Panel Principal',
            href: panel(),
            icon: LayoutGrid,
        },
        {
            title: 'Capacitaciones',
            href: '/cursos',
            icon: GraduationCap,
        },
        {
            title: 'Horarios',
            href: '/horarios',
            icon: Calendar,
        },
        {
            title: 'Certificados Digitales',
            href: '/certificados',
            icon: Award,
        },
    ];

    if (user.value?.rol === 'superadmin' || user.value?.rol === 'admin') {
        items.push({
            title: 'Usuarios y Roles',
            href: '/usuarios',
            icon: ShieldCheck,
        });
    }

    return items;
});

const footerNavItems: NavItem[] = [
    {
        title: 'Portal Institucional',
        href: '/',
        icon: Globe,
    },
    {
        title: 'Repositorio',
        href: 'https://github.com/frankich99/SIGC-CUSCO',
        icon: FolderGit2,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="panel()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
