<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    GripVertical,
    Pencil,
    Plus,
    Trash2,
} from '@lucide/vue';
import { ref, watch } from 'vue';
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
            { title: 'ໝວດໝູ່', href: '/admin/categories' },
        ],
    },
});

interface CategoryRow {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    translations?: Partial<
        Record<'en' | 'zh' | 'vi', { name?: string; description?: string }>
    >;
    color: string | null;
    parent_id: number | null;
    parent_name: string | null;
    sort_order: number;
    is_active: boolean;
    posts_count: number;
    depth: number;
}

const props = defineProps<{
    categories: CategoryRow[];
    parents: CategoryTreeOption[];
}>();

const categoryList = ref<CategoryRow[]>([...props.categories]);
const draggingIndex = ref<number | null>(null);
const dragOverIndex = ref<number | null>(null);
const savingOrder = ref(false);

watch(
    () => props.categories,
    (next) => {
        categoryList.value = [...next];
    },
);

async function persistOrder(previous: CategoryRow[]): Promise<void> {
    savingOrder.value = true;
    try {
        const res = await fetch('/admin/categories/reorder', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                ...getCsrfHeaders(),
            },
            body: JSON.stringify({
                ids: categoryList.value.map((c) => c.id),
            }),
        });

        if (res.ok) {
            categoryList.value = categoryList.value.map((item, idx) => ({
                ...item,
                sort_order: idx + 1,
            }));
            showToastModal('success', 'ບັນທຶກລຳດັບໝວດໝູ່ສຳເລັດແລ້ວ.');
        } else {
            categoryList.value = previous;
            showToastModal('error', 'ບໍ່ສາມາດບັນທຶກລຳດັບໄດ້.');
        }
    } catch {
        categoryList.value = previous;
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
    const previous = [...categoryList.value];
    const [moved] = categoryList.value.splice(fromIndex, 1);
    if (moved) {
        categoryList.value.splice(targetIndex, 0, moved);
        void persistOrder(previous);
    }
}

function onRowDragEnd(): void {
    draggingIndex.value = null;
    dragOverIndex.value = null;
}

function moveCategory(index: number, delta: number): void {
    if (savingOrder.value) return;
    const target = index + delta;
    if (target < 0 || target >= categoryList.value.length) return;
    const previous = [...categoryList.value];
    const [moved] = categoryList.value.splice(index, 1);
    if (moved) {
        categoryList.value.splice(target, 0, moved);
        void persistOrder(previous);
    }
}

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);
const formLang = ref<AppLocale>('lo');

const form = useForm({
    name: '',
    parent_id: '',
    description: '',
    translations: {
        en: { name: '', description: '' },
        zh: { name: '', description: '' },
        vi: { name: '', description: '' },
    },
    color: '#C8102E',
    sort_order: 0,
    is_active: true,
});

function openCreate(): void {
    editingId.value = null;
    formLang.value = 'lo';
    form.reset();
    form.translations = {
        en: { name: '', description: '' },
        zh: { name: '', description: '' },
        vi: { name: '', description: '' },
    };
    form.color = '#C8102E';
    form.is_active = true;
    form.clearErrors();
    dialogOpen.value = true;
}

function openEdit(cat: CategoryRow): void {
    editingId.value = cat.id;
    formLang.value = 'lo';
    form.name = cat.name;
    form.parent_id = cat.parent_id ? String(cat.parent_id) : '';
    form.description = cat.description ?? '';
    form.translations = {
        en: {
            name: cat.translations?.en?.name ?? '',
            description: cat.translations?.en?.description ?? '',
        },
        zh: {
            name: cat.translations?.zh?.name ?? '',
            description: cat.translations?.zh?.description ?? '',
        },
        vi: {
            name: cat.translations?.vi?.name ?? '',
            description: cat.translations?.vi?.description ?? '',
        },
    };
    form.color = cat.color || '#C8102E';
    form.sort_order = cat.sort_order;
    form.is_active = cat.is_active;
    form.clearErrors();
    dialogOpen.value = true;
}

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
        },
        onError: (errors: Record<string, string>) => {
            if (errors.name || errors.description) {
                formLang.value = 'lo';
            }
        },
    };

    if (editingId.value) {
        form.transform((data) => ({
            ...data,
            parent_id: data.parent_id ? Number(data.parent_id) : null,
        })).put(`/admin/categories/${editingId.value}`, options);
    } else {
        form.transform((data) => ({
            ...data,
            parent_id: data.parent_id ? Number(data.parent_id) : null,
        })).post('/admin/categories', options);
    }
}

async function remove(cat: CategoryRow): Promise<void> {
    const ok = await confirmDelete({
        title: 'ຢືນຢັນການລຶບໝວດໝູ່',
        description: `ທ່ານຕ້ອງການລຶບໝວດໝູ່ "${cat.name}" ແທ້ບໍ່? ການດຳເນີນການນີ້ບໍ່ສາມາດຍ້ອນກັບໄດ້.`,
    });
    if (!ok) return;
    router.delete(`/admin/categories/${cat.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="ຈັດການໝວດໝູ່ - Admin" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">ຈັດການໝວດໝູ່</h1>
                <p class="text-sm text-muted-foreground">
                    ຈັບລາກວາງແຖວເພື່ອຈັດລຳດັບໝວດໝູ່ຂ່າວສານໄດ້ທັນທີ
                    <span v-if="savingOrder" class="ml-2 text-primary">
                        (ກຳລັງບັນທຶກລຳດັບ...)
                    </span>
                </p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-1.5 h-4 w-4" />
                ເພີ່ມໝວດໝູ່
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
                                <th class="px-4 py-3">ຊື່ໝວດໝູ່</th>
                                <th class="px-4 py-3">Slug</th>
                                <th class="px-4 py-3">ລຳດັບ</th>
                                <th class="px-4 py-3">ບົດຄວາມ</th>
                                <th class="px-4 py-3">ສະຖານະ</th>
                                <th class="px-4 py-3 text-right">ຈັດການ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="(cat, idx) in categoryList"
                                :key="cat.id"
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
                                <td class="px-4 py-3">
                                    <div
                                        class="flex items-center gap-2 font-medium"
                                        :style="{ paddingLeft: `${cat.depth * 20}px` }"
                                    >
                                        <span
                                            class="h-3 w-3 shrink-0 rounded-full"
                                            :style="{
                                                backgroundColor:
                                                    cat.color || '#C8102E',
                                            }"
                                        />
                                        <span>{{ cat.name }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-muted-foreground">
                                    {{ cat.slug }}
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {{ cat.sort_order }}
                                </td>
                                <td class="px-4 py-3">
                                    <Badge variant="secondary">{{ cat.posts_count }}</Badge>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        :variant="
                                            cat.is_active ? 'default' : 'outline'
                                        "
                                    >
                                        {{ cat.is_active ? 'ເປີດໃຊ້ງານ' : 'ປິດໄວ້' }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            :disabled="idx === 0"
                                            title="ຍ້າຍຂຶ້ນ"
                                            @click="moveCategory(idx, -1)"
                                        >
                                            <ArrowUp class="h-3.5 w-3.5" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            :disabled="idx === categoryList.length - 1"
                                            title="ຍ້າຍລົງ"
                                            @click="moveCategory(idx, 1)"
                                        >
                                            <ArrowDown class="h-3.5 w-3.5" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            @click="openEdit(cat)"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive hover:text-destructive"
                                            @click="remove(cat)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="categoryList.length === 0">
                                <td
                                    colspan="7"
                                    class="px-4 py-10 text-center text-muted-foreground"
                                >
                                    ຍັງບໍ່ມີໝວດໝູ່.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>

        <Dialog v-model:open="dialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {{ editingId ? 'ແກ້ໄຂໝວດໝູ່' : 'ເພີ່ມໝວດໝູ່ໃໝ່' }}
                    </DialogTitle>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submit">
                    <div class="space-y-2">
                        <Label>ພາສາທີ່ກຳລັງແກ້ໄຂ</Label>
                        <LanguageTabs v-model="formLang" />
                    </div>

                    <template v-if="formLang === 'lo'">
                        <div class="space-y-2">
                            <Label for="cat-name">ຊື່ໝວດໝູ່ (ລາວ) *</Label>
                            <Input id="cat-name" v-model="form.name" required />
                            <InputError :message="form.errors.name" />
                        </div>
                        <div class="space-y-2">
                            <Label for="cat-desc">ຄຳອະທິບາຍ (ລາວ)</Label>
                            <textarea
                                id="cat-desc"
                                v-model="form.description"
                                rows="2"
                                class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            />
                        </div>
                    </template>

                    <template v-else>
                        <div class="space-y-2">
                            <Label :for="`cat-name-${formLang}`">
                                ຊື່ໝວດໝູ່ ({{ formLang.toUpperCase() }})
                            </Label>
                            <Input
                                :id="`cat-name-${formLang}`"
                                v-model="form.translations[formLang].name"
                                :placeholder="form.name || 'ປ້ອນຊື່ໝວດໝູ່...'"
                            />
                        </div>
                        <div class="space-y-2">
                            <Label :for="`cat-desc-${formLang}`">
                                ຄຳອະທິບາຍ ({{ formLang.toUpperCase() }})
                            </Label>
                            <textarea
                                :id="`cat-desc-${formLang}`"
                                v-model="form.translations[formLang].description"
                                rows="2"
                                class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            />
                        </div>
                    </template>

                    <InputError :message="form.errors.name" />
                    <InputError :message="form.errors.color" />

                    <div class="space-y-2">
                        <Label for="cat-parent">ໝວດໝູ່ແມ່ (Parent)</Label>
                        <select
                            id="cat-parent"
                            v-model="form.parent_id"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">— ໝວດໝູ່ຫຼັກ —</option>
                            <option
                                v-for="p in parents"
                                :key="p.id"
                                :value="String(p.id)"
                                :disabled="p.id === editingId"
                            >
                                {{ '— '.repeat(p.depth) }}{{ p.name }}
                            </option>
                        </select>
                        <InputError :message="form.errors.parent_id" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label for="cat-color">ສີປະຈຳໝວດໝູ່</Label>
                            <div class="flex items-center gap-2">
                                <input
                                    id="cat-color"
                                    v-model="form.color"
                                    type="color"
                                    class="h-9 w-12 cursor-pointer rounded border border-input bg-background p-1"
                                />
                                <Input v-model="form.color" class="flex-1 font-mono" />
                            </div>
                        </div>

                        <div class="space-y-2">
                            <Label for="cat-order">ລຳດັບການສະແດງ</Label>
                            <Input
                                id="cat-order"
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
                        <span>ເປີດໃຊ້ງານໝວດໝູ່ນີ້</span>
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
