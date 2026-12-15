<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from '@/lib/i18n';
import type { PaginationLink } from '@/types';

defineProps<{
    links: PaginationLink[];
}>();

const { t } = useI18n();

function formatLabel(label: string): string {
    if (label.includes('Previous')) {
        return t('prevPage');
    }
    if (label.includes('Next')) {
        return t('nextPage');
    }
    return label;
}
</script>

<template>
    <nav
        v-if="links.length > 3"
        aria-label="Pagination"
        class="mt-8 flex flex-wrap items-center justify-center gap-1.5"
    >
        <template v-for="(link, index) in links" :key="index">
            <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                class="inline-flex min-w-9 items-center justify-center rounded-lg border px-3 py-1.5 text-sm font-medium transition"
                :class="
                    link.active
                        ? 'border-transparent text-white shadow-xs'
                        : 'border-border bg-card text-foreground hover:bg-muted'
                "
                :style="
                    link.active
                        ? { backgroundColor: 'var(--site-primary, #C8102E)' }
                        : undefined
                "
            >
                {{ formatLabel(link.label) }}
            </Link>
            <span
                v-else
                class="inline-flex min-w-9 items-center justify-center rounded-lg border border-border/50 px-3 py-1.5 text-sm text-muted-foreground opacity-60"
            >
                {{ formatLabel(link.label) }}
            </span>
        </template>
    </nav>
</template>
