import { computed, ref, watch, type Ref } from 'vue';
import { showToastModal } from '@/lib/toastModal';
import { getCsrfHeaders } from '@/lib/url';

export interface SortableItem {
    id: number;
    sort_order: number;
}

export function useSortableList<T extends SortableItem>(options: {
    source: () => T[];
    endpoint: string;
    successMessage: string;
    filter?: (item: T) => boolean;
}) {
    const items = ref<T[]>([...options.source()]) as Ref<T[]>;
    const draggingIndex = ref<number | null>(null);
    const dragOverIndex = ref<number | null>(null);
    const savingOrder = ref(false);

    watch(options.source, (next) => {
        items.value = [...next];
    });

    const visibleItems = computed<T[]>(() =>
        options.filter ? items.value.filter(options.filter) : items.value,
    );

    async function persist(reorderedVisible: T[]): Promise<void> {
        const previous = [...items.value];
        const updatedVisible = reorderedVisible.map((item, idx) => ({
            ...item,
            sort_order: idx + 1,
        }));
        items.value = options.filter
            ? [
                  ...items.value.filter((item) => !options.filter!(item)),
                  ...updatedVisible,
              ]
            : updatedVisible;

        savingOrder.value = true;
        try {
            const res = await fetch(options.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    ...getCsrfHeaders(),
                },
                body: JSON.stringify({
                    ids: updatedVisible.map((item) => item.id),
                }),
            });

            if (res.ok) {
                showToastModal('success', options.successMessage);
            } else {
                items.value = previous;
                showToastModal('error', 'ບໍ່ສາມາດບັນທຶກລຳດັບໄດ້.');
            }
        } catch {
            items.value = previous;
            showToastModal('error', 'ເກີດຂໍ້ຜິດພາດໃນການບັນທຶກລຳດັບ.');
        } finally {
            savingOrder.value = false;
        }
    }

    function reorder(fromIndex: number, targetIndex: number): void {
        if (savingOrder.value || fromIndex === targetIndex) return;
        const current = [...visibleItems.value];
        if (targetIndex < 0 || targetIndex >= current.length) return;
        const [moved] = current.splice(fromIndex, 1);
        if (moved) {
            current.splice(targetIndex, 0, moved);
            void persist(current);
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
        if (draggingIndex.value === null || draggingIndex.value === index)
            return;
        dragOverIndex.value = index;
    }

    function onRowDrop(targetIndex: number): void {
        const fromIndex = draggingIndex.value;
        draggingIndex.value = null;
        dragOverIndex.value = null;
        if (fromIndex !== null) reorder(fromIndex, targetIndex);
    }

    function onRowDragEnd(): void {
        draggingIndex.value = null;
        dragOverIndex.value = null;
    }

    function moveItem(index: number, delta: number): void {
        reorder(index, index + delta);
    }

    return {
        items,
        visibleItems,
        draggingIndex,
        dragOverIndex,
        savingOrder,
        onRowDragStart,
        onRowDragOver,
        onRowDrop,
        onRowDragEnd,
        moveItem,
    };
}
