import { reactive } from 'vue';
import type { FlashToast } from '@/types/ui';

export interface ToastModalState {
    open: boolean;
    type: FlashToast['type'];
    title: string;
    message: string;
}

type ToastLocale = 'lo' | 'en' | 'zh' | 'vi';

const defaultTitles: Record<ToastLocale, Record<FlashToast['type'], string>> = {
    lo: {
        success: 'ດຳເນີນການສຳເລັດ',
        error: 'ເກີດຂໍ້ຜິດພາດ',
        warning: 'ແຈ້ງເຕືອນ',
        info: 'ຂໍ້ມູນລະບົບ',
    },
    en: {
        success: 'Success',
        error: 'Error',
        warning: 'Warning',
        info: 'Information',
    },
    zh: {
        success: '操作成功',
        error: '发生错误',
        warning: '提示',
        info: '系统消息',
    },
    vi: {
        success: 'Thành công',
        error: 'Đã xảy ra lỗi',
        warning: 'Cảnh báo',
        info: 'Thông báo',
    },
};

function currentLocale(): ToastLocale {
    const lang = document.documentElement.lang;
    if (lang === 'en' || lang === 'zh' || lang === 'vi' || lang === 'lo') {
        return lang;
    }
    return 'lo';
}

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

    const locale = currentLocale();
    toastModalState.type = type;
    toastModalState.title =
        title || defaultTitles[locale]?.[type] || defaultTitles.lo.warning;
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
