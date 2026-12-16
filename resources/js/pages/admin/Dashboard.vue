<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Bot,
    Eye,
    FileCheck,
    FileEdit,
    FileText,
    FolderTree,
    Image,
    ListTree,
    PanelRight,
    Plus,
    Tags,
} from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { PostSummary } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'ພາບລວມລະບົບ', href: '/admin' }],
    },
});

interface AdminDashboardPost extends PostSummary {
    status: 'draft' | 'published';
    admin_url: string;
}

defineProps<{
    stats: {
        posts: number;
        published: number;
        drafts: number;
        categories: number;
        tags: number;
        media: number;
        menus: number;
        widgets: number;
        views: number;
    };
    latestPosts: AdminDashboardPost[];
    categoryBreakdown: Array<{
        id: number;
        name: string;
        color: string | null;
        posts_count: number;
    }>;
    aiEnabled: boolean;
}>();

const page = usePage();
const isAdmin = computed(() => page.props.auth.user?.role === 'admin');
</script>

<template>
    <Head title="ພາບລວມລະບົບ - Admin" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    ພາບລວມລະບົບ
                </h1>
                <p class="text-sm text-muted-foreground">
                    ສະຫຼຸບສະຖິຕິຂ່າວສານ, ໝວດໝູ່, ຄັງສື່ ແລະ ສະຖານະລະບົບ AI Chatbot
                </p>
            </div>
            <div class="flex items-center gap-2">
                <Button v-if="isAdmin" as-child variant="outline">
                    <Link href="/admin/settings">
                        <Bot class="mr-1.5 h-4 w-4" />
                        AI: {{ aiEnabled ? 'ເປີດໃຊ້ງານ' : 'ປິດໄວ້' }}
                    </Link>
                </Button>
                <Badge v-else variant="outline" class="h-9 gap-1.5 px-3 text-sm">
                    <Bot class="h-4 w-4" />
                    AI: {{ aiEnabled ? 'ເປີດໃຊ້ງານ' : 'ປິດໄວ້' }}
                </Badge>
                <Button as-child>
                    <Link href="/admin/posts/create">
                        <Plus class="mr-1.5 h-4 w-4" />
                        ຂຽນບົດຄວາມໃໝ່
                    </Link>
                </Button>
            </div>
        </div>

        <!-- Primary Stat Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card>
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-sm font-medium text-muted-foreground">
                        ບົດຄວາມທັງໝົດ
                    </CardTitle>
                    <FileText class="h-4 w-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.posts }}</div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        ເຜີຍແຜ່ {{ stats.published }} · ສະບັບຮ່າງ {{ stats.drafts }}
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-sm font-medium text-muted-foreground">
                        ຍອດເຂົ້າຊົມທັງໝົດ
                    </CardTitle>
                    <Eye class="h-4 w-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ stats.views.toLocaleString() }}
                    </div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        ຈຳນວນການອ່ານບົດຄວາມລວມ
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-sm font-medium text-muted-foreground">
                        ໝວດໝູ່ & ແທັກ
                    </CardTitle>
                    <FolderTree class="h-4 w-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.categories }}</div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        ໝວດໝູ່ · {{ stats.tags }} ແທັກ
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-sm font-medium text-muted-foreground">
                        ຄັງສື່ & ອົງປະກອບ
                    </CardTitle>
                    <Image class="h-4 w-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.media }}</div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        ໄຟລ໌ສື່ · {{ stats.menus }} ເມນູ · {{ stats.widgets }} ວິດເຈັດ
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Quick Actions + Breakdown -->
        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Latest Posts -->
            <Card class="lg:col-span-8">
                <CardHeader class="flex flex-row items-center justify-between">
                    <div>
                        <CardTitle>ບົດຄວາມລ່າສຸດ</CardTitle>
                        <CardDescription>
                            ບົດຄວາມທີ່ຖືກສ້າງ ຫຼື ອັບເດດຫຼ້າສຸດໃນລະບົບ
                        </CardDescription>
                    </div>
                    <Button as-child variant="ghost" size="sm">
                        <Link href="/admin/posts">ເບິ່ງທັງໝົດ →</Link>
                    </Button>
                </CardHeader>
                <CardContent>
                    <div
                        v-if="latestPosts.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        ຍັງບໍ່ມີບົດຄວາມ.
                    </div>
                    <div v-else class="divide-y divide-border">
                        <div
                            v-for="post in latestPosts"
                            :key="post.id"
                            class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0"
                        >
                            <div class="min-w-0 flex-1">
                                <Link
                                    :href="post.admin_url"
                                    class="line-clamp-1 font-medium text-foreground hover:underline"
                                >
                                    {{ post.title }}
                                </Link>
                                <div
                                    class="mt-1 flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
                                >
                                    <span v-if="post.category">
                                        {{ post.category.name }}
                                    </span>
                                    <span v-if="post.published_label">
                                        · {{ post.published_label }}
                                    </span>
                                    <span>· {{ post.views.toLocaleString() }} ຄັ້ງ</span>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <Badge
                                    :variant="
                                        post.status === 'published'
                                            ? 'default'
                                            : 'secondary'
                                    "
                                >
                                    <FileCheck
                                        v-if="post.status === 'published'"
                                        class="mr-1 h-3 w-3"
                                    />
                                    <FileEdit v-else class="mr-1 h-3 w-3" />
                                    {{
                                        post.status === 'published'
                                            ? 'ເຜີຍແຜ່ແລ້ວ'
                                            : 'ສະບັບຮ່າງ'
                                    }}
                                </Badge>
                                <Button as-child variant="outline" size="sm">
                                    <Link :href="post.admin_url">ແກ້ໄຂ</Link>
                                </Button>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Right Column: Category Breakdown & Shortcuts -->
            <div class="space-y-6 lg:col-span-4">
                <Card>
                    <CardHeader>
                        <CardTitle>ບົດຄວາມຕາມໝວດໝູ່</CardTitle>
                        <CardDescription>
                            ຈຳນວນບົດຄວາມທີ່ເຜີຍແຜ່ແລ້ວ
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div
                            v-for="cat in categoryBreakdown"
                            :key="cat.id"
                            class="flex items-center justify-between text-sm"
                        >
                            <span class="flex items-center gap-2 truncate">
                                <span
                                    class="h-2.5 w-2.5 shrink-0 rounded-full"
                                    :style="{
                                        backgroundColor: cat.color || '#C8102E',
                                    }"
                                />
                                <span class="truncate">{{ cat.name }}</span>
                            </span>
                            <Badge variant="secondary">{{ cat.posts_count }}</Badge>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>ທາງລັດການຈັດການ</CardTitle>
                    </CardHeader>
                    <CardContent class="grid grid-cols-2 gap-2">
                        <Button as-child variant="outline" size="sm" class="justify-start">
                            <Link href="/admin/categories">
                                <FolderTree class="mr-1.5 h-4 w-4" />
                                ໝວດໝູ່
                            </Link>
                        </Button>
                        <Button as-child variant="outline" size="sm" class="justify-start">
                            <Link href="/admin/tags">
                                <Tags class="mr-1.5 h-4 w-4" />
                                ແທັກ
                            </Link>
                        </Button>
                        <Button as-child variant="outline" size="sm" class="justify-start">
                            <Link href="/admin/menus">
                                <ListTree class="mr-1.5 h-4 w-4" />
                                ເມນູ
                            </Link>
                        </Button>
                        <Button as-child variant="outline" size="sm" class="justify-start">
                            <Link href="/admin/widgets">
                                <PanelRight class="mr-1.5 h-4 w-4" />
                                ວິດເຈັດ
                            </Link>
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
