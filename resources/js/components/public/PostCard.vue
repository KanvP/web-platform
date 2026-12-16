<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Calendar, Eye, Newspaper } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from '@/lib/i18n';
import type { PostSummary } from '@/types';

const props = withDefaults(
    defineProps<{
        post: PostSummary;
        variant?: 'default' | 'compact' | 'horizontal';
    }>(),
    {
        variant: 'default',
    },
);

const { t } = useI18n();
const categoryColor = computed(
    () => props.post.category?.color || 'var(--site-primary, #C8102E)',
);
</script>

<template>
    <article
        v-if="variant === 'compact'"
        class="group flex items-start gap-3 border-b border-border/60 pb-3 last:border-b-0 last:pb-0"
    >
        <Link
            :href="post.url"
            prefetch
            class="relative h-16 w-20 shrink-0 overflow-hidden rounded-lg bg-muted"
        >
            <img
                v-if="post.image_url"
                :src="post.image_url"
                :alt="post.title"
                loading="lazy"
                decoding="async"
                class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
            />
            <div
                v-else
                class="flex h-full w-full items-center justify-center text-white/90"
                :style="{
                    background: `linear-gradient(135deg, ${categoryColor}, #1e293b)`,
                }"
            >
                <Newspaper class="h-5 w-5 opacity-80" />
            </div>
        </Link>
        <div class="min-w-0 flex-1">
            <Link
                :href="post.url"
                prefetch
                class="line-clamp-2 text-sm font-semibold leading-snug text-foreground transition group-hover:text-[var(--site-primary,#C8102E)]"
            >
                {{ post.title }}
            </Link>
            <div class="mt-1 flex items-center gap-3 text-xs text-muted-foreground">
                <span v-if="post.published_label" class="inline-flex items-center gap-1">
                    <Calendar class="h-3 w-3" />
                    {{ post.published_label }}
                </span>
                <span class="inline-flex items-center gap-1">
                    <Eye class="h-3 w-3" />
                    {{ post.views.toLocaleString() }}
                </span>
            </div>
        </div>
    </article>

    <article
        v-else-if="variant === 'horizontal'"
        class="group flex flex-col overflow-hidden rounded-xl border border-border bg-card shadow-xs transition hover:shadow-md sm:flex-row"
    >
        <Link
            :href="post.url"
            prefetch
            class="relative aspect-16/10 w-full shrink-0 overflow-hidden bg-muted sm:w-56"
        >
            <img
                v-if="post.image_url"
                :src="post.image_url"
                :alt="post.title"
                loading="lazy"
                decoding="async"
                class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
            />
            <div
                v-else
                class="flex h-full w-full flex-col items-center justify-center gap-2 p-4 text-white/90"
                :style="{
                    background: `linear-gradient(135deg, ${categoryColor}, #0f172a)`,
                }"
            >
                <Newspaper class="h-8 w-8 opacity-80" />
            </div>
        </Link>
        <div class="flex flex-1 flex-col justify-between p-4">
            <div>
                <div class="mb-2 flex flex-wrap items-center gap-2">
                    <Link
                        v-if="post.category"
                        :href="post.category.url"
                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium text-white"
                        :style="{ backgroundColor: post.category.color || 'var(--site-primary, #C8102E)' }"
                    >
                        {{ post.category.name }}
                    </Link>
                    <span
                        v-if="post.published_label"
                        class="inline-flex items-center gap-1 text-xs text-muted-foreground"
                    >
                        <Calendar class="h-3 w-3" />
                        {{ post.published_label }}
                    </span>
                </div>
                <Link
                    :href="post.url"
                    class="line-clamp-2 text-base font-bold leading-snug text-foreground transition group-hover:text-[var(--site-primary,#C8102E)]"
                >
                    {{ post.title }}
                </Link>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs text-muted-foreground">
                <span class="inline-flex items-center gap-1">
                    <Eye class="h-3.5 w-3.5" />
                    {{ post.views.toLocaleString() }} {{ t('views') }}
                </span>
                <Link
                    :href="post.url"
                    class="font-medium text-[var(--site-primary,#C8102E)] hover:underline"
                >
                    {{ t('readMore') }}
                </Link>
            </div>
        </div>
    </article>

    <article
        v-else
        class="group flex h-full flex-col overflow-hidden rounded-xl border border-border bg-card shadow-xs transition hover:-translate-y-0.5 hover:shadow-md"
    >
        <div class="relative aspect-16/10 w-full overflow-hidden bg-muted">
            <Link :href="post.url" prefetch class="block h-full w-full">
                <img
                    v-if="post.image_url"
                    :src="post.image_url"
                    :alt="post.title"
                    loading="lazy"
                    decoding="async"
                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                />
                <div
                    v-else
                    class="flex h-full w-full flex-col items-center justify-center gap-2 p-4 text-white/90"
                    :style="{
                        background: `linear-gradient(135deg, ${categoryColor}, #0f172a)`,
                    }"
                >
                    <Newspaper class="h-9 w-9 opacity-80" />
                    <span
                        v-if="post.category"
                        class="text-xs font-medium opacity-80"
                    >
                        {{ post.category.name }}
                    </span>
                </div>
            </Link>
            <Link
                v-if="post.category"
                :href="post.category.url"
                class="absolute top-3 left-3 rounded-full px-2.5 py-0.5 text-xs font-semibold text-white shadow-xs"
                :style="{
                    backgroundColor:
                        post.category.color || 'var(--site-primary, #C8102E)',
                }"
            >
                {{ post.category.name }}
            </Link>
        </div>

        <div class="flex flex-1 flex-col p-4">
            <Link
                :href="post.url"
                prefetch
                class="line-clamp-2 flex-1 text-base font-bold leading-snug text-foreground transition group-hover:text-[var(--site-primary,#C8102E)]"
            >
                {{ post.title }}
            </Link>
            <div
                class="mt-4 flex items-center justify-between border-t border-border/60 pt-3 text-xs text-muted-foreground"
            >
                <span v-if="post.published_label" class="inline-flex items-center gap-1">
                    <Calendar class="h-3.5 w-3.5" />
                    {{ post.published_label }}
                </span>
                <span class="inline-flex items-center gap-1">
                    <Eye class="h-3.5 w-3.5" />
                    {{ post.views.toLocaleString() }}
                </span>
            </div>
        </div>
    </article>
</template>
