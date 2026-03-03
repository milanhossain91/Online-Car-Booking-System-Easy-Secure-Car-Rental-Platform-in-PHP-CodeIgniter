<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import Swal from 'sweetalert2'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps<{ 
  notifications: any
  filters?: any
  stats?: any
}>()

const search = ref(props.filters?.search || '')
const type = ref(props.filters?.type || '')
const status = ref(props.filters?.status || '')
const view = ref(props.filters?.view || 'all')

const performSearch = () => {
  router.get(route('admin.notifications.index'), { 
    search: search.value,
    type: type.value,
    status: status.value,
    view: view.value
  }, { preserveState: true, replace: true })
}

const switchView = (newView: string) => {
  view.value = newView
  performSearch()
}

const confirmDelete = async (id: number) => {
  const result = await Swal.fire({
    title: 'Delete this Notification?',
    text: 'This action cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc2626',
    confirmButtonText: 'Delete',
    cancelButtonText: 'Cancel',
  })
  if (result.isConfirmed) {
    router.delete(route('admin.notifications.destroy', id), { preserveScroll: true })
  }
}

const getTypeColor = (type: string) => {
  const colors: Record<string, string> = {
    announcement: 'bg-blue-100 text-blue-800',
    info: 'bg-sky-100 text-sky-800',
    warning: 'bg-orange-100 text-orange-800',
    success: 'bg-green-100 text-green-800',
    error: 'bg-red-100 text-red-800',
  }
  return colors[type] || 'bg-gray-100 text-gray-800'
}

const getTypeIcon = (type: string) => {
  const icons: Record<string, string> = {
    announcement: 'fa-bullhorn',
    info: 'fa-circle-info',
    warning: 'fa-triangle-exclamation',
    success: 'fa-circle-check',
    error: 'fa-circle-exclamation',
  }
  return icons[type] || 'fa-bell'
}
</script>

<template>
  <Head title="Notifications" />
  <AppLayout :breadcrumbs="[
    { title: 'Dashboard', href: '/admin/dashboard' }, 
    { title: 'Notifications', href: route('admin.notifications.index') }
  ]">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Notifications</h1>
        <Link :href="route('admin.notifications.create')" class="inline-flex items-center rounded-md bg-primary px-4 py-2 text-white hover:bg-primary/90">
          + Create Notification
        </Link>
      </div>

      <!-- Tabs -->
      <div class="bg-white rounded-lg border">
        <div class="border-b border-gray-200">
          <nav class="-mb-px flex gap-6 px-6" aria-label="Tabs">
            <button
              @click="switchView('all')"
              :class="[
                'whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium transition-colors',
                view === 'all'
                  ? 'border-primary text-primary'
                  : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
              ]"
            >
              <i class="fa-solid fa-list mr-2"></i>
              All Notifications
              <span v-if="stats" class="ml-2 rounded-full bg-gray-100 px-2 py-0.5 text-xs">{{ stats.total }}</span>
            </button>
            <button
              @click="switchView('user')"
              :class="[
                'whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium transition-colors',
                view === 'user'
                  ? 'border-primary text-primary'
                  : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
              ]"
            >
              <i class="fa-solid fa-users mr-2"></i>
              User Notifications
            </button>
            <button
              @click="switchView('admin')"
              :class="[
                'whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium transition-colors',
                view === 'admin'
                  ? 'border-primary text-primary'
                  : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
              ]"
            >
              <i class="fa-solid fa-shield-halved mr-2"></i>
              Admin Notifications
              <span v-if="stats" class="ml-2 rounded-full bg-blue-100 px-2 py-0.5 text-xs text-blue-700">{{ stats.admin_total }}</span>
            </button>
          </nav>
        </div>

        <!-- Stats inside tabs -->
        <div v-if="stats" class="grid grid-cols-1 md:grid-cols-3 gap-4 p-6 bg-gray-50">
          <div class="bg-white rounded-lg border p-4">
            <div class="text-sm text-gray-600">Total</div>
            <div class="text-2xl font-bold text-gray-900">{{ view === 'admin' ? stats.admin_total : stats.total }}</div>
          </div>
          <div class="bg-white rounded-lg border p-4">
            <div class="text-sm text-gray-600">Published</div>
            <div class="text-2xl font-bold text-green-600">{{ stats.published }}</div>
          </div>
          <div class="bg-white rounded-lg border p-4">
            <div class="text-sm text-gray-600">Active</div>
            <div class="text-2xl font-bold text-blue-600">{{ stats.active }}</div>
          </div>
        </div>
      </div>

      <!-- Filters -->
      <div class="flex flex-wrap items-center gap-2 bg-white p-4 rounded-md border">
        <input 
          v-model="search" 
          type="text" 
          placeholder="Search title or message..." 
          class="flex-1 min-w-[200px] rounded border px-3 py-2 text-sm"
          @keyup.enter="performSearch"
        />
        <select v-model="type" class="rounded border px-3 py-2 text-sm" @change="performSearch">
          <option value="">All Types</option>
          <option value="announcement">Announcement</option>
          <option value="info">Info</option>
          <option value="warning">Warning</option>
          <option value="success">Success</option>
          <option value="error">Error</option>
        </select>
        <select v-model="status" class="rounded border px-3 py-2 text-sm" @change="performSearch">
          <option value="">All Status</option>
          <option value="published">Published</option>
          <option value="draft">Draft</option>
        </select>
        <button @click="performSearch" class="rounded bg-primary px-4 py-2 text-sm text-white hover:bg-primary/90">
          Search
        </button>
      </div>

      <!-- Notifications List -->
      <div class="bg-white rounded-md border overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Message</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Target</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
              <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Expires</th>
              <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="notification in notifications.data" :key="notification.id" class="hover:bg-gray-50">
              <td class="px-4 py-3 whitespace-nowrap">
                <span :class="['inline-flex items-center gap-1 rounded-full px-2 py-1 text-xs font-medium', getTypeColor(notification.type)]">
                  <i :class="['fa-solid', getTypeIcon(notification.type)]"></i>
                  {{ notification.type }}
                </span>
              </td>
              <td class="px-4 py-3">
                <div class="text-sm font-medium text-gray-900">{{ notification.title }}</div>
              </td>
              <td class="px-4 py-3">
                <div class="text-sm text-gray-600 line-clamp-2 max-w-md">{{ notification.message }}</div>
              </td>
              <td class="px-4 py-3 whitespace-nowrap text-sm">
                <span v-if="notification.target_role === 'admin'" class="inline-flex items-center gap-1 rounded-full bg-blue-100 px-2 py-1 text-xs font-medium text-blue-700">
                  <i class="fa-solid fa-shield-halved"></i> Admins
                </span>
                <span v-else-if="notification.user_id" class="inline-flex items-center gap-1 rounded-full bg-purple-100 px-2 py-1 text-xs font-medium text-purple-700">
                  <i class="fa-solid fa-user"></i> User #{{ notification.user_id }}
                </span>
                <span v-else class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-700">
                  <i class="fa-solid fa-users"></i> All Users
                </span>
              </td>
              <td class="px-4 py-3 whitespace-nowrap">
                <span v-if="notification.is_published" class="inline-flex items-center rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-800">
                  <i class="fa-solid fa-circle-check mr-1"></i> Published
                </span>
                <span v-else class="inline-flex items-center rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-800">
                  <i class="fa-solid fa-clock mr-1"></i> Draft
                </span>
              </td>
              <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">
                {{ notification.expires_at ? new Date(notification.expires_at).toLocaleDateString() : 'Never' }}
              </td>
              <td class="px-4 py-3 whitespace-nowrap text-right text-sm">
                <div class="flex items-center justify-end gap-2">
                  <Link :href="route('admin.notifications.edit', notification.id)" class="text-blue-600 hover:text-blue-800">
                    <i class="fa-solid fa-edit"></i>
                  </Link>
                  <button @click="confirmDelete(notification.id)" class="text-red-600 hover:text-red-800">
                    <i class="fa-solid fa-trash"></i>
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!notifications.data || notifications.data.length === 0">
              <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500">
                No notifications found.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="notifications.links && notifications.links.length > 3" class="flex justify-center">
        <nav class="inline-flex rounded-md shadow-sm -space-x-px">
          <Link 
            v-for="(link, idx) in notifications.links" 
            :key="idx"
            :href="link.url || '#'"
            :class="[
              'px-3 py-2 text-sm border',
              link.active ? 'bg-primary text-white border-primary' : 'bg-white text-gray-700 hover:bg-gray-50',
              idx === 0 ? 'rounded-l-md' : '',
              idx === notifications.links.length - 1 ? 'rounded-r-md' : ''
            ]"
            :preserve-state="true"
            v-html="link.label"
          />
        </nav>
      </div>
    </div>
  </AppLayout>
</template>
