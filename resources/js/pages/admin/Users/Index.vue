<script setup lang="ts">
import { confirmDelete } from '@/lib/confirmDialog';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Shield, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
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

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'ພາບລວມ', href: '/admin' },
            { title: 'ຜູ້ໃຊ້ລະບົບ', href: '/admin/users' },
        ],
    },
});

interface UserRow {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'editor' | 'viewer';
    email_verified: boolean;
    created_at: string | null;
}

defineProps<{
    users: UserRow[];
}>();

const page = usePage();
const currentUserId = computed(() => page.props.auth.user?.id);

const dialogOpen = ref(false);
const editingId = ref<number | null>(null);

const form = useForm({
    name: '',
    email: '',
    password: '',
    role: 'editor' as 'admin' | 'editor' | 'viewer',
});

function openCreate(): void {
    editingId.value = null;
    form.reset();
    form.role = 'editor';
    form.clearErrors();
    dialogOpen.value = true;
}

function openEdit(user: UserRow): void {
    editingId.value = user.id;
    form.name = user.name;
    form.email = user.email;
    form.password = '';
    form.role = user.role;
    form.clearErrors();
    dialogOpen.value = true;
}

function submit(): void {
    if (editingId.value) {
        form.put(`/admin/users/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                dialogOpen.value = false;
            },
        });
    } else {
        form.post('/admin/users', {
            preserveScroll: true,
            onSuccess: () => {
                dialogOpen.value = false;
            },
        });
    }
}

async function remove(user: UserRow): Promise<void> {
    const ok = await confirmDelete({
        title: 'ຢືນຢັນການລຶບບັນຊີຜູ້ໃຊ້',
        description: `ທ່ານຕ້ອງການລຶບບັນຊີ "${user.name}" ແທ້ບໍ່? ການດຳເນີນການນີ້ບໍ່ສາມາດຍ້ອນກັບໄດ້.`,
    });
    if (!ok) return;
    router.delete(`/admin/users/${user.id}`, { preserveScroll: true });
}

function roleLabel(role: string): string {
    if (role === 'admin') return 'ຜູ້ດູແລລະບົບ (Admin)';
    if (role === 'editor') return 'ບັນນາທິການ (Editor)';
    return 'ຜູ້ອ່ານ (Viewer)';
}
</script>

<template>
    <Head title="ຈັດການຜູ້ໃຊ້ລະບົບ - Admin" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    ຈັດການຜູ້ໃຊ້ & ສິດການເຂົ້າເຖິງ
                </h1>
                <p class="text-sm text-muted-foreground">
                    ເພີ່ມບັນຊີພະນັກງານ, ກຳນົດສິດ Admin / Editor / Viewer
                </p>
            </div>
            <Button @click="openCreate">
                <Plus class="mr-1.5 h-4 w-4" />
                ເພີ່ມຜູ້ໃຊ້ໃໝ່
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
                                <th class="px-4 py-3">ຊື່ຜູ້ໃຊ້</th>
                                <th class="px-4 py-3">ອີເມວ</th>
                                <th class="px-4 py-3">ສິດການໃຊ້ງານ</th>
                                <th class="px-4 py-3">ວັນທີສ້າງ</th>
                                <th class="px-4 py-3 text-right">ຈັດການ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="user in users"
                                :key="user.id"
                                class="hover:bg-muted/30"
                            >
                                <td class="px-4 py-3 font-medium">
                                    {{ user.name }}
                                    <span
                                        v-if="user.id === currentUserId"
                                        class="ml-1 text-xs text-muted-foreground"
                                    >
                                        (ທ່ານ)
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {{ user.email }}
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        :variant="
                                            user.role === 'admin'
                                                ? 'default'
                                                : user.role === 'editor'
                                                  ? 'secondary'
                                                  : 'outline'
                                        "
                                    >
                                        <Shield class="mr-1 h-3 w-3" />
                                        {{ roleLabel(user.role) }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-xs text-muted-foreground">
                                    {{ user.created_at || '—' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            @click="openEdit(user)"
                                        >
                                            <Pencil class="h-4 w-4" />
                                        </Button>
                                        <Button
                                            v-if="user.id !== currentUserId"
                                            variant="ghost"
                                            size="icon"
                                            class="text-destructive hover:text-destructive"
                                            @click="remove(user)"
                                        >
                                            <Trash2 class="h-4 w-4" />
                                        </Button>
                                    </div>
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
                        {{ editingId ? 'ແກ້ໄຂຂໍ້ມູນຜູ້ໃຊ້' : 'ເພີ່ມຜູ້ໃຊ້ໃໝ່' }}
                    </DialogTitle>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submit">
                    <div class="space-y-2">
                        <Label for="user-name">ຊື່-ນາມສະກຸນ *</Label>
                        <Input id="user-name" v-model="form.name" required />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="space-y-2">
                        <Label for="user-email">ອີເມວ *</Label>
                        <Input
                            id="user-email"
                            v-model="form.email"
                            type="email"
                            required
                        />
                        <InputError :message="form.errors.email" />
                    </div>
                    <div class="space-y-2">
                        <Label for="user-role">ສິດການໃຊ້ງານ *</Label>
                        <select
                            id="user-role"
                            v-model="form.role"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="admin">ຜູ້ດູແລລະບົບ (Admin)</option>
                            <option value="editor">ບັນນາທິການ (Editor)</option>
                            <option value="viewer">ຜູ້ອ່ານ (Viewer)</option>
                        </select>
                        <InputError :message="form.errors.role" />
                    </div>
                    <div class="space-y-2">
                        <Label for="user-password">
                            ລະຫັດຜ່ານ {{ editingId ? '(ປະຫວ່າງຖ້າບໍ່ປ່ຽນ)' : '*' }}
                        </Label>
                        <Input
                            id="user-password"
                            v-model="form.password"
                            type="password"
                            :required="!editingId"
                            minlength="8"
                        />
                        <InputError :message="form.errors.password" />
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
