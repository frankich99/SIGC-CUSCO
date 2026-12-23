<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';
import { MapPin, Clock } from '@lucide/vue';
import { PERU_CONFIG, getCurrentPeruTime } from '@/lib/peru';

// Initialize deterministically for SSR, then sync live Peru clock on mount to avoid hydration mismatches.
const currentPeruTime = ref('--/--/----, --:--:--');
let intervalId: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    currentPeruTime.value = getCurrentPeruTime();
    intervalId = setInterval(() => {
        currentPeruTime.value = getCurrentPeruTime();
    }, 1000);
});

onUnmounted(() => {
    if (intervalId) clearInterval(intervalId);
});
</script>

<template>
    <div
        class="inline-flex max-w-full flex-wrap items-center justify-center gap-2 rounded-2xl border border-slate-300 bg-white/90 px-3 py-1 text-center text-[11px] font-bold text-slate-800 shadow-2xs min-[420px]:rounded-full dark:border-slate-700 dark:bg-slate-900/90 dark:text-slate-200"
    >
        <div class="flex items-center gap-1 text-[#3484a5] dark:text-[#88c0d7]">
            <MapPin class="size-3.5 shrink-0" />
            <span
                >{{ PERU_CONFIG.institution.district }},
                {{ PERU_CONFIG.institution.city }}</span
            >
        </div>
        <span
            class="hidden text-slate-300 min-[420px]:inline dark:text-slate-700"
            >|</span
        >
        <div
            class="flex items-center gap-1 font-mono text-blue-700 dark:text-blue-400"
        >
            <Clock class="size-3 shrink-0" />
            <span>{{ currentPeruTime }} (UTC-5)</span>
        </div>
    </div>
</template>
