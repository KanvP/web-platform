<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Copy,
    File,
    Pencil,
    Search,
    Trash2,
    Upload,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import Pagination from '@/components/public/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { confirmDelete } from '@/lib/confirmDialog';
import { collectFieldErrors } from '@/lib/url';
import type { Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'ພາບລວມ', href: '/admin' },
            { title: 'ຄັງສື່ (Media)', href: '/admin/media' },
        ],
    },
});

interface MediaRow {
    id: number;
    name: string;
    file_name: string;
    alt_text: string | null;
    mime_type: string | null;
    size: number;
    url: string;
    is_image: boolean;
    author: string | null;
    created_at: string | null;
}

const props = defineProps<{
    media: Paginated<MediaRow>;
    filters: { q: string };
    stats: {
        total: number;
        images: number;
        size: number;
    };
}>();

const q = ref(props.filters.q);
const editOpen = ref(false);
const editingItem = ref<MediaRow | null>(null);
const copiedId = ref<number | null>(null);
let copyTimer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => props.filters.q,
    (next) => {
        q.value = next;
    },
);

onBeforeUnmount(() => {
    if (copyTimer) {
        clearTimeout(copyTimer);
    }
});

const uploadForm = useForm({
    files: [] as File[],
    alt_text: '',
});

const uploadError = computed(() =>
    collectFieldErrors(uploadForm.errors, 'files'),
);

const editForm = useForm({
    name: '',
    alt_text: '',
});

function formatBytes(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function search(): void {
    router.get(
        '/admin/media',
        { q: q.value || undefined },
        { preserveState: true, replace: true },
    );
}

function onFilesSelected(event: Event): void {
    const input = event.target as HTMLInputElement;
    if (!input.files || input.files.length === 0) return;

    uploadForm.files = Array.from(input.files);
    input.value = '';
    uploadForm.post('/admin/media', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            uploadForm.reset();
        },
    });
}

function openEdit(item: MediaRow): void {
    editingItem.value = item;
    editForm.name = item.name;
    editForm.alt_text = item.alt_text ?? '';
    editForm.clearErrors();
    editOpen.value = true;
}

function submitEdit(): void {
    if (!editingItem.value) return;
    editForm.put(`/admin/media/${editingItem.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

async function copyUrl(item: MediaRow): Promise<void> {
    try {
        await navigator.clipboard.writeText(item.url);
        copiedId.value = item.id;
        if (copyTimer) {
            clearTimeout(copyTimer);
        }
        copyTimer = setTimeout(() => {
            copiedId.value = null;
            copyTimer = null;
        }, 1500);
    } catch {
        // ignore
    }
}

async function remove(item: MediaRow): Promise<void> {
    const ok = await confirmDelete({
        title: 'ຢືນຢັນການລຶບໄຟລ໌',
        description: `ທ່ານຕ້ອງການລຶບໄຟລ໌ "${item.name}" ແທ້ບໍ່? ການດຳເນີນການນີ້ບໍ່ສາມາດຍ້ອນກັບໄດ້.`,
    });
    if (!ok) return;
    router.delete(`/admin/media/${item.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="ຄັງສື່ (Media) - Admin" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">ຄັງສື່ (Media Library)</h1>
                <p class="text-sm text-muted-foreground">
                    ທັງໝົດ {{ stats.total }} ໄຟລ໌ · ຮູບພາບ {{ stats.images }} ·
                    ຂະໜາດລວມ {{ formatBytes(stats.size) }}
                </p>
            </div>
            <label
                class="inline-flex cursor-pointer items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition hover:opacity-90"
            >
                <Upload class="h-4 w-4" />
                {{ uploadForm.processing ? 'ກຳລັງອັບໂຫຼດ...' : 'ອັບໂຫຼດໄຟລ໌' }}
                <input
                    type="file"
                    multiple
                    class="hidden"
                    :disabled="uploadForm.processing"
                    @change="onFilesSelected"
                />
            </label>
        </div>

        <InputError :message="uploadError" />

        <!-- Search -->
        <form class="flex max-w-md gap-2" @submit.prevent="search">
            <div class="relative flex-1">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input v-model="q" placeholder="ຄົ້ນຫາຊື່ໄຟລ໌..." class="pl-9" />
            </div>
            <Button type="submit" variant="outline">ຄົ້ນຫາ</Button>
        </form>

        <!-- Gallery Grid -->
        <div
            v-if="media.data.length > 0"
            class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4"
        >
            <Card
                v-for="item in media.data"
                :key="item.id"
                class="overflow-hidden"
            >
                <div
                    class="flex aspect-video items-center justify-center overflow-hidden bg-muted"
                >
                    <img
                        v-if="item.is_image"
                        :src="item.url"
                        :alt="item.alt_text || item.name"
                        loading="lazy"
                        decoding="async"
                        class="h-full w-full object-cover"
                    />
                    <File v-else class="h-10 w-10 text-muted-foreground" />
                </div>
                <CardContent class="space-y-2 p-3">
                    <div>
                        <p class="truncate text-sm font-semibold">{{ item.name }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ formatBytes(item.size) }} · {{ item.created_at }}
                        </p>
                    </div>
                    <div class="flex items-center justify-between gap-1 pt-1">
                        <Button
                            variant="outline"
                            size="sm"
                            class="h-7 text-xs"
                            @click="copyUrl(item)"
                        >
                            <Copy class="mr-1 h-3 w-3" />
                            {{ copiedId === item.id ? 'ຄັດລອກແລ້ວ' : 'URL' }}
                        </Button>
                        <div class="flex items-center gap-1">
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-7 w-7"
                                @click="openEdit(item)"
                            >
                                <Pencil class="h-3.5 w-3.5" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="h-7 w-7 text-destructive hover:text-destructive"
                                @click="remove(item)"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Card v-else>
            <CardContent class="py-12 text-center text-sm text-muted-foreground">
                ຍັງບໍ່ມີໄຟລ໌ສື່. ກົດປຸ່ມ "ອັບໂຫຼດໄຟລ໌" ເພື່ອເພີ່ມຮູບພາບ ຫຼື ເອກະສານ.
            </CardContent>
        </Card>

        <Pagination :links="media.links" />

        <Dialog v-model:open="editOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>ແກ້ໄຂຂໍ້ມູນສື່</DialogTitle>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submitEdit">
                    <div class="space-y-2">
                        <Label for="media-name">ຊື່ໄຟລ໌ *</Label>
                        <Input id="media-name" v-model="editForm.name" required />
                        <InputError :message="editForm.errors.name" />
                    </div>
                    <div class="space-y-2">
                        <Label for="media-alt">Alt Text (ຄຳອະທິບາຍຮູບ)</Label>
                        <Input id="media-alt" v-model="editForm.alt_text" />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="editOpen = false"
                        >
                            ຍົກເລີກ
                        </Button>
                        <Button type="submit" :disabled="editForm.processing">
                            ບັນທຶກ
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
