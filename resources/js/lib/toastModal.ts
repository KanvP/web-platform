import { reactive } from 'vue';
import type { FlashToast } from '@/types/ui';

export interface ToastModalState {
    open: boolean;
    type: FlashToast['type'];
    title: string;
    message: string;
}

const defaultTitles: Record<FlashToast['type'], string> = {
    success: 'ດຳເນີນການສຳເລັດ',
    error: 'ເກີດຂໍ້ຜິດພາດ',
    warning: 'ແຈ້ງເຕືອນ',
    info: 'ຂໍ້ມູນລະບົບ',
};

let autoCloseTimer: ReturnType<typeof setTimeout> | null = null;

export const toastModalState = reactive<ToastModalState>({
    open: false,
    type: 'success',
    title: '',
    message: '',
});

export function showToastModal(
    type: FlashToast['type'],
    message: string,
    title?: string,
): void {
    if (autoCloseTimer) {
        clearTimeout(autoCloseTimer);
        autoCloseTimer = null;
    }

    toastModalState.type = type;
    toastModalState.title = title || defaultTitles[type] || 'ແຈ້ງເຕືອນ';
    toastModalState.message = message;
    toastModalState.open = true;

    if (type === 'success' || type === 'info') {
        autoCloseTimer = setTimeout(() => {
            closeToastModal();
        }, 2800);
    }
}

export function closeToastModal(): void {
    if (autoCloseTimer) {
        clearTimeout(autoCloseTimer);
        autoCloseTimer = null;
    }
    toastModalState.open = false;
}
