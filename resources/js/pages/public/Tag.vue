<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ChevronRight, Hash, Home } from '@lucide/vue';
import { computed } from 'vue';
import Pagination from '@/components/public/Pagination.vue';
import PostCard from '@/components/public/PostCard.vue';
import WidgetRenderer from '@/components/public/WidgetRenderer.vue';
import { useI18n } from '@/lib/i18n';
import type { Paginated, PostSummary, TagSummary } from '@/types';

const props = defineProps<{
    tag: TagSummary;
    posts: Paginated<PostSummary>;
}>();

const page = usePage();
const { t } = useI18n();
const site = computed(() => page.props.site);
const sidebarWidgets = computed(() => page.props.sidebarWidgets ?? []);
</script>

<template>
    <Head :title="`#${props.tag.name} - ${site.name}`" />

    <div class="space-y-6">
        <nav
            aria-label="Breadcrumb"
            class="flex items-center gap-1.5 text-sm text-muted-foreground"
        >
            <Link href="/" class="inline-flex items-center gap-1 hover:text-foreground">
                <Home class="h-3.5 w-3.5" />
                {{ t('home') }}
            </Link>
            <ChevronRight class="h-3.5 w-3.5" />
            <span class="font-semibold text-foreground">#{{ tag.name }}</span>
        </nav>

        <header class="rounded-2xl border border-border bg-card p-6 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div
                        class="flex h-12 w-12 items-center justify-center rounded-xl text-white"
                        style="background-color: var(--site-primary, #C8102E)"
                    >
                        <Hash class="h-6 w-6" />
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold text-foreground">
                            {{ tag.name }}
                        </h1>
                        <p
                            v-if="tag.description"
                            class="mt-1 text-sm text-muted-foreground"
                        >
                            {{ tag.description }}
                        </p>
                    </div>
                </div>
                <span
                    class="rounded-full bg-muted px-3.5 py-1.5 text-xs font-semibold text-muted-foreground"
                >
                    {{ tag.posts_count ?? posts.total }} {{ t('articlesCount') }}
                </span>
            </div>
        </header>

        <div class="grid gap-8 lg:grid-cols-12">
            <div class="lg:col-span-8">
                <div
                    v-if="posts.data.length > 0"
                    class="grid gap-5 sm:grid-cols-2"
                >
                    <PostCard
                        v-for="post in posts.data"
                        :key="post.id"
                        :post="post"
                    />
                </div>
                <div
                    v-else
                    class="rounded-xl border border-dashed border-border bg-card p-12 text-center text-sm text-muted-foreground"
                >
                    {{ t('noPostsInTag') }}
                </div>

                <Pagination :links="posts.links" />
            </div>

            <aside class="space-y-6 lg:col-span-4">
                <WidgetRenderer
                    v-for="widget in sidebarWidgets"
                    :key="widget.id"
                    :widget="widget"
                />
            </aside>
        </div>
    </div>
</template>
