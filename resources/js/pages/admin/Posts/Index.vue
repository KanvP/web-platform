<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ExternalLink,
    Eye,
    Pencil,
    Plus,
    Search,
    Star,
    Trash2,
} from '@lucide/vue';
import { ref, watch } from 'vue';
import LocaleFlag from '@/components/LocaleFlag.vue';
import Pagination from '@/components/public/Pagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { confirmDelete } from '@/lib/confirmDialog';
import { SUPPORTED_LOCALES } from '@/lib/i18n';
import type { CategoryTreeOption, Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'ພາບລວມ', href: '/admin' },
            { title: 'ບົດຄວາມ', href: '/admin/posts' },
        ],
    },
});

interface AdminPostRow {
    id: number;
    locale: 'lo' | 'en' | 'zh' | 'vi';
    title: string;
    slug: string;
    status: 'draft' | 'published';
    is_featured: boolean;
    views: number;
    published_at: string | null;
    created_at: string | null;
    category: {
        id: number;
        name: string;
        color: string | null;
    } | null;
    author: string | null;
    image_url: string | null;
}

const props = defineProps<{
    posts: Paginated<AdminPostRow>;
    filters: {
        q: string;
        status: string;
        category_id: string;
        locale: string;
    };
    categories: CategoryTreeOption[];
    stats: {
        total: number;
        published: number;
        draft: number;
        views: number;
    };
}>();

const q = ref(props.filters.q);
const status = ref(props.filters.status);
const categoryId = ref(props.filters.category_id);
const localeFilter = ref(props.filters.locale ?? '');

watch(
    () => props.filters,
    (next) => {
        q.value = next.q;
        status.value = next.status;
        categoryId.value = next.category_id;
        localeFilter.value = next.locale ?? '';
    },
);

function applyFilters(): void {
    router.get(
        '/admin/posts',
        {
            q: q.value || undefined,
            status: status.value || undefined,
            category_id: categoryId.value || undefined,
            locale: localeFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters(): void {
    q.value = '';
    status.value = '';
    categoryId.value = '';
    localeFilter.value = '';
    applyFilters();
}

function localeLabel(code?: string): string {
    return (
        SUPPORTED_LOCALES.find((item) => item.code === code)?.label ?? 'ພາສາລາວ'
    );
}

async function deletePost(post: AdminPostRow): Promise<void> {
    const ok = await confirmDelete({
        title: 'ຢືນຢັນການລຶບບົດຄວາມ',
        description: `ທ່ານຕ້ອງການລຶບບົດຄວາມ "${post.title}" ແທ້ບໍ່? ການດຳເນີນການນີ້ບໍ່ສາມາດຍ້ອນກັບໄດ້.`,
    });
    if (!ok) return;
    router.delete(`/admin/posts/${post.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="ຈັດການບົດຄວາມ - Admin" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    ຈັດການບົດຄວາມ
                </h1>
                <p class="text-sm text-muted-foreground">
                    ທັງໝົດ {{ stats.total }} · ເຜີຍແຜ່ {{ stats.published }} ·
                    ສະບັບຮ່າງ {{ stats.draft }} · ຍອດເບິ່ງ
                    {{ Number(stats.views).toLocaleString() }}
                </p>
            </div>
            <Button as-child>
                <Link href="/admin/posts/create">
                    <Plus class="mr-1.5 h-4 w-4" />
                    ຂຽນບົດຄວາມໃໝ່
                </Link>
            </Button>
        </div>

        <!-- Filters -->
        <Card>
            <CardContent class="pt-6">
                <form
                    class="grid gap-3 md:grid-cols-12"
                    @submit.prevent="applyFilters"
                >
                    <div class="relative md:col-span-4">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="q"
                            placeholder="ຄົ້ນຫາຕາມຫົວຂໍ້ບົດຄວາມ..."
                            class="pl-9"
                        />
                    </div>
                    <div class="md:col-span-2">
                        <select
                            v-model="localeFilter"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            @change="applyFilters"
                        >
                            <option value="">ທຸກພາສາ</option>
                            <option
                                v-for="lang in SUPPORTED_LOCALES"
                                :key="lang.code"
                                :value="lang.code"
                            >
                                {{ lang.short }} — {{ lang.label }}
                            </option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <select
                            v-model="status"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            @change="applyFilters"
                        >
                            <option value="">ທຸກສະຖານະ</option>
                            <option value="published">ເຜີຍແຜ່ແລ້ວ</option>
                            <option value="draft">ສະບັບຮ່າງ</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <select
                            v-model="categoryId"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            @change="applyFilters"
                        >
                            <option value="">ທຸກໝວດໝູ່</option>
                            <option
                                v-for="cat in categories"
                                :key="cat.id"
                                :value="String(cat.id)"
                            >
                                {{ '— '.repeat(cat.depth) }}{{ cat.name }}
                            </option>
                        </select>
                    </div>
                    <div class="flex gap-2 md:col-span-2">
                        <Button type="submit" class="flex-1">ຄົ້ນຫາ</Button>
                        <Button
                            v-if="q || status || categoryId || localeFilter"
                            type="button"
                            variant="outline"
                            @click="resetFilters"
                        >
                            ລ້າງ
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <!-- Table -->
        <Card>
            <CardContent class="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="border-b border-border bg-muted/50 text-xs font-semibold text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="px-4 py-3">ບົດຄວາມ</th>
                                <th class="px-4 py-3">ໝວດໝູ່</th>
                                <th class="px-4 py-3">ສະຖານະ</th>
                                <th class="px-4 py-3">ຍອດເບິ່ງ</th>
                                <th class="px-4 py-3">ວັນທີເຜີຍແຜ່</th>
                                <th class="px-4 py-3 text-right">ຈັດການ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="post in posts.data"
                                :key="post.id"
                                class="transition hover:bg-muted/30"
                            >
                                <td class="max-w-md px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <img
                                            v-if="post.image_url"
                                            :src="post.image_url"
                                            :alt="post.title"
                                            class="h-11 w-16 shrink-0 rounded-md object-cover"
                                        />
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span
                                                    class="inline-flex shrink-0 items-center"
                                                    :title="localeLabel(post.locale)"
                                                >
                                                    <LocaleFlag
                                                        :code="post.locale"
                                                        size="sm"
                                                    />
                                                </span>
                                                <Star
                                                    v-if="post.is_featured"
                                                    class="h-3.5 w-3.5 shrink-0 fill-amber-400 text-amber-500"
                                                />
                                                <Link
                                                    :href="`/admin/posts/${post.id}/edit`"
                                                    class="line-clamp-1 font-medium text-foreground hover:underline"
                                                >
                                                    {{ post.title }}
                                                </Link>
                                            </div>
                                            <p
                                                class="mt-0.5 text-xs text-muted-foreground"
                                            >
                                                {{ post.author || '—' }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        v-if="post.category"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-muted px-2.5 py-0.5 text-xs font-medium"
                                    >
                                        <span
                                            class="h-2 w-2 rounded-full"
                                            :style="{
                                                backgroundColor:
                                                    post.category.color || '#C8102E',
                                            }"
                                        />
                                        {{ post.category.name }}
                                    </span>
                                    <span v-else class="text-muted-foreground">—</span>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        :variant="
                                            post.status === 'published'
                                                ? 'default'
                                                : 'secondary'
                                        "
                                    >
                                        {{
                                            post.status === 'published'
                                                ? 'ເຜີຍແຜ່ແລ້ວ'
                                                : 'ສະບັບຮ່າງ'
                                        }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    <span class="inline-flex items-center gap-1">
                                        <Eye class="h-3.5 w-3.5" />
                                        {{ post.views.toLocaleString() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-muted-foreground">
                                    {{ post.published_at || post.created_at || '—' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <Button
                                            v-if="post.status === 'published'"
                                            as-child
                                            variant="ghost"
                                            size="icon"
                                            title="ເບິ່ງໜ້າເວັບ"
                                        >
                                            <a
                                                :href="`/news/${post.slug}`"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >
                                                <ExternalLink class="h-4 w-4" />
                                            </a>
                                        </Button>
                                        <Button
                                            as-child
                                            variant="ghost"
                                            size="icon"
                                            title="ແກ້ໄຂ"
                                        >
                                            <Link
                                                :href="`/admin/posts/${post.id}/edit`"
                                            >
                                                <Pencil class="h-4 w-4" />
                                            </Link>
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive hover:text-destructive"
                                            title="ລຶບ"
                                            @click="deletePost(post)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="posts.data.length === 0">
                                <td
                                    colspan="6"
                                    class="px-4 py-10 text-center text-muted-foreground"
                                >
                                    ບໍ່ພົບບົດຄວາມທີ່ຕ້ອງການ.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <Pagination :links="posts.links" />
    </div>
</template>
