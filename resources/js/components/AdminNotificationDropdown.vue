<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger, DropdownMenuItem, DropdownMenuSeparator } from '@/components/ui/dropdown-menu';
import { useAdminNotifications } from '@/composables/useAdminNotifications';
import { Bell, Check, CheckCheck, ExternalLink } from 'lucide-vue-next';
import { router } from '@inertiajs/vue3';
import { computed } from 'vue';

const { notifications, unreadCount, loading, markAsRead, markAllAsRead } = useAdminNotifications();

const hasNotifications = computed(() => notifications.value.length > 0);
const hasUnread = computed(() => unreadCount.value > 0);

const getNotificationIcon = (type: string) => {
    switch (type) {
        case 'success':
            return '✅';
        case 'error':
        case 'warning':
            return '⚠️';
        case 'info':
            return 'ℹ️';
        case 'announcement':
            return '📢';
        default:
            return '🔔';
    }
};

const getNotificationClass = (type: string, read: boolean) => {
    const baseClass = 'flex items-start gap-3 p-3 hover:bg-accent/50 transition-colors cursor-pointer';
    const readClass = read ? 'opacity-60' : '';
    return `${baseClass} ${readClass}`;
};

const handleNotificationClick = async (notification: any) => {
    await markAsRead(notification.id);
    
    if (notification.action_url) {
        router.visit(notification.action_url);
    }
};

const handleMarkAllRead = async () => {
    await markAllAsRead();
};

const viewAllNotifications = () => {
    router.visit('/admin/notifications');
};
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                class="relative h-9 w-9"
            >
                <Bell class="size-5" />
                <span
                    v-if="hasUnread"
                    class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-xs font-medium text-white"
                >
                    {{ unreadCount > 99 ? '99+' : unreadCount }}
                </span>
            </Button>
        </DropdownMenuTrigger>
        
        <DropdownMenuContent align="end" class="w-96">
            <div class="flex items-center justify-between px-4 py-3 border-b">
                <div>
                    <h3 class="font-semibold">Notifications</h3>
                    <p v-if="hasUnread" class="text-xs text-muted-foreground">
                        {{ unreadCount }} unread
                    </p>
                </div>
                <Button
                    v-if="hasUnread"
                    variant="ghost"
                    size="sm"
                    @click="handleMarkAllRead"
                    class="h-8 gap-2"
                >
                    <CheckCheck class="size-4" />
                    Mark all read
                </Button>
            </div>

            <div v-if="hasNotifications" class="max-h-[400px] overflow-y-auto">
                <div
                    v-for="notification in notifications"
                    :key="notification.id"
                    :class="getNotificationClass(notification.type, notification.read)"
                    @click="handleNotificationClick(notification)"
                >
                    <div class="flex-shrink-0 text-xl">
                        {{ getNotificationIcon(notification.type) }}
                    </div>
                    
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-medium text-sm leading-tight">
                                {{ notification.title }}
                            </p>
                            <span
                                v-if="!notification.read"
                                class="flex-shrink-0 h-2 w-2 rounded-full bg-blue-600"
                                title="Unread"
                            >
                            </span>
                        </div>
                        
                        <p class="text-xs text-muted-foreground mt-1 line-clamp-2">
                            {{ notification.message }}
                        </p>
                        
                        <div class="flex items-center justify-between mt-2">
                            <p class="text-xs text-muted-foreground">
                                {{ notification.date }}
                            </p>
                            <ExternalLink v-if="notification.action_url" class="size-3 text-muted-foreground" />
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="flex flex-col items-center justify-center py-12 px-4">
                <Bell class="size-12 text-muted-foreground/30 mb-3" />
                <p class="text-sm font-medium text-muted-foreground">No notifications</p>
                <p class="text-xs text-muted-foreground/70 mt-1">You're all caught up!</p>
            </div>

            <DropdownMenuSeparator v-if="hasNotifications" />
            
            <div v-if="hasNotifications" class="p-2">
                <Button
                    variant="ghost"
                    class="w-full justify-center text-sm"
                    @click="viewAllNotifications"
                >
                    View all notifications
                </Button>
            </div>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
