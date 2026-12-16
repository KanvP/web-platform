<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, Calendar, Eye, Newspaper } from '@lucide/vue';
import { computed } from 'vue';
import PostCard from '@/components/public/PostCard.vue';
import WidgetRenderer from '@/components/public/WidgetRenderer.vue';
import { useI18n } from '@/lib/i18n';
import type { PostSummary, PublicWidget } from '@/types';

const props = defineProps<{
    heroPosts: PostSummary[];
    latestPosts: PostSummary[];
    homeWidgets: PublicWidget[];
    stats: {
        posts: number;
        categories: number;
    };
}>();

const page = usePage();
const { t } = useI18n();
const site = computed(() => page.props.site);
const sidebarWidgets = computed(() => page.props.sidebarWidgets ?? []);

const mainHero = computed(() => props.heroPosts[0] ?? null);
const sideHeroes = computed(() => props.heroPosts.slice(1, 5));
</script>

<template>
    <Head :title="site.name">
        <meta
            v-if="site.description"
            name="description"
            :content="site.description"
        />
        <meta property="og:type" content="website" />
        <meta property="og:title" :content="site.name" />
        <meta
            v-if="site.description"
            property="og:description"
            :content="site.description"
        />
    </Head>

    <div class="space-y-10">
        <!-- Hero Featured Section -->
        <section v-if="mainHero" class="grid gap-5 lg:grid-cols-12">
            <!-- Lead Featured Article -->
            <article
                class="group relative flex min-h-[360px] flex-col justify-end overflow-hidden rounded-2xl border border-border bg-slate-900 shadow-md lg:col-span-7 lg:min-h-[440px]"
            >
                <img
                    v-if="mainHero.image_url"
                    :src="mainHero.image_url"
                    :alt="mainHero.title"
                    fetchpriority="high"
                    decoding="async"
                    class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105"
                />
                <div
                    v-else
                    class="absolute inset-0"
                    :style="{
                        background: `linear-gradient(135deg, ${mainHero.category?.color || 'var(--site-primary, #C8102E)'} 0%, #0f172a 85%)`,
                    }"
                />
                <div
                    class="absolute inset-0 bg-linear-to-t from-slate-950/95 via-slate-950/50 to-transparent"
                />

                <div class="relative z-10 p-6 sm:p-8">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <span
                            class="rounded-full px-3 py-0.5 text-xs font-bold text-slate-950"
                            style="background-color: var(--site-accent, #F2B705)"
                        >
                            {{ t('featured') }}
                        </span>
                        <Link
                            v-if="mainHero.category"
                            :href="mainHero.category.url"
                            class="rounded-full px-3 py-0.5 text-xs font-semibold text-white"
                            :style="{
                                backgroundColor:
                                    mainHero.category.color ||
                                    'var(--site-primary, #C8102E)',
                            }"
                        >
                            {{ mainHero.category.name }}
                        </Link>
                    </div>
                    <Link
                        :href="mainHero.url"
                        prefetch
                        class="block text-xl font-bold leading-snug text-white transition hover:text-[var(--site-accent,#F2B705)] sm:text-2xl lg:text-3xl"
                    >
                        {{ mainHero.title }}
                    </Link>
                    <div
                        class="mt-4 flex items-center gap-4 text-xs text-slate-300"
                    >
                        <span
                            v-if="mainHero.published_label"
                            class="inline-flex items-center gap-1"
                        >
                            <Calendar class="h-3.5 w-3.5" />
                            {{ mainHero.published_label }}
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <Eye class="h-3.5 w-3.5" />
                            {{ mainHero.views.toLocaleString() }} {{ t('views') }}
                        </span>
                    </div>
                </div>
            </article>

            <!-- Secondary Featured Stack -->
            <div class="flex flex-col gap-3 lg:col-span-5">
                <article
                    v-for="item in sideHeroes"
                    :key="item.id"
                    class="group flex flex-1 items-center gap-3.5 rounded-xl border border-border bg-card p-3.5 shadow-xs transition hover:shadow-md"
                >
                    <Link
                        :href="item.url"
                        prefetch
                        class="relative h-20 w-24 shrink-0 overflow-hidden rounded-lg bg-muted"
                    >
                        <img
                            v-if="item.image_url"
                            :src="item.image_url"
                            :alt="item.title"
                            loading="lazy"
                            decoding="async"
                            class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center text-white/90"
                            :style="{
                                background: `linear-gradient(135deg, ${item.category?.color || 'var(--site-primary, #C8102E)'}, #1e293b)`,
                            }"
                        >
                            <Newspaper class="h-6 w-6 opacity-80" />
                        </div>
                    </Link>
                    <div class="min-w-0 flex-1">
                        <Link
                            v-if="item.category"
                            :href="item.category.url"
                            class="text-xs font-semibold hover:underline"
                            :style="{
                                color:
                                    item.category.color ||
                                    'var(--site-primary, #C8102E)',
                            }"
                        >
                            {{ item.category.name }}
                        </Link>
                        <Link
                            :href="item.url"
                            prefetch
                            class="mt-0.5 line-clamp-2 block text-sm font-bold leading-snug text-foreground transition group-hover:text-[var(--site-primary,#C8102E)]"
                        >
                            {{ item.title }}
                        </Link>
                        <div
                            class="mt-1.5 flex items-center gap-3 text-xs text-muted-foreground"
                        >
                            <span v-if="item.published_label">
                                {{ item.published_label }}
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <Eye class="h-3 w-3" />
                                {{ item.views.toLocaleString() }}
                            </span>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <!-- Empty State -->
        <section
            v-else
            class="rounded-2xl border border-dashed border-border bg-card p-12 text-center"
        >
            <Newspaper class="mx-auto h-12 w-12 text-muted-foreground/60" />
            <h2 class="mt-4 text-lg font-bold">{{ t('noPosts') }}</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                {{ t('noPostsHint') }}
            </p>
        </section>

        <!-- Main Content + Sidebar Grid -->
        <div class="grid gap-8 lg:grid-cols-12">
            <div class="space-y-10 lg:col-span-8">
                <!-- Latest News -->
                <section v-if="latestPosts.length > 0">
                    <div
                        class="mb-5 flex items-center justify-between border-b border-border pb-3"
                    >
                        <h2 class="flex items-center gap-2.5 text-xl font-bold">
                            <span
                                class="inline-block h-6 w-1.5 rounded-full"
                                style="background-color: var(--site-primary, #C8102E)"
                            />
                            {{ t('latestNews') }}
                        </h2>
                        <Link
                            href="/search"
                            class="inline-flex items-center gap-1 text-sm font-medium text-[var(--site-primary,#C8102E)] hover:underline"
                        >
                            {{ t('viewAll') }}
                            <ArrowRight class="h-4 w-4" />
                        </Link>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3">
                        <PostCard
                            v-for="post in latestPosts"
                            :key="post.id"
                            :post="post"
                        />
                    </div>
                </section>

                <!-- Home Main Widgets (Replaces hardcoded Category Sections) -->
                <WidgetRenderer
                    v-for="widget in homeWidgets"
                    :key="widget.id"
                    :widget="widget"
                    wide
                />
            </div>

            <!-- Sidebar Widgets -->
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
