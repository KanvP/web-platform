<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    Check,
    CheckCircle2,
    Clock,
    Copy,
    FileText,
    Home,
    MapPin,
    Paperclip,
    Search,
    Send,
    Upload,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { useI18n } from '@/lib/i18n';
import { collectFieldErrors } from '@/lib/url';

interface TrackedReport {
    reference_code: string;
    category: string;
    priority: string;
    status: string;
    title: string;
    location: string | null;
    admin_note: string | null;
    created_at: string | null;
    resolved_at: string | null;
    attachments: Array<{
        id: number;
        file_name: string;
        size: number;
    }>;
}

interface IncidentCategoryOption {
    slug: string;
    name: string;
    color: string;
}

const props = defineProps<{
    categories: IncidentCategoryOption[];
    refQuery?: string;
    trackedReport?: TrackedReport | null;
    submittedRef?: string | null;
}>();

const page = usePage();
const { t } = useI18n();
const site = computed(() => page.props.site);

const trackInput = ref(props.refQuery ?? '');
const copiedRef = ref(false);
const isDragging = ref(false);
let copyTimer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => props.refQuery,
    (val) => {
        trackInput.value = val ?? '';
    },
);

onBeforeUnmount(() => {
    if (copyTimer) {
        clearTimeout(copyTimer);
    }
});

const form = useForm({
    category: props.categories[0]?.slug ?? 'general',
    priority: 'normal',
    title: '',
    location: '',
    description: '',
    reporter_name: '',
    reporter_phone: '',
    reporter_email: '',
    attachments: [] as File[],
});

const priorities = computed(() => [
    { value: 'low', label: t('reportPriorityLow') },
    { value: 'normal', label: t('reportPriorityNormal') },
    { value: 'high', label: t('reportPriorityHigh') },
    { value: 'urgent', label: t('reportPriorityUrgent') },
]);

function statusLabel(status: string): string {
    switch (status) {
        case 'in_progress':
            return t('reportStatusInProgress');
        case 'resolved':
            return t('reportStatusResolved');
        case 'rejected':
            return t('reportStatusRejected');
        default:
            return t('reportStatusPending');
    }
}

function statusClass(status: string): string {
    switch (status) {
        case 'in_progress':
            return 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300';
        case 'resolved':
            return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300';
        case 'rejected':
            return 'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300';
        default:
            return 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
    }
}

function categoryLabel(code: string): string {
    return props.categories.find((c) => c.slug === code)?.name ?? code;
}

function formatBytes(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function addFiles(files: FileList | File[]): void {
    const incoming = Array.from(files);
    const merged = [...form.attachments, ...incoming].slice(0, 5);
    form.attachments = merged;
}

function onFileSelect(event: Event): void {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files.length > 0) {
        addFiles(target.files);
        target.value = '';
    }
}

function onDrop(event: DragEvent): void {
    isDragging.value = false;
    if (event.dataTransfer?.files && event.dataTransfer.files.length > 0) {
        addFiles(event.dataTransfer.files);
    }
}

function removeFile(index: number): void {
    form.attachments.splice(index, 1);
}

function submitReport(): void {
    form.post('/report', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
        },
    });
}

function searchTracking(): void {
    const code = trackInput.value.trim().toUpperCase();
    router.get('/report', code ? { ref: code } : {}, {
        preserveScroll: true,
        preserveState: true,
    });
}

const attachmentsError = computed(() =>
    collectFieldErrors(form.errors, 'attachments'),
);

async function copyReference(code: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(code);
        copiedRef.value = true;
        if (copyTimer) {
            clearTimeout(copyTimer);
        }
        copyTimer = setTimeout(() => {
            copiedRef.value = false;
            copyTimer = null;
        }, 2000);
    } catch {
        // ignore
    }
}
</script>

<template>
    <Head :title="`${t('reportIssue')} - ${site.name}`" />

    <div class="space-y-6">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-1.5 text-sm text-muted-foreground">
            <Link href="/" class="inline-flex items-center gap-1 hover:text-foreground">
                <Home class="h-3.5 w-3.5" />
                {{ t('home') }}
            </Link>
            <span>/</span>
            <span class="font-semibold text-foreground">{{ t('reportIssue') }}</span>
        </nav>

        <!-- Page Header -->
        <header
            class="rounded-2xl border border-border bg-card p-6 shadow-xs"
            style="border-top-width: 4px; border-top-color: var(--site-primary, #C8102E)"
        >
            <div class="flex items-start gap-3.5">
                <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-white shadow-xs"
                    style="background-color: var(--site-primary, #C8102E)"
                >
                    <AlertCircle class="h-6 w-6" />
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-foreground sm:text-3xl">
                        {{ t('reportIssue') }}
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ t('reportSubtitle') }}
                    </p>
                </div>
            </div>
        </header>

        <!-- Submitted Success Banner -->
        <div
            v-if="submittedRef"
            class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-emerald-500/40 bg-emerald-50 p-4 text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200"
        >
            <div class="flex items-start gap-3">
                <CheckCircle2 class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                <div class="text-sm">
                    <p class="font-bold">{{ t('reportSuccessTitle') }}</p>
                    <p class="mt-0.5">
                        {{ t('reportSuccessHint') }}
                        <span class="ml-1 rounded bg-emerald-600/15 px-2 py-0.5 font-mono font-bold">
                            {{ submittedRef }}
                        </span>
                    </p>
                </div>
            </div>
            <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-600/30 bg-white px-3 py-1.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100 dark:bg-emerald-900/50 dark:text-emerald-100"
                @click="copyReference(submittedRef)"
            >
                <Check v-if="copiedRef" class="h-3.5 w-3.5" />
                <Copy v-else class="h-3.5 w-3.5" />
                {{ copiedRef ? t('reportCopiedRef') : t('reportCopyRef') }}
            </button>
        </div>

        <div class="grid gap-8 lg:grid-cols-12">
            <!-- Left: Report Form -->
            <form
                class="space-y-5 rounded-2xl border border-border bg-card p-6 shadow-xs lg:col-span-8"
                @submit.prevent="submitReport"
            >
                <h2 class="border-b border-border pb-3 text-lg font-bold">
                    {{ t('reportFormTitle') }}
                </h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="rep-cat" class="text-sm font-medium">
                            {{ t('reportCategory') }}
                        </label>
                        <select
                            id="rep-cat"
                            v-model="form.category"
                            class="h-10 w-full rounded-lg border border-input bg-background px-3 text-sm"
                        >
                            <option
                                v-for="cat in categories"
                                :key="cat.slug"
                                :value="cat.slug"
                            >
                                {{ cat.name }}
                            </option>
                        </select>
                        <InputError :message="form.errors.category" />
                    </div>

                    <div class="space-y-1.5">
                        <label for="rep-priority" class="text-sm font-medium">
                            {{ t('reportPriority') }}
                        </label>
                        <select
                            id="rep-priority"
                            v-model="form.priority"
                            class="h-10 w-full rounded-lg border border-input bg-background px-3 text-sm"
                        >
                            <option
                                v-for="p in priorities"
                                :key="p.value"
                                :value="p.value"
                            >
                                {{ p.label }}
                            </option>
                        </select>
                        <InputError :message="form.errors.priority" />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="rep-title" class="text-sm font-medium">
                        {{ t('reportTitleLabel') }}
                    </label>
                    <input
                        id="rep-title"
                        v-model="form.title"
                        type="text"
                        required
                        :placeholder="t('reportTitlePlaceholder')"
                        class="h-10 w-full rounded-lg border border-input bg-background px-3 text-sm outline-none focus:border-[var(--site-primary,#C8102E)]"
                    />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="space-y-1.5">
                    <label for="rep-location" class="text-sm font-medium">
                        {{ t('reportLocationLabel') }}
                    </label>
                    <div class="relative">
                        <MapPin class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <input
                            id="rep-location"
                            v-model="form.location"
                            type="text"
                            :placeholder="t('reportLocationPlaceholder')"
                            class="h-10 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-sm outline-none focus:border-[var(--site-primary,#C8102E)]"
                        />
                    </div>
                    <InputError :message="form.errors.location" />
                </div>

                <div class="space-y-1.5">
                    <label for="rep-desc" class="text-sm font-medium">
                        {{ t('reportDescLabel') }}
                    </label>
                    <textarea
                        id="rep-desc"
                        v-model="form.description"
                        rows="5"
                        required
                        :placeholder="t('reportDescPlaceholder')"
                        class="w-full rounded-lg border border-input bg-background px-3 py-2 text-sm outline-none focus:border-[var(--site-primary,#C8102E)]"
                    />
                    <InputError :message="form.errors.description" />
                </div>

                <!-- Optional File Attachments -->
                <div class="space-y-2">
                    <label class="flex items-center gap-1.5 text-sm font-medium">
                        <Paperclip class="h-4 w-4 text-muted-foreground" />
                        <span>{{ t('reportAttachmentsLabel') }}</span>
                    </label>

                    <div
                        class="flex flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed p-5 text-center transition"
                        :class="
                            isDragging
                                ? 'border-[var(--site-primary,#C8102E)] bg-muted/60'
                                : 'border-border bg-muted/20 hover:bg-muted/40'
                        "
                        @dragover.prevent="isDragging = true"
                        @dragleave.prevent="isDragging = false"
                        @drop.prevent="onDrop"
                    >
                        <Upload class="h-6 w-6 text-muted-foreground" />
                        <p class="text-xs text-muted-foreground">
                            {{ t('reportDropHint') }}
                        </p>
                        <label
                            class="mt-1 inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-input bg-background px-3.5 py-1.5 text-xs font-semibold shadow-xs transition hover:bg-muted"
                        >
                            <Paperclip class="h-3.5 w-3.5" />
                            {{ t('reportSelectFiles') }}
                            <input
                                type="file"
                                multiple
                                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.zip"
                                class="hidden"
                                @change="onFileSelect"
                            />
                        </label>
                    </div>

                    <ul
                        v-if="form.attachments.length > 0"
                        class="space-y-1.5 pt-1"
                    >
                        <li
                            v-for="(file, idx) in form.attachments"
                            :key="`${file.name}-${idx}`"
                            class="flex items-center justify-between gap-2 rounded-lg border border-border bg-muted/30 px-3 py-2 text-xs"
                        >
                            <div class="flex min-w-0 items-center gap-2">
                                <FileText class="h-4 w-4 shrink-0 text-[var(--site-primary,#C8102E)]" />
                                <span class="truncate font-medium">{{ file.name }}</span>
                                <span class="shrink-0 text-muted-foreground">
                                    ({{ formatBytes(file.size) }})
                                </span>
                            </div>
                            <button
                                type="button"
                                class="rounded p-1 text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                :title="t('reportRemoveFile')"
                                @click="removeFile(idx)"
                            >
                                <X class="h-3.5 w-3.5" />
                            </button>
                        </li>
                    </ul>
                    <InputError :message="attachmentsError" />
                </div>

                <!-- Reporter Info -->
                <div class="space-y-3 border-t border-border pt-4">
                    <h3 class="text-sm font-bold text-foreground">
                        {{ t('reportReporterHeading') }}
                    </h3>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="space-y-1.5">
                            <label for="rep-name" class="text-sm font-medium">
                                {{ t('reportReporterName') }}
                            </label>
                            <input
                                id="rep-name"
                                v-model="form.reporter_name"
                                type="text"
                                required
                                :placeholder="t('reportReporterNamePlaceholder')"
                                class="h-10 w-full rounded-lg border border-input bg-background px-3 text-sm outline-none focus:border-[var(--site-primary,#C8102E)]"
                            />
                            <InputError :message="form.errors.reporter_name" />
                        </div>

                        <div class="space-y-1.5">
                            <label for="rep-phone" class="text-sm font-medium">
                                {{ t('reportReporterPhone') }}
                            </label>
                            <input
                                id="rep-phone"
                                v-model="form.reporter_phone"
                                type="tel"
                                placeholder="020 XXXX XXXX"
                                class="h-10 w-full rounded-lg border border-input bg-background px-3 text-sm outline-none focus:border-[var(--site-primary,#C8102E)]"
                            />
                            <InputError :message="form.errors.reporter_phone" />
                        </div>

                        <div class="space-y-1.5">
                            <label for="rep-email" class="text-sm font-medium">
                                {{ t('reportReporterEmail') }}
                            </label>
                            <input
                                id="rep-email"
                                v-model="form.reporter_email"
                                type="email"
                                placeholder="example@mail.la"
                                class="h-10 w-full rounded-lg border border-input bg-background px-3 text-sm outline-none focus:border-[var(--site-primary,#C8102E)]"
                            />
                            <InputError :message="form.errors.reporter_email" />
                        </div>
                    </div>
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex items-center gap-2 rounded-xl px-6 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:opacity-90 disabled:opacity-60"
                        style="background-color: var(--site-primary, #C8102E)"
                    >
                        <Send class="h-4 w-4" />
                        {{ form.processing ? t('reportSubmitting') : t('reportSubmit') }}
                    </button>
                </div>
            </form>

            <!-- Right: Track Status by Reference Code -->
            <aside class="space-y-5 lg:col-span-4">
                <div class="rounded-2xl border border-border bg-card p-5 shadow-xs">
                    <h2 class="text-base font-bold text-foreground">
                        {{ t('reportTrackTitle') }}
                    </h2>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ t('reportTrackHint') }}
                    </p>

                    <form
                        class="mt-3 flex gap-2"
                        @submit.prevent="searchTracking"
                    >
                        <input
                            v-model="trackInput"
                            type="text"
                            placeholder="INC-..."
                            class="h-9 flex-1 rounded-lg border border-input bg-background px-3 font-mono text-xs uppercase outline-none focus:border-[var(--site-primary,#C8102E)]"
                        />
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold text-white transition hover:opacity-90"
                            style="background-color: var(--site-primary, #C8102E)"
                        >
                            <Search class="h-3.5 w-3.5" />
                            {{ t('reportTrackButton') }}
                        </button>
                    </form>

                    <!-- Tracked Report Result -->
                    <div
                        v-if="trackedReport"
                        class="mt-4 space-y-3 rounded-xl border border-border bg-muted/30 p-4 text-sm"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold text-foreground">
                                {{ trackedReport.reference_code }}
                            </span>
                            <span
                                class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                :class="statusClass(trackedReport.status)"
                            >
                                {{ statusLabel(trackedReport.status) }}
                            </span>
                        </div>

                        <p class="font-semibold text-foreground">
                            {{ trackedReport.title }}
                        </p>

                        <div class="space-y-1 text-xs text-muted-foreground">
                            <p>{{ t('reportTrackCategory') }} {{ categoryLabel(trackedReport.category) }}</p>
                            <p v-if="trackedReport.location">
                                {{ t('reportTrackLocation') }} {{ trackedReport.location }}
                            </p>
                            <p class="inline-flex items-center gap-1">
                                <Clock class="h-3 w-3" />
                                {{ t('reportTrackSubmittedAt') }} {{ trackedReport.created_at }}
                            </p>
                            <p v-if="trackedReport.resolved_at">
                                {{ t('reportTrackResolvedAt') }} {{ trackedReport.resolved_at }}
                            </p>
                        </div>

                        <div
                            v-if="trackedReport.attachments.length > 0"
                            class="border-t border-border pt-2 text-xs"
                        >
                            <p class="font-medium text-muted-foreground">
                                {{ t('attachments') }} ({{ trackedReport.attachments.length }} {{ t('reportTrackFiles') }}):
                            </p>
                            <ul class="mt-1 space-y-1">
                                <li
                                    v-for="file in trackedReport.attachments"
                                    :key="file.id"
                                    class="flex items-center gap-1.5 text-muted-foreground"
                                >
                                    <Paperclip class="h-3 w-3 shrink-0" />
                                    <span class="truncate">{{ file.file_name }}</span>
                                </li>
                            </ul>
                        </div>

                        <div
                            v-if="trackedReport.admin_note"
                            class="rounded-lg border border-border bg-background p-3 text-xs"
                        >
                            <p class="font-bold text-foreground">{{ t('reportTrackAdminNote') }}</p>
                            <p class="mt-1 whitespace-pre-line text-muted-foreground">
                                {{ trackedReport.admin_note }}
                            </p>
                        </div>
                    </div>

                    <p
                        v-else-if="refQuery"
                        class="mt-4 rounded-lg border border-dashed border-border p-3 text-center text-xs text-muted-foreground"
                    >
                        {{ t('reportTrackNotFound') }} "{{ refQuery }}".
                    </p>
                </div>
            </aside>
        </div>
    </div>
</template>
