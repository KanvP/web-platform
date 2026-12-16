<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Calendar,
    ChevronRight,
    Copy,
    Download,
    Eye,
    FileText,
    Hash,
    Home,
    User,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import FacebookGallery from '@/components/public/FacebookGallery.vue';
import PostCard from '@/components/public/PostCard.vue';
import WidgetRenderer from '@/components/public/WidgetRenderer.vue';
import { useI18n } from '@/lib/i18n';
import type { PostDetail, PostSummary } from '@/types';

const props = defineProps<{
    post: PostDetail;
    related: PostSummary[];
}>();

const page = usePage();
const { t } = useI18n();
const site = computed(() => page.props.site);
const sidebarWidgets = computed(() => page.props.sidebarWidgets ?? []);
const copied = ref(false);
let copyTimer: ReturnType<typeof setTimeout> | null = null;

onBeforeUnmount(() => {
    if (copyTimer) {
        clearTimeout(copyTimer);
    }
});

function formatBytes(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

async function copyLink(): Promise<void> {
    try {
        await navigator.clipboard.writeText(window.location.href);
        copied.value = true;
        if (copyTimer) {
            clearTimeout(copyTimer);
        }
        copyTimer = setTimeout(() => {
            copied.value = false;
            copyTimer = null;
        }, 2000);
    } catch {
        // ignore clipboard failure
    }
}
</script>

<template>
    <Head :title="`${props.post.title} - ${site.name}`">
        <meta
            v-if="props.post.excerpt"
            name="description"
            :content="props.post.excerpt"
        />
        <meta property="og:type" content="article" />
        <meta property="og:title" :content="props.post.title" />
        <meta
            v-if="props.post.excerpt"
            property="og:description"
            :content="props.post.excerpt"
        />
        <meta
            v-if="props.post.image_url"
            property="og:image"
            :content="props.post.image_url"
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
            <template v-for="crumb in post.breadcrumbs" :key="crumb.url">
                <ChevronRight class="h-3.5 w-3.5" />
                <Link :href="crumb.url" class="hover:text-foreground">
                    {{ crumb.name }}
                </Link>
            </template>
        </nav>

        <div class="grid gap-8 lg:grid-cols-12">
            <!-- Article Main -->
            <div class="space-y-8 lg:col-span-8">
                <article
                    class="overflow-hidden rounded-2xl border border-border bg-card p-6 shadow-xs sm:p-8"
                >
                    <div class="mb-4 flex flex-wrap items-center gap-2">
                        <Link
                            v-if="post.category"
                            :href="post.category.url"
                            class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold text-white"
                            :style="{
                                backgroundColor:
                                    post.category.color ||
                                    'var(--site-primary, #C8102E)',
                            }"
                        >
                            {{ post.category.name }}
                        </Link>
                    </div>

                    <h1
                        class="text-2xl font-bold leading-snug text-foreground sm:text-3xl"
                    >
                        {{ post.title }}
                    </h1>

                    <div
                        class="mt-5 flex flex-wrap items-center justify-between gap-3 border-y border-border py-3 text-xs text-muted-foreground"
                    >
                        <div class="flex flex-wrap items-center gap-4">
                            <span
                                v-if="post.author"
                                class="inline-flex items-center gap-1.5"
                            >
                                <User class="h-3.5 w-3.5" />
                                {{ post.author }}
                            </span>
                            <span
                                v-if="post.published_label"
                                class="inline-flex items-center gap-1.5"
                            >
                                <Calendar class="h-3.5 w-3.5" />
                                {{ post.published_label }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <Eye class="h-3.5 w-3.5" />
                                {{ post.views.toLocaleString() }} {{ t('views') }}
                            </span>
                        </div>

                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-1 text-xs font-medium text-foreground transition hover:bg-muted"
                            @click="copyLink"
                        >
                            <Copy class="h-3.5 w-3.5" />
                            {{ copied ? t('copiedLink') : t('copyLink') }}
                        </button>
                    </div>

                    <div v-if="post.image_url" class="mt-6">
                        <img
                            :src="post.image_url"
                            :alt="post.title"
                            fetchpriority="high"
                            decoding="async"
                            class="w-full rounded-xl object-cover shadow-xs"
                        />
                    </div>

                    <div
                        class="article-content mt-6 text-foreground"
                        v-html="post.body ?? ''"
                    />

                    <!-- Facebook-style Photo Gallery -->
                    <FacebookGallery
                        v-if="post.images && post.images.length > 0"
                        :images="post.images"
                    />

                    <!-- Attachments -->
                    <div
                        v-if="post.attachments && post.attachments.length > 0"
                        class="mt-8 rounded-xl border border-border bg-muted/30 p-4"
                    >
                        <h3 class="mb-3 flex items-center gap-2 text-sm font-bold text-foreground">
                            <FileText class="h-4 w-4 text-[var(--site-primary,#C8102E)]" />
                            {{ t('attachments') }} ({{ post.attachments.length }})
                        </h3>
                        <ul class="space-y-2">
                            <li
                                v-for="file in post.attachments"
                                :key="file.id"
                                class="flex items-center justify-between gap-3 rounded-lg border border-border bg-card px-3.5 py-2.5 text-sm"
                            >
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-foreground">
                                        {{ file.file_name }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ formatBytes(file.size) }}
                                    </p>
                                </div>
                                <a
                                    :href="file.url"
                                    :download="file.file_name"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold text-white transition hover:opacity-90"
                                    style="background-color: var(--site-primary, #C8102E)"
                                >
                                    <Download class="h-3.5 w-3.5" />
                                    {{ t('download') }}
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- Tags -->
                    <div
                        v-if="post.tags && post.tags.length > 0"
                        class="mt-8 flex flex-wrap items-center gap-2 border-t border-border pt-5"
                    >
                        <span class="text-xs font-semibold text-muted-foreground">
                            {{ t('tags') }}
                        </span>
                        <Link
                            v-for="tag in post.tags"
                            :key="tag.id"
                            :href="tag.url"
                            class="inline-flex items-center gap-1 rounded-full border border-border bg-muted/50 px-3 py-1 text-xs font-medium text-foreground transition hover:border-[var(--site-primary,#C8102E)] hover:text-[var(--site-primary,#C8102E)]"
                        >
                            <Hash class="h-3 w-3 opacity-70" />
                            {{ tag.name }}
                        </Link>
                    </div>
                </article>

                <!-- Related Articles -->
                <section v-if="related.length > 0" class="space-y-4">
                    <h2 class="flex items-center gap-2.5 text-xl font-bold">
                        <span
                            class="inline-block h-6 w-1.5 rounded-full"
                            style="background-color: var(--site-primary, #C8102E)"
                        />
                        {{ t('relatedNews') }}
                    </h2>
                    <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3">
                        <PostCard
                            v-for="item in related"
                            :key="item.id"
                            :post="item"
                        />
                    </div>
                </section>
            </div>

            <!-- Sidebar -->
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
