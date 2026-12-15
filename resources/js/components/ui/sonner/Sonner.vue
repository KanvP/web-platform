<script lang="ts" setup>
import type { ToasterProps } from 'vue-sonner';
import {
    CircleCheckIcon,
    InfoIcon,
    Loader2Icon,
    OctagonXIcon,
    TriangleAlertIcon,
    XIcon,
} from '@lucide/vue';
import { Toaster as Sonner } from 'vue-sonner';
import { cn } from '@/lib/utils';

import 'vue-sonner/style.css';

const props = withDefaults(defineProps<ToasterProps>(), {
    position: 'top-center',
    richColors: true,
    closeButton: true,
    expand: true,
    visibleToasts: 3,
    duration: 3500,
    gap: 10,
    offset: '16px',
});
</script>

<template>
    <Teleport to="body">
        <Sonner
            v-bind="props"
            :class="cn('toaster group !fixed !z-[99999]', props.class)"
            :toast-options="{
                ...props.toastOptions,
                classes: {
                    toast: 'cms-toast',
                    title: 'cms-toast-title',
                    description: 'cms-toast-description',
                    closeButton: 'cms-toast-close',
                    ...props.toastOptions?.classes,
                },
            }"
            :style="{
                '--normal-bg': 'var(--popover)',
                '--normal-text': 'var(--popover-foreground)',
                '--normal-border': 'var(--border)',
                '--border-radius': '0.875rem',
                zIndex: 99999,
            }"
        >
            <template #success-icon>
                <CircleCheckIcon class="size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
            </template>
            <template #info-icon>
                <InfoIcon class="size-5 shrink-0 text-blue-600 dark:text-blue-400" />
            </template>
            <template #warning-icon>
                <TriangleAlertIcon class="size-5 shrink-0 text-amber-600 dark:text-amber-400" />
            </template>
            <template #error-icon>
                <OctagonXIcon class="size-5 shrink-0 text-red-600 dark:text-red-400" />
            </template>
            <template #loading-icon>
                <Loader2Icon class="size-5 shrink-0 animate-spin text-muted-foreground" />
            </template>
            <template #close-icon>
                <XIcon class="size-3.5" />
            </template>
        </Sonner>
    </Teleport>
</template>
