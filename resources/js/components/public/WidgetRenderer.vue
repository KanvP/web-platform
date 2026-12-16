<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, FolderOpen, Hash } from '@lucide/vue';
import PostCard from '@/components/public/PostCard.vue';
import { useI18n } from '@/lib/i18n';
import type { PublicWidget } from '@/types';

defineProps<{
    widget: PublicWidget;
    dark?: boolean;
    wide?: boolean;
}>();

const { t } = useI18n();

function isExternalUrl(url?: string | null): boolean {
    if (!url) return false;
    return /^https?:\/\//i.test(url);
}
</script>

<template>
    <!-- Wide Home Main Layout -->
    <section v-if="wide" class="space-y-4">
        <div
            class="flex items-center justify-between border-b border-border pb-3"
        >
            <h2 class="flex items-center gap-2.5 text-xl font-bold text-foreground">
                <span
                    class="inline-block h-6 w-1.5 rounded-full"
                    :style="{
                        backgroundColor:
                            widget.category?.color || 'var(--site-primary, #C8102E)',
                    }"
                />
                {{ widget.title }}
            </h2>

            <Link
                v-if="widget.type === 'category_posts' && widget.category?.url"
                :href="widget.category.url"
                class="inline-flex items-center gap-1 text-sm font-medium hover:underline"
                :style="{
                    color:
                        widget.category.color || 'var(--site-primary, #C8102E)',
                }"
            >
                {{ t('viewAll') }}
                <ArrowRight class="h-4 w-4" />
            </Link>
            <Link
                v-else-if="widget.type === 'latest_posts'"
                href="/search"
                class="inline-flex items-center gap-1 text-sm font-medium text-[var(--site-primary,#C8102E)] hover:underline"
            >
                {{ t('viewAll') }}
                <ArrowRight class="h-4 w-4" />
            </Link>
        </div>

        <div
            v-if="widget.type === 'latest_posts' || widget.type === 'category_posts'"
            class="grid gap-4 sm:grid-cols-2 md:grid-cols-3"
        >
            <PostCard
                v-for="post in widget.posts ?? []"
                :key="post.id"
                :post="post"
            />
            <p
                v-if="!widget.posts || widget.posts.length === 0"
                class="col-span-full rounded-xl border border-dashed border-border p-6 text-center text-xs text-muted-foreground"
            >
                {{ t('noPostsInCategory') }}
            </p>
        </div>

        <div
            v-else-if="widget.type === 'post'"
        >
            <PostCard
                v-if="widget.post"
                :post="widget.post"
                variant="horizontal"
            />
            <p
                v-else
                class="rounded-xl border border-dashed border-border p-6 text-center text-xs text-muted-foreground"
            >
                {{ t('noPostsInCategory') }}
            </p>
        </div>

        <div v-else-if="widget.type === 'image'">
            <figure
                v-if="widget.image?.url"
                class="overflow-hidden rounded-xl border border-border bg-card shadow-xs"
            >
                <a
                    v-if="widget.image.link_url && isExternalUrl(widget.image.link_url)"
                    :href="widget.image.link_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="block overflow-hidden"
                >
                    <img
                        :src="widget.image.url"
                        :alt="widget.image.alt || widget.title"
                        loading="lazy"
                        decoding="async"
                        class="w-full object-cover transition duration-300 hover:scale-[1.02]"
                    />
                </a>
                <Link
                    v-else-if="widget.image.link_url"
                    :href="widget.image.link_url"
                    class="block overflow-hidden"
                >
                    <img
                        :src="widget.image.url"
                        :alt="widget.image.alt || widget.title"
                        loading="lazy"
                        decoding="async"
                        class="w-full object-cover transition duration-300 hover:scale-[1.02]"
                    />
                </Link>
                <img
                    v-else
                    :src="widget.image.url"
                    :alt="widget.image.alt || widget.title"
                    loading="lazy"
                    decoding="async"
                    class="w-full object-cover"
                />
                <figcaption
                    v-if="widget.image.caption"
                    class="border-t border-border px-4 py-2.5 text-xs text-muted-foreground"
                >
                    {{ widget.image.caption }}
                </figcaption>
            </figure>
        </div>

        <div
            v-else-if="widget.type === 'categories'"
            class="grid gap-2.5 sm:grid-cols-2 md:grid-cols-3"
        >
            <Link
                v-for="cat in widget.categories ?? []"
                :key="cat.id"
                :href="cat.url"
                class="flex items-center justify-between rounded-xl border border-border bg-card px-3.5 py-2.5 text-sm shadow-xs transition hover:border-[var(--site-primary,#C8102E)]"
            >
                <span class="flex items-center gap-2 truncate">
                    <span
                        class="h-2.5 w-2.5 shrink-0 rounded-full"
                        :style="{ backgroundColor: cat.color || 'var(--site-primary, #C8102E)' }"
                    />
                    <span class="truncate font-medium">{{ cat.name }}</span>
                </span>
                <span class="rounded-full bg-muted px-2 py-0.5 text-xs text-muted-foreground">
                    {{ cat.posts_count ?? 0 }}
                </span>
            </Link>
        </div>

        <div
            v-else-if="widget.type === 'tags'"
            class="flex flex-wrap gap-2 rounded-xl border border-border bg-card p-4 shadow-xs"
        >
            <Link
                v-for="tag in widget.tags ?? []"
                :key="tag.id"
                :href="tag.url"
                class="inline-flex items-center gap-1 rounded-full border border-border bg-muted/50 px-3 py-1 text-xs font-medium text-foreground transition hover:border-[var(--site-primary,#C8102E)] hover:text-[var(--site-primary,#C8102E)]"
            >
                <Hash class="h-3 w-3 opacity-70" />
                {{ tag.name }}
                <span class="opacity-60">({{ tag.posts_count ?? 0 }})</span>
            </Link>
        </div>

        <div
            v-else-if="widget.type === 'html'"
            class="rounded-xl border border-border bg-card p-5 text-sm leading-relaxed text-foreground shadow-xs"
            v-html="widget.content ?? ''"
        />
    </section>

    <!-- Sidebar / Footer Layout -->
    <section
        v-else
        :class="
            dark
                ? 'space-y-3'
                : 'rounded-xl border border-border bg-card p-5 shadow-xs'
        "
    >
        <h3
            :class="
                dark
                    ? 'text-sm font-bold tracking-wide text-white uppercase'
                    : 'mb-4 flex items-center gap-2 border-b border-border pb-2.5 text-base font-bold text-foreground'
            "
        >
            <span
                v-if="!dark"
                class="inline-block h-4 w-1 rounded-full"
                :style="{
                    backgroundColor:
                        widget.category?.color || 'var(--site-primary, #C8102E)',
                }"
            />
            {{ widget.title }}
        </h3>

        <div
            v-if="widget.type === 'latest_posts' || widget.type === 'category_posts'"
            class="space-y-3"
        >
            <template v-if="dark">
                <Link
                    v-for="post in widget.posts ?? []"
                    :key="post.id"
                    :href="post.url"
                    class="block text-sm leading-snug text-slate-300 transition hover:text-white"
                >
                    <span class="line-clamp-2 font-medium">{{ post.title }}</span>
                    <span
                        v-if="post.published_label"
                        class="mt-0.5 block text-xs text-slate-400"
                    >
                        {{ post.published_label }}
                    </span>
                </Link>
            </template>
            <template v-else>
                <PostCard
                    v-for="post in widget.posts ?? []"
                    :key="post.id"
                    :post="post"
                    variant="compact"
                />
            </template>
            <p
                v-if="!widget.posts || widget.posts.length === 0"
                class="text-xs text-muted-foreground"
            >
                {{ t('noPostsShort') }}
            </p>
        </div>

        <div v-else-if="widget.type === 'post'">
            <template v-if="widget.post">
                <Link
                    v-if="dark"
                    :href="widget.post.url"
                    class="block space-y-2 text-sm leading-snug text-slate-300 transition hover:text-white"
                >
                    <img
                        v-if="widget.post.image_url"
                        :src="widget.post.image_url"
                        :alt="widget.post.title"
                        loading="lazy"
                        decoding="async"
                        class="aspect-video w-full rounded-lg object-cover"
                    />
                    <span class="line-clamp-2 block font-semibold">
                        {{ widget.post.title }}
                    </span>
                    <span
                        v-if="widget.post.published_label"
                        class="block text-xs text-slate-400"
                    >
                        {{ widget.post.published_label }}
                    </span>
                </Link>
                <PostCard v-else :post="widget.post" />
            </template>
            <p v-else class="text-xs text-muted-foreground">
                ຍັງບໍ່ມີບົດຄວາມ.
            </p>
        </div>

        <div v-else-if="widget.type === 'image'">
            <figure
                v-if="widget.image?.url"
                class="overflow-hidden rounded-lg"
                :class="dark ? 'bg-white/5' : 'border border-border bg-muted/20'"
            >
                <a
                    v-if="widget.image.link_url && isExternalUrl(widget.image.link_url)"
                    :href="widget.image.link_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="block overflow-hidden"
                >
                    <img
                        :src="widget.image.url"
                        :alt="widget.image.alt || widget.title"
                        loading="lazy"
                        decoding="async"
                        class="w-full object-cover transition duration-300 hover:scale-[1.02]"
                    />
                </a>
                <Link
                    v-else-if="widget.image.link_url"
                    :href="widget.image.link_url"
                    class="block overflow-hidden"
                >
                    <img
                        :src="widget.image.url"
                        :alt="widget.image.alt || widget.title"
                        loading="lazy"
                        decoding="async"
                        class="w-full object-cover transition duration-300 hover:scale-[1.02]"
                    />
                </Link>
                <img
                    v-else
                    :src="widget.image.url"
                    :alt="widget.image.alt || widget.title"
                    loading="lazy"
                    decoding="async"
                    class="w-full object-cover"
                />
                <figcaption
                    v-if="widget.image.caption"
                    class="px-3 py-2 text-xs"
                    :class="dark ? 'text-slate-300' : 'text-muted-foreground'"
                >
                    {{ widget.image.caption }}
                </figcaption>
            </figure>
        </div>

        <ul v-else-if="widget.type === 'categories'" class="space-y-2">
            <li v-for="cat in widget.categories ?? []" :key="cat.id">
                <Link
                    :href="cat.url"
                    class="flex items-center justify-between rounded-lg px-2.5 py-1.5 text-sm transition"
                    :class="
                        dark
                            ? 'text-slate-300 hover:bg-white/10 hover:text-white'
                            : 'text-foreground hover:bg-muted'
                    "
                >
                    <span class="flex items-center gap-2 truncate">
                        <span
                            class="h-2.5 w-2.5 shrink-0 rounded-full"
                            :style="{ backgroundColor: cat.color || 'var(--site-primary, #C8102E)' }"
                        />
                        <span class="truncate font-medium">{{ cat.name }}</span>
                    </span>
                    <span
                        class="rounded-full px-2 py-0.5 text-xs"
                        :class="
                            dark
                                ? 'bg-white/10 text-slate-300'
                                : 'bg-muted text-muted-foreground'
                        "
                    >
                        {{ cat.posts_count ?? 0 }}
                    </span>
                </Link>
            </li>
            <li
                v-if="!widget.categories || widget.categories.length === 0"
                class="flex items-center gap-2 text-xs text-muted-foreground"
            >
                <FolderOpen class="h-4 w-4" />
                {{ t('noCategories') }}
            </li>
        </ul>

        <div v-else-if="widget.type === 'tags'" class="flex flex-wrap gap-2">
            <Link
                v-for="tag in widget.tags ?? []"
                :key="tag.id"
                :href="tag.url"
                class="inline-flex items-center gap-1 rounded-full border px-3 py-1 text-xs font-medium transition"
                :class="
                    dark
                        ? 'border-white/15 bg-white/5 text-slate-200 hover:bg-white/15'
                        : 'border-border bg-muted/50 text-foreground hover:border-[var(--site-primary,#C8102E)] hover:text-[var(--site-primary,#C8102E)]'
                "
            >
                <Hash class="h-3 w-3 opacity-70" />
                {{ tag.name }}
                <span class="opacity-60">({{ tag.posts_count ?? 0 }})</span>
            </Link>
        </div>

        <div
            v-else-if="widget.type === 'html'"
            class="text-sm leading-relaxed"
            :class="dark ? 'text-slate-300' : 'text-foreground'"
            v-html="widget.content ?? ''"
        />
    </section>
</template>
