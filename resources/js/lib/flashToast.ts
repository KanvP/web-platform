import { router } from '@inertiajs/vue3';
import { showToastModal } from '@/lib/toastModal';
import type { FlashToast } from '@/types/ui';

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as
            | (FlashToast & { title?: string })
            | undefined;

        if (!data) {
            return;
        }

        showToastModal(data.type, data.message, data.title);
    });
}
