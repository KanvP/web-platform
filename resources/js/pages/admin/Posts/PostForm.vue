<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import {
    Check,
    ChevronLeft,
    ChevronRight,
    FileText,
    GripVertical,
    Image as ImageIcon,
    Images,
    Paperclip,
    Pencil,
    Plus,
    Save,
    Search,
    Trash2,
    Upload,
    X,
} from '@lucide/vue';
import {
    computed,
    defineAsyncComponent,
    onBeforeUnmount,
    ref,
    watch,
} from 'vue';
import LanguageTabs from '@/components/admin/LanguageTabs.vue';
import InputError from '@/components/InputError.vue';
import LocaleFlag from '@/components/LocaleFlag.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { collectFieldErrors, getCsrfHeaders } from '@/lib/url';
import type { CategoryTreeOption, PostAttachment, PostImage } from '@/types';

const RichTextEditor = defineAsyncComponent(
    () => import('@/components/admin/RichTextEditor.vue'),
);

export interface MediaPickerItem {
    id: number;
    name: string;
    file_name?: string;
    path: string;
    mime_type: string | null;
    size?: number;
    alt_text: string | null;
    url?: string;
}

export interface EditablePost {
    id?: number;
    locale?: 'lo' | 'en' | 'zh' | 'vi';
    title: string;
    body: string | null;
    status: 'draft' | 'published';
    is_featured: boolean;
    category_id: number | null;
    cover_media_id: number | null;
    published_at: string | null;
    tags: number[];
    image_url?: string | null;
    attachments?: PostAttachment[];
    images?: PostImage[];
}

const props = defineProps<{
    post?: EditablePost;
    categories: CategoryTreeOption[];
    tags: Array<{ id: number; name: string; locale: 'lo' | 'en' | 'zh' | 'vi' }>;
    media: MediaPickerItem[];
}>();

type GalleryItem =
    | {
          uid: string;
          kind: 'existing';
          id: number;
          media_id?: number | null;
          url: string;
          caption: string;
      }
    | {
          uid: string;
          kind: 'library';
          media_id: number;
          url: string;
          caption: string;
      }
    | {
          uid: string;
          kind: 'upload';
          file: File;
          url: string;
          caption: string;
      };

let galleryUidCounter = 0;

const isEdit = computed(() => Boolean(props.post?.id));
const mediaList = ref<MediaPickerItem[]>([...props.media]);
const tagList = ref<
    Array<{ id: number; name: string; locale: 'lo' | 'en' | 'zh' | 'vi' }>
>([...props.tags]);
const tagDialogOpen = ref(false);
const editingTagId = ref<number | null>(null);
const tagNameInput = ref('');
const tagSaving = ref(false);
const tagError = ref('');
const showLibrary = ref(false);
const localPreview = ref<string | null>(props.post?.image_url ?? null);
const existingAttachments = ref<PostAttachment[]>([
    ...(props.post?.attachments ?? []),
]);
const galleryItems = ref<GalleryItem[]>(
    (props.post?.images ?? []).map((img) => ({
        uid: `existing-${img.id}`,
        kind: 'existing',
        id: img.id,
        media_id: img.media_id,
        url: img.url,
        caption: img.caption ?? '',
    })),
);
const draggingIndex = ref<number | null>(null);
const dragOverIndex = ref<number | null>(null);
const galleryPickerOpen = ref(false);
const galleryPickerSearch = ref('');
const galleryPickerTempIds = ref<number[]>([]);
const isDraggingGallery = ref(false);

const selectedLibraryAttachments = ref<
    Array<{ media_id: number; file_name: string; size: number; url: string }>
>([]);
const attachmentPickerOpen = ref(false);
const attachmentPickerSearch = ref('');
const attachmentPickerTempIds = ref<number[]>([]);
const attachmentPickerIncludeImages = ref(false);

const form = useForm({
    locale: props.post?.locale ?? 'lo',
    title: props.post?.title ?? '',
    category_id: props.post?.category_id ? String(props.post.category_id) : '',
    body: props.post?.body ?? '',
    status: props.post?.status ?? 'published',
    is_featured: props.post?.is_featured ?? false,
    published_at: props.post?.published_at ?? '',
    tags: [...(props.post?.tags ?? [])],
    cover_media_id: props.post?.cover_media_id ?? (null as number | null),
    cover: null as File | null,
    cover_alt: '',
    remove_cover: false,
    attachments: [] as File[],
    attachment_media_ids: [] as number[],
    remove_attachment_ids: [] as number[],
    gallery_images: [] as File[],
    gallery_captions: [] as string[],
    gallery_media_ids: [] as number[],
    gallery_media_captions: [] as string[],
    existing_image_captions: {} as Record<number, string>,
    gallery_order: [] as string[],
    remove_image_ids: [] as number[],
});

const imageMedia = computed(() =>
    mediaList.value.filter((item) => item.mime_type?.startsWith('image/')),
);

const filteredTags = computed(() =>
    tagList.value.filter((tag) => (tag.locale || 'lo') === form.locale),
);

watch(
    () => form.locale,
    (newLocale) => {
        const validIds = new Set(
            tagList.value
                .filter((tag) => (tag.locale || 'lo') === newLocale)
                .map((tag) => tag.id),
        );
        form.tags = form.tags.filter((id) => validIds.has(id));
    },
);

const filteredLibraryAttachments = computed(() => {
    const q = attachmentPickerSearch.value.trim().toLowerCase();
    return mediaList.value.filter((item) => {
        if (
            !attachmentPickerIncludeImages.value &&
            item.mime_type?.startsWith('image/')
        ) {
            return false;
        }
        if (!q) return true;
        return (
            item.name.toLowerCase().includes(q) ||
            (item.file_name && item.file_name.toLowerCase().includes(q))
        );
    });
});

const alreadyAttachedMediaIds = computed(() => {
    const ids = new Set<number>();
    for (const att of existingAttachments.value) {
        if (att.media_id) ids.add(att.media_id);
    }
    for (const item of selectedLibraryAttachments.value) {
        ids.add(item.media_id);
    }
    return ids;
});

const totalAttachmentsCount = computed(
    () =>
        existingAttachments.value.length +
        selectedLibraryAttachments.value.length +
        form.attachments.length,
);

const filteredLibraryImages = computed(() => {
    const q = galleryPickerSearch.value.trim().toLowerCase();
    if (!q) return imageMedia.value;
    return imageMedia.value.filter(
        (item) =>
            item.name.toLowerCase().includes(q) ||
            (item.alt_text && item.alt_text.toLowerCase().includes(q)),
    );
});

const alreadyInAlbumMediaIds = computed(() => {
    const ids = new Set<number>();
    for (const item of galleryItems.value) {
        if (item.kind === 'existing' && item.media_id) {
            ids.add(item.media_id);
        } else if (item.kind === 'library') {
            ids.add(item.media_id);
        }
    }
    return ids;
});

const totalGalleryCount = computed(() => galleryItems.value.length);
const galleryError = computed(() =>
    collectFieldErrors(form.errors, 'gallery_images'),
);
const attachmentsError = computed(() =>
    collectFieldErrors(form.errors, 'attachments'),
);

let coverObjectUrl: string | null = null;

function revokeCoverObjectUrl(): void {
    if (coverObjectUrl) {
        URL.revokeObjectURL(coverObjectUrl);
        coverObjectUrl = null;
    }
}

onBeforeUnmount(() => {
    revokeCoverObjectUrl();
    for (const item of galleryItems.value) {
        if (item.kind === 'upload') {
            URL.revokeObjectURL(item.url);
        }
    }
});

function onFileChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;
    form.cover = file;
    if (file) {
        revokeCoverObjectUrl();
        form.cover_media_id = null;
        form.remove_cover = false;
        coverObjectUrl = URL.createObjectURL(file);
        localPreview.value = coverObjectUrl;
    }
    target.value = '';
}

function selectFromLibrary(item: MediaPickerItem): void {
    revokeCoverObjectUrl();
    form.cover_media_id = item.id;
    form.cover = null;
    form.remove_cover = false;
    localPreview.value = item.url || `/storage/${item.path}`;
    showLibrary.value = false;
}

function clearCover(): void {
    revokeCoverObjectUrl();
    form.cover = null;
    form.cover_media_id = null;
    form.remove_cover = true;
    localPreview.value = null;
}

function onAttachmentsSelected(event: Event): void {
    const target = event.target as HTMLInputElement;
    if (!target.files || target.files.length === 0) return;
    form.attachments = [...form.attachments, ...Array.from(target.files)];
    target.value = '';
}

function removeQueuedAttachment(index: number): void {
    form.attachments.splice(index, 1);
}

function removeExistingAttachment(id: number): void {
    form.remove_attachment_ids.push(id);
    existingAttachments.value = existingAttachments.value.filter(
        (item) => item.id !== id,
    );
}

function addGalleryFiles(files: FileList | File[]): void {
    for (const file of Array.from(files)) {
        if (!file.type.startsWith('image/')) continue;
        galleryItems.value.push({
            uid: `upload-${++galleryUidCounter}`,
            kind: 'upload',
            file,
            url: URL.createObjectURL(file),
            caption: '',
        });
    }
}

function onGallerySelected(event: Event): void {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files.length > 0) {
        addGalleryFiles(target.files);
        target.value = '';
    }
}

function onGalleryDrop(event: DragEvent): void {
    isDraggingGallery.value = false;
    if (event.dataTransfer?.files && event.dataTransfer.files.length > 0) {
        addGalleryFiles(event.dataTransfer.files);
    }
}

function removeGalleryItem(index: number): void {
    const item = galleryItems.value.splice(index, 1)[0];
    if (!item) return;
    if (item.kind === 'existing') {
        form.remove_image_ids.push(item.id);
    } else if (item.kind === 'upload') {
        URL.revokeObjectURL(item.url);
    }
}

function onCardDragStart(index: number, event: DragEvent): void {
    draggingIndex.value = index;
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(index));
    }
}

function onCardDragOver(index: number): void {
    if (draggingIndex.value === null || draggingIndex.value === index) return;
    dragOverIndex.value = index;
}

function onCardDrop(targetIndex: number): void {
    const fromIndex = draggingIndex.value;
    draggingIndex.value = null;
    dragOverIndex.value = null;

    if (fromIndex === null || fromIndex === targetIndex) return;
    const [moved] = galleryItems.value.splice(fromIndex, 1);
    if (moved) {
        galleryItems.value.splice(targetIndex, 0, moved);
    }
}

function onCardDragEnd(): void {
    draggingIndex.value = null;
    dragOverIndex.value = null;
}

function moveGalleryItem(index: number, delta: number): void {
    const target = index + delta;
    if (target < 0 || target >= galleryItems.value.length) return;
    const [moved] = galleryItems.value.splice(index, 1);
    if (moved) {
        galleryItems.value.splice(target, 0, moved);
    }
}

function openGalleryPicker(): void {
    galleryPickerSearch.value = '';
    galleryPickerTempIds.value = [];
    galleryPickerOpen.value = true;
}

function toggleGalleryPickerItem(id: number): void {
    if (alreadyInAlbumMediaIds.value.has(id)) return;
    const idx = galleryPickerTempIds.value.indexOf(id);
    if (idx === -1) {
        galleryPickerTempIds.value.push(id);
    } else {
        galleryPickerTempIds.value.splice(idx, 1);
    }
}

function confirmGalleryPicker(): void {
    const byId = new Map(imageMedia.value.map((item) => [item.id, item]));
    for (const id of galleryPickerTempIds.value) {
        if (alreadyInAlbumMediaIds.value.has(id)) continue;
        const item = byId.get(id);
        if (!item) continue;
        galleryItems.value.push({
            uid: `library-${item.id}`,
            kind: 'library',
            media_id: item.id,
            url: item.url || `/storage/${item.path}`,
            caption: item.alt_text || '',
        });
    }
    galleryPickerOpen.value = false;
}

function openAttachmentPicker(): void {
    attachmentPickerSearch.value = '';
    attachmentPickerTempIds.value = [];
    attachmentPickerOpen.value = true;
}

function toggleAttachmentPickerItem(id: number): void {
    if (alreadyAttachedMediaIds.value.has(id)) return;
    const idx = attachmentPickerTempIds.value.indexOf(id);
    if (idx === -1) {
        attachmentPickerTempIds.value.push(id);
    } else {
        attachmentPickerTempIds.value.splice(idx, 1);
    }
}

function confirmAttachmentPicker(): void {
    const byId = new Map(mediaList.value.map((item) => [item.id, item]));
    for (const id of attachmentPickerTempIds.value) {
        if (alreadyAttachedMediaIds.value.has(id)) continue;
        const item = byId.get(id);
        if (!item) continue;
        selectedLibraryAttachments.value.push({
            media_id: item.id,
            file_name: item.file_name || item.name,
            size: item.size || 0,
            url: item.url || `/storage/${item.path}`,
        });
    }
    attachmentPickerOpen.value = false;
}

function removeSelectedLibraryAttachment(index: number): void {
    selectedLibraryAttachments.value.splice(index, 1);
}

function toggleTag(id: number): void {
    const idx = form.tags.indexOf(id);
    if (idx === -1) {
        form.tags.push(id);
    } else {
        form.tags.splice(idx, 1);
    }
}

function openCreateTag(): void {
    editingTagId.value = null;
    tagNameInput.value = '';
    tagError.value = '';
    tagDialogOpen.value = true;
}

function openEditTag(tag: {
    id: number;
    name: string;
    locale: 'lo' | 'en' | 'zh' | 'vi';
}): void {
    editingTagId.value = tag.id;
    tagNameInput.value = tag.name;
    tagError.value = '';
    tagDialogOpen.value = true;
}

async function saveTag(): Promise<void> {
    const name = tagNameInput.value.trim();
    if (!name || tagSaving.value) return;

    tagSaving.value = true;
    tagError.value = '';

    try {
        const isUpdating = editingTagId.value !== null;
        const url = isUpdating
            ? `/admin/tags/${editingTagId.value}`
            : '/admin/tags';

        const res = await fetch(url, {
            method: isUpdating ? 'PUT' : 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                ...getCsrfHeaders(),
            },
            body: JSON.stringify({ name, locale: form.locale }),
        });

        const data = (await res.json()) as {
            tag?: {
                id: number;
                name: string;
                locale: 'lo' | 'en' | 'zh' | 'vi';
            };
            message?: string;
            errors?: { name?: string[] };
        };

        if (!res.ok || !data.tag) {
            tagError.value =
                data.errors?.name?.[0] ||
                data.message ||
                'ບໍ່ສາມາດບັນທຶກແທັກໄດ້.';
            return;
        }

        if (isUpdating) {
            const target = tagList.value.find((t) => t.id === data.tag!.id);
            if (target) {
                target.name = data.tag.name;
                target.locale = data.tag.locale || form.locale;
            }
        } else {
            tagList.value.push({
                id: data.tag.id,
                name: data.tag.name,
                locale: data.tag.locale || form.locale,
            });
            if (!form.tags.includes(data.tag.id)) {
                form.tags.push(data.tag.id);
            }
        }

        tagDialogOpen.value = false;
    } catch {
        tagError.value = 'ເກີດຂໍ້ຜິດພາດໃນການເຊື່ອມຕໍ່.';
    } finally {
        tagSaving.value = false;
    }
}

function formatBytes(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function submit(): void {
    const existingCaptions: Record<number, string> = {};
    const galleryFiles: File[] = [];
    const galleryCaptions: string[] = [];
    const galleryMediaIds: number[] = [];
    const galleryMediaCaptions: string[] = [];
    const galleryOrder: string[] = [];

    for (const item of galleryItems.value) {
        if (item.kind === 'existing') {
            existingCaptions[item.id] = item.caption;
            galleryOrder.push(`existing:${item.id}`);
        } else if (item.kind === 'library') {
            galleryMediaIds.push(item.media_id);
            galleryMediaCaptions.push(item.caption);
            galleryOrder.push(`library:${item.media_id}`);
        } else {
            const uploadIdx = galleryFiles.length;
            galleryFiles.push(item.file);
            galleryCaptions.push(item.caption);
            galleryOrder.push(`upload:${uploadIdx}`);
        }
    }

    const attachmentMediaIds = selectedLibraryAttachments.value.map(
        (item) => item.media_id,
    );

    if (isEdit.value && props.post?.id) {
        form.transform((data) => ({
            ...data,
            category_id: data.category_id ? Number(data.category_id) : null,
            attachment_media_ids: attachmentMediaIds,
            gallery_images: galleryFiles,
            gallery_captions: galleryCaptions,
            gallery_media_ids: galleryMediaIds,
            gallery_media_captions: galleryMediaCaptions,
            existing_image_captions: existingCaptions,
            gallery_order: galleryOrder,
            _method: 'put',
        })).post(`/admin/posts/${props.post.id}`, {
            forceFormData: true,
        });
    } else {
        form.transform((data) => ({
            ...data,
            category_id: data.category_id ? Number(data.category_id) : null,
            attachment_media_ids: attachmentMediaIds,
            gallery_images: galleryFiles,
            gallery_captions: galleryCaptions,
            gallery_media_ids: galleryMediaIds,
            gallery_media_captions: galleryMediaCaptions,
            gallery_order: galleryOrder,
        })).post('/admin/posts', {
            forceFormData: true,
        });
    }
}
</script>

<template>
    <form class="grid gap-6 lg:grid-cols-12" @submit.prevent="submit">
        <!-- Left Main Content -->
        <div class="space-y-6 lg:col-span-8">
            <Card>
                <CardHeader>
                    <CardTitle>ເນື້ອຫາບົດຄວາມ</CardTitle>
                    <CardDescription>
                        ປ້ອນຫົວຂໍ້ ແລະ ຂຽນເນື້ອໃນດ້ວຍ Rich Text Editor
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="space-y-2">
                        <Label for="title">ຫົວຂໍ້ບົດຄວາມ *</Label>
                        <Input
                            id="title"
                            v-model="form.title"
                            required
                            placeholder="ປ້ອນຫົວຂໍ້ຂ່າວ..."
                        />
                        <InputError :message="form.errors.title" />
                    </div>

                    <div class="space-y-2">
                        <Label>ເນື້ອໃນບົດຄວາມ</Label>
                        <RichTextEditor v-model="form.body" />
                        <InputError :message="form.errors.body" />
                    </div>
                </CardContent>
            </Card>

            <!-- Photo Gallery (Facebook Style, backed by Media Library) -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Images class="h-4 w-4" />
                        ອະລະບ້ຳຮູບພາບກິດຈະກຳ ({{ totalGalleryCount }} ຮູບ)
                    </CardTitle>
                    <CardDescription>
                        ຮູບທີ່ອັບໂຫຼດໃໝ່ຈະຖືກເກັບໄວ້ໃນຄັງສື່ (Media Library) ໂດຍອັດຕະໂນມັດ ແລະ ສາມາດດຶງຮູບເກົ່າຈາກຄັງສື່ມາໃຊ້ຊ້ຳໄດ້ຫຼາຍບົດຄວາມ
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div
                        class="flex flex-col items-center justify-center rounded-xl border-2 border-dashed px-4 py-6 text-center transition"
                        :class="
                            isDraggingGallery
                                ? 'border-primary bg-primary/5'
                                : 'border-border bg-muted/20 hover:bg-muted/40'
                        "
                        @dragover.prevent="isDraggingGallery = true"
                        @dragleave.prevent="isDraggingGallery = false"
                        @drop.prevent="onGalleryDrop"
                    >
                        <Images class="h-8 w-8 text-muted-foreground/70" />
                        <p class="mt-2 text-sm font-medium">
                            ລາກຮູບພາບມາວາງທີ່ນີ້, ອັບໂຫຼດໃໝ່ ຫຼື ເລືອກຈາກຄັງສື່
                        </p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            ຮອງຮັບ JPG, PNG, WebP (ສູງສຸດ 30 ຮູບຕໍ່ຄັ້ງ, 5MB/ຮູບ)
                        </p>
                        <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                            <label
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-md bg-primary px-3.5 py-2 text-xs font-medium text-primary-foreground transition hover:opacity-90"
                            >
                                <Upload class="h-3.5 w-3.5" />
                                ອັບໂຫຼດຮູບໃໝ່
                                <input
                                    type="file"
                                    multiple
                                    accept="image/*"
                                    class="hidden"
                                    @change="onGallerySelected"
                                />
                            </label>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="openGalleryPicker"
                            >
                                <ImageIcon class="mr-1.5 h-3.5 w-3.5" />
                                ເລືອກຈາກຄັງສື່ ({{ imageMedia.length }})
                            </Button>
                        </div>
                    </div>
                    <InputError :message="galleryError" />

                    <div
                        v-if="totalGalleryCount > 0"
                        class="space-y-2"
                    >
                        <p class="text-xs text-muted-foreground">
                            💡 ຈັບລາກວາງຮູບພາບເພື່ອຈັດລຳດັບການສະແດງ (ຮູບທີ 1–5 ຈະສະແດງເປັນຕາຕະລາງຫຼັກແບບ Facebook)
                        </p>
                        <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3">
                            <div
                                v-for="(item, idx) in galleryItems"
                                :key="item.uid"
                                draggable="true"
                                class="group cursor-grab overflow-hidden rounded-lg border bg-card transition active:cursor-grabbing"
                                :class="[
                                    draggingIndex === idx ? 'opacity-40' : '',
                                    dragOverIndex === idx
                                        ? 'ring-2 ring-primary border-primary'
                                        : item.kind === 'library'
                                          ? 'border-emerald-500/40 bg-emerald-500/5'
                                          : item.kind === 'upload'
                                            ? 'border-dashed border-primary/50 bg-primary/5'
                                            : 'border-border',
                                ]"
                                @dragstart="onCardDragStart(idx, $event)"
                                @dragover.prevent="onCardDragOver(idx)"
                                @drop.prevent="onCardDrop(idx)"
                                @dragend="onCardDragEnd"
                            >
                                <div class="relative aspect-4/3 overflow-hidden bg-muted">
                                    <img
                                        :src="item.url"
                                        :alt="item.caption || `Gallery photo ${idx + 1}`"
                                        class="pointer-events-none h-full w-full object-cover"
                                    />
                                    <div class="absolute top-1.5 left-1.5 flex items-center gap-1">
                                        <span
                                            class="inline-flex items-center gap-0.5 rounded bg-black/75 px-1.5 py-0.5 text-[10px] font-bold text-white"
                                        >
                                            <GripVertical class="h-3 w-3 opacity-80" />
                                            #{{ idx + 1 }}
                                        </span>
                                        <span
                                            v-if="item.kind === 'library'"
                                            class="rounded bg-emerald-600 px-1.5 py-0.5 text-[10px] font-semibold text-white"
                                        >
                                            ຄັງສື່
                                        </span>
                                        <span
                                            v-else-if="item.kind === 'upload'"
                                            class="rounded bg-primary px-1.5 py-0.5 text-[10px] font-semibold text-primary-foreground"
                                        >
                                            ໃໝ່
                                        </span>
                                    </div>
                                    <button
                                        type="button"
                                        class="absolute top-1.5 right-1.5 rounded-full bg-black/70 p-1 text-white transition hover:bg-destructive"
                                        title="ເອົາອອກຈາກອະລະບ້ຳ"
                                        @click="removeGalleryItem(idx)"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                    <div
                                        v-if="galleryItems.length > 1"
                                        class="absolute right-1.5 bottom-1.5 flex items-center gap-1 opacity-0 transition group-hover:opacity-100"
                                    >
                                        <button
                                            type="button"
                                            :disabled="idx === 0"
                                            class="rounded bg-black/70 p-1 text-white hover:bg-black disabled:opacity-30"
                                            title="ຍ້າຍໄປທາງຊ້າຍ"
                                            @click.stop="moveGalleryItem(idx, -1)"
                                        >
                                            <ChevronLeft class="h-3.5 w-3.5" />
                                        </button>
                                        <button
                                            type="button"
                                            :disabled="idx === galleryItems.length - 1"
                                            class="rounded bg-black/70 p-1 text-white hover:bg-black disabled:opacity-30"
                                            title="ຍ້າຍໄປທາງຂວາ"
                                            @click.stop="moveGalleryItem(idx, 1)"
                                        >
                                            <ChevronRight class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </div>
                                <div class="p-2">
                                    <input
                                        v-model="item.caption"
                                        type="text"
                                        placeholder="ຄຳອະທິບາຍຮູບ (ບໍ່ບັງຄັບ)..."
                                        class="w-full rounded border border-input bg-background px-2 py-1 text-xs outline-none focus:ring-1 focus:ring-ring"
                                        @mousedown.stop
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- PDF / Document Attachments -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Paperclip class="h-4 w-4" />
                        ເອກະສານແນບ ({{ totalAttachmentsCount }} ໄຟລ໌)
                    </CardTitle>
                    <CardDescription>
                        ແນບໄຟລ໌ PDF, Word, Excel, ZIP — ໄຟລ໌ທີ່ອັບໂຫຼດຈະເກັບໃນຄັງສື່ (Media Library) ອັດຕະໂນມັດ ແລະ ດຶງມາໃຊ້ຊ້ຳໄດ້ຫຼາຍບົດຄວາມ (ສູງສຸດ 15MB/ໄຟລ໌)
                    </CardDescription>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <label
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-input bg-background px-3 py-2 text-xs font-medium hover:bg-muted"
                        >
                            <Upload class="h-3.5 w-3.5" />
                            ອັບໂຫຼດໄຟລ໌ໃໝ່
                            <input
                                type="file"
                                multiple
                                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.jpg,.jpeg,.png,.webp"
                                class="hidden"
                                @change="onAttachmentsSelected"
                            />
                        </label>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="openAttachmentPicker"
                        >
                            <FileText class="mr-1.5 h-3.5 w-3.5" />
                            ເລືອກໄຟລ໌ຈາກຄັງສື່ ({{ mediaList.length }})
                        </Button>
                    </div>
                    <InputError :message="attachmentsError" />

                    <ul
                        v-if="totalAttachmentsCount > 0"
                        class="space-y-2 pt-2"
                    >
                        <li
                            v-for="item in existingAttachments"
                            :key="`existing-${item.id}`"
                            class="flex items-center justify-between gap-2 rounded-lg border border-border px-3 py-2 text-sm"
                        >
                            <a
                                :href="item.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="flex min-w-0 items-center gap-2 hover:underline"
                            >
                                <FileText class="h-4 w-4 shrink-0 text-muted-foreground" />
                                <span class="truncate">{{ item.file_name }}</span>
                                <span class="text-xs text-muted-foreground">
                                    ({{ formatBytes(item.size) }})
                                </span>
                            </a>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-7 w-7 text-destructive"
                                title="ເອົາອອກຈາກບົດຄວາມ"
                                @click="removeExistingAttachment(item.id)"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                            </Button>
                        </li>

                        <li
                            v-for="(item, idx) in selectedLibraryAttachments"
                            :key="`lib-att-${item.media_id}`"
                            class="flex items-center justify-between gap-2 rounded-lg border border-emerald-500/40 bg-emerald-500/5 px-3 py-2 text-sm"
                        >
                            <span class="flex min-w-0 items-center gap-2">
                                <FileText class="h-4 w-4 shrink-0 text-emerald-600" />
                                <span class="truncate">{{ item.file_name }}</span>
                                <span class="rounded bg-emerald-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">
                                    ຄັງສື່
                                </span>
                                <span class="text-xs text-muted-foreground">
                                    ({{ formatBytes(item.size) }})
                                </span>
                            </span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-7 w-7"
                                @click="removeSelectedLibraryAttachment(idx)"
                            >
                                <X class="h-3.5 w-3.5" />
                            </Button>
                        </li>

                        <li
                            v-for="(file, idx) in form.attachments"
                            :key="`queued-${idx}`"
                            class="flex items-center justify-between gap-2 rounded-lg border border-dashed border-primary/40 bg-primary/5 px-3 py-2 text-sm"
                        >
                            <span class="flex min-w-0 items-center gap-2">
                                <FileText class="h-4 w-4 shrink-0 text-primary" />
                                <span class="truncate">{{ file.name }}</span>
                                <span class="text-xs text-muted-foreground">
                                    ({{ formatBytes(file.size) }} · ອັບໂຫຼດໃໝ່)
                                </span>
                            </span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="h-7 w-7"
                                @click="removeQueuedAttachment(idx)"
                            >
                                <X class="h-3.5 w-3.5" />
                            </Button>
                        </li>
                    </ul>
                </CardContent>
            </Card>
        </div>

        <!-- Right Sidebar Settings -->
        <div class="space-y-6 lg:col-span-4">
            <Card>
                <CardHeader>
                    <CardTitle>ການເຜີຍແຜ່</CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="space-y-2">
                        <Label>ພາສາຂອງບົດຄວາມ *</Label>
                        <LanguageTabs v-model="form.locale" />
                        <InputError :message="form.errors.locale" />
                    </div>

                    <div class="space-y-2">
                        <Label for="status">ສະຖານະ</Label>
                        <select
                            id="status"
                            v-model="form.status"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="published">ເຜີຍແຜ່ທັນທີ (Published)</option>
                            <option value="draft">ສະບັບຮ່າງ (Draft)</option>
                        </select>
                        <InputError :message="form.errors.status" />
                    </div>

                    <div class="space-y-2">
                        <Label for="published_at">ວັນທີ-ເວລາເຜີຍແຜ່</Label>
                        <Input
                            id="published_at"
                            v-model="form.published_at"
                            type="datetime-local"
                        />
                        <InputError :message="form.errors.published_at" />
                    </div>

                    <label class="flex cursor-pointer items-center gap-2 text-sm">
                        <input
                            v-model="form.is_featured"
                            type="checkbox"
                            class="h-4 w-4 rounded border-input"
                        />
                        <span>ປັກໝຸດເປັນຂ່າວເດັ່ນ (Featured)</span>
                    </label>

                    <div class="flex gap-2 pt-2">
                        <Button
                            type="submit"
                            class="flex-1"
                            :disabled="form.processing"
                        >
                            <Save class="mr-1.5 h-4 w-4" />
                            {{ isEdit ? 'ບັນທຶກການແກ້ໄຂ' : 'ສ້າງບົດຄວາມ' }}
                        </Button>
                        <Button as-child variant="outline">
                            <Link href="/admin/posts">ຍົກເລີກ</Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <!-- Category & Tags -->
            <Card>
                <CardHeader>
                    <CardTitle>ໝວດໝູ່ & ແທັກ</CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="space-y-2">
                        <Label for="category_id">ໝວດໝູ່</Label>
                        <select
                            id="category_id"
                            v-model="form.category_id"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">— ບໍ່ລະບຸໝວດໝູ່ —</option>
                            <option
                                v-for="cat in categories"
                                :key="cat.id"
                                :value="String(cat.id)"
                            >
                                {{ '— '.repeat(cat.depth) }}{{ cat.name }}
                            </option>
                        </select>
                        <InputError :message="form.errors.category_id" />
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <Label class="inline-flex items-center gap-1.5">
                                <span>ແທັກ (Tags)</span>
                                <LocaleFlag :code="form.locale" size="sm" />
                            </Label>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                class="h-7 px-2 text-xs"
                                @click="openCreateTag"
                            >
                                <Plus class="mr-1 h-3.5 w-3.5" />
                                ເພີ່ມແທັກ
                            </Button>
                        </div>
                        <div
                            v-if="filteredTags.length > 0"
                            class="flex flex-wrap gap-1.5"
                        >
                            <div
                                v-for="tag in filteredTags"
                                :key="tag.id"
                                class="inline-flex items-center overflow-hidden rounded-full border text-xs font-medium transition"
                                :class="
                                    form.tags.includes(tag.id)
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'border-border bg-muted/40 text-foreground hover:bg-muted'
                                "
                            >
                                <button
                                    type="button"
                                    class="py-1 pl-2.5 pr-1.5"
                                    @click="toggleTag(tag.id)"
                                >
                                    #{{ tag.name }}
                                </button>
                                <button
                                    type="button"
                                    class="py-1 pr-2 pl-0.5 opacity-60 transition hover:opacity-100"
                                    title="ແກ້ໄຂຊື່ແທັກ"
                                    @click.stop="openEditTag(tag)"
                                >
                                    <Pencil class="h-3 w-3" />
                                </button>
                            </div>
                        </div>
                        <p
                            v-else
                            class="rounded-md border border-dashed border-border px-3 py-2 text-xs text-muted-foreground"
                        >
                            ຍັງບໍ່ມີແທັກສຳລັບພາສານີ້ — ກົດ "ເພີ່ມແທັກ" ເພື່ອສ້າງໃໝ່.
                        </p>
                    </div>
                </CardContent>
            </Card>

            <!-- Cover Image -->
            <Card>
                <CardHeader>
                    <CardTitle>ຮູບພາບໜ້າປົກ</CardTitle>
                </CardHeader>
                <CardContent class="space-y-3">
                    <div
                        v-if="localPreview"
                        class="relative overflow-hidden rounded-lg border"
                    >
                        <img
                            :src="localPreview"
                            alt="Cover preview"
                            class="aspect-video w-full object-cover"
                        />
                        <button
                            type="button"
                            class="absolute top-2 right-2 rounded-full bg-black/70 p-1 text-white hover:bg-black"
                            title="ລຶບຮູບໜ້າປົກ"
                            @click="clearCover"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <label
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-input bg-background px-3 py-2 text-xs font-medium hover:bg-muted"
                        >
                            <Upload class="h-3.5 w-3.5" />
                            ອັບໂຫຼດຮູບໃໝ່
                            <input
                                type="file"
                                accept="image/*"
                                class="hidden"
                                @change="onFileChange"
                            />
                        </label>

                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="showLibrary = !showLibrary"
                        >
                            <ImageIcon class="mr-1.5 h-3.5 w-3.5" />
                            ເລືອກຈາກຄັງສື່ ({{ imageMedia.length }})
                        </Button>
                    </div>

                    <InputError :message="form.errors.cover" />

                    <div
                        v-if="showLibrary"
                        class="rounded-lg border border-border p-2"
                    >
                        <div
                            v-if="imageMedia.length > 0"
                            class="grid max-h-48 grid-cols-3 gap-2 overflow-y-auto"
                        >
                            <button
                                v-for="item in imageMedia"
                                :key="item.id"
                                type="button"
                                class="overflow-hidden rounded-md border-2 transition"
                                :class="
                                    form.cover_media_id === item.id
                                        ? 'border-primary'
                                        : 'border-transparent hover:border-muted-foreground/40'
                                "
                                @click="selectFromLibrary(item)"
                            >
                                <img
                                    :src="item.url || `/storage/${item.path}`"
                                    :alt="item.name"
                                    class="aspect-square w-full object-cover"
                                />
                            </button>
                        </div>
                        <p
                            v-else
                            class="py-4 text-center text-xs text-muted-foreground"
                        >
                            ຍັງບໍ່ມີຮູບພາບໃນຄັງສື່.
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Multi-Select Media Library Dialog for Album -->
        <Dialog v-model:open="galleryPickerOpen">
            <DialogContent class="max-w-3xl">
                <DialogHeader>
                    <DialogTitle>ເລືອກຮູບພາບຈາກຄັງສື່ (Media Library)</DialogTitle>
                </DialogHeader>

                <div class="space-y-4">
                    <div class="relative">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="galleryPickerSearch"
                            placeholder="ຄົ້ນຫາຊື່ຮູບພາບໃນຄັງສື່..."
                            class="pl-9"
                        />
                    </div>

                    <div
                        v-if="filteredLibraryImages.length > 0"
                        class="grid max-h-[380px] grid-cols-3 gap-2.5 overflow-y-auto p-1 sm:grid-cols-4"
                    >
                        <button
                            v-for="item in filteredLibraryImages"
                            :key="item.id"
                            type="button"
                            :disabled="alreadyInAlbumMediaIds.has(item.id)"
                            class="group relative aspect-square overflow-hidden rounded-lg border-2 text-left transition disabled:cursor-not-allowed disabled:opacity-50"
                            :class="
                                galleryPickerTempIds.includes(item.id)
                                    ? 'border-primary ring-2 ring-primary/30'
                                    : 'border-border hover:border-muted-foreground/50'
                            "
                            @click="toggleGalleryPickerItem(item.id)"
                        >
                            <img
                                :src="item.url || `/storage/${item.path}`"
                                :alt="item.name"
                                class="h-full w-full object-cover"
                            />
                            <div
                                v-if="galleryPickerTempIds.includes(item.id)"
                                class="absolute top-1.5 right-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-sm"
                            >
                                <Check class="h-3.5 w-3.5" />
                            </div>
                            <span
                                v-else-if="alreadyInAlbumMediaIds.has(item.id)"
                                class="absolute inset-x-1 bottom-1 rounded bg-black/75 px-1.5 py-0.5 text-center text-[10px] font-medium text-white"
                            >
                                ມີໃນອະລະບ້ຳແລ້ວ
                            </span>
                            <span
                                v-else
                                class="absolute inset-x-0 bottom-0 truncate bg-black/60 px-1.5 py-0.5 text-[10px] text-white opacity-0 transition group-hover:opacity-100"
                            >
                                {{ item.name }}
                            </span>
                        </button>
                    </div>
                    <p
                        v-else
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        ບໍ່ພົບຮູບພາບທີ່ຄົ້ນຫາ.
                    </p>
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="galleryPickerOpen = false"
                    >
                        ຍົກເລີກ
                    </Button>
                    <Button
                        type="button"
                        :disabled="galleryPickerTempIds.length === 0"
                        @click="confirmGalleryPicker"
                    >
                        ເພີ່ມ {{ galleryPickerTempIds.length }} ຮູບທີ່ເລືອກ
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Multi-Select Media Library Dialog for Attachments -->
        <Dialog v-model:open="attachmentPickerOpen">
            <DialogContent class="max-w-2xl">
                <DialogHeader>
                    <DialogTitle>ເລືອກໄຟລ໌ເອກະສານຈາກຄັງສື່ (Media Library)</DialogTitle>
                </DialogHeader>

                <div class="space-y-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="relative flex-1">
                            <Search
                                class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                v-model="attachmentPickerSearch"
                                placeholder="ຄົ້ນຫາຊື່ໄຟລ໌ (PDF, Word, Excel...)..."
                                class="pl-9"
                            />
                        </div>
                        <label class="flex cursor-pointer items-center gap-2 text-xs text-muted-foreground">
                            <input
                                v-model="attachmentPickerIncludeImages"
                                type="checkbox"
                                class="h-3.5 w-3.5 rounded border-input"
                            />
                            ລວມຮູບພາບ
                        </label>
                    </div>

                    <div
                        v-if="filteredLibraryAttachments.length > 0"
                        class="max-h-[340px] space-y-1.5 overflow-y-auto p-1"
                    >
                        <button
                            v-for="item in filteredLibraryAttachments"
                            :key="item.id"
                            type="button"
                            :disabled="alreadyAttachedMediaIds.has(item.id)"
                            class="flex w-full items-center justify-between gap-3 rounded-lg border px-3 py-2.5 text-left text-sm transition disabled:cursor-not-allowed disabled:opacity-50"
                            :class="
                                attachmentPickerTempIds.includes(item.id)
                                    ? 'border-primary bg-primary/5'
                                    : 'border-border hover:bg-muted/50'
                            "
                            @click="toggleAttachmentPickerItem(item.id)"
                        >
                            <div class="flex min-w-0 items-center gap-2.5">
                                <FileText class="h-4 w-4 shrink-0 text-muted-foreground" />
                                <div class="min-w-0">
                                    <p class="truncate font-medium">
                                        {{ item.file_name || item.name }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ item.mime_type || 'file' }}
                                        <span v-if="item.size">
                                            · {{ formatBytes(item.size) }}
                                        </span>
                                    </p>
                                </div>
                            </div>
                            <span
                                v-if="alreadyAttachedMediaIds.has(item.id)"
                                class="shrink-0 text-xs text-muted-foreground"
                            >
                                ແນບແລ້ວ
                            </span>
                            <div
                                v-else-if="attachmentPickerTempIds.includes(item.id)"
                                class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground"
                            >
                                <Check class="h-3.5 w-3.5" />
                            </div>
                        </button>
                    </div>
                    <p
                        v-else
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        ຍັງບໍ່ມີໄຟລ໌ເອກະສານໃນຄັງສື່ ຫຼື ບໍ່ພົບຕາມຄຳຄົ້ນຫາ.
                    </p>
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="attachmentPickerOpen = false"
                    >
                        ຍົກເລີກ
                    </Button>
                    <Button
                        type="button"
                        :disabled="attachmentPickerTempIds.length === 0"
                        @click="confirmAttachmentPicker"
                    >
                        ແນບ {{ attachmentPickerTempIds.length }} ໄຟລ໌ທີ່ເລືອກ
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Quick Add / Edit Tag Dialog -->
        <Dialog v-model:open="tagDialogOpen">
            <DialogContent class="max-w-md">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <span>
                            {{ editingTagId ? 'ແກ້ໄຂແທັກ' : 'ເພີ່ມແທັກໃໝ່' }}
                        </span>
                        <LocaleFlag :code="form.locale" size="sm" />
                    </DialogTitle>
                </DialogHeader>
                <div class="space-y-3">
                    <div class="space-y-2">
                        <Label for="quick-tag-name">ຊື່ແທັກ *</Label>
                        <Input
                            id="quick-tag-name"
                            v-model="tagNameInput"
                            placeholder="ເຊັ່ນ: ຂ່າວດ່ວນ, ກອງປະຊຸມ..."
                            @keydown.enter.prevent="saveTag"
                        />
                        <p v-if="tagError" class="text-xs text-destructive">
                            {{ tagError }}
                        </p>
                    </div>
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="tagDialogOpen = false"
                    >
                        ຍົກເລີກ
                    </Button>
                    <Button
                        type="button"
                        :disabled="tagSaving || !tagNameInput.trim()"
                        @click="saveTag"
                    >
                        {{ tagSaving ? 'ກຳລັງບັນທຶກ...' : 'ບັນທຶກແທັກ' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </form>
</template>
