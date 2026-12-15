<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PostForm from '@/pages/admin/Posts/PostForm.vue';
import type {
    EditablePost,
    MediaPickerItem,
} from '@/pages/admin/Posts/PostForm.vue';
import type { CategoryTreeOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'ພາບລວມ', href: '/admin' },
            { title: 'ບົດຄວາມ', href: '/admin/posts' },
            { title: 'ແກ້ໄຂບົດຄວາມ', href: '#' },
        ],
    },
});

defineProps<{
    post: EditablePost;
    categories: CategoryTreeOption[];
    tags: Array<{ id: number; name: string; locale: 'lo' | 'en' | 'zh' | 'vi' }>;
    media: MediaPickerItem[];
}>();
</script>

<template>
    <Head :title="`ແກ້ໄຂ: ${post.title} - Admin`" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">ແກ້ໄຂບົດຄວາມ</h1>
            <p class="text-sm text-muted-foreground">{{ post.title }}</p>
        </div>

        <PostForm
            :post="post"
            :categories="categories"
            :tags="tags"
            :media="media"
        />
    </div>
</template>
