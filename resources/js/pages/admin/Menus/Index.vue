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
            { title: 'ເມນູ', href: '/admin/menus' },
        ],
    },
});

interface MenuRow {
    id: number;
    title: string;
    translations?: Partial<Record<'en' | 'zh' | 'vi', { title?: string }>>;
    type: 'custom' | 'category' | 'post';
    url: string | null;
    target_id: number | null;
    target_label: string | null;
    parent_id: number | null;
    parent_title: string | null;
    location: 'header' | 'footer';
    sort_order: number;
    is_active: boolean;
}

const props = defineProps<{
    menus: MenuRow[];
    categories: CategoryTreeOption[];
    posts: Array<{ id: number; title: string }>;
    menuParents: Array<{ id: number; title: string; location: string }>;
}>();

const activeTab = ref<'header' | 'footer'>('header');
const dialogOpen = ref(false);
const editingId = ref<number | null>(null);
const formLang = ref<AppLocale>('lo');
const menuList = ref<MenuRow[]>([...props.menus]);
const draggingIndex = ref<number | null>(null);
const dragOverIndex = ref<number | null>(null);
const savingOrder = ref(false);

watch(
    () => props.menus,
    (next) => {
        menuList.value = [...next];
    },
);

const filteredMenus = computed(() =>
    menuList.value.filter((m) => m.location === activeTab.value),
);

async function persistTabOrder(reorderedTab: MenuRow[]): Promise<void> {
    const previous = [...menuList.value];
    const others = menuList.value.filter((m) => m.location !== activeTab.value);
    const updatedTab = reorderedTab.map((item, idx) => ({
        ...item,
        sort_order: idx + 1,
    }));
    menuList.value = [...others, ...updatedTab];

    savingOrder.value = true;
    try {
        const res = await fetch('/admin/menus/reorder', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                ...getCsrfHeaders(),
            },
            body: JSON.stringify({
                ids: updatedTab.map((m) => m.id),
            }),
        });

        if (res.ok) {
            showToastModal('success', 'ບັນທຶກລຳດັບເມນູສຳເລັດແລ້ວ.');
        } else {
            menuList.value = previous;
            showToastModal('error', 'ບໍ່ສາມາດບັນທຶກລຳດັບໄດ້.');
        }
    } catch {
        menuList.value = previous;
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
    const current = [...filteredMenus.value];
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

function moveMenu(index: number, delta: number): void {
    if (savingOrder.value) return;
    const current = [...filteredMenus.value];
    const target = index + delta;
    if (target < 0 || target >= current.length) return;
    const [moved] = current.splice(index, 1);
    if (moved) {
        current.splice(target, 0, moved);
        void persistTabOrder(current);
    }
}

const form = useForm({
    title: '',
    translations: {
        en: { title: '' },
        zh: { title: '' },
        vi: { title: '' },
    },
    type: 'custom' as 'custom' | 'category' | 'post',
    url: '',
    target_id: '',
    parent_id: '',
    location: 'header' as 'header' | 'footer',
    sort_order: 0,
    is_active: true,
});

const availableParents = computed(() =>
    props.menuParents.filter(
        (m) => m.location === form.location && m.id !== editingId.value,
    ),
);

const hydratingForm = ref(false);

watch(
    () => form.type,
    () => {
        if (hydratingForm.value) return;
        form.target_id = '';
    },
);

watch(
    () => form.location,
    () => {
        if (hydratingForm.value) return;
        const stillValid = availableParents.value.some(
            (p) => String(p.id) === String(form.parent_id),
        );
        if (!stillValid) {
            form.parent_id = '';
        }
    },
);

function openCreate(): void {
    hydratingForm.value = true;
    editingId.value = null;
    formLang.value = 'lo';
    form.reset();
    form.translations = {
        en: { title: '' },
        zh: { title: '' },
        vi: { title: '' },
    };
    form.location = activeTab.value;
    form.type = 'custom';
    form.is_active = true;
    form.clearErrors();
    hydratingForm.value = false;
    dialogOpen.value = true;
}

function openEdit(menu: MenuRow): void {
    hydratingForm.value = true;
    editingId.value = menu.id;
    formLang.value = 'lo';
    form.title = menu.title;
    form.translations = {
        en: { title: menu.translations?.en?.title ?? '' },
        zh: { title: menu.translations?.zh?.title ?? '' },
        vi: { title: menu.translations?.vi?.title ?? '' },
    };
    form.type = menu.type;
    form.url = menu.url ?? '';
    form.target_id = menu.target_id ? String(menu.target_id) : '';
    form.parent_id = menu.parent_id ? String(menu.parent_id) : '';
    form.location = menu.location;
    form.sort_order = menu.sort_order;
    form.is_active = menu.is_active;
    form.clearErrors();
    hydratingForm.value = false;
    dialogOpen.value = true;
}

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
        },
        onError: (errors: Record<string, string>) => {
            if (errors.title) {
                formLang.value = 'lo';
            }
        },
    };

    if (editingId.value) {
        form.transform((data) => ({
            ...data,
            target_id:
                data.type === 'custom'
                    ? null
                    : data.target_id
                      ? Number(data.target_id)
                      : null,
            parent_id: data.parent_id ? Number(data.parent_id) : null,
        })).put(`/admin/menus/${editingId.value}`, options);
    } else {
        form.transform((data) => ({
            ...data,
            target_id:
                data.type === 'custom'
                    ? null
                    : data.target_id
                      ? Number(data.target_id)
                      : null,
            parent_id: data.parent_id ? Number(data.parent_id) : null,
        })).post('/admin/menus', options);
    }
}

async function remove(menu: MenuRow): Promise<void> {
    const ok = await confirmDelete({
        title: 'ຢືນຢັນການລຶບເມນູ',
        description: `ທ່ານຕ້ອງການລຶບເມນູ "${menu.title}" ແທ້ບໍ່? ການດຳເນີນການນີ້ບໍ່ສາມາດຍ້ອນກັບໄດ້.`,
    });
    if (!ok) return;
    router.delete(`/admin/menus/${menu.id}`, { preserveScroll: true });
}

function typeLabel(type: string): string {
    if (type === 'category') return 'ໝວດໝູ່';
    if (type === 'post') return 'ບົດຄວາມ';
    return 'ລິ້ງກຳນົດເອງ';
}
</script>

<template>
    <Head title="ຈັດການເມນູ - Admin" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">ຈັດການເມນູ</h1>
                <p class="text-sm text-muted-foreground">
                    ຈັບລາກວາງແຖວເພື່ອຈັດລຳດັບເມນູ Header ແລະ Footer ໄດ້ທັນທີ
                    <span v-if="savingOrder" class="ml-2 text-primary">
                        (ກຳລັງບັນທຶກລຳດັບ...)
                    </span>
                </p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-1.5 h-4 w-4" />
                ເພີ່ມເມນູ
            </Button>
        </div>

        <!-- Tabs -->
        <div class="flex gap-2">
            <Button
                :variant="activeTab === 'header' ? 'default' : 'outline'"
                @click="activeTab = 'header'"
            >
                ເມນູສ່ວນຫົວ (Header)
            </Button>
            <Button
                :variant="activeTab === 'footer' ? 'default' : 'outline'"
                @click="activeTab = 'footer'"
            >
                ເມນູສ່ວນທ້າຍ (Footer)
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
                                <th class="px-4 py-3">ຊື່ເມນູ</th>
                                <th class="px-4 py-3">ປະເພດ</th>
                                <th class="px-4 py-3">ປາຍທາງ</th>
                                <th class="px-4 py-3">ເມນູແມ່</th>
                                <th class="px-4 py-3">ລຳດັບ</th>
                                <th class="px-4 py-3">ສະຖານະ</th>
                                <th class="px-4 py-3 text-right">ຈັດການ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="(menu, idx) in filteredMenus"
                                :key="menu.id"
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
                                    {{ menu.parent_id ? '↳ ' : '' }}{{ menu.title }}
                                </td>
                                <td class="px-4 py-3">
                                    <Badge variant="outline">
                                        {{ typeLabel(menu.type) }}
                                    </Badge>
                                </td>
                                <td
                                    class="max-w-xs truncate px-4 py-3 text-xs text-muted-foreground"
                                >
                                    {{ menu.target_label || '—' }}
                                </td>
                                <td class="px-4 py-3 text-xs text-muted-foreground">
                                    {{ menu.parent_title || '—' }}
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {{ menu.sort_order }}
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        :variant="
                                            menu.is_active ? 'default' : 'secondary'
                                        "
                                    >
                                        {{ menu.is_active ? 'ເປີດ' : 'ປິດ' }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            :disabled="idx === 0"
                                            title="ຍ້າຍຂຶ້ນ"
                                            @click="moveMenu(idx, -1)"
                                        >
                                            <ArrowUp class="h-3.5 w-3.5" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            :disabled="idx === filteredMenus.length - 1"
                                            title="ຍ້າຍລົງ"
                                            @click="moveMenu(idx, 1)"
                                        >
                                            <ArrowDown class="h-3.5 w-3.5" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            @click="openEdit(menu)"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive hover:text-destructive"
                                            @click="remove(menu)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="filteredMenus.length === 0">
                                <td
                                    colspan="8"
                                    class="px-4 py-10 text-center text-muted-foreground"
                                >
                                    ຍັງບໍ່ມີລາຍການເມນູໃນຕຳແໜ່ງນີ້.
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
                        {{ editingId ? 'ແກ້ໄຂເມນູ' : 'ເພີ່ມເມນູໃໝ່' }}
                    </DialogTitle>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submit">
                    <div class="space-y-2">
                        <Label>ພາສາທີ່ກຳລັງແກ້ໄຂ</Label>
                        <LanguageTabs v-model="formLang" />
                    </div>

                    <div v-if="formLang === 'lo'" class="space-y-2">
                        <Label for="menu-title">ຊື່ເມນູ (ລາວ) *</Label>
                        <Input id="menu-title" v-model="form.title" required />
                        <InputError :message="form.errors.title" />
                    </div>

                    <div v-else class="space-y-2">
                        <Label :for="`menu-title-${formLang}`">
                            ຊື່ເມນູ ({{ formLang.toUpperCase() }})
                        </Label>
                        <Input
                            :id="`menu-title-${formLang}`"
                            v-model="form.translations[formLang].title"
                            :placeholder="form.title || 'ປ້ອນຊື່ເມນູ...'"
                        />
                    </div>

                    <InputError
                        v-if="formLang !== 'lo'"
                        :message="form.errors.title"
                    />

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label for="menu-location">ຕຳແໜ່ງ</Label>
                            <select
                                id="menu-location"
                                v-model="form.location"
                                class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="header">Header</option>
                                <option value="footer">Footer</option>
                            </select>
                        </div>

                        <div class="space-y-2">
                            <Label for="menu-type">ປະເພດລິ້ງ</Label>
                            <select
                                id="menu-type"
                                v-model="form.type"
                                class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="custom">URL ກຳນົດເອງ</option>
                                <option value="category">ໝວດໝູ່</option>
                                <option value="post">ບົດຄວາມ</option>
                            </select>
                        </div>
                    </div>

                    <div v-if="form.type === 'custom'" class="space-y-2">
                        <Label for="menu-url">URL *</Label>
                        <Input
                            id="menu-url"
                            v-model="form.url"
                            placeholder="/news ຫຼື URL ປາຍທາງ"
                        />
                        <InputError :message="form.errors.url" />
                    </div>

                    <div v-else-if="form.type === 'category'" class="space-y-2">
                        <Label for="menu-cat">ເລືອກໝວດໝູ່ *</Label>
                        <select
                            id="menu-cat"
                            v-model="form.target_id"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">— ເລືອກໝວດໝູ່ —</option>
                            <option
                                v-for="cat in categories"
                                :key="cat.id"
                                :value="String(cat.id)"
                            >
                                {{ '— '.repeat(cat.depth) }}{{ cat.name }}
                            </option>
                        </select>
                        <InputError :message="form.errors.target_id" />
                    </div>

                    <div v-else-if="form.type === 'post'" class="space-y-2">
                        <Label for="menu-post">ເລືອກບົດຄວາມ *</Label>
                        <select
                            id="menu-post"
                            v-model="form.target_id"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">— ເລືອກບົດຄວາມ —</option>
                            <option
                                v-for="post in posts"
                                :key="post.id"
                                :value="String(post.id)"
                            >
                                {{ post.title }}
                            </option>
                        </select>
                        <InputError :message="form.errors.target_id" />
                    </div>

                    <InputError
                        v-if="formLang !== 'lo'"
                        :message="form.errors.title"
                    />

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label for="menu-parent">ເມນູແມ່ (Dropdown)</Label>
                            <select
                                id="menu-parent"
                                v-model="form.parent_id"
                                class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="">— ບໍ່ມີ (ເມນູຫຼັກ) —</option>
                                <option
                                    v-for="p in availableParents"
                                    :key="p.id"
                                    :value="String(p.id)"
                                >
                                    {{ p.title }}
                                </option>
                            </select>
                            <InputError :message="form.errors.parent_id" />
                        </div>

                        <div class="space-y-2">
                            <Label for="menu-order">ລຳດັບ</Label>
                            <Input
                                id="menu-order"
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
                        <span>ເປີດໃຊ້ງານເມນູນີ້</span>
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
