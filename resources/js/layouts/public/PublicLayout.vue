<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    ChevronDown,
    LayoutDashboard,
    Mail,
    MapPin,
    Menu as MenuIcon,
    Phone,
    Search,
    ShieldCheck,
    X,
} from '@lucide/vue';
import {
    computed,
    defineAsyncComponent,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import LocaleFlag from '@/components/LocaleFlag.vue';
import WidgetRenderer from '@/components/public/WidgetRenderer.vue';
import ToastModal from '@/components/ui/ToastModal.vue';
import { useI18n } from '@/lib/i18n';
import { isExternalUrl, safeUrl } from '@/lib/url';

const ChatbotWidget = defineAsyncComponent(
    () => import('@/components/public/ChatbotWidget.vue'),
);

const page = usePage();
const { locale, currentLocaleOption, locales, t, switchLocale } = useI18n();
const site = computed(() => page.props.site);
const headerMenus = computed(() => page.props.headerMenus ?? []);
const footerMenus = computed(() => page.props.footerMenus ?? []);
const footerWidgets = computed(() => page.props.footerWidgets ?? []);
const user = computed(() => page.props.auth?.user);
const canAccessAdmin = computed(
    () => user.value?.role === 'admin' || user.value?.role === 'editor',
);

const mobileOpen = ref(false);
const expandedMobileMenus = ref<number[]>([]);
const searchQuery = ref('');
const headerHidden = ref(false);
const isScrolled = ref(false);
let lastScrollY = 0;
let scrollRafId: number | null = null;

function processScroll(): void {
    scrollRafId = null;
    const currentY = window.scrollY;
    isScrolled.value = currentY > 24;

    if (mobileOpen.value || currentY <= 120) {
        headerHidden.value = false;
        lastScrollY = currentY;
        return;
    }

    const delta = currentY - lastScrollY;
    if (delta > 6) {
        headerHidden.value = true;
        lastScrollY = currentY;
    } else if (delta < -6) {
        headerHidden.value = false;
        lastScrollY = currentY;
    }
}

function handleScroll(): void {
    if (scrollRafId !== null) return;
    scrollRafId = window.requestAnimationFrame(processScroll);
}

function toggleMobileSubmenu(id: number): void {
    const idx = expandedMobileMenus.value.indexOf(id);
    if (idx === -1) {
        expandedMobileMenus.value.push(id);
    } else {
        expandedMobileMenus.value.splice(idx, 1);
    }
}

function handleEscapeKey(event: KeyboardEvent): void {
    if (event.key === 'Escape' && mobileOpen.value) {
        mobileOpen.value = false;
    }
}

watch(mobileOpen, (open) => {
    if (typeof document !== 'undefined') {
        document.body.style.overflow = open ? 'hidden' : '';
    }
});

onMounted(() => {
    lastScrollY = window.scrollY;
    window.addEventListener('keydown', handleEscapeKey);
    window.addEventListener('scroll', handleScroll, { passive: true });
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleEscapeKey);
    window.removeEventListener('scroll', handleScroll);
    if (scrollRafId !== null) {
        window.cancelAnimationFrame(scrollRafId);
        scrollRafId = null;
    }
    if (typeof document !== 'undefined') {
        document.body.style.overflow = '';
    }
});

const themeStyle = computed(() => ({
    '--site-primary': site.value?.primary_color || '#C8102E',
    '--site-accent': site.value?.accent_color || '#F2B705',
}));

const todayLabel = computed(() =>
    new Intl.DateTimeFormat(currentLocaleOption.value.intl, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date()),
);

function submitSearch(): void {
    const q = searchQuery.value.trim();
    router.get('/search', q ? { q } : {});
    mobileOpen.value = false;
}
</script>

<template>
    <div
        class="flex min-h-screen flex-col bg-slate-50 text-foreground dark:bg-background"
        :style="themeStyle"
    >
        <!-- Top Utility Bar -->
        <div class="bg-slate-900 text-xs text-slate-300">
            <div
                class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-2 sm:px-6 lg:px-8"
            >
                <div class="flex flex-wrap items-center gap-4">
                    <span>{{ todayLabel }}</span>
                    <span
                        v-if="site.phone"
                        class="hidden items-center gap-1 sm:inline-flex"
                    >
                        <Phone class="h-3.5 w-3.5 text-[var(--site-accent)]" />
                        {{ site.phone }}
                    </span>
                    <span
                        v-if="site.email"
                        class="hidden items-center gap-1 md:inline-flex"
                    >
                        <Mail class="h-3.5 w-3.5 text-[var(--site-accent)]" />
                        {{ site.email }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <!-- 4-Language Flag Icon Switcher -->
                    <div
                        class="inline-flex items-center gap-1 rounded-lg bg-white/10 p-0.5"
                        aria-label="Language switcher"
                    >
                        <button
                            v-for="opt in locales"
                            :key="opt.code"
                            type="button"
                            class="inline-flex items-center justify-center rounded-md p-1 transition"
                            :class="
                                locale === opt.code
                                    ? 'bg-white shadow-xs ring-1 ring-white/80'
                                    : 'opacity-70 hover:bg-white/15 hover:opacity-100'
                            "
                            :title="opt.label"
                            :aria-label="opt.label"
                            @click="switchLocale(opt.code)"
                        >
                            <LocaleFlag :code="opt.code" size="sm" />
                        </button>
                    </div>

                    <Link
                        href="/report"
                        class="inline-flex items-center gap-1.5 rounded-md bg-white/10 px-2.5 py-1 font-medium text-white transition hover:bg-white/20"
                    >
                        <AlertCircle class="h-3.5 w-3.5 text-[var(--site-accent)]" />
                        <span>{{ t('reportIssue') }}</span>
                    </Link>

                    <Link
                        v-if="canAccessAdmin"
                        href="/admin"
                        class="inline-flex items-center gap-1.5 font-medium text-white transition hover:text-[var(--site-accent)]"
                    >
                        <LayoutDashboard class="h-3.5 w-3.5" />
                        {{ t('adminPanel') }}
                    </Link>
                </div>
            </div>
        </div>

        <!-- Brand Header -->
        <header class="relative overflow-hidden border-b border-border bg-white dark:bg-card">
            <!-- Animated Background Effects -->
            <div
                class="pointer-events-none absolute inset-0 overflow-hidden select-none"
                style="contain: strict"
                aria-hidden="true"
            >
                <!-- Subtle Dot Grid -->
                <div class="header-bg-grid absolute inset-0 opacity-70 dark:opacity-50" />

                <!-- Floating Primary Gradient Orb -->
                <div
                    class="header-orb-a absolute -top-24 -left-16 h-64 w-64 rounded-full blur-3xl"
                    style="background: radial-gradient(circle, var(--site-primary, #C8102E) 0%, transparent 70%)"
                />

                <!-- Floating Accent Gradient Orb -->
                <div
                    class="header-orb-b absolute -right-12 -bottom-24 h-72 w-72 rounded-full blur-3xl"
                    style="background: radial-gradient(circle, var(--site-accent, #F2B705) 0%, transparent 70%)"
                />

                <!-- Soft Light Shimmer Sweep -->
                <div
                    class="header-shimmer absolute inset-y-0 left-0 w-1/3 bg-linear-to-r from-transparent via-white/35 to-transparent dark:via-white/8"
                />
            </div>

            <div
                class="relative z-10 mx-auto flex max-w-7xl flex-col gap-4 px-4 py-5 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8"
            >
                <Link href="/" class="flex items-center gap-3.5">
                    <img
                        v-if="site.logo_url"
                        :src="site.logo_url"
                        :alt="site.name"
                        class="h-12 w-12 rounded-xl object-contain"
                    />
                    <div
                        v-else
                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-white shadow-sm"
                        style="background-color: var(--site-primary)"
                    >
                        <ShieldCheck class="h-7 w-7" />
                    </div>
                    <div>
                        <p class="text-lg font-bold tracking-tight text-foreground sm:text-xl">
                            {{ site.name }}
                        </p>
                        <p
                            v-if="site.tagline"
                            class="text-xs text-muted-foreground sm:text-sm"
                        >
                            {{ site.tagline }}
                        </p>
                    </div>
                </Link>

                <form
                    class="flex w-full items-center gap-2 md:w-80"
                    @submit.prevent="submitSearch"
                >
                    <div class="relative flex-1">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <input
                            v-model="searchQuery"
                            type="search"
                            :placeholder="t('searchPlaceholder')"
                            class="w-full rounded-xl border border-input bg-muted/40 py-2 pr-3 pl-9 text-sm outline-none transition focus:border-[var(--site-primary)] focus:bg-background"
                        />
                    </div>
                    <button
                        type="submit"
                        class="rounded-xl px-4 py-2 text-sm font-semibold text-white transition hover:opacity-90"
                        style="background-color: var(--site-primary)"
                    >
                        {{ t('searchButton') }}
                    </button>
                </form>
            </div>
        </header>

        <!-- Main Navigation Bar (Smart Sticky: hides on scroll down, shows on scroll up) -->
        <nav
            class="sticky top-0 z-40 border-t border-white/10 text-white transition-transform duration-300 ease-in-out will-change-transform"
            :class="[
                headerHidden ? '-translate-y-full' : 'translate-y-0',
                isScrolled && !headerHidden ? 'shadow-md' : 'shadow-xs',
            ]"
            style="background-color: var(--site-primary)"
        >
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between md:hidden">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 py-2.5 text-sm font-semibold text-white"
                        :aria-label="t('openMenu')"
                        @click="mobileOpen = true"
                    >
                        <MenuIcon class="h-5 w-5" />
                        <span>{{ t('mainMenu') }}</span>
                    </button>
                </div>

                <!-- Desktop Menu -->
                <ul class="hidden flex-wrap items-center gap-1 md:flex">
                    <li
                        v-for="item in headerMenus"
                        :key="item.id"
                        class="group relative"
                    >
                        <a
                            v-if="isExternalUrl(item.url)"
                            :href="safeUrl(item.url)"
                            class="inline-flex items-center gap-1 px-3.5 py-3 text-sm font-semibold text-white/95 transition hover:bg-black/15 hover:text-white"
                        >
                            {{ item.title }}
                            <ChevronDown
                                v-if="item.children && item.children.length > 0"
                                class="h-3.5 w-3.5 opacity-80"
                            />
                        </a>
                        <Link
                            v-else
                            :href="safeUrl(item.url)"
                            class="inline-flex items-center gap-1 px-3.5 py-3 text-sm font-semibold text-white/95 transition hover:bg-black/15 hover:text-white"
                        >
                            {{ item.title }}
                            <ChevronDown
                                v-if="item.children && item.children.length > 0"
                                class="h-3.5 w-3.5 opacity-80"
                            />
                        </Link>

                        <div
                            v-if="item.children && item.children.length > 0"
                            class="invisible absolute top-full left-0 z-40 min-w-52 rounded-b-xl border border-border bg-card py-1.5 text-foreground opacity-0 shadow-lg transition group-hover:visible group-hover:opacity-100"
                        >
                            <template
                                v-for="child in item.children"
                                :key="child.id"
                            >
                                <a
                                    v-if="isExternalUrl(child.url)"
                                    :href="safeUrl(child.url)"
                                    class="block px-4 py-2 text-sm font-medium transition hover:bg-muted hover:text-[var(--site-primary)]"
                                >
                                    {{ child.title }}
                                </a>
                                <Link
                                    v-else
                                    :href="safeUrl(child.url)"
                                    class="block px-4 py-2 text-sm font-medium transition hover:bg-muted hover:text-[var(--site-primary)]"
                                >
                                    {{ child.title }}
                                </Link>
                            </template>
                        </div>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- Mobile Slide-Over Sidebar Drawer -->
        <Teleport to="body">
            <div class="md:hidden" :style="themeStyle">
                <!-- Backdrop -->
                <Transition
                    enter-active-class="transition-opacity duration-200 ease-out"
                    enter-from-class="opacity-0"
                    enter-to-class="opacity-100"
                    leave-active-class="transition-opacity duration-200 ease-in"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                >
                    <div
                        v-if="mobileOpen"
                        class="fixed inset-0 z-50 bg-black/55 backdrop-blur-[2px]"
                        @click="mobileOpen = false"
                    />
                </Transition>

                <!-- Slide Panel -->
                <Transition
                    enter-active-class="transition-transform duration-250 ease-out"
                    enter-from-class="-translate-x-full"
                    enter-to-class="translate-x-0"
                    leave-active-class="transition-transform duration-200 ease-in"
                    leave-from-class="translate-x-0"
                    leave-to-class="-translate-x-full"
                >
                    <aside
                        v-if="mobileOpen"
                        class="fixed inset-y-0 left-0 z-50 flex w-76 max-w-[85vw] flex-col bg-background shadow-2xl"
                        aria-label="Mobile navigation"
                    >
                        <!-- Drawer Header -->
                        <div
                            class="flex items-center justify-between gap-3 px-4 py-4 text-white"
                            style="background-color: var(--site-primary)"
                        >
                            <Link
                                href="/"
                                class="flex min-w-0 items-center gap-2.5"
                                @click="mobileOpen = false"
                            >
                                <img
                                    v-if="site.logo_url"
                                    :src="site.logo_url"
                                    :alt="site.name"
                                    class="h-9 w-9 shrink-0 rounded-lg bg-white/15 object-contain p-0.5"
                                />
                                <div
                                    v-else
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/15 text-white"
                                >
                                    <ShieldCheck class="h-5 w-5" />
                                </div>
                                <span class="truncate text-sm font-bold leading-tight">
                                    {{ site.name }}
                                </span>
                            </Link>
                            <button
                                type="button"
                                class="shrink-0 rounded-lg p-1.5 text-white/90 transition hover:bg-white/15"
                                :aria-label="t('closeMenu')"
                                @click="mobileOpen = false"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>

                        <!-- Drawer Navigation Links -->
                        <div class="flex-1 overflow-y-auto px-3 py-4">
                            <ul class="space-y-1">
                                <li v-for="item in headerMenus" :key="item.id">
                                    <div class="flex items-center gap-1">
                                        <a
                                            v-if="isExternalUrl(item.url)"
                                            :href="safeUrl(item.url)"
                                            class="flex-1 rounded-lg px-3 py-2.5 text-sm font-semibold text-foreground transition hover:bg-muted hover:text-[var(--site-primary)]"
                                            @click="mobileOpen = false"
                                        >
                                            {{ item.title }}
                                        </a>
                                        <Link
                                            v-else
                                            :href="safeUrl(item.url)"
                                            class="flex-1 rounded-lg px-3 py-2.5 text-sm font-semibold text-foreground transition hover:bg-muted hover:text-[var(--site-primary)]"
                                            @click="mobileOpen = false"
                                        >
                                            {{ item.title }}
                                        </Link>
                                        <button
                                            v-if="item.children && item.children.length > 0"
                                            type="button"
                                            class="rounded-lg p-2 text-muted-foreground transition hover:bg-muted hover:text-foreground"
                                            @click="toggleMobileSubmenu(item.id)"
                                        >
                                            <ChevronDown
                                                class="h-4 w-4 transition-transform duration-200"
                                                :class="
                                                    expandedMobileMenus.includes(item.id)
                                                        ? 'rotate-180'
                                                        : ''
                                                "
                                            />
                                        </button>
                                    </div>

                                    <ul
                                        v-if="
                                            item.children &&
                                            item.children.length > 0 &&
                                            expandedMobileMenus.includes(item.id)
                                        "
                                        class="mt-1 ml-3 space-y-0.5 border-l-2 border-border pl-3"
                                    >
                                        <li
                                            v-for="child in item.children"
                                            :key="child.id"
                                        >
                                            <a
                                                v-if="isExternalUrl(child.url)"
                                                :href="safeUrl(child.url)"
                                                class="block rounded-lg px-3 py-2 text-sm text-muted-foreground transition hover:bg-muted hover:text-[var(--site-primary)]"
                                                @click="mobileOpen = false"
                                            >
                                                {{ child.title }}
                                            </a>
                                            <Link
                                                v-else
                                                :href="safeUrl(child.url)"
                                                class="block rounded-lg px-3 py-2 text-sm text-muted-foreground transition hover:bg-muted hover:text-[var(--site-primary)]"
                                                @click="mobileOpen = false"
                                            >
                                                {{ child.title }}
                                            </Link>
                                        </li>
                                    </ul>
                                </li>
                            </ul>
                        </div>

                        <!-- Drawer Footer Actions -->
                        <div class="space-y-3 border-t border-border bg-muted/30 p-4">
                            <Link
                                href="/report"
                                class="flex w-full items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:opacity-90"
                                style="background-color: var(--site-primary)"
                                @click="mobileOpen = false"
                            >
                                <AlertCircle class="h-4 w-4" />
                                <span>{{ t('reportIssue') }}</span>
                            </Link>

                            <Link
                                v-if="canAccessAdmin"
                                href="/admin"
                                class="flex w-full items-center justify-center gap-2 rounded-xl border border-border bg-background px-3 py-2 text-sm font-semibold text-foreground transition hover:bg-muted"
                                @click="mobileOpen = false"
                            >
                                <LayoutDashboard class="h-4 w-4" />
                                <span>{{ t('adminPanel') }}</span>
                            </Link>

                            <!-- Language Flag Switcher -->
                            <div class="flex items-center justify-center gap-2 pt-1">
                                <button
                                    v-for="opt in locales"
                                    :key="opt.code"
                                    type="button"
                                    class="inline-flex items-center justify-center rounded-lg border p-1.5 transition"
                                    :class="
                                        locale === opt.code
                                            ? 'border-[var(--site-primary)] bg-background shadow-xs ring-1 ring-[var(--site-primary)]'
                                            : 'border-border bg-background/60 opacity-70 hover:opacity-100'
                                    "
                                    :title="opt.label"
                                    @click="
                                        mobileOpen = false;
                                        switchLocale(opt.code);
                                    "
                                >
                                    <LocaleFlag :code="opt.code" size="sm" />
                                </button>
                            </div>
                        </div>
                    </aside>
                </Transition>
            </div>
        </Teleport>

        <!-- Page Content -->
        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
            <slot />
        </main>

        <!-- Footer -->
        <footer class="mt-12 border-t-4 border-[var(--site-accent)] bg-slate-900 text-slate-300">
            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="space-y-3">
                        <div class="flex items-center gap-3">
                            <img
                                v-if="site.logo_url"
                                :src="site.logo_url"
                                :alt="site.name"
                                class="h-10 w-10 rounded-lg bg-white/10 object-contain p-1"
                            />
                            <div
                                v-else
                                class="flex h-10 w-10 items-center justify-center rounded-lg text-white"
                                style="background-color: var(--site-primary)"
                            >
                                <ShieldCheck class="h-6 w-6" />
                            </div>
                            <div>
                                <p class="text-base font-bold text-white">
                                    {{ site.name }}
                                </p>
                                <p v-if="site.tagline" class="text-xs text-slate-400">
                                    {{ site.tagline }}
                                </p>
                            </div>
                        </div>
                        <p
                            v-if="site.description"
                            class="max-w-lg text-sm leading-relaxed text-slate-400"
                        >
                            {{ site.description }}
                        </p>
                        <div class="space-y-1.5 pt-2 text-sm text-slate-300">
                            <p v-if="site.address" class="flex items-start gap-2">
                                <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-[var(--site-accent)]" />
                                <span>{{ site.address }}</span>
                            </p>
                            <p v-if="site.phone" class="flex items-center gap-2">
                                <Phone class="h-4 w-4 shrink-0 text-[var(--site-accent)]" />
                                <span>{{ site.phone }}</span>
                            </p>
                            <p v-if="site.email" class="flex items-center gap-2">
                                <Mail class="h-4 w-4 shrink-0 text-[var(--site-accent)]" />
                                <span>{{ site.email }}</span>
                            </p>
                        </div>
                    </div>

                    <div v-if="footerMenus.length > 0" class="space-y-3">
                        <h3 class="text-sm font-bold tracking-wide text-white uppercase">
                            {{ t('quickLinks') }}
                        </h3>
                        <ul class="space-y-2 text-sm">
                            <li v-for="item in footerMenus" :key="item.id">
                                <a
                                    v-if="isExternalUrl(item.url)"
                                    :href="safeUrl(item.url)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-slate-300 transition hover:text-white"
                                >
                                    {{ item.title }}
                                </a>
                                <Link
                                    v-else
                                    :href="safeUrl(item.url)"
                                    class="text-slate-300 transition hover:text-white"
                                >
                                    {{ item.title }}
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div
                        v-for="widget in footerWidgets"
                        :key="widget.id"
                    >
                        <WidgetRenderer :widget="widget" dark />
                    </div>
                </div>

                <div
                    class="mt-10 flex flex-col items-center justify-between gap-3 border-t border-white/10 pt-6 text-xs text-slate-400 sm:flex-row"
                >
                    <p>
                        {{ site.footer_text || `© ${new Date().getFullYear()} ${site.name}` }}
                    </p>
                    <div class="flex items-center gap-4">
                        <a
                            v-if="site.facebook && isExternalUrl(site.facebook)"
                            :href="safeUrl(site.facebook)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="transition hover:text-white"
                        >
                            Facebook
                        </a>
                        <a
                            v-if="site.youtube && isExternalUrl(site.youtube)"
                            :href="safeUrl(site.youtube)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="transition hover:text-white"
                        >
                            YouTube
                        </a>
                    </div>
                </div>
            </div>
        </footer>

        <ChatbotWidget
            v-if="site.chat_enabled"
            :enabled="true"
            :title="site.chat_title"
        />
        <ToastModal />
    </div>
</template>
