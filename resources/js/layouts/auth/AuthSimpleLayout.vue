<script setup lang="ts">
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import PeruGeoBadge from '@/components/PeruGeoBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import {
    ShieldCheck,
    GraduationCap,
    Globe,
    Award,
    Menu,
    ArrowLeft,
} from '@lucide/vue';
import { inicio as home } from '@/routes';
import GlobalToast from '@/components/GlobalToast.vue';

defineProps<{
    title?: string;
    description?: string;
}>();

const mobileMenuOpen = ref(false);
const currentYear = new Date().getFullYear();
</script>

<template>
    <div
        class="flex min-h-screen flex-col justify-between bg-slate-50/70 text-slate-900 antialiased selection:bg-[#3484a5] selection:text-white dark:bg-slate-950 dark:text-slate-100"
    >
        <!-- TOP NAVBAR INSTITUCIONAL -->
        <header
            class="sticky top-0 z-40 w-full border-b border-slate-200/80 bg-white/95 shadow-xs backdrop-blur-md dark:border-slate-800 dark:bg-slate-950/90"
        >
            <div
                class="mx-auto flex h-16 max-w-7xl min-w-0 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8"
            >
                <!-- Logotipo Principal MDSJ Cusco -->
                <Link
                    :href="home()"
                    prefetch
                    class="flex min-w-0 items-center gap-3 overflow-hidden"
                >
                    <AppLogo />
                </Link>

                <!-- Navegación Central (Desktop) -->
                <nav
                    class="hidden shrink-0 items-center text-xs font-bold whitespace-nowrap text-slate-700 lg:flex lg:gap-4 xl:gap-6 dark:text-slate-300"
                >
                    <Link
                        :href="home()"
                        prefetch
                        class="flex items-center gap-1.5 transition-colors hover:text-[#3484a5] dark:hover:text-[#88c0d7]"
                    >
                        <Globe class="size-4 text-blue-600" />
                        <span>Portal Principal</span>
                    </Link>
                    <Link
                        href="/cursos"
                        prefetch
                        class="flex items-center gap-1.5 transition-colors hover:text-[#3484a5] dark:hover:text-[#88c0d7]"
                    >
                        <GraduationCap class="size-4 text-[#296d88]" />
                        <span>Capacitaciones</span>
                    </Link>
                    <Link
                        href="/certificados"
                        prefetch
                        class="flex items-center gap-1.5 transition-colors hover:text-[#3484a5] dark:hover:text-[#88c0d7]"
                    >
                        <Award class="size-4 text-amber-600" />
                        <span>Certificados Digitales</span>
                    </Link>
                </nav>

                <!-- Acciones Derecha (Desktop) -->
                <div class="hidden shrink-0 items-center gap-3 lg:flex">
                    <Button
                        as-child
                        variant="outline"
                        size="sm"
                        class="border-slate-300 text-xs font-bold hover:bg-sky-50 hover:text-[#3484a5] dark:border-slate-700 dark:hover:bg-slate-800 dark:hover:text-[#88c0d7]"
                    >
                        <Link :href="home()" prefetch>
                            <ArrowLeft
                                class="mr-1 size-3.5 text-[#3484a5] dark:text-[#88c0d7]"
                            />
                            Volver al Inicio
                        </Link>
                    </Button>
                </div>

                <!-- Botón Menú Móvil (< lg) -->
                <div class="flex shrink-0 lg:hidden">
                    <Sheet v-model:open="mobileMenuOpen">
                        <SheetTrigger as-child>
                            <Button
                                type="button"
                                variant="outline"
                                size="icon"
                                aria-label="Abrir menú"
                                class="size-9 border-slate-300 text-slate-800 dark:border-slate-700 dark:text-slate-200"
                            >
                                <Menu class="size-5" />
                            </Button>
                        </SheetTrigger>
                        <SheetContent
                            side="left"
                            class="w-[300px] max-w-[85vw] overflow-y-auto border-r border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-950"
                        >
                            <SheetTitle class="sr-only"
                                >Navegación Institucional</SheetTitle
                            >
                            <SheetHeader
                                class="flex-row items-center border-b border-slate-200 p-0 pr-8 pb-4 text-left dark:border-slate-800"
                            >
                                <AppLogo />
                            </SheetHeader>
                            <div class="space-y-4 py-4 text-sm font-bold">
                                <Link
                                    :href="home()"
                                    prefetch
                                    class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-slate-800 hover:bg-sky-50 dark:text-slate-200 dark:hover:bg-slate-900"
                                    @click="mobileMenuOpen = false"
                                >
                                    <Globe class="size-4 text-blue-600" />
                                    <span>Portal Principal</span>
                                </Link>
                                <Link
                                    href="/cursos"
                                    prefetch
                                    class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-slate-800 hover:bg-sky-50 dark:text-slate-200 dark:hover:bg-slate-900"
                                    @click="mobileMenuOpen = false"
                                >
                                    <GraduationCap
                                        class="size-4 text-[#296d88]"
                                    />
                                    <span>Capacitaciones</span>
                                </Link>
                                <Link
                                    href="/certificados"
                                    prefetch
                                    class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-slate-800 hover:bg-sky-50 dark:text-slate-200 dark:hover:bg-slate-900"
                                    @click="mobileMenuOpen = false"
                                >
                                    <Award class="size-4 text-amber-600" />
                                    <span>Certificados Digitales</span>
                                </Link>
                            </div>
                        </SheetContent>
                    </Sheet>
                </div>
            </div>
        </header>

        <!-- CONTENEDOR PRINCIPAL: TARJETA DE ACCESO INSTITUCIONAL (DIMENSIÓN APROBADA SM:MAX-W-SM) -->
        <main class="flex flex-1 items-center justify-center p-4 sm:p-6 lg:p-8">
            <div class="w-full max-w-sm">
                <div
                    class="space-y-4 rounded-2xl border border-sky-200 bg-white p-5 shadow-2xl sm:p-6 dark:border-sky-900 dark:bg-slate-950"
                >
                    <!-- Encabezado de la Tarjeta con Identidad San Jerónimo -->
                    <div class="space-y-1.5 text-center">
                        <div
                            class="inline-flex items-center gap-1.5 rounded-full border border-sky-200 bg-sky-50 px-3 py-1 text-[11px] font-black text-[#153542] shadow-2xs dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-200"
                        >
                            <ShieldCheck
                                class="size-3.5 text-[#296d88] dark:text-sky-300"
                            />
                            <span>Acceso Institucional MDSJ</span>
                        </div>
                        <h1
                            class="text-xl font-black tracking-tight text-slate-950 dark:text-white"
                        >
                            {{ title }}
                        </h1>
                        <p
                            v-if="description"
                            class="text-xs leading-relaxed font-medium text-slate-600 dark:text-slate-400"
                        >
                            {{ description }}
                        </p>
                    </div>

                    <!-- Ranura del Formulario (Login, Registro, etc.) -->
                    <slot />
                </div>
            </div>
        </main>

        <!-- PIE DE PÁGINA INSTITUCIONAL -->
        <footer
            class="border-t border-slate-200/80 bg-white/80 py-4 text-xs font-medium text-slate-600 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400"
        >
            <div
                class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 lg:flex-row"
            >
                <div
                    class="flex flex-wrap items-center justify-center gap-1.5 text-center font-bold text-slate-800 dark:text-slate-200"
                >
                    <GraduationCap class="size-4 shrink-0 text-[#3484a5]" />
                    <span
                        >SIGC-MDSJ • Municipalidad Distrital de San
                        Jerónimo</span
                    >
                </div>
                <div class="flex max-w-full shrink-0 items-center gap-4">
                    <PeruGeoBadge />
                    <span class="hidden whitespace-nowrap xl:inline"
                        >San Jerónimo, Cusco {{ currentYear }}</span
                    >
                </div>
            </div>
        </footer>
        <GlobalToast />
    </div>
</template>
