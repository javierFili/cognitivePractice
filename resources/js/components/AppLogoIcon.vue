<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({ inheritAttrs: false });
defineProps<{ className?: HTMLAttributes['class'] }>();
</script>

<template>
    <!-- COGNITIVE X mark: an X drawn as a small network (four connected nodes around a central one). -->
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 40 40"
        :class="className"
        v-bind="$attrs"
        aria-hidden="true"
    >
        <g
            fill="none"
            stroke="currentColor"
            stroke-width="3.2"
            stroke-linecap="round"
        >
            <path d="M9 9 L31 31 M31 9 L9 31" />
        </g>
        <g fill="currentColor">
            <circle cx="9" cy="9" r="4.2" />
            <circle cx="31" cy="9" r="4.2" />
            <circle cx="9" cy="31" r="4.2" />
            <circle cx="31" cy="31" r="4.2" />
            <circle cx="20" cy="20" r="5" />
        </g>
    </svg>
</template>
