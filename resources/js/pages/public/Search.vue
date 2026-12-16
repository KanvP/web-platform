<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import Pagination from '@/components/public/Pagination.vue';
import PostCard from '@/components/public/PostCard.vue';
import WidgetRenderer from '@/components/public/WidgetRenderer.vue';
import { useI18n } from '@/lib/i18n';
import type { Paginated, PostSummary } from '@/types';

const props = defineProps<{
    query: string;
    posts: Paginated<PostSummary>;
}>();

const page = usePage();
const { t } = useI18n();
const site = computed(() => page.props.site);
const sidebarWidgets = computed(() => page.props.sidebarWidgets ?? []);
const searchInput = ref(props.query);

watch(
    () => props.query,
    (value) => {
        searchInput.value = value;
    },
);

function submitSearch(): void {
    const q = searchInput.value.trim();
    router.get('/search', q ? { q } : {}, { preserveState: true });
}
</script>

<template>
    <Head
        :title="
            query
                ? `${t('searchButton')}: ${query} - ${site.name}`
                : `${t('searchTitle')} - ${site.name}`
        "
    />

    <div class="space-y-6">
        <header class="rounded-2xl border border-border bg-card p-6 shadow-xs">
            <h1 class="text-2xl font-bold text-foreground">{{ t('searchTitle') }}</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                <strong>{{ posts.total }}</strong> {{ t('articlesCount') }}
                <template v-if="query"> — "{{ query }}"</template>
            </p>

            <form
                class="mt-4 flex max-w-xl items-center gap-2"
                @submit.prevent="submitSearch"
            >
                <div class="relative flex-1">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        v-model="searchInput"
                        type="search"
                        :placeholder="t('searchPlaceholder')"
                        class="w-full rounded-xl border border-input bg-background py-2.5 pr-4 pl-10 text-sm outline-none focus:border-[var(--site-primary,#C8102E)]"
                    />
                </div>
                <button
                    type="submit"
                    class="rounded-xl px-5 py-2.5 text-sm font-semibold text-white transition hover:opacity-90"
                    style="background-color: var(--site-primary, #C8102E)"
                >
                    {{ t('searchButton') }}
                </button>
            </form>
        </header>

        <div class="grid gap-8 lg:grid-cols-12">
            <div class="space-y-4 lg:col-span-8">
                <template v-if="posts.data.length > 0">
                    <PostCard
                        v-for="post in posts.data"
                        :key="post.id"
                        :post="post"
                        variant="horizontal"
                    />
                </template>
                <div
                    v-else
                    class="rounded-xl border border-dashed border-border bg-card p-12 text-center"
                >
                    <Search class="mx-auto h-10 w-10 text-muted-foreground/50" />
                    <p class="mt-3 text-sm font-medium text-muted-foreground">
                        {{ t('searchNoResults') }}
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
