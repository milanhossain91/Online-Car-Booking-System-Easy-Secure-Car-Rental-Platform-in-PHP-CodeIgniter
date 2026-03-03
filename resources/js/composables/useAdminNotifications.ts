import { ref, onMounted, onUnmounted } from 'vue';
import axios from 'axios';

interface AdminNotification {
    id: number;
    type: 'info' | 'success' | 'warning' | 'error' | 'announcement';
    title: string;
    message: string;
    action_url: string | null;
    read: boolean;
    date: string;
}

interface AdminNotificationsResponse {
    notifications: AdminNotification[];
    unreadCount: number;
}

export function useAdminNotifications() {
    const notifications = ref<AdminNotification[]>([]);
    const unreadCount = ref(0);
    const loading = ref(false);
    const error = ref<string | null>(null);
    let pollInterval: ReturnType<typeof setInterval> | null = null;

    const fetchNotifications = async () => {
        try {
            loading.value = true;
            error.value = null;
            
            const response = await axios.get<AdminNotificationsResponse>('/admin/api/notifications/header');
            
            notifications.value = response.data.notifications;
            unreadCount.value = response.data.unreadCount;
        } catch (err) {
            console.error('Failed to fetch admin notifications:', err);
            error.value = 'Failed to load notifications';
        } finally {
            loading.value = false;
        }
    };

    const markAsRead = async (notificationId: number) => {
        try {
            await axios.post(`/admin/notifications/${notificationId}/mark-read`);
            
            // Update local state
            const notification = notifications.value.find(n => n.id === notificationId);
            if (notification && !notification.read) {
                notification.read = true;
                unreadCount.value = Math.max(0, unreadCount.value - 1);
            }
        } catch (err) {
            console.error('Failed to mark notification as read:', err);
        }
    };

    const markAllAsRead = async () => {
        try {
            await axios.post('/admin/notifications/mark-all-read');
            
            // Update local state
            notifications.value.forEach(n => n.read = true);
            unreadCount.value = 0;
        } catch (err) {
            console.error('Failed to mark all notifications as read:', err);
        }
    };

    const startPolling = (intervalMs: number = 30000) => {
        // Fetch immediately
        fetchNotifications();
        
        // Then poll every intervalMs
        pollInterval = setInterval(fetchNotifications, intervalMs);
    };

    const stopPolling = () => {
        if (pollInterval) {
            clearInterval(pollInterval);
            pollInterval = null;
        }
    };

    // Auto-start polling on mount
    onMounted(() => {
        startPolling();
    });

    // Auto-stop polling on unmount
    onUnmounted(() => {
        stopPolling();
    });

    return {
        notifications,
        unreadCount,
        loading,
        error,
        fetchNotifications,
        markAsRead,
        markAllAsRead,
        startPolling,
        stopPolling,
    };
}
