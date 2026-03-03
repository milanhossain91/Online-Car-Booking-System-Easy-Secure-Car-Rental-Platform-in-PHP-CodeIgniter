<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import type { NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';

const sidebarNavItems: NavItem[] = [
    { title: 'Dashboard', href: '/application' },
    // { title: 'Verification', href: '/application/verification' },
    // { title: 'Library', href: '/application/library' },
    { title: 'My Services', href: '/application/add-on-services' },
    { title: 'Usage & Limits', href: '/application/usage' },
    { title: 'Billing', href: '/application/billing' },
    { title: 'Upgrade Plan', href: '/application/upgrade' },
];

const sidebarNavItemsCommunication: NavItem[] = [
    { title: 'Notifications', href: '/application/notifications' },
    { title: 'Messages', href: '/application/messages' },
    { title: 'Support', href: '/application/support' },
];

const sidebarNavItemsSettings: NavItem[] = [
    {
        title: 'Profile',
        href: '/settings/profile',
    },
    {
        title: 'Password',
        href: '/settings/password',
    },
    // {
    //     title: 'Appearance',
    //     href: '/settings/appearance',
    // },
];

const page = usePage();
const currentPath = page.props.ziggy?.location ? new URL(page.props.ziggy.location).pathname : '';
</script>

<template>
    <div class="px-4 py-6">
        <div class="flex flex-col lg:flex-row lg:space-x-12">
            <aside class="w-full max-w-xl lg:w-56">
                <Heading marginClass="mb-2" title="Workspace" description="Manage your uploads, billing, and account" />
                <nav class="mb-8 flex flex-col space-y-1 space-x-0">
                    <Button
                        v-for="item in sidebarNavItems"
                        :key="item.href"
                        variant="ghost"
                        :class="['w-full justify-start', { 'bg-muted': currentPath === item.href }]"
                        as-child
                    >
                        <Link :href="item.href">
                            {{ item.title }}
                        </Link>
                    </Button>
                </nav>

                <Heading marginClass="mb-2" title="Communication" description="Stay updated with notifications, messages, and support" />
                <nav class="mb-8 flex flex-col space-y-1 space-x-0">
                    <Button
                        v-for="item in sidebarNavItemsCommunication"
                        :key="item.href"
                        variant="ghost"
                        :class="['w-full justify-start', { 'bg-muted': currentPath === item.href }]"
                        as-child
                    >
                        <Link :href="item.href">
                            {{ item.title }}
                        </Link>
                    </Button>
                </nav>

                <Heading marginClass="mb-2" title="Settings" description="Manage your profile and account settings" />
                <nav class="flex flex-col space-y-1 space-x-0">
                    <Button
                        v-for="item in sidebarNavItemsSettings"
                        :key="item.href"
                        variant="ghost"
                        :class="['w-full justify-start', { 'bg-muted': currentPath === item.href }]"
                        as-child
                    >
                        <Link :href="item.href">
                            {{ item.title }}
                        </Link>
                    </Button>
                </nav>
            </aside>

            <Separator class="my-6 lg:hidden" />

            <div class="flex-1">
                <section class="space-y-8">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
