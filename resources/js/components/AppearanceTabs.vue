<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import { useAppearance } from '@/composables/useAppearance';

const { appearance, updateAppearance } = useAppearance();

const tabs = [
    { value: 'light', Icon: Sun, label: 'Claro' },
    { value: 'dark', Icon: Moon, label: 'Oscuro' },
    { value: 'system', Icon: Monitor, label: 'Sistema' },
] as const;
</script>

<template>
    <div
        class="grid w-full grid-cols-3 flex-wrap gap-1 rounded-lg bg-neutral-100 p-1 sm:inline-flex sm:w-auto dark:bg-neutral-800"
    >
        <button
            v-for="{ value, Icon, label } in tabs"
            :key="value"
            type="button"
            @click="updateAppearance(value)"
            :class="[
                'flex min-w-0 items-center justify-center gap-1 rounded-md px-1.5 py-1.5 text-xs whitespace-nowrap transition-colors sm:gap-1.5 sm:px-3.5 sm:text-sm',
                appearance === value
                    ? 'bg-white shadow-xs dark:bg-neutral-700 dark:text-neutral-100'
                    : 'text-neutral-500 hover:bg-neutral-200/60 hover:text-black dark:text-neutral-400 dark:hover:bg-neutral-700/60',
            ]"
        >
            <component :is="Icon" class="size-3.5 shrink-0 sm:size-4" />
            <span class="truncate">{{ label }}</span>
        </button>
    </div>
</template>
