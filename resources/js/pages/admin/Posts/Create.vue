<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PostForm from '@/pages/admin/Posts/PostForm.vue';
import type { MediaPickerItem } from '@/pages/admin/Posts/PostForm.vue';
import type { CategoryTreeOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'ພາບລວມ', href: '/admin' },
            { title: 'ບົດຄວາມ', href: '/admin/posts' },
            { title: 'ສ້າງໃໝ່', href: '/admin/posts/create' },
        ],
    },
});

defineProps<{
    categories: CategoryTreeOption[];
    tags: Array<{ id: number; name: string; locale: 'lo' | 'en' | 'zh' | 'vi' }>;
    media: MediaPickerItem[];
}>();
</script>

<template>
    <Head title="ສ້າງບົດຄວາມໃໝ່ - Admin" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">ຂຽນບົດຄວາມໃໝ່</h1>
            <p class="text-sm text-muted-foreground">
                ສ້າງຂ່າວສານ ຫຼື ແຈ້ງການໃໝ່ສຳລັບເຜີຍແຜ່ເທິງເວັບໄຊ
            </p>
        </div>

        <PostForm :categories="categories" :tags="tags" :media="media" />
    </div>
</template>
