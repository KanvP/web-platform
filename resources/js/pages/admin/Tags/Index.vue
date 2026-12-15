<script setup lang="ts">
import { confirmDelete } from '@/lib/confirmDialog';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Hash, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import LanguageTabs from '@/components/admin/LanguageTabs.vue';
import InputError from '@/components/InputError.vue';
import LocaleFlag from '@/components/LocaleFlag.vue';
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
import { SUPPORTED_LOCALES } from '@/lib/i18n';
import type { AppLocale } from '@/lib/i18n';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'ພາບລວມ', href: '/admin' },
            { title: 'ແທັກ (Tags)', href: '/admin/tags' },
        ],
    },
});

interface TagRow {
    id: number;
    locale: AppLocale;
    name: string;
    slug: string;
    description: string | null;
    posts_count: number;
    created_at: string | null;
}

const props = defineProps<{
    tags: TagRow[];
    filters: {
        locale: string;
    };
}>();

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    locale: 'lo' as AppLocale,
    name: '',
    description: '',
});

function filterLocale(locale: string): void {
    router.get(
        '/admin/tags',
        locale ? { locale } : {},
        { preserveState: true, replace: true },
    );
}

function openCreate(): void {
    editingId.value = null;
    form.reset();
    form.locale = (
        ['lo', 'en', 'zh', 'vi'].includes(props.filters.locale)
            ? props.filters.locale
            : 'lo'
    ) as AppLocale;
    form.clearErrors();
    dialogOpen.value = true;
}

function openEdit(tag: TagRow): void {
    editingId.value = tag.id;
    form.locale = tag.locale || 'lo';
    form.name = tag.name;
    form.description = tag.description ?? '';
    form.clearErrors();
    dialogOpen.value = true;
}

function submit(): void {
    if (editingId.value) {
        form.put(`/admin/tags/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                dialogOpen.value = false;
            },
        });
    } else {
        form.post('/admin/tags', {
            preserveScroll: true,
            onSuccess: () => {
                dialogOpen.value = false;
            },
        });
    }
}

async function remove(tag: TagRow): Promise<void> {
    const ok = await confirmDelete({
        title: 'ຢືນຢັນການລຶບແທັກ',
        description: `ທ່ານຕ້ອງການລຶບແທັກ "#${tag.name}" ແທ້ບໍ່? ການດຳເນີນການນີ້ບໍ່ສາມາດຍ້ອນກັບໄດ້.`,
    });
    if (!ok) return;
    router.delete(`/admin/tags/${tag.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="ຈັດການແທັກ - Admin" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">ຈັດການແທັກ (Tags)</h1>
                <p class="text-sm text-muted-foreground">
                    ຄຳສຳຄັນແຍກຕາມພາສາ ສຳລັບຈັດກຸ່ມ ແລະ ຄົ້ນຫາບົດຄວາມທີ່ກ່ຽວຂ້ອງ
                </p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-1.5 h-4 w-4" />
                ເພີ່ມແທັກ
            </Button>
        </div>

        <!-- Language Filter Bar -->
        <div class="flex flex-wrap items-center gap-2">
            <Button
                size="sm"
                :variant="filters.locale === '' ? 'default' : 'outline'"
                @click="filterLocale('')"
            >
                ທຸກພາສາ
            </Button>
            <Button
                v-for="loc in SUPPORTED_LOCALES"
                :key="loc.code"
                size="sm"
                :variant="filters.locale === loc.code ? 'default' : 'outline'"
                :title="loc.label"
                @click="filterLocale(loc.code)"
            >
                <LocaleFlag :code="loc.code" size="sm" />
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
                                <th class="px-4 py-3">ຊື່ແທັກ</th>
                                <th class="px-4 py-3">ພາສາ</th>
                                <th class="px-4 py-3">Slug</th>
                                <th class="px-4 py-3">ບົດຄວາມ</th>
                                <th class="px-4 py-3">ວັນທີສ້າງ</th>
                                <th class="px-4 py-3 text-right">ຈັດການ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="tag in tags"
                                :key="tag.id"
                                class="hover:bg-muted/30"
                            >
                                <td class="px-4 py-3 font-medium">
                                    <span class="inline-flex items-center gap-1">
                                        <Hash class="h-3.5 w-3.5 text-muted-foreground" />
                                        {{ tag.name }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="inline-flex items-center justify-center rounded border border-border bg-muted/40 px-1.5 py-1"
                                        :title="tag.locale.toUpperCase()"
                                    >
                                        <LocaleFlag :code="tag.locale" size="sm" />
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-muted-foreground">
                                    {{ tag.slug }}
                                </td>
                                <td class="px-4 py-3">
                                    <Badge variant="secondary">{{ tag.posts_count }}</Badge>
                                </td>
                                <td class="px-4 py-3 text-xs text-muted-foreground">
                                    {{ tag.created_at || '—' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            @click="openEdit(tag)"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive hover:text-destructive"
                                            @click="remove(tag)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="tags.length === 0">
                                <td
                                    colspan="6"
                                    class="px-4 py-10 text-center text-muted-foreground"
                                >
                                    ຍັງບໍ່ມີແທັກ.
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
                        {{ editingId ? 'ແກ້ໄຂແທັກ' : 'ເພີ່ມແທັກໃໝ່' }}
                    </DialogTitle>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submit">
                    <div class="space-y-2">
                        <Label>ພາສາຂອງແທັກ *</Label>
                        <LanguageTabs v-model="form.locale" />
                        <InputError :message="form.errors.locale" />
                    </div>

                    <div class="space-y-2">
                        <Label for="tag-name">ຊື່ແທັກ *</Label>
                        <Input id="tag-name" v-model="form.name" required />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="space-y-2">
                        <Label for="tag-desc">ຄຳອະທິບາຍ</Label>
                        <textarea
                            id="tag-desc"
                            v-model="form.description"
                            rows="3"
                            class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="form.errors.description" />
                    </div>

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
