<script setup lang="ts">
import { ChevronLeft, ChevronRight, Images, X } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from '@/lib/i18n';
import type { PostImage } from '@/types';

const props = defineProps<{
    images: PostImage[];
}>();

const { t } = useI18n();

const lightboxIndex = ref<number | null>(null);

const count = computed(() => props.images.length);
const extraCount = computed(() => Math.max(0, props.images.length - 5));
const activeImage = computed(() =>
    lightboxIndex.value !== null ? props.images[lightboxIndex.value] ?? null : null,
);

function openLightbox(index: number): void {
    lightboxIndex.value = index;
    document.body.style.overflow = 'hidden';
}

function closeLightbox(): void {
    lightboxIndex.value = null;
    document.body.style.overflow = '';
}

function prev(): void {
    if (lightboxIndex.value === null || count.value === 0) return;
    lightboxIndex.value = (lightboxIndex.value - 1 + count.value) % count.value;
}

function next(): void {
    if (lightboxIndex.value === null || count.value === 0) return;
    lightboxIndex.value = (lightboxIndex.value + 1) % count.value;
}

function onKeydown(event: KeyboardEvent): void {
    if (lightboxIndex.value === null) return;
    if (event.key === 'Escape') {
        closeLightbox();
    } else if (event.key === 'ArrowLeft') {
        prev();
    } else if (event.key === 'ArrowRight') {
        next();
    }
}

watch(
    () => props.images,
    () => {
        if (lightboxIndex.value !== null) {
            closeLightbox();
        }
    },
);

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    if (lightboxIndex.value !== null) {
        document.body.style.overflow = '';
    }
});
</script>

<template>
    <section v-if="count > 0" class="mt-8 space-y-3">
        <div class="flex items-center justify-between">
            <h3 class="flex items-center gap-2 text-base font-bold text-foreground">
                <Images class="h-4 w-4 text-[var(--site-primary,#C8102E)]" />
                {{ t('galleryTitle') }} ({{ count }} {{ t('photosUnit') }})
            </h3>
            <button
                type="button"
                class="text-xs font-medium text-[var(--site-primary,#C8102E)] hover:underline"
                @click="openLightbox(0)"
            >
                {{ t('viewAllPhotos') }}
            </button>
        </div>

        <!-- 1 Photo -->
        <div
            v-if="count === 1"
            class="overflow-hidden rounded-xl border border-border bg-muted"
        >
            <button
                type="button"
                class="group relative block w-full overflow-hidden text-left"
                @click="openLightbox(0)"
            >
                <img
                    :src="images[0].url"
                    :alt="images[0].caption || t('galleryTitle')"
                    loading="lazy"
                    decoding="async"
                    class="max-h-[480px] w-full object-cover transition duration-300 group-hover:scale-[1.02]"
                />
                <p
                    v-if="images[0].caption"
                    class="bg-card px-4 py-2 text-xs text-muted-foreground"
                >
                    {{ images[0].caption }}
                </p>
            </button>
        </div>

        <!-- 2 Photos -->
        <div
            v-else-if="count === 2"
            class="grid grid-cols-2 gap-1.5 overflow-hidden rounded-xl"
        >
            <button
                v-for="(img, idx) in images"
                :key="img.id"
                type="button"
                class="group relative aspect-4/3 overflow-hidden bg-muted"
                @click="openLightbox(idx)"
            >
                <img
                    :src="img.url"
                    :alt="img.caption || `${t('galleryTitle')} ${idx + 1}`"
                    loading="lazy"
                    decoding="async"
                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                />
            </button>
        </div>

        <!-- 3 Photos (1 big top + 2 bottom) -->
        <div
            v-else-if="count === 3"
            class="grid grid-cols-2 gap-1.5 overflow-hidden rounded-xl"
        >
            <button
                type="button"
                class="group relative col-span-2 aspect-16/9 overflow-hidden bg-muted"
                @click="openLightbox(0)"
            >
                <img
                    :src="images[0].url"
                    :alt="images[0].caption || `${t('galleryTitle')} 1`"
                    loading="lazy"
                    decoding="async"
                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                />
            </button>
            <button
                v-for="(img, idx) in images.slice(1, 3)"
                :key="img.id"
                type="button"
                class="group relative aspect-4/3 overflow-hidden bg-muted"
                @click="openLightbox(idx + 1)"
            >
                <img
                    :src="img.url"
                    :alt="img.caption || `${t('galleryTitle')} ${idx + 2}`"
                    loading="lazy"
                    decoding="async"
                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                />
            </button>
        </div>

        <!-- 4 Photos (2x2) -->
        <div
            v-else-if="count === 4"
            class="grid grid-cols-2 gap-1.5 overflow-hidden rounded-xl"
        >
            <button
                v-for="(img, idx) in images"
                :key="img.id"
                type="button"
                class="group relative aspect-4/3 overflow-hidden bg-muted"
                @click="openLightbox(idx)"
            >
                <img
                    :src="img.url"
                    :alt="img.caption || `${t('galleryTitle')} ${idx + 1}`"
                    loading="lazy"
                    decoding="async"
                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                />
            </button>
        </div>

        <!-- 5+ Photos (Facebook Classic: 2 Top + 3 Bottom with +N overlay) -->
        <div v-else class="space-y-1.5 overflow-hidden rounded-xl">
            <div class="grid grid-cols-2 gap-1.5">
                <button
                    v-for="(img, idx) in images.slice(0, 2)"
                    :key="img.id"
                    type="button"
                    class="group relative aspect-4/3 overflow-hidden bg-muted"
                    @click="openLightbox(idx)"
                >
                    <img
                        :src="img.url"
                        :alt="img.caption || `ພາບກິດຈະກຳ ${idx + 1}`"
                        class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                    />
                </button>
            </div>
            <div class="grid grid-cols-3 gap-1.5">
                <button
                    v-for="(img, idx) in images.slice(2, 5)"
                    :key="img.id"
                    type="button"
                    class="group relative aspect-square overflow-hidden bg-muted"
                    @click="openLightbox(idx + 2)"
                >
                    <img
                        :src="img.url"
                        :alt="img.caption || `${t('galleryTitle')} ${idx + 3}`"
                        loading="lazy"
                        decoding="async"
                        class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                    />
                    <div
                        v-if="idx === 2 && extraCount > 0"
                        class="absolute inset-0 flex items-center justify-center bg-black/60 text-2xl font-bold text-white backdrop-blur-[1px] transition group-hover:bg-black/70 sm:text-3xl"
                    >
                        +{{ extraCount }}
                    </div>
                </button>
            </div>
        </div>

        <!-- Fullscreen Lightbox Modal -->
        <Teleport to="body">
            <div
                v-if="activeImage !== null && lightboxIndex !== null"
                class="fixed inset-0 z-100 flex flex-col bg-black/95 text-white"
                role="dialog"
                aria-modal="true"
                @click.self="closeLightbox"
            >
                <!-- Top Bar -->
                <div
                    class="flex items-center justify-between px-4 py-3 text-sm"
                >
                    <span class="font-medium text-white/80">
                        {{ t('photoIndex') }} {{ lightboxIndex + 1 }} / {{ count }}
                    </span>
                    <button
                        type="button"
                        class="rounded-full bg-white/10 p-2 text-white transition hover:bg-white/20"
                        :aria-label="t('close')"
                        @click="closeLightbox"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <!-- Main Image Area -->
                <div
                    class="relative flex flex-1 items-center justify-center overflow-hidden px-12 py-2"
                    @click.self="closeLightbox"
                >
                    <button
                        v-if="count > 1"
                        type="button"
                        class="absolute left-3 z-10 rounded-full bg-white/15 p-2.5 text-white transition hover:bg-white/30 sm:left-5"
                        :aria-label="t('prevPhoto')"
                        @click.stop="prev"
                    >
                        <ChevronLeft class="h-6 w-6" />
                    </button>

                    <img
                        :src="activeImage.url"
                        :alt="activeImage.caption || t('galleryTitle')"
                        class="max-h-[75vh] max-w-full rounded-lg object-contain shadow-2xl"
                    />

                    <button
                        v-if="count > 1"
                        type="button"
                        class="absolute right-3 z-10 rounded-full bg-white/15 p-2.5 text-white transition hover:bg-white/30 sm:right-5"
                        :aria-label="t('nextPhoto')"
                        @click.stop="next"
                    >
                        <ChevronRight class="h-6 w-6" />
                    </button>
                </div>

                <!-- Caption & Thumbnail Strip -->
                <div class="space-y-3 bg-black/70 px-4 py-3">
                    <p
                        v-if="activeImage.caption"
                        class="mx-auto max-w-3xl text-center text-sm text-white/90"
                    >
                        {{ activeImage.caption }}
                    </p>

                    <div
                        v-if="count > 1"
                        class="flex items-center justify-center gap-2 overflow-x-auto pb-1"
                    >
                        <button
                            v-for="(img, idx) in images"
                            :key="img.id"
                            type="button"
                            class="h-12 w-16 shrink-0 overflow-hidden rounded-md border-2 transition"
                            :class="
                                idx === lightboxIndex
                                    ? 'border-white opacity-100'
                                    : 'border-transparent opacity-50 hover:opacity-80'
                            "
                            @click="lightboxIndex = idx"
                        >
                            <img
                                :src="img.url"
                                :alt="img.caption || `Thumbnail ${idx + 1}`"
                                loading="lazy"
                                decoding="async"
                                class="h-full w-full object-cover"
                            />
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </section>
</template>
