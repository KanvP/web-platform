<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ChevronRight, FolderOpen, Home } from '@lucide/vue';
import { computed } from 'vue';
import Pagination from '@/components/public/Pagination.vue';
import PostCard from '@/components/public/PostCard.vue';
import WidgetRenderer from '@/components/public/WidgetRenderer.vue';
import { useI18n } from '@/lib/i18n';
import type { CategorySummary, Paginated, PostSummary } from '@/types';

const props = defineProps<{
    category: CategorySummary & {
        children: CategorySummary[];
    };
    breadcrumbs: Array<{ name: string; url: string }>;
    posts: Paginated<PostSummary>;
}>();

const page = usePage();
const { t } = useI18n();
const site = computed(() => page.props.site);
const sidebarWidgets = computed(() => page.props.sidebarWidgets ?? []);
</script>

<template>
    <Head :title="`${props.category.name} - ${site.name}`">
        <meta
            v-if="props.category.description"
            name="description"
            :content="props.category.description"
        />
        <meta property="og:type" content="website" />
        <meta property="og:title" :content="props.category.name" />
        <meta
            v-if="props.category.description"
            property="og:description"
            :content="props.category.description"
        />
    </Head>

    <div class="space-y-6">
        <!-- Breadcrumbs -->
        <nav
            aria-label="Breadcrumb"
            class="flex flex-wrap items-center gap-1.5 text-sm text-muted-foreground"
        >
            <Link href="/" class="inline-flex items-center gap-1 hover:text-foreground">
                <Home class="h-3.5 w-3.5" />
                {{ t('home') }}
            </Link>
            <template v-for="(crumb, idx) in breadcrumbs" :key="crumb.url">
                <ChevronRight class="h-3.5 w-3.5" />
                <Link
                    :href="crumb.url"
                    :class="
                        idx === breadcrumbs.length - 1
                            ? 'font-semibold text-foreground'
                            : 'hover:text-foreground'
                    "
                >
                    {{ crumb.name }}
                </Link>
            </template>
        </nav>

        <!-- Category Header -->
        <header
            class="rounded-2xl border border-border bg-card p-6 shadow-xs"
            :style="{
                borderTopWidth: '4px',
                borderTopColor: category.color || 'var(--site-primary, #C8102E)',
            }"
        >
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-foreground sm:text-3xl">
                        {{ category.name }}
                    </h1>
                    <p
                        v-if="category.description"
                        class="mt-2 max-w-2xl text-sm text-muted-foreground"
                    >
                        {{ category.description }}
                    </p>
                </div>
                <span
                    class="rounded-full bg-muted px-3.5 py-1.5 text-xs font-semibold text-muted-foreground"
                >
                    {{ category.posts_count ?? posts.total }} {{ t('articlesCount') }}
                </span>
            </div>

            <!-- Child Categories -->
            <div
                v-if="category.children && category.children.length > 0"
                class="mt-5 flex flex-wrap gap-2 border-t border-border pt-4"
            >
                <Link
                    v-for="child in category.children"
                    :key="child.id"
                    :href="child.url"
                    class="inline-flex items-center gap-1.5 rounded-full border border-border bg-muted/40 px-3 py-1 text-xs font-medium text-foreground transition hover:border-[var(--site-primary,#C8102E)] hover:text-[var(--site-primary,#C8102E)]"
                >
                    <span
                        class="h-2 w-2 rounded-full"
                        :style="{
                            backgroundColor:
                                child.color || 'var(--site-primary, #C8102E)',
                        }"
                    />
                    {{ child.name }}
                    <span class="text-muted-foreground">
                        ({{ child.posts_count ?? 0 }})
                    </span>
                </Link>
            </div>
        </header>

        <!-- Posts + Sidebar -->
        <div class="grid gap-8 lg:grid-cols-12">
            <div class="lg:col-span-8">
                <div
                    v-if="posts.data.length > 0"
                    class="grid gap-4 sm:grid-cols-2 md:grid-cols-3"
                >
                    <PostCard
                        v-for="post in posts.data"
                        :key="post.id"
                        :post="post"
                    />
                </div>
                <div
                    v-else
                    class="rounded-xl border border-dashed border-border bg-card p-12 text-center"
                >
                    <FolderOpen class="mx-auto h-10 w-10 text-muted-foreground/60" />
                    <p class="mt-3 text-sm font-medium text-muted-foreground">
                        {{ t('noPostsInCategory') }}
                    </p>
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
