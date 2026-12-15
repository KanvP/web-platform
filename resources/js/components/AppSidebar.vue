<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    ExternalLink,
    FileText,
    FolderTree,
    Image,
    LayoutGrid,
    ListTree,
    PanelRight,
    Settings,
    Tags,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavItem } from '@/types';

const page = usePage();
const isAdmin = computed(() => page.props.auth.user?.role === 'admin');

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'ພາບລວມລະບົບ',
            href: '/admin',
            icon: LayoutGrid,
        },
        {
            title: 'ບົດຄວາມ',
            href: '/admin/posts',
            icon: FileText,
        },
        {
            title: 'ໝວດໝູ່',
            href: '/admin/categories',
            icon: FolderTree,
        },
        {
            title: 'ແທັກ (Tags)',
            href: '/admin/tags',
            icon: Tags,
        },
        {
            title: 'ຄັງສື່ (Media)',
            href: '/admin/media',
            icon: Image,
        },
        {
            title: 'ເມນູ',
            href: '/admin/menus',
            icon: ListTree,
        },
        {
            title: 'ວິດເຈັດ (Widgets)',
            href: '/admin/widgets',
            icon: PanelRight,
        },
        {
            title: 'ແຈ້ງບັນຫາ / ແຈ້ງເຫດ',
            href: '/admin/reports',
            icon: AlertCircle,
        },
    ];

    if (isAdmin.value) {
        items.push(
            {
                title: 'ຜູ້ໃຊ້ & ສິດ',
                href: '/admin/users',
                icon: Users,
            },
            {
                title: 'ຕັ້ງຄ່າເວັບໄຊ & AI',
                href: '/admin/settings',
                icon: Settings,
            },
        );
    }

    return items;
});

const footerNavItems: NavItem[] = [
    {
        title: 'ເບິ່ງໜ້າເວັບໄຊ',
        href: '/',
        icon: ExternalLink,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/admin">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
