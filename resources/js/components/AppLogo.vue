<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';

const page = usePage();
const siteName = computed(() => page.props.site?.name || page.props.name);
const logoUrl = computed(() => page.props.site?.logo_url);
</script>

<template>
    <div
        class="flex aspect-square size-8 items-center justify-center overflow-hidden rounded-md bg-sidebar-primary text-sidebar-primary-foreground"
    >
        <img
            v-if="logoUrl"
            :src="logoUrl"
            :alt="siteName"
            class="size-full object-contain p-0.5"
        />
        <ShieldCheck v-else class="size-5" />
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate leading-tight font-semibold">{{
            siteName
        }}</span>
        <span class="truncate text-[11px] text-muted-foreground">
            G-Web for oudomxay
        </span>
    </div>
</template>
