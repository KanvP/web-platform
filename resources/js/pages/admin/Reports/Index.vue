<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    Download,
    Eye,
    FileText,
    GripVertical,
    Mail,
    MapPin,
    Paperclip,
    Pencil,
    Phone,
    Plus,
    Search,
    Tags,
    Trash2,
    User as UserIcon,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import LanguageTabs from '@/components/admin/LanguageTabs.vue';
import InputError from '@/components/InputError.vue';
import Pagination from '@/components/public/Pagination.vue';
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
import type { Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'ພາບລວມ', href: '/admin' },
            { title: 'ແຈ້ງບັນຫາ / ແຈ້ງເຫດ', href: '/admin/reports' },
        ],
    },
});

interface ReportAttachmentRow {
    id: number;
    name: string;
    file_name: string;
    mime_type: string | null;
    size: number;
    download_url: string;
}

interface ReportRow {
    id: number;
    reference_code: string;
    category: string;
    priority: string;
    status: string;
    title: string;
    description: string;
    location: string | null;
    reporter_name: string;
    reporter_phone: string | null;
    reporter_email: string | null;
    admin_note: string | null;
    handler_name: string | null;
    created_at: string | null;
    resolved_at: string | null;
    attachments: ReportAttachmentRow[];
}

interface IncidentCategoryRow {
    id: number;
    slug: string;
    name: string;
    translations?: Partial<Record<'en' | 'zh' | 'vi', { name?: string }>>;
    color: string;
    sort_order: number;
    is_active: boolean;
    reports_count: number;
}

const props = defineProps<{
    reports: Paginated<ReportRow>;
    categories: IncidentCategoryRow[];
    filters: {
        q: string;
        status: string;
        priority: string;
        category: string;
    };
    stats: {
        total: number;
        pending: number;
        in_progress: number;
        resolved: number;
        rejected: number;
    };
}>();

const activeTab = ref<'reports' | 'categories'>('reports');

const search = ref(props.filters.q);
const statusFilter = ref(props.filters.status);
const priorityFilter = ref(props.filters.priority);
const categoryFilter = ref(props.filters.category);

watch(
    () => props.filters,
    (next) => {
        search.value = next.q;
        statusFilter.value = next.status;
        priorityFilter.value = next.priority;
        categoryFilter.value = next.category;
    },
);

const detailOpen = ref(false);
const activeReport = ref<ReportRow | null>(null);

const form = useForm({
    status: 'pending',
    priority: 'normal',
    admin_note: '',
});

// Category management state
const localCategories = ref<IncidentCategoryRow[]>([...props.categories]);
watch(
    () => props.categories,
    (next) => {
        localCategories.value = [...next];
    },
);

const categoryDialogOpen = ref(false);
const editingCategoryId = ref<number | null>(null);
const catFormLang = ref<AppLocale>('lo');
const draggingCatIndex = ref<number | null>(null);
const dragOverCatIndex = ref<number | null>(null);

const categoryForm = useForm({
    name: '',
    color: '#C8102E',
    is_active: true,
    translations: {
        en: { name: '' },
        zh: { name: '' },
        vi: { name: '' },
    },
});

const categoryMap = computed(() => {
    const map: Record<string, IncidentCategoryRow> = {};
    for (const cat of props.categories) {
        map[cat.slug] = cat;
    }
    return map;
});

function categoryLabel(slug: string): string {
    return categoryMap.value[slug]?.name ?? slug;
}

const priorityLabels: Record<string, string> = {
    low: 'ຕ່ຳ',
    normal: 'ປົກກະຕິ',
    high: 'ສູງ',
    urgent: 'ຮີບດ່ວນ',
};

const statusLabels: Record<string, string> = {
    pending: 'ລໍຖ້າກວດສອບ',
    in_progress: 'ກຳລັງດຳເນີນການ',
    resolved: 'ແກ້ໄຂແລ້ວ',
    rejected: 'ປະຕິເສດ',
};

function priorityClass(priority: string): string {
    switch (priority) {
        case 'urgent':
            return 'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300';
        case 'high':
            return 'bg-orange-100 text-orange-800 dark:bg-orange-950/60 dark:text-orange-300';
        case 'low':
            return 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300';
        default:
            return 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300';
    }
}

function statusClass(status: string): string {
    switch (status) {
        case 'in_progress':
            return 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300';
        case 'resolved':
            return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300';
        case 'rejected':
            return 'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300';
        default:
            return 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
    }
}

function formatBytes(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function applyFilters(): void {
    router.get(
        '/admin/reports',
        {
            q: search.value || undefined,
            status: statusFilter.value || undefined,
            priority: priorityFilter.value || undefined,
            category: categoryFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function openDetail(report: ReportRow): void {
    activeReport.value = report;
    form.status = report.status;
    form.priority = report.priority;
    form.admin_note = report.admin_note ?? '';
    form.clearErrors();
    detailOpen.value = true;
}

function submitUpdate(): void {
    if (!activeReport.value) return;
    form.put(`/admin/reports/${activeReport.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            detailOpen.value = false;
        },
    });
}

async function removeReport(report: ReportRow): Promise<void> {
    const ok = await confirmDelete({
        title: 'ຢືນຢັນການລຶບລາຍການແຈ້ງເຫດ',
        description: `ທ່ານຕ້ອງການລຶບ "${report.reference_code} — ${report.title}" ພ້ອມເອກະສານແນບທັງໝົດແທ້ບໍ່?`,
    });
    if (!ok) return;
    router.delete(`/admin/reports/${report.id}`, { preserveScroll: true });
}

// Category CRUD + Drag & Drop
function openCreateCategory(): void {
    editingCategoryId.value = null;
    catFormLang.value = 'lo';
    categoryForm.reset();
    categoryForm.color = '#C8102E';
    categoryForm.is_active = true;
    categoryForm.translations = {
        en: { name: '' },
        zh: { name: '' },
        vi: { name: '' },
    };
    categoryForm.clearErrors();
    categoryDialogOpen.value = true;
}

function openEditCategory(cat: IncidentCategoryRow): void {
    editingCategoryId.value = cat.id;
    catFormLang.value = 'lo';
    categoryForm.name = cat.name;
    categoryForm.color = cat.color || '#C8102E';
    categoryForm.is_active = cat.is_active;
    categoryForm.translations = {
        en: { name: cat.translations?.en?.name ?? '' },
        zh: { name: cat.translations?.zh?.name ?? '' },
        vi: { name: cat.translations?.vi?.name ?? '' },
    };
    categoryForm.clearErrors();
    categoryDialogOpen.value = true;
}

function submitCategory(): void {
    const options = {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            categoryDialogOpen.value = false;
        },
        onError: (errors: Record<string, string>) => {
            if (errors.name) {
                catFormLang.value = 'lo';
            }
        },
    };

    if (editingCategoryId.value) {
        categoryForm.put(
            `/admin/report-categories/${editingCategoryId.value}`,
            options,
        );
    } else {
        categoryForm.post('/admin/report-categories', options);
    }
}

async function removeCategory(cat: IncidentCategoryRow): Promise<void> {
    const ok = await confirmDelete({
        title: 'ຢືນຢັນການລຶບປະເພດບັນຫາ',
        description: `ທ່ານຕ້ອງການລຶບປະເພດ "${cat.name}" ແທ້ບໍ່? ການດຳເນີນການນີ້ບໍ່ສາມາດຍ້ອນກັບໄດ້.`,
    });
    if (!ok) return;
    router.delete(`/admin/report-categories/${cat.id}`, {
        preserveScroll: true,
        preserveState: true,
    });
}

function onCatDragStart(index: number): void {
    draggingCatIndex.value = index;
}

function onCatDragOver(index: number): void {
    dragOverCatIndex.value = index;
}

function onCatDrop(dropIndex: number): void {
    const from = draggingCatIndex.value;
    draggingCatIndex.value = null;
    dragOverCatIndex.value = null;

    if (from === null || from === dropIndex) return;

    const updated = [...localCategories.value];
    const [moved] = updated.splice(from, 1);
    updated.splice(dropIndex, 0, moved);
    localCategories.value = updated;

    router.post(
        '/admin/report-categories/reorder',
        { ordered_ids: updated.map((item) => item.id) },
        { preserveScroll: true, preserveState: true },
    );
}
</script>

<template>
    <Head title="ຈັດການແຈ້ງບັນຫາ / ແຈ້ງເຫດ - Admin" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    ແຈ້ງບັນຫາ / ແຈ້ງເຫດ
                </h1>
                <p class="text-sm text-muted-foreground">
                    ກວດສອບ, ດາວໂຫຼດເອກະສານແນບ, ຕອບກັບສະຖານະ ແລະ ຈັດການປະເພດບັນຫາ
                </p>
            </div>

            <div class="flex items-center gap-2">
                <div class="inline-flex rounded-lg border border-border bg-muted/40 p-1">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold transition"
                        :class="
                            activeTab === 'reports'
                                ? 'bg-background text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeTab = 'reports'"
                    >
                        <AlertCircle class="h-3.5 w-3.5" />
                        ລາຍການແຈ້ງເຫດ ({{ stats.total }})
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold transition"
                        :class="
                            activeTab === 'categories'
                                ? 'bg-background text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="activeTab = 'categories'"
                    >
                        <Tags class="h-3.5 w-3.5" />
                        ປະເພດບັນຫາ ({{ localCategories.length }})
                    </button>
                </div>

                <Button
                    v-if="activeTab === 'categories'"
                    size="sm"
                    @click="openCreateCategory"
                >
                    <Plus class="mr-1.5 h-4 w-4" />
                    ເພີ່ມປະເພດ
                </Button>
            </div>
        </div>

        <!-- TAB 1: Incident Reports -->
        <template v-if="activeTab === 'reports'">
            <!-- Stats -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardContent class="p-4">
                        <p class="text-xs text-muted-foreground">ທັງໝົດ</p>
                        <p class="mt-1 text-2xl font-bold">{{ stats.total }}</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-4">
                        <p class="text-xs text-amber-600 dark:text-amber-400">
                            ລໍຖ້າກວດສອບ
                        </p>
                        <p class="mt-1 text-2xl font-bold">{{ stats.pending }}</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-4">
                        <p class="text-xs text-blue-600 dark:text-blue-400">
                            ກຳລັງດຳເນີນການ
                        </p>
                        <p class="mt-1 text-2xl font-bold">
                            {{ stats.in_progress }}
                        </p>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="p-4">
                        <p class="text-xs text-emerald-600 dark:text-emerald-400">
                            ແກ້ໄຂແລ້ວ
                        </p>
                        <p class="mt-1 text-2xl font-bold">{{ stats.resolved }}</p>
                    </CardContent>
                </Card>
            </div>

            <!-- Filters -->
            <form
                class="flex flex-wrap items-center gap-3"
                @submit.prevent="applyFilters"
            >
                <div class="relative min-w-56 flex-1">
                    <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="search"
                        placeholder="ຄົ້ນຫາລະຫັດ, ຫົວຂໍ້, ຊື່ຜູ້ແຈ້ງ..."
                        class="pl-9"
                    />
                </div>

                <select
                    v-model="statusFilter"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    @change="applyFilters"
                >
                    <option value="">ທຸກສະຖານະ</option>
                    <option
                        v-for="(label, key) in statusLabels"
                        :key="key"
                        :value="key"
                    >
                        {{ label }}
                    </option>
                </select>

                <select
                    v-model="priorityFilter"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    @change="applyFilters"
                >
                    <option value="">ທຸກລະດັບ</option>
                    <option
                        v-for="(label, key) in priorityLabels"
                        :key="key"
                        :value="key"
                    >
                        {{ label }}
                    </option>
                </select>

                <select
                    v-model="categoryFilter"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    @change="applyFilters"
                >
                    <option value="">ທຸກປະເພດ</option>
                    <option
                        v-for="cat in categories"
                        :key="cat.slug"
                        :value="cat.slug"
                    >
                        {{ cat.name }}
                    </option>
                </select>

                <Button type="submit" size="sm">ຄົ້ນຫາ</Button>
            </form>

            <!-- Table -->
            <Card>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead
                                class="border-b border-border bg-muted/50 text-xs font-semibold text-muted-foreground uppercase"
                            >
                                <tr>
                                    <th class="px-4 py-3">ລະຫັດ</th>
                                    <th class="px-4 py-3">ຫົວຂໍ້ / ປະເພດ</th>
                                    <th class="px-4 py-3">ຜູ້ແຈ້ງ</th>
                                    <th class="px-4 py-3">ຄວາມຮີບດ່ວນ</th>
                                    <th class="px-4 py-3">ສະຖານະ</th>
                                    <th class="px-4 py-3">ວັນທີແຈ້ງ</th>
                                    <th class="px-4 py-3 text-right">ຈັດການ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr
                                    v-for="report in reports.data"
                                    :key="report.id"
                                    class="hover:bg-muted/30"
                                >
                                    <td class="px-4 py-3 font-mono text-xs font-semibold whitespace-nowrap">
                                        {{ report.reference_code }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="line-clamp-1 font-medium text-foreground">
                                            {{ report.title }}
                                        </p>
                                        <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                            <span class="inline-flex items-center gap-1.5">
                                                <span
                                                    class="h-2 w-2 rounded-full"
                                                    :style="{
                                                        backgroundColor:
                                                            categoryMap[report.category]?.color || '#64748b',
                                                    }"
                                                />
                                                {{ categoryLabel(report.category) }}
                                            </span>
                                            <span
                                                v-if="report.attachments.length > 0"
                                                class="inline-flex items-center gap-1 rounded bg-muted px-1.5 py-0.5 font-medium text-foreground"
                                            >
                                                <Paperclip class="h-3 w-3" />
                                                {{ report.attachments.length }} ໄຟລ໌
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-xs">
                                        <p class="font-medium text-foreground">
                                            {{ report.reporter_name }}
                                        </p>
                                        <p
                                            v-if="report.reporter_phone"
                                            class="text-muted-foreground"
                                        >
                                            {{ report.reporter_phone }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span
                                            class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold"
                                            :class="priorityClass(report.priority)"
                                        >
                                            {{ priorityLabels[report.priority] || report.priority }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span
                                            class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                            :class="statusClass(report.status)"
                                        >
                                            {{ statusLabels[report.status] || report.status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-xs whitespace-nowrap text-muted-foreground">
                                        {{ report.created_at }}
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                title="ເບິ່ງລາຍລະອຽດ & ຈັດການ"
                                                @click="openDetail(report)"
                                            >
                                                <Eye class="h-4 w-4" />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                class="text-destructive hover:text-destructive"
                                                title="ລຶບລາຍການ"
                                                @click="removeReport(report)"
                                            >
                                                <Trash2 class="h-4 w-4" />
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="reports.data.length === 0">
                                    <td
                                        colspan="7"
                                        class="px-4 py-12 text-center text-muted-foreground"
                                    >
                                        <AlertCircle class="mx-auto mb-2 h-8 w-8 opacity-40" />
                                        ຍັງບໍ່ມີລາຍການແຈ້ງບັນຫາ / ແຈ້ງເຫດ.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <Pagination :links="reports.links" />
        </template>

        <!-- TAB 2: Manage Incident Categories -->
        <template v-else>
            <Card>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead
                                class="border-b border-border bg-muted/50 text-xs font-semibold text-muted-foreground uppercase"
                            >
                                <tr>
                                    <th class="w-10 px-3 py-3" />
                                    <th class="px-4 py-3">ຊື່ປະເພດບັນຫາ</th>
                                    <th class="px-4 py-3">Slug</th>
                                    <th class="px-4 py-3">ລາຍການແຈ້ງ</th>
                                    <th class="px-4 py-3">ສະຖານະ</th>
                                    <th class="px-4 py-3 text-right">ຈັດການ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr
                                    v-for="(cat, idx) in localCategories"
                                    :key="cat.id"
                                    draggable="true"
                                    class="transition hover:bg-muted/30"
                                    :class="
                                        dragOverCatIndex === idx
                                            ? 'bg-primary/5 ring-1 ring-primary'
                                            : ''
                                    "
                                    @dragstart="onCatDragStart(idx)"
                                    @dragover.prevent="onCatDragOver(idx)"
                                    @drop.prevent="onCatDrop(idx)"
                                    @dragend="
                                        draggingCatIndex = null;
                                        dragOverCatIndex = null;
                                    "
                                >
                                    <td class="cursor-grab px-3 py-3 text-muted-foreground active:cursor-grabbing">
                                        <GripVertical class="h-4 w-4" />
                                    </td>
                                    <td class="px-4 py-3 font-medium">
                                        <span class="inline-flex items-center gap-2">
                                            <span
                                                class="h-3 w-3 shrink-0 rounded-full"
                                                :style="{ backgroundColor: cat.color }"
                                            />
                                            {{ cat.name }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-muted-foreground">
                                        {{ cat.slug }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <Badge variant="secondary">
                                            {{ cat.reports_count }}
                                        </Badge>
                                    </td>
                                    <td class="px-4 py-3">
                                        <Badge
                                            :variant="cat.is_active ? 'default' : 'outline'"
                                        >
                                            {{ cat.is_active ? 'ເປີດໃຊ້ງານ' : 'ປິດໃຊ້ງານ' }}
                                        </Badge>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-1">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                @click="openEditCategory(cat)"
                                            >
                                                <Pencil class="h-4 w-4" />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                class="text-destructive hover:text-destructive"
                                                @click="removeCategory(cat)"
                                            >
                                                <Trash2 class="h-4 w-4" />
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="localCategories.length === 0">
                                    <td
                                        colspan="6"
                                        class="px-4 py-10 text-center text-muted-foreground"
                                    >
                                        ຍັງບໍ່ມີປະເພດບັນຫາ. ກົດ "ເພີ່ມປະເພດ" ເພື່ອສ້າງໃໝ່.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
            <p class="text-xs text-muted-foreground">
                * ທ່ານສາມາດຈັບລາກວາງ (Drag & Drop) ແຖວຕາຕະລາງເພື່ອຈັດລຳດັບການສະແດງຜົນໄດ້ທັນທີ.
            </p>
        </template>

        <!-- Report Detail & Management Modal -->
        <Dialog v-model:open="detailOpen">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader v-if="activeReport">
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge variant="outline" class="font-mono text-xs">
                            {{ activeReport.reference_code }}
                        </Badge>
                        <span
                            class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                            :class="statusClass(activeReport.status)"
                        >
                            {{ statusLabels[activeReport.status] || activeReport.status }}
                        </span>
                    </div>
                    <DialogTitle class="pt-1 text-lg">
                        {{ activeReport.title }}
                    </DialogTitle>
                </DialogHeader>

                <div v-if="activeReport" class="space-y-4 text-sm">
                    <div class="grid gap-2 rounded-xl border border-border bg-muted/30 p-3.5 text-xs sm:grid-cols-2">
                        <p class="flex items-center gap-1.5">
                            <UserIcon class="h-3.5 w-3.5 text-muted-foreground" />
                            <span>ຜູ້ແຈ້ງ: <strong>{{ activeReport.reporter_name }}</strong></span>
                        </p>
                        <p v-if="activeReport.reporter_phone" class="flex items-center gap-1.5">
                            <Phone class="h-3.5 w-3.5 text-muted-foreground" />
                            <span>{{ activeReport.reporter_phone }}</span>
                        </p>
                        <p v-if="activeReport.reporter_email" class="flex items-center gap-1.5">
                            <Mail class="h-3.5 w-3.5 text-muted-foreground" />
                            <span>{{ activeReport.reporter_email }}</span>
                        </p>
                        <p v-if="activeReport.location" class="flex items-center gap-1.5">
                            <MapPin class="h-3.5 w-3.5 text-muted-foreground" />
                            <span>{{ activeReport.location }}</span>
                        </p>
                        <p class="text-muted-foreground">
                            ປະເພດ: {{ categoryLabel(activeReport.category) }}
                        </p>
                        <p class="text-muted-foreground">
                            ວັນທີແຈ້ງ: {{ activeReport.created_at }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label>ລາຍລະອຽດເຫດການ</Label>
                        <div class="rounded-xl border border-border bg-background p-3.5 whitespace-pre-line text-sm leading-relaxed">
                            {{ activeReport.description }}
                        </div>
                    </div>

                    <div v-if="activeReport.attachments.length > 0" class="space-y-2">
                        <Label class="inline-flex items-center gap-1.5">
                            <Paperclip class="h-3.5 w-3.5" />
                            ເອກະສານແນບ ({{ activeReport.attachments.length }} ໄຟລ໌)
                        </Label>
                        <ul class="space-y-1.5">
                            <li
                                v-for="file in activeReport.attachments"
                                :key="file.id"
                                class="flex items-center justify-between gap-2 rounded-lg border border-border bg-muted/30 px-3 py-2 text-xs"
                            >
                                <div class="flex min-w-0 items-center gap-2">
                                    <FileText class="h-4 w-4 shrink-0 text-primary" />
                                    <span class="truncate font-medium">{{ file.file_name }}</span>
                                    <span class="shrink-0 text-muted-foreground">
                                        ({{ formatBytes(file.size) }})
                                    </span>
                                </div>
                                <a
                                    :href="file.download_url"
                                    class="inline-flex shrink-0 items-center gap-1 rounded-md border border-input bg-background px-2.5 py-1 font-semibold hover:bg-muted"
                                >
                                    <Download class="h-3.5 w-3.5" />
                                    ດາວໂຫຼດ
                                </a>
                            </li>
                        </ul>
                    </div>

                    <form
                        class="space-y-4 border-t border-border pt-4"
                        @submit.prevent="submitUpdate"
                    >
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <Label for="admin-rep-status">ສະຖານະ</Label>
                                <select
                                    id="admin-rep-status"
                                    v-model="form.status"
                                    class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option
                                        v-for="(label, key) in statusLabels"
                                        :key="key"
                                        :value="key"
                                    >
                                        {{ label }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.status" />
                            </div>

                            <div class="space-y-1.5">
                                <Label for="admin-rep-priority">ລະດັບຄວາມຮີບດ່ວນ</Label>
                                <select
                                    id="admin-rep-priority"
                                    v-model="form.priority"
                                    class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option
                                        v-for="(label, key) in priorityLabels"
                                        :key="key"
                                        :value="key"
                                    >
                                        {{ label }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.priority" />
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="admin-rep-note">
                                ບັນທຶກ / ການຕອບກັບຈາກເຈົ້າໜ້າທີ່ (ສະແດງໃຫ້ຜູ້ແຈ້ງເຫັນເມື່ອຕິດຕາມ)
                            </Label>
                            <textarea
                                id="admin-rep-note"
                                v-model="form.admin_note"
                                rows="3"
                                placeholder="ປ້ອນຜົນການກວດສອບ ຫຼື ຄຳຊີ້ແຈງ..."
                                class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            />
                            <InputError :message="form.errors.admin_note" />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                @click="detailOpen = false"
                            >
                                ປິດ
                            </Button>
                            <Button type="submit" :disabled="form.processing">
                                ບັນທຶກການອັບເດດ
                            </Button>
                        </DialogFooter>
                    </form>
                </div>
            </DialogContent>
        </Dialog>

        <!-- Add / Edit Incident Category Modal -->
        <Dialog v-model:open="categoryDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingCategoryId
                                ? 'ແກ້ໄຂປະເພດບັນຫາ'
                                : 'ເພີ່ມປະເພດບັນຫາໃໝ່'
                        }}
                    </DialogTitle>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitCategory">
                    <div class="space-y-2">
                        <Label>ພາສາທີ່ກຳລັງແກ້ໄຂ</Label>
                        <LanguageTabs v-model="catFormLang" />
                    </div>

                    <div v-if="catFormLang === 'lo'" class="space-y-2">
                        <Label for="inc-cat-name">ຊື່ປະເພດ (ລາວ) *</Label>
                        <Input
                            id="inc-cat-name"
                            v-model="categoryForm.name"
                            required
                            placeholder="ເຊັ່ນ: ໄຟຟ້າຂັດຂ້ອງ, ບັນຫາຖະໜົນ..."
                        />
                        <InputError :message="categoryForm.errors.name" />
                    </div>

                    <div v-else class="space-y-2">
                        <Label :for="`inc-cat-name-${catFormLang}`">
                            ຊື່ປະເພດ ({{ catFormLang.toUpperCase() }})
                        </Label>
                        <Input
                            :id="`inc-cat-name-${catFormLang}`"
                            v-model="categoryForm.translations[catFormLang].name"
                            :placeholder="categoryForm.name || 'ປ້ອນຊື່ປະເພດ...'"
                        />
                    </div>

                    <InputError
                        v-if="catFormLang !== 'lo'"
                        :message="categoryForm.errors.name"
                    />
                    <InputError :message="categoryForm.errors.color" />

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label for="inc-cat-color">ສີປະຈຳປະເພດ</Label>
                            <div class="flex items-center gap-2">
                                <input
                                    id="inc-cat-color"
                                    v-model="categoryForm.color"
                                    type="color"
                                    class="h-9 w-12 cursor-pointer rounded border border-input bg-background p-1"
                                />
                                <Input
                                    v-model="categoryForm.color"
                                    class="font-mono text-xs"
                                />
                            </div>
                        </div>

                        <div class="flex items-end pb-2">
                            <label class="flex cursor-pointer items-center gap-2 text-sm">
                                <input
                                    v-model="categoryForm.is_active"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-input"
                                />
                                <span>ເປີດໃຊ້ງານ</span>
                            </label>
                        </div>
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="categoryDialogOpen = false"
                        >
                            ຍົກເລີກ
                        </Button>
                        <Button type="submit" :disabled="categoryForm.processing">
                            ບັນທຶກ
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
