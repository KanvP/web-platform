import { reactive } from 'vue';

export interface ConfirmOptions {
    title?: string;
    description: string;
    confirmText?: string;
    cancelText?: string;
}

export const confirmState = reactive({
    open: false,
    title: 'ຢືນຢັນການລຶບ',
    description: '',
    confirmText: 'ຢືນຢັນການລຶບ',
    cancelText: 'ຍົກເລີກ',
});

let resolver: ((value: boolean) => void) | null = null;

export function confirmDelete(options: ConfirmOptions): Promise<boolean> {
    if (resolver) {
        resolver(false);
        resolver = null;
    }

    confirmState.title = options.title ?? 'ຢືນຢັນການລຶບ';
    confirmState.description = options.description;
    confirmState.confirmText = options.confirmText ?? 'ຢືນຢັນການລຶບ';
    confirmState.cancelText = options.cancelText ?? 'ຍົກເລີກ';
    confirmState.open = true;

    return new Promise<boolean>((resolve) => {
        resolver = resolve;
    });
}

export function resolveConfirm(result: boolean): void {
    confirmState.open = false;
    if (resolver) {
        const fn = resolver;
        resolver = null;
        fn(result);
    }
}
