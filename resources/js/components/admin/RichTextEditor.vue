<script setup lang="ts">
import {
    Bold,
    Heading2,
    Heading3,
    Italic,
    Link as LinkIcon,
    List,
    ListOrdered,
    Quote,
    Redo,
    Underline as UnderlineIcon,
    Undo,
    Unlink,
} from '@lucide/vue';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { normalizeEditorLink } from '@/lib/url';

const props = defineProps<{
    modelValue: string;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const linkDialogOpen = ref(false);
const linkUrl = ref('');
const linkText = ref('');
const linkError = ref('');
const linkNewTab = ref(true);
const isEditingExistingLink = ref(false);

const editor = useEditor({
    content: props.modelValue || '',
    extensions: [
        StarterKit.configure({
            link: {
                openOnClick: false,
                HTMLAttributes: {
                    rel: 'noopener noreferrer',
                },
            },
        }),
    ],
    editorProps: {
        attributes: {
            class: 'article-content min-h-[300px] px-4 py-3 outline-none focus:outline-none',
        },
    },
    onUpdate: ({ editor: instance }) => {
        emit('update:modelValue', instance.getHTML());
    },
});

watch(
    () => props.modelValue,
    (value) => {
        if (editor.value && editor.value.getHTML() !== value) {
            editor.value.commands.setContent(value || '', {
                emitUpdate: false,
            });
        }
    },
);

onBeforeUnmount(() => {
    editor.value?.destroy();
});

function openLinkDialog(): void {
    if (!editor.value) return;

    const attrs = editor.value.getAttributes('link');
    const previousUrl = (attrs.href as string | undefined) ?? '';
    const { from, to } = editor.value.state.selection;
    const selectedText = editor.value.state.doc.textBetween(from, to, ' ');

    isEditingExistingLink.value = editor.value.isActive('link');
    linkUrl.value = previousUrl;
    linkText.value = selectedText;
    linkError.value = '';
    linkNewTab.value = attrs.target ? attrs.target === '_blank' : true;
    linkDialogOpen.value = true;
}

function saveLink(): void {
    if (!editor.value) return;

    const normalized = normalizeEditorLink(linkUrl.value);
    if (normalized === '') {
        removeLink();
        return;
    }

    if (normalized === null) {
        linkError.value =
            'URL ບໍ່ຖືກຕ້ອງ (ຕ້ອງເປັນ https://, http://, mailto:, tel:, / ຫຼື #).';
        return;
    }

    linkError.value = '';
    const url = normalized;
    const target = linkNewTab.value ? '_blank' : null;
    const rel = linkNewTab.value ? 'noopener noreferrer' : null;
    const { from, to } = editor.value.state.selection;
    const hasSelection = from !== to;
    const text = linkText.value.trim();

    if (!hasSelection && !isEditingExistingLink.value) {
        const display = text || url;
        editor.value
            .chain()
            .focus()
            .insertContent({
                type: 'text',
                text: display,
                marks: [
                    {
                        type: 'link',
                        attrs: {
                            href: url,
                            target,
                            rel,
                        },
                    },
                ],
            })
            .run();
    } else {
        editor.value
            .chain()
            .focus()
            .extendMarkRange('link')
            .setLink({ href: url, target })
            .run();
    }

    linkDialogOpen.value = false;
}

function removeLink(): void {
    if (!editor.value) return;
    editor.value.chain().focus().extendMarkRange('link').unsetLink().run();
    linkDialogOpen.value = false;
}

function btnClass(active: boolean): string {
    return active
        ? 'rounded p-1.5 bg-primary text-primary-foreground transition'
        : 'rounded p-1.5 text-muted-foreground hover:bg-muted hover:text-foreground transition';
}
</script>

<template>
    <div
        class="overflow-hidden rounded-md border border-input bg-background focus-within:ring-2 focus-within:ring-ring"
    >
        <!-- Toolbar -->
        <div
            v-if="editor"
            class="flex flex-wrap items-center gap-1 border-b border-border bg-muted/40 px-2 py-1.5"
        >
            <button
                type="button"
                title="ຕົວໜາ"
                :class="btnClass(editor.isActive('bold'))"
                @click="editor.chain().focus().toggleBold().run()"
            >
                <Bold class="h-4 w-4" />
            </button>
            <button
                type="button"
                title="ຕົວອຽງ"
                :class="btnClass(editor.isActive('italic'))"
                @click="editor.chain().focus().toggleItalic().run()"
            >
                <Italic class="h-4 w-4" />
            </button>
            <button
                type="button"
                title="ຂີດກ້ອງ"
                :class="btnClass(editor.isActive('underline'))"
                @click="editor.chain().focus().toggleUnderline().run()"
            >
                <UnderlineIcon class="h-4 w-4" />
            </button>

            <span class="mx-1 h-4 w-px bg-border" />

            <button
                type="button"
                title="ຫົວຂໍ້ໃຫຍ່ (H2)"
                :class="btnClass(editor.isActive('heading', { level: 2 }))"
                @click="editor.chain().focus().toggleHeading({ level: 2 }).run()"
            >
                <Heading2 class="h-4 w-4" />
            </button>
            <button
                type="button"
                title="ຫົວຂໍ້ຍ່ອຍ (H3)"
                :class="btnClass(editor.isActive('heading', { level: 3 }))"
                @click="editor.chain().focus().toggleHeading({ level: 3 }).run()"
            >
                <Heading3 class="h-4 w-4" />
            </button>

            <span class="mx-1 h-4 w-px bg-border" />

            <button
                type="button"
                title="ລາຍການແບບຈຸດ"
                :class="btnClass(editor.isActive('bulletList'))"
                @click="editor.chain().focus().toggleBulletList().run()"
            >
                <List class="h-4 w-4" />
            </button>
            <button
                type="button"
                title="ລາຍການແບບຕົວເລກ"
                :class="btnClass(editor.isActive('orderedList'))"
                @click="editor.chain().focus().toggleOrderedList().run()"
            >
                <ListOrdered class="h-4 w-4" />
            </button>
            <button
                type="button"
                title="ຄຳເວົ້າອ້າງອີງ"
                :class="btnClass(editor.isActive('blockquote'))"
                @click="editor.chain().focus().toggleBlockquote().run()"
            >
                <Quote class="h-4 w-4" />
            </button>

            <span class="mx-1 h-4 w-px bg-border" />

            <button
                type="button"
                title="ແຊກ / ແກ້ໄຂລິ້ງ"
                :class="btnClass(editor.isActive('link'))"
                @click="openLinkDialog"
            >
                <LinkIcon class="h-4 w-4" />
            </button>
            <button
                v-if="editor.isActive('link')"
                type="button"
                title="ລຶບລິ້ງ"
                :class="btnClass(false)"
                @click="removeLink"
            >
                <Unlink class="h-4 w-4" />
            </button>

            <span class="mx-1 h-4 w-px bg-border" />

            <button
                type="button"
                title="ຍ້ອນກັບ"
                :class="btnClass(false)"
                :disabled="!editor.can().undo()"
                @click="editor.chain().focus().undo().run()"
            >
                <Undo class="h-4 w-4" />
            </button>
            <button
                type="button"
                title="ເຮັດຊ້ຳ"
                :class="btnClass(false)"
                :disabled="!editor.can().redo()"
                @click="editor.chain().focus().redo().run()"
            >
                <Redo class="h-4 w-4" />
            </button>
        </div>

        <EditorContent :editor="editor" />
    </div>

    <!-- Insert / Edit Link Dialog -->
    <Dialog v-model:open="linkDialogOpen">
        <DialogContent class="max-w-lg">
            <DialogHeader>
                <DialogTitle>
                    {{ isEditingExistingLink ? 'ແກ້ໄຂລິ້ງ' : 'ແຊກລິ້ງໃນບົດຄວາມ' }}
                </DialogTitle>
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="saveLink">
                <div class="space-y-2">
                    <Label for="editor-link-url">URL ປາຍທາງ *</Label>
                    <Input
                        id="editor-link-url"
                        v-model="linkUrl"
                        placeholder="https://example.gov.la ຫຼື /news/..."
                        required
                    />
                    <p v-if="linkError" class="text-xs text-destructive">
                        {{ linkError }}
                    </p>
                </div>

                <div v-if="!isEditingExistingLink" class="space-y-2">
                    <Label for="editor-link-text">
                        ຂໍ້ຄວາມທີ່ສະແດງ (ບໍ່ບັງຄັບ)
                    </Label>
                    <Input
                        id="editor-link-text"
                        v-model="linkText"
                        placeholder="ເຊັ່ນ: ອ່ານລາຍລະອຽດເພີ່ມເຕີມ"
                    />
                </div>

                <label class="flex cursor-pointer items-center gap-2 text-sm">
                    <input
                        v-model="linkNewTab"
                        type="checkbox"
                        class="h-4 w-4 rounded border-input"
                    />
                    <span>ເປີດລິ້ງໃນແທັບໃໝ່ (New Tab)</span>
                </label>

                <DialogFooter class="flex items-center justify-between gap-2">
                    <Button
                        v-if="isEditingExistingLink"
                        type="button"
                        variant="destructive"
                        @click="removeLink"
                    >
                        <Unlink class="mr-1.5 h-4 w-4" />
                        ລຶບລິ້ງ
                    </Button>
                    <div class="ml-auto flex items-center gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="linkDialogOpen = false"
                        >
                            ຍົກເລີກ
                        </Button>
                        <Button type="submit">
                            <LinkIcon class="mr-1.5 h-4 w-4" />
                            ບັນທຶກລິ້ງ
                        </Button>
                    </div>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
