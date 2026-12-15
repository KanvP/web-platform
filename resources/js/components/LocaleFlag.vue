<script setup lang="ts">
import { computed } from 'vue';
import type { AppLocale } from '@/lib/i18n';

const props = withDefaults(
    defineProps<{
        code?: AppLocale | string | null;
        locale?: AppLocale | string | null;
        size?: 'sm' | 'md';
    }>(),
    {
        code: undefined,
        locale: undefined,
        size: 'md',
    },
);

const activeCode = computed(() => props.code ?? props.locale ?? 'lo');
const sizeClass = computed(() => (props.size === 'sm' ? 'h-3.5 w-5' : 'h-4 w-6'));
</script>

<template>
    <!-- Laos -->
    <svg
        v-if="!activeCode || activeCode === 'lo'"
        viewBox="0 0 24 16"
        :class="`${sizeClass} shrink-0 rounded-[2px] shadow-xs`"
        aria-hidden="true"
    >
        <rect width="24" height="16" fill="#CE1126" />
        <rect y="4" width="24" height="8" fill="#002868" />
        <circle cx="12" cy="8" r="3" fill="#FFFFFF" />
    </svg>

    <!-- English (UK) -->
    <svg
        v-else-if="activeCode === 'en'"
        viewBox="0 0 24 16"
        :class="`${sizeClass} shrink-0 rounded-[2px] shadow-xs`"
        aria-hidden="true"
    >
        <rect width="24" height="16" fill="#012169" />
        <path d="M0,0 L24,16 M24,0 L0,16" stroke="#FFFFFF" stroke-width="3" />
        <path d="M0,0 L24,16 M24,0 L0,16" stroke="#C8102E" stroke-width="1.5" />
        <path d="M12,0 V16 M0,8 H24" stroke="#FFFFFF" stroke-width="5" />
        <path d="M12,0 V16 M0,8 H24" stroke="#C8102E" stroke-width="3" />
    </svg>

    <!-- China -->
    <svg
        v-else-if="activeCode === 'zh'"
        viewBox="0 0 24 16"
        :class="`${sizeClass} shrink-0 rounded-[2px] shadow-xs`"
        aria-hidden="true"
    >
        <rect width="24" height="16" fill="#DE2910" />
        <polygon
            points="5,2.4 5.7,4.5 7.9,4.5 6.1,5.8 6.8,7.9 5,6.6 3.2,7.9 3.9,5.8 2.1,4.5 4.3,4.5"
            fill="#FFDE00"
        />
        <circle cx="9.8" cy="2.6" r="0.65" fill="#FFDE00" />
        <circle cx="11.2" cy="4.2" r="0.65" fill="#FFDE00" />
        <circle cx="11.2" cy="6.4" r="0.65" fill="#FFDE00" />
        <circle cx="9.8" cy="8.0" r="0.65" fill="#FFDE00" />
    </svg>

    <!-- Vietnam -->
    <svg
        v-else-if="activeCode === 'vi'"
        viewBox="0 0 24 16"
        :class="`${sizeClass} shrink-0 rounded-[2px] shadow-xs`"
        aria-hidden="true"
    >
        <rect width="24" height="16" fill="#DA251D" />
        <polygon
            points="12,3 13.3,6.9 17.4,6.9 14.1,9.3 15.3,13.2 12,10.8 8.7,13.2 9.9,9.3 6.6,6.9 10.7,6.9"
            fill="#FFFF00"
        />
    </svg>
</template>
