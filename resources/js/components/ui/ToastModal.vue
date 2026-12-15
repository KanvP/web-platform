<script setup lang="ts">
import {
    CircleCheck,
    Info,
    OctagonX,
    TriangleAlert,
    X,
} from '@lucide/vue';
import { onBeforeUnmount, onMounted } from 'vue';
import { closeToastModal, toastModalState } from '@/lib/toastModal';

function onKeydown(event: KeyboardEvent): void {
    if (!toastModalState.open) return;
    if (event.key === 'Escape') {
        closeToastModal();
    }
}

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-x-4 opacity-0 scale-95"
            enter-to-class="translate-x-0 opacity-100 scale-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="translate-x-0 opacity-100 scale-100"
            leave-to-class="translate-x-4 opacity-0 scale-95"
        >
            <div
                v-if="toastModalState.open"
                class="fixed top-4 right-4 z-[99999] w-80 max-w-[calc(100vw-2rem)]"
                role="alert"
            >
                <div
                    class="relative flex items-start gap-3 rounded-xl border bg-card p-3.5 pr-9 text-card-foreground shadow-xl"
                    :class="{
                        'border-emerald-200 dark:border-emerald-800/60':
                            toastModalState.type === 'success',
                        'border-red-200 dark:border-red-800/60':
                            toastModalState.type === 'error',
                        'border-amber-200 dark:border-amber-800/60':
                            toastModalState.type === 'warning',
                        'border-blue-200 dark:border-blue-800/60':
                            toastModalState.type === 'info',
                    }"
                >
                    <button
                        type="button"
                        class="absolute top-2.5 right-2.5 rounded-md p-1 text-muted-foreground transition hover:bg-muted hover:text-foreground"
                        aria-label="ປິດ"
                        @click="closeToastModal"
                    >
                        <X class="h-3.5 w-3.5" />
                    </button>

                    <!-- Compact Icon Badge -->
                    <div
                        class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full"
                        :class="{
                            'bg-emerald-100 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400':
                                toastModalState.type === 'success',
                            'bg-red-100 text-red-600 dark:bg-red-950/60 dark:text-red-400':
                                toastModalState.type === 'error',
                            'bg-amber-100 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400':
                                toastModalState.type === 'warning',
                            'bg-blue-100 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400':
                                toastModalState.type === 'info',
                        }"
                    >
                        <CircleCheck
                            v-if="toastModalState.type === 'success'"
                            class="h-4.5 w-4.5"
                        />
                        <OctagonX
                            v-else-if="toastModalState.type === 'error'"
                            class="h-4.5 w-4.5"
                        />
                        <TriangleAlert
                            v-else-if="toastModalState.type === 'warning'"
                            class="h-4.5 w-4.5"
                        />
                        <Info v-else class="h-4.5 w-4.5" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold leading-snug text-foreground">
                            {{ toastModalState.title }}
                        </p>
                        <p
                            v-if="toastModalState.message"
                            class="mt-0.5 text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ toastModalState.message }}
                        </p>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
