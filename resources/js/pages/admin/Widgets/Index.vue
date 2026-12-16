<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    GripVertical,
    Image as ImageIcon,
    Pencil,
    Plus,
    Trash2,
    Upload,
    X,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import LanguageTabs from '@/components/admin/LanguageTabs.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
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
import type { AppLocale } from '@/lib/i18n';
import { showToastModal } from '@/lib/toastModal';
import { getCsrfHeaders } from '@/lib/url';
import type { CategoryTreeOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'ພາບລວມ', href: '/admin' },
            { title: 'ວິດເຈັດ (Widgets)', href: '/admin/widgets' },
        ],
    },
});

interface WidgetRow {
    id: number;
    title: string;
    type:
        | 'html'
        | 'latest_posts'
        | 'category_posts'
        | 'post'
        | 'image'
        | 'categories'
        | 'tags';
    content: string | null;
    translations?: Partial<
        Record<'en' | 'zh' | 'vi', { title?: string; content?: string }>
    >;
    location: 'sidebar' | 'home_main' | 'footer';
    sort_order: number;
    is_active: boolean;
    limit: number;
    category_id: number | null;
    post_id: number | null;
    media_id: number | null;
    image_url: string | null;
    link_url: string;
    caption: string;
}

interface PostOption {
    id: number;
    locale: string;
    title: string;
    status: string;
}

interface MediaOption {
    id: number;
    name: string;
    url: string;
    alt_text: string | null;
}

const props = defineProps<{
    widgets: WidgetRow[];
    categories: CategoryTreeOption[];
    posts: PostOption[];
    media: MediaOption[];
}>();

const activeTab = ref<'sidebar' | 'home_main' | 'footer'>('sidebar');
const dialogOpen = ref(false);
const editingId = ref<number | null>(null);
const formLang = ref<AppLocale>('lo');
const widgetList = ref<WidgetRow[]>([...props.widgets]);
const draggingIndex = ref<number | null>(null);
const dragOverIndex = ref<number | null>(null);
const savingOrder = ref(false);

watch(
    () => props.widgets,
    (next) => {
        widgetList.value = [...next];
    },
);

const filteredWidgets = computed(() =>
    widgetList.value.filter((w) => w.location === activeTab.value),
);

async function persistTabOrder(reorderedTab: WidgetRow[]): Promise<void> {
    const previous = [...widgetList.value];
    const others = widgetList.value.filter((w) => w.location !== activeTab.value);
    const updatedTab = reorderedTab.map((item, idx) => ({
        ...item,
        sort_order: idx + 1,
    }));
    widgetList.value = [...others, ...updatedTab];

    savingOrder.value = true;
    try {
        const res = await fetch('/admin/widgets/reorder', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                ...getCsrfHeaders(),
            },
            body: JSON.stringify({
                ids: updatedTab.map((w) => w.id),
            }),
        });

        if (res.ok) {
            showToastModal('success', 'ບັນທຶກລຳດັບວິດເຈັດສຳເລັດແລ້ວ.');
        } else {
            widgetList.value = previous;
            showToastModal('error', 'ບໍ່ສາມາດບັນທຶກລຳດັບໄດ້.');
        }
    } catch {
        widgetList.value = previous;
        showToastModal('error', 'ເກີດຂໍ້ຜິດພາດໃນການບັນທຶກລຳດັບ.');
    } finally {
        savingOrder.value = false;
    }
}

function onRowDragStart(index: number, event: DragEvent): void {
    if (savingOrder.value) return;
    draggingIndex.value = index;
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(index));
    }
}

function onRowDragOver(index: number): void {
    if (draggingIndex.value === null || draggingIndex.value === index) return;
    dragOverIndex.value = index;
}

function onRowDrop(targetIndex: number): void {
    const fromIndex = draggingIndex.value;
    draggingIndex.value = null;
    dragOverIndex.value = null;

    if (savingOrder.value || fromIndex === null || fromIndex === targetIndex)
        return;
    const current = [...filteredWidgets.value];
    const [moved] = current.splice(fromIndex, 1);
    if (moved) {
        current.splice(targetIndex, 0, moved);
        void persistTabOrder(current);
    }
}

function onRowDragEnd(): void {
    draggingIndex.value = null;
    dragOverIndex.value = null;
}

function moveWidget(index: number, delta: number): void {
    if (savingOrder.value) return;
    const current = [...filteredWidgets.value];
    const target = index + delta;
    if (target < 0 || target >= current.length) return;
    const [moved] = current.splice(index, 1);
    if (moved) {
        current.splice(target, 0, moved);
        void persistTabOrder(current);
    }
}

const showMediaPicker = ref(false);
const imagePreview = ref<string | null>(null);

const form = useForm({
    title: '',
    type: 'latest_posts' as
        | 'html'
        | 'latest_posts'
        | 'category_posts'
        | 'post'
        | 'image'
        | 'categories'
        | 'tags',
    content: '',
    translations: {
        en: { title: '', content: '' },
        zh: { title: '', content: '' },
        vi: { title: '', content: '' },
    },
    location: 'sidebar' as 'sidebar' | 'home_main' | 'footer',
    sort_order: 0,
    is_active: true,
    limit: 6,
    category_id: '' as string | number,
    post_id: '' as string | number,
    media_id: null as number | null,
    image_file: null as File | null,
    link_url: '',
    caption: '',
});

function onImageFileChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;
    form.image_file = file;
    if (file) {
        form.media_id = null;
        imagePreview.value = URL.createObjectURL(file);
        showMediaPicker.value = false;
    }
}

function selectWidgetMedia(item: MediaOption): void {
    form.media_id = item.id;
    form.image_file = null;
    imagePreview.value = item.url;
    showMediaPicker.value = false;
}

function clearWidgetImage(): void {
    form.media_id = null;
    form.image_file = null;
    imagePreview.value = null;
}

function openCreate(): void {
    editingId.value = null;
    formLang.value = 'lo';
    showMediaPicker.value = false;
    imagePreview.value = null;
    form.reset();
    form.translations = {
        en: { title: '', content: '' },
        zh: { title: '', content: '' },
        vi: { title: '', content: '' },
    };
    form.location = activeTab.value;
    form.type = activeTab.value === 'home_main' ? 'category_posts' : 'latest_posts';
    form.limit = 6;
    form.category_id = props.categories[0]?.id ?? '';
    form.post_id = props.posts[0]?.id ?? '';
    form.media_id = null;
    form.image_file = null;
    form.link_url = '';
    form.caption = '';
    form.is_active = true;
    form.clearErrors();
    dialogOpen.value = true;
}

function openEdit(widget: WidgetRow): void {
    editingId.value = widget.id;
    formLang.value = 'lo';
    showMediaPicker.value = false;
    form.title = widget.title;
    form.type = widget.type;
    form.content = widget.content ?? '';
    form.translations = {
        en: {
            title: widget.translations?.en?.title ?? '',
            content: widget.translations?.en?.content ?? '',
        },
        zh: {
            title: widget.translations?.zh?.title ?? '',
            content: widget.translations?.zh?.content ?? '',
        },
        vi: {
            title: widget.translations?.vi?.title ?? '',
            content: widget.translations?.vi?.content ?? '',
        },
    };
    form.location = widget.location;
    form.sort_order = widget.sort_order;
    form.is_active = widget.is_active;
    form.limit = widget.limit ?? 6;
    form.category_id = widget.category_id ?? '';
    form.post_id = widget.post_id ?? '';
    form.media_id = widget.media_id ?? null;
    form.image_file = null;
    form.link_url = widget.link_url ?? '';
    form.caption = widget.caption ?? '';
    imagePreview.value = widget.image_url ?? null;
    form.clearErrors();
    dialogOpen.value = true;
}

function submit(): void {
    const options = {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
        },
        onError: (errors: Record<string, string>) => {
            if (errors.title || errors.content) {
                formLang.value = 'lo';
            }
        },
    };

    if (editingId.value) {
        form.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(`/admin/widgets/${editingId.value}`, options);
    } else {
        form.post('/admin/widgets', options);
    }
}

async function remove(widget: WidgetRow): Promise<void> {
    const ok = await confirmDelete({
        title: 'ຢືນຢັນການລຶບວິດເຈັດ',
        description: `ທ່ານຕ້ອງການລຶບວິດເຈັດ "${widget.title}" ແທ້ບໍ່? ການດຳເນີນການນີ້ບໍ່ສາມາດຍ້ອນກັບໄດ້.`,
    });
    if (!ok) return;
    router.delete(`/admin/widgets/${widget.id}`, { preserveScroll: true });
}

function typeLabel(type: string): string {
    switch (type) {
        case 'latest_posts':
            return 'ຂ່າວລ່າສຸດ';
        case 'category_posts':
            return 'ບົດຄວາມຕາມໝວດໝູ່';
        case 'post':
            return 'ບົດຄວາມທີ່ເລືອກ';
        case 'image':
            return 'ຮູບພາບ / ແບນເນີ';
        case 'categories':
            return 'ໝວດໝູ່';
        case 'tags':
            return 'ແທັກ';
        default:
            return 'HTML ກຳນົດເອງ';
    }
}
</script>

<template>
    <Head title="ຈັດການວິດເຈັດ - Admin" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    ຈັດການວິດເຈັດ (Widgets)
                </h1>
                <p class="text-sm text-muted-foreground">
                    ຈັບລາກວາງແຖວເພື່ອຈັດລຳດັບວິດເຈັດ Sidebar ແລະ Footer ໄດ້ທັນທີ
                    <span v-if="savingOrder" class="ml-2 text-primary">
                        (ກຳລັງບັນທຶກລຳດັບ...)
                    </span>
                </p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-1.5 h-4 w-4" />
                ເພີ່ມວິດເຈັດ
            </Button>
        </div>

        <div class="flex flex-wrap gap-2">
            <Button
                :variant="activeTab === 'sidebar' ? 'default' : 'outline'"
                @click="activeTab = 'sidebar'"
            >
                ດ້ານຂ້າງ (Sidebar)
            </Button>
            <Button
                :variant="activeTab === 'home_main' ? 'default' : 'outline'"
                @click="activeTab = 'home_main'"
            >
                ເນື້ອຫາຫຼັກໜ້າທຳອິດ (Home Main)
            </Button>
            <Button
                :variant="activeTab === 'footer' ? 'default' : 'outline'"
                @click="activeTab = 'footer'"
            >
                ສ່ວນທ້າຍ (Footer)
            </Button>
        </div>

        <Card>
            <CardContent class="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="border-b border-border bg-muted/50 text-xs font-semibold text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="w-10 px-3 py-3" />
                                <th class="px-4 py-3">ຫົວຂໍ້ວິດເຈັດ</th>
                                <th class="px-4 py-3">ປະເພດ</th>
                                <th class="px-4 py-3">ຈຳນວນສະແດງ</th>
                                <th class="px-4 py-3">ລຳດັບ</th>
                                <th class="px-4 py-3">ສະຖານະ</th>
                                <th class="px-4 py-3 text-right">ຈັດການ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="(widget, idx) in filteredWidgets"
                                :key="widget.id"
                                draggable="true"
                                class="cursor-grab transition hover:bg-muted/30 active:cursor-grabbing"
                                :class="[
                                    draggingIndex === idx ? 'opacity-40' : '',
                                    dragOverIndex === idx
                                        ? 'bg-primary/5 ring-1 ring-inset ring-primary'
                                        : '',
                                ]"
                                @dragstart="onRowDragStart(idx, $event)"
                                @dragover.prevent="onRowDragOver(idx)"
                                @drop.prevent="onRowDrop(idx)"
                                @dragend="onRowDragEnd"
                            >
                                <td class="px-3 py-3 text-muted-foreground">
                                    <GripVertical class="h-4 w-4" />
                                </td>
                                <td class="px-4 py-3 font-medium">
                                    {{ widget.title }}
                                </td>
                                <td class="px-4 py-3">
                                    <Badge variant="outline">
                                        {{ typeLabel(widget.type) }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {{
                                        widget.type === 'html' ||
                                        widget.type === 'post' ||
                                        widget.type === 'image'
                                            ? '—'
                                            : widget.limit
                                    }}
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {{ widget.sort_order }}
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        :variant="
                                            widget.is_active
                                                ? 'default'
                                                : 'secondary'
                                        "
                                    >
                                        {{ widget.is_active ? 'ເປີດ' : 'ປິດ' }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            :disabled="idx === 0"
                                            title="ຍ້າຍຂຶ້ນ"
                                            @click="moveWidget(idx, -1)"
                                        >
                                            <ArrowUp class="h-3.5 w-3.5" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            :disabled="idx === filteredWidgets.length - 1"
                                            title="ຍ້າຍລົງ"
                                            @click="moveWidget(idx, 1)"
                                        >
                                            <ArrowDown class="h-3.5 w-3.5" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            @click="openEdit(widget)"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive hover:text-destructive"
                                            @click="remove(widget)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="filteredWidgets.length === 0">
                                <td
                                    colspan="7"
                                    class="px-4 py-10 text-center text-muted-foreground"
                                >
                                    ຍັງບໍ່ມີວິດເຈັດໃນຕຳແໜ່ງນີ້.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <Dialog v-model:open="dialogOpen">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {{ editingId ? 'ແກ້ໄຂວິດເຈັດ' : 'ເພີ່ມວິດເຈັດໃໝ່' }}
                    </DialogTitle>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submit">
                    <div class="space-y-2">
                        <Label>ພາສາທີ່ກຳລັງແກ້ໄຂ</Label>
                        <LanguageTabs v-model="formLang" />
                    </div>

                    <div v-if="formLang === 'lo'" class="space-y-2">
                        <Label for="widget-title">ຫົວຂໍ້ (ລາວ) *</Label>
                        <Input id="widget-title" v-model="form.title" required />
                        <InputError :message="form.errors.title" />
                    </div>

                    <div v-else class="space-y-2">
                        <Label :for="`widget-title-${formLang}`">
                            ຫົວຂໍ້ ({{ formLang.toUpperCase() }})
                        </Label>
                        <Input
                            :id="`widget-title-${formLang}`"
                            v-model="form.translations[formLang].title"
                            :placeholder="form.title || 'ປ້ອນຫົວຂໍ້...'"
                        />
                    </div>

                    <InputError
                        v-if="formLang !== 'lo'"
                        :message="form.errors.title"
                    />

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label for="widget-location">ຕຳແໜ່ງ</Label>
                            <select
                                id="widget-location"
                                v-model="form.location"
                                class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="sidebar">ດ້ານຂ້າງ (Sidebar)</option>
                                <option value="home_main">ເນື້ອຫາຫຼັກໜ້າທຳອິດ (Home Main)</option>
                                <option value="footer">ສ່ວນທ້າຍ (Footer)</option>
                            </select>
                        </div>

                        <div class="space-y-2">
                            <Label for="widget-type">ປະເພດ</Label>
                            <select
                                id="widget-type"
                                v-model="form.type"
                                class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="latest_posts">ຂ່າວລ່າສຸດ</option>
                                <option value="category_posts">ບົດຄວາມຕາມໝວດໝູ່</option>
                                <option value="post">ບົດຄວາມທີ່ເລືອກ</option>
                                <option value="image">ຮູບພາບ / ແບນເນີ</option>
                                <option value="categories">ໝວດໝູ່</option>
                                <option value="tags">ແທັກ</option>
                                <option value="html">HTML ກຳນົດເອງ</option>
                            </select>
                        </div>
                    </div>

                    <div v-if="form.type === 'category_posts'" class="space-y-2">
                        <Label for="widget-category">ເລືອກໝວດໝູ່ທີ່ຕ້ອງການສະແດງ *</Label>
                        <select
                            id="widget-category"
                            v-model="form.category_id"
                            required
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">— ເລືອກໝວດໝູ່ —</option>
                            <option
                                v-for="cat in categories"
                                :key="cat.id"
                                :value="cat.id"
                            >
                                {{ '— '.repeat(cat.depth) }}{{ cat.name }}
                            </option>
                        </select>
                        <InputError :message="form.errors.category_id" />
                    </div>

                    <div v-if="form.type === 'post'" class="space-y-2">
                        <Label for="widget-post">ເລືອກບົດຄວາມ *</Label>
                        <select
                            id="widget-post"
                            v-model="form.post_id"
                            required
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">— ເລືອກບົດຄວາມ —</option>
                            <option
                                v-for="post in posts"
                                :key="post.id"
                                :value="post.id"
                            >
                                [{{ post.locale.toUpperCase() }}] {{ post.title }}
                            </option>
                        </select>
                        <InputError :message="form.errors.post_id" />
                    </div>

                    <div v-if="form.type === 'image'" class="space-y-3">
                        <Label>ຮູບພາບ / ແບນເນີ *</Label>

                        <div
                            v-if="imagePreview"
                            class="relative overflow-hidden rounded-lg border border-border"
                        >
                            <img
                                :src="imagePreview"
                                alt="Preview"
                                class="max-h-48 w-full object-cover"
                            />
                            <button
                                type="button"
                                class="absolute top-2 right-2 rounded-full bg-black/70 p-1 text-white hover:bg-black"
                                title="ລຶບຮູບ"
                                @click="clearWidgetImage"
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
                                    @change="onImageFileChange"
                                />
                            </label>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="showMediaPicker = !showMediaPicker"
                            >
                                <ImageIcon class="mr-1.5 h-3.5 w-3.5" />
                                ເລືອກຈາກຄັງສື່ ({{ media.length }})
                            </Button>
                        </div>
                        <InputError :message="form.errors.image_file" />

                        <div
                            v-if="showMediaPicker"
                            class="rounded-lg border border-border p-2"
                        >
                            <div
                                v-if="media.length > 0"
                                class="grid max-h-44 grid-cols-4 gap-2 overflow-y-auto"
                            >
                                <button
                                    v-for="item in media"
                                    :key="item.id"
                                    type="button"
                                    class="overflow-hidden rounded-md border-2 transition"
                                    :class="
                                        form.media_id === item.id
                                            ? 'border-primary'
                                            : 'border-transparent hover:border-muted-foreground/40'
                                    "
                                    @click="selectWidgetMedia(item)"
                                >
                                    <img
                                        :src="item.url"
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

                        <div class="space-y-1.5">
                            <Label for="widget-link-url">ລິ້ງປາຍທາງເມື່ອກົດຮູບ (ຖ້າມີ)</Label>
                            <Input
                                id="widget-link-url"
                                v-model="form.link_url"
                                placeholder="/report ຫຼື ລິ້ງເວັບໄຊ..."
                            />
                        </div>

                        <div class="space-y-1.5">
                            <Label for="widget-caption">ຄຳບັນຍາຍໃຕ້ຮູບ (ຖ້າມີ)</Label>
                            <Input
                                id="widget-caption"
                                v-model="form.caption"
                                placeholder="ປ້ອນຄຳອະທິບາຍຮູບພາບ..."
                            />
                        </div>
                    </div>

                    <div v-if="form.type === 'html'" class="space-y-2">
                        <Label for="widget-content">
                            ເນື້ອໃນ HTML ({{ formLang.toUpperCase() }})
                        </Label>
                        <textarea
                            v-if="formLang === 'lo'"
                            id="widget-content"
                            v-model="form.content"
                            rows="5"
                            class="w-full rounded-md border border-input bg-background px-3 py-2 font-mono text-sm"
                        />
                        <textarea
                            v-else
                            :id="`widget-content-${formLang}`"
                            v-model="form.translations[formLang].content"
                            rows="5"
                            class="w-full rounded-md border border-input bg-background px-3 py-2 font-mono text-sm"
                        />
                        <InputError :message="form.errors.content" />
                    </div>

                    <InputError
                        v-if="formLang !== 'lo'"
                        :message="form.errors.title"
                    />

                    <div class="grid grid-cols-2 gap-4">
                        <div
                            v-if="
                                form.type !== 'html' &&
                                form.type !== 'post' &&
                                form.type !== 'image'
                            "
                            class="space-y-2"
                        >
                            <Label for="widget-limit">ຈຳນວນລາຍການ</Label>
                            <Input
                                id="widget-limit"
                                v-model.number="form.limit"
                                type="number"
                                min="1"
                                max="50"
                            />
                        </div>

                        <div class="space-y-2">
                            <Label for="widget-order">ລຳດັບ</Label>
                            <Input
                                id="widget-order"
                                v-model.number="form.sort_order"
                                type="number"
                                min="0"
                            />
                        </div>
                    </div>

                    <label class="flex cursor-pointer items-center gap-2 text-sm">
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="h-4 w-4 rounded border-input"
                        />
                        <span>ເປີດໃຊ້ງານວິດເຈັດນີ້</span>
                    </label>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="dialogOpen = false"
                        >
                            ຍົກເລີກ
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            ບັນທຶກ
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
