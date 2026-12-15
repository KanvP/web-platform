<script setup lang="ts">
import { AlertTriangle, Trash2 } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { confirmState, resolveConfirm } from '@/lib/confirmDialog';

function handleOpenChange(open: boolean): void {
    if (!open) {
        resolveConfirm(false);
    }
}
</script>

<template>
    <Dialog :open="confirmState.open" @update:open="handleOpenChange">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <div class="flex items-start gap-3.5">
                    <div
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-destructive/10 text-destructive"
                    >
                        <AlertTriangle class="h-5 w-5" />
                    </div>
                    <div class="space-y-1 text-left">
                        <DialogTitle>{{ confirmState.title }}</DialogTitle>
                        <DialogDescription class="text-sm leading-relaxed">
                            {{ confirmState.description }}
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <DialogFooter class="mt-2 gap-2 sm:gap-2">
                <Button
                    type="button"
                    variant="outline"
                    @click="resolveConfirm(false)"
                >
                    {{ confirmState.cancelText }}
                </Button>
                <Button
                    type="button"
                    variant="destructive"
                    @click="resolveConfirm(true)"
                >
                    <Trash2 class="mr-1.5 h-4 w-4" />
                    {{ confirmState.confirmText }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
