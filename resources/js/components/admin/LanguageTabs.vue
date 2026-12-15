<script setup lang="ts">
import LocaleFlag from '@/components/LocaleFlag.vue';
import { SUPPORTED_LOCALES } from '@/lib/i18n';
import type { AppLocale } from '@/lib/i18n';

defineProps<{
    modelValue: AppLocale;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: AppLocale): void;
}>();
</script>

<template>
    <div
        class="inline-flex flex-wrap items-center gap-1 rounded-lg border border-border bg-muted/40 p-1"
    >
        <button
            v-for="lang in SUPPORTED_LOCALES"
            :key="lang.code"
            type="button"
            class="inline-flex items-center justify-center rounded-md px-2.5 py-1.5 transition"
            :class="
                modelValue === lang.code
                    ? 'bg-background shadow-xs ring-1 ring-border'
                    : 'opacity-65 hover:bg-background/60 hover:opacity-100'
            "
            :title="lang.label"
            :aria-label="lang.label"
            @click="emit('update:modelValue', lang.code)"
        >
            <LocaleFlag :code="lang.code" size="md" />
        </button>
    </div>
</template>
