<script setup lang="ts">
import { computed } from 'vue';
import { useBranding } from '@/composables/useBranding';
import { urlRecursoSeguro } from '@/lib/sanitizar';

const { systemName, institutionName, logoUrl } = useBranding();

const safeLogoUrl = computed(
    () => urlRecursoSeguro(logoUrl.value) ?? '/images/mdsj/escudo_sm.webp',
);
</script>

<template>
    <div class="flex min-w-0 items-center gap-2 sm:gap-3">
        <div
            class="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white p-1 shadow-xs ring-1 ring-slate-950/15 transition-transform hover:scale-105 sm:size-10 dark:bg-slate-900 dark:ring-white/20"
        >
            <img
                :src="safeLogoUrl"
                :alt="systemName"
                class="size-full object-contain"
                width="40"
                height="40"
                loading="eager"
            />
        </div>
        <div class="flex min-w-0 flex-col text-left leading-tight">
            <span
                class="truncate text-xs font-black tracking-tight text-slate-950 sm:text-sm lg:max-w-[130px] xl:max-w-[210px] dark:text-white"
            >
                {{ systemName }}
            </span>
            <span
                class="hidden max-w-[180px] truncate text-[9px] font-extrabold tracking-wider uppercase sm:block sm:max-w-[200px] sm:text-[10px] md:max-w-xs lg:max-w-[120px] xl:max-w-[210px]"
                :style="{ color: 'var(--institutional, #3484a5)' }"
            >
                {{ institutionName }}
            </span>
        </div>
    </div>
</template>
