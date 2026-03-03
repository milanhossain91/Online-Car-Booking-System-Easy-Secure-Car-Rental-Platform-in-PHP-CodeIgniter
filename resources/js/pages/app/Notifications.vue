<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import CustomerLayout from '@/layouts/customer/Layout.vue';
import { Head, usePage, router, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
  notifications: any; // Paginated object with data, links, etc.
  unreadCount?: number;
}>();

const page = usePage();
const Layout = computed(() => (page.props as any)?.auth?.is_admin ? AppLayout : SiteLayout);
const breadcrumbItems = [{ title: 'Notifications', href: '/application/notifications' }];

const typeFilter = ref('');
const unreadFilter = ref(false);

const performFilter = () => {
  router.get(route('app.notifications'), {
    type: typeFilter.value || undefined,
    unread: unreadFilter.value || undefined,
  }, { preserveState: true, replace: true });
};

const markAsRead = async (notificationId: number) => {
  try {
    await fetch(route('app.notifications.mark-read', notificationId), {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      }
    });
    router.reload({ only: ['notifications', 'unreadCount'] });
  } catch (error) {
    console.error('Failed to mark notification as read:', error);
  }
};

const markAllAsRead = async () => {
  try {
    await fetch(route('app.notifications.mark-all-read'), {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      }
    });
    router.reload({ only: ['notifications', 'unreadCount'] });
  } catch (error) {
    console.error('Failed to mark all notifications as read:', error);
  }
};

const getTypeColor = (type: string) => {
  const colors: Record<string, string> = {
    announcement: 'text-blue-600',
    info: 'text-sky-600',
    warning: 'text-orange-600',
    success: 'text-green-600',
    error: 'text-red-600',
  };
  return colors[type] || 'text-gray-600';
};

const getTypeIcon = (type: string) => {
  const icons: Record<string, string> = {
    announcement: 'fa-bullhorn',
    info: 'fa-circle-info',
    warning: 'fa-triangle-exclamation',
    success: 'fa-circle-check',
    error: 'fa-circle-exclamation',
  };
  return icons[type] || 'fa-bell';
};

const formatDate = (dateString: string) => {
  const date = new Date(dateString);
  const now = new Date();
  const diffInMs = now.getTime() - date.getTime();
  const diffInHours = diffInMs / (1000 * 60 * 60);
  
  if (diffInHours < 24) {
    return date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
  } else if (diffInHours < 48) {
    return 'Yesterday';
  } else if (diffInHours < 168) {
    return date.toLocaleDateString('en-US', { weekday: 'long' });
  } else {
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
  }
};
</script>

<template>
  <Head title="Notifications" />
  <component :is="Layout" :breadcrumbs="breadcrumbItems">
    <CustomerLayout>
      <div class="p-6 space-y-6 max-w-4xl mx-auto">
        <div class="flex items-center justify-between">
          <div>
            <h1 class="text-2xl font-semibold">Notifications</h1>
            <p v-if="unreadCount" class="text-sm text-gray-600 mt-1">
              {{ unreadCount }} unread {{ unreadCount === 1 ? 'notification' : 'notifications' }}
            </p>
          </div>
          <button 
            v-if="notifications.data && notifications.data.length > 0"
            @click="markAllAsRead"
            class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50"
          >
            Mark all as read
          </button>
        </div>

        <!-- Filters -->
        <div class="flex flex-wrap items-center gap-3 bg-white p-4 rounded-lg border">
          <select 
            v-model="typeFilter" 
            @change="performFilter"
            class="rounded-md border-gray-300 text-sm"
          >
            <option value="">All Types</option>
            <option value="announcement">Announcement</option>
            <option value="info">Info</option>
            <option value="warning">Warning</option>
            <option value="success">Success</option>
            <option value="error">Error</option>
          </select>
          <label class="inline-flex items-center gap-2 text-sm">
            <input 
              v-model="unreadFilter" 
              type="checkbox" 
              @change="performFilter"
              class="rounded border-gray-300 text-primary focus:ring-primary"
            />
            <span>Unread only</span>
          </label>
        </div>

        <!-- Notifications List -->
        <div class="rounded-lg border bg-white overflow-hidden">
          <div v-if="notifications.data && notifications.data.length > 0" class="divide-y">
            <div 
              v-for="notification in notifications.data" 
              :key="notification.id" 
              :class="[
                'flex items-start gap-4 p-4 transition hover:bg-gray-50',
                !notification.read ? 'bg-blue-50/50' : ''
              ]"
            >
              <!-- Icon -->
              <div :class="['flex-shrink-0 mt-1', getTypeColor(notification.type)]">
                <i :class="['fa-solid text-lg', getTypeIcon(notification.type)]"></i>
              </div>

              <!-- Content -->
              <div class="flex-1 min-w-0">
                <h3 class="text-sm font-semibold text-gray-900">{{ notification.title }}</h3>
                <p class="text-sm text-gray-600 mt-1">{{ notification.message }}</p>
                <div class="flex items-center gap-2 mt-2 text-xs text-gray-500">
                  <span :class="['capitalize', getTypeColor(notification.type)]">{{ notification.type }}</span>
                  <span>•</span>
                  <span>{{ formatDate(notification.date) }}</span>
                </div>
                <div v-if="notification.action_url" class="mt-2">
                  <Link 
                    :href="notification.action_url"
                    class="text-sm text-primary hover:underline inline-flex items-center gap-1"
                  >
                    {{ notification.action_text || 'View' }}
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                  </Link>
                </div>
              </div>

              <!-- Actions -->
              <div class="flex-shrink-0 flex items-center gap-2">
                <div v-if="!notification.read" class="w-2 h-2 bg-blue-600 rounded-full"></div>
                <button 
                  v-if="!notification.read"
                  @click="markAsRead(notification.id)"
                  class="rounded-md border border-gray-300 bg-white px-3 py-1 text-xs text-gray-700 hover:bg-gray-50"
                >
                  Mark as read
                </button>
              </div>
            </div>
          </div>

          <!-- Empty State -->
          <div v-else class="p-12 text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 mb-4">
              <i class="fa-regular fa-bell-slash text-2xl text-gray-400"></i>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">No notifications</h3>
            <p class="text-sm text-gray-600">You're all caught up! Check back later for updates.</p>
          </div>
        </div>

        <!-- Pagination -->
        <div v-if="notifications.links && notifications.links.length > 3" class="flex justify-center">
          <nav class="inline-flex rounded-md shadow-sm -space-x-px">
            <Link 
              v-for="(link, idx) in notifications.links" 
              :key="idx"
              :href="link.url || '#'"
              :class="[
                'px-4 py-2 text-sm border',
                link.active ? 'bg-primary text-white border-primary z-10' : 'bg-white text-gray-700 hover:bg-gray-50',
                idx === 0 ? 'rounded-l-md' : '',
                idx === notifications.links.length - 1 ? 'rounded-r-md' : '',
                !link.url ? 'cursor-not-allowed opacity-50' : ''
              ]"
              :preserve-state="true"
              v-html="link.label"
            />
          </nav>
        </div>
      </div>
    </CustomerLayout>
  </component>
</template>
