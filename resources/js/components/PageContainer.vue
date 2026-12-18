<script setup lang="ts">
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        class?: string;
    }>(),
    {
        class: '',
    },
);
</script>

<template>
    <div
        :class="
            cn(
                'mx-auto w-full max-w-7xl min-w-0 space-y-6 overflow-x-clip px-4 py-6 sm:px-6 sm:py-8 lg:px-8',
                props.class,
            )
        "
    >
        <slot />
    </div>
</template>
