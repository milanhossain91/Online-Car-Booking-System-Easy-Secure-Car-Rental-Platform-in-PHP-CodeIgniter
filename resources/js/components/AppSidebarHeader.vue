<script setup lang="ts">
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { getInitials } from '@/composables/useInitials';
import { useAppearance } from '@/composables/useAppearance';
import type { BreadcrumbItemType } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import UserMenuContent from '@/components/UserMenuContent.vue';
import AdminNotificationDropdown from '@/components/AdminNotificationDropdown.vue';
import AdminChatNotificationDropdown from '@/components/AdminChatNotificationDropdown.vue';
import { Moon, Sun } from 'lucide-vue-next';

defineProps<{
    breadcrumbs?: BreadcrumbItemType[];
}>();

const page = usePage();
const auth = computed(() => page.props.auth);
const { appearance, updateAppearance } = useAppearance();

const isDark = computed(() => appearance.value === 'dark');
</script>

<template>
    <header
        class="border-sidebar-border/70 flex h-16 shrink-0 items-center gap-2 border-b px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <template v-if="breadcrumbs?.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>

        <div class="ml-auto flex items-center space-x-2">
            <!-- Admin Chat Notifications -->
            <AdminChatNotificationDropdown />
            
            <!-- Admin Notifications -->
            <AdminNotificationDropdown />
            
            <!-- Theme Toggle -->
            <Button
                variant="ghost"
                size="icon"
                class="group h-9 w-9 cursor-pointer"
                @click="updateAppearance(isDark ? 'light' : 'dark')"
            >
                <Sun v-if="isDark" class="size-5 opacity-80 group-hover:opacity-100" />
                <Moon v-else class="size-5 opacity-80 group-hover:opacity-100" />
            </Button>

            <!-- User Menu -->
            <DropdownMenu>
                <DropdownMenuTrigger :as-child="true">
                    <Button
                        variant="ghost"
                        size="icon"
                        class="focus-within:ring-primary relative size-10 w-auto rounded-full p-1 focus-within:ring-2"
                    >
                        <Avatar class="size-8 overflow-hidden rounded-full">
                            <AvatarImage v-if="auth.user?.avatar" :src="auth.user.avatar" :alt="auth.user.name" />
                            <AvatarFallback class="rounded-lg bg-neutral-200 font-semibold text-black dark:bg-neutral-700 dark:text-white">
                                {{ getInitials(auth.user?.name) }}
                            </AvatarFallback>
                        </Avatar>
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-56">
                    <UserMenuContent :user="auth.user" />
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    </header>
</template>