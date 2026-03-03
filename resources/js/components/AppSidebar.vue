<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import {
    Activity,
    BarChart3,
    Bell,
    CheckCircle,
    CreditCard,
    Files,
    Handshake,
    HelpCircle,
    Layers,
    LayoutGrid,
    ListTree,
    Mail,
    MessageCircle,
    MessageSquare,
    Newspaper,
    Settings,
    Shield,
    ShieldCheck,
    Tags,
    UserPlus,
    Users,
    Wallet,
} from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: '/admin/dashboard',
        icon: LayoutGrid,
    },
    // {
    //     title: 'Billing',
    //     href: '/billing',
    //     icon: CreditCard,
    // },
];

const footerNavItems: NavItem[] = [];

// Admin navigation links
const adminNavItems: NavItem[] = [
    { title: 'Live Chat', href: '/admin/chat', icon: MessageCircle },
    
    // { title: 'Verifications', href: '/admin/verifications', icon: CheckCircle },
    // { title: 'Reports', href: '/admin/reports', icon: BarChart3 },
    { title: 'Subscribers', href: '/admin/subscribers', icon: UserPlus },

    { title: 'Payments', href: '/admin/payments', icon: Wallet },

    { title: 'Plans', href: '/admin/plans', icon: Layers },
    { title: 'Plan Categories', href: '/admin/plan-categories', icon: Tags },
    { title: 'Custom Pricing Requests', href: '/admin/custom-pricing-requests', icon: Users },

    { title: 'Checkr Packages', href: '/admin/checkr-packages', icon: Shield },
    { title: 'Checkr Requests', href: '/admin/checkr-requests', icon: ShieldCheck },
    // { title: 'Billing', href: '/admin/billing', icon: CreditCard },
    // { title: 'Usage', href: '/admin/usage', icon: Activity },
   
    { title: 'Pages', href: '/admin/pages', icon: Files },
    { title: 'Blog', href: '/admin/blogs', icon: Newspaper },
    { title: 'Blog Categories', href: '/admin/blog-categories', icon: Tags },
    { title: 'Menus', href: '/admin/menu', icon: ListTree },
    { title: 'FAQs', href: '/admin/faqs', icon: HelpCircle },
    { title: 'Messages', href: '/admin/messages', icon: MessageSquare },
    { title: 'Notifications', href: '/admin/notifications', icon: Bell },
    { title: 'Onboarding', href: '/admin/onboarding-submissions', icon: Mail },
    { title: 'Contact', href: '/admin/contact-submissions', icon: Mail },
    // { title: 'BG Check Packages', href: '/admin/background-checking-packages', icon: Shield },
    // { title: 'BG Check Submissions', href: '/admin/background-checkings', icon: ShieldCheck },
    
    { title: 'Affiliates', href: '/admin/affiliates', icon: Handshake },
    { title: 'Settings', href: '/admin/settings', icon: Settings },
    { title: 'Users', href: '/admin/users', icon: Users },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('admin.dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
            <div class="mt-4">
                <NavMain :items="adminNavItems" />
            </div>
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
