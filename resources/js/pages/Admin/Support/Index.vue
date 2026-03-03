<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import Swal from 'sweetalert2'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps<{
  messages: any
  filters?: any
  admins: any[]
  stats: { total: number, open: number, unread: number }
}>()

const search = ref(props.filters?.search || '')
const status = ref(props.filters?.status || '')
const priority = ref(props.filters?.priority || '')
const unread = ref(props.filters?.unread || false)

const performSearch = () => {
  router.get(route('admin.messages.index'), {
    search: search.value,
    status: status.value,
    priority: priority.value,
    unread: unread.value
  }, { preserveState: true, replace: true })
}

const confirmDelete = async (id: number) => {
  const result = await Swal.fire({
    title: 'Delete this message?',
    text: 'This action cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc2626',
    confirmButtonText: 'Delete',
    cancelButtonText: 'Cancel',
  })
  if (result.isConfirmed) {
    router.delete(route('admin.messages.destroy', id), { preserveScroll: true })
  }
}

const getPriorityColor = (priority: string) => {
  const colors = {
    low: 'bg-blue-100 text-blue-800',
    medium: 'bg-yellow-100 text-yellow-800',
    high: 'bg-orange-100 text-orange-800',
    urgent: 'bg-red-100 text-red-800',
  }
  return colors[priority as keyof typeof colors] || colors.medium
}

const getStatusColor = (status: string) => {
  const colors = {
    open: 'bg-green-100 text-green-800',
    in_progress: 'bg-blue-100 text-blue-800',
    closed: 'bg-gray-100 text-gray-800',
  }
  return colors[status as keyof typeof colors] || colors.open
}
</script>

<template>
  <Head title="Messages" />
  <AppLayout :breadcrumbs="[
    { title: 'Dashboard', href: '/admin/dashboard' },
    { title: 'Messages', href: route('admin.messages.index') }
  ]">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Messages</h1>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-lg border p-4">
          <div class="text-sm font-medium text-gray-500">Total Messages</div>
          <div class="text-2xl font-bold mt-1">{{ stats.total }}</div>
        </div>
        <div class="bg-white rounded-lg border p-4">
          <div class="text-sm font-medium text-gray-500">Open Messages</div>
          <div class="text-2xl font-bold mt-1 text-green-600">{{ stats.open }}</div>
        </div>
        <div class="bg-white rounded-lg border p-4">
          <div class="text-sm font-medium text-gray-500">Unread Messages</div>
          <div class="text-2xl font-bold mt-1 text-orange-600">{{ stats.unread }}</div>
        </div>
      </div>

      <!-- Filters -->
      <div class="bg-white p-4 rounded-md border space-y-3">
        <div class="flex flex-wrap items-center gap-2">
          <input
            v-model="search"
            type="text"
            placeholder="Search by subject, message, or user..."
            class="flex-1 min-w-[250px] rounded border px-3 py-2 text-sm"
            @keyup.enter="performSearch"
          />
          <select v-model="status" class="rounded border px-3 py-2 text-sm">
            <option value="">All Status</option>
            <option value="open">Open</option>
            <option value="in_progress">In Progress</option>
            <option value="closed">Closed</option>
          </select>
          <select v-model="priority" class="rounded border px-3 py-2 text-sm">
            <option value="">All Priority</option>
            <option value="low">Low</option>
            <option value="medium">Medium</option>
            <option value="high">High</option>
            <option value="urgent">Urgent</option>
          </select>
          <label class="flex items-center gap-2 text-sm">
            <input v-model="unread" type="checkbox" class="rounded border-gray-300 text-primary" />
            <span>Unread only</span>
          </label>
          <button @click="performSearch" class="rounded bg-primary px-4 py-2 text-sm text-white hover:bg-primary/90">
            Search
          </button>
        </div>
      </div>

      <!-- Messages Table -->
      <div class="overflow-x-auto rounded-md border bg-white">
        <table class="min-w-full divide-y">
          <thead class="bg-gray-50">
            <tr class="text-left">
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">From</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Subject</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Status</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Priority</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase">Date</th>
              <th class="px-4 py-3 text-xs font-medium text-gray-500 uppercase text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr
              v-for="message in messages.data"
              :key="message.id"
              :class="['hover:bg-gray-50', { 'bg-blue-50': !message.read_at }]"
            >
              <td class="px-4 py-3 text-sm">
                <div class="font-medium text-gray-900">{{ message.user?.name }}</div>
                <div class="text-xs text-gray-500">{{ message.user?.email }}</div>
              </td>
              <td class="px-4 py-3">
                <Link
                  :href="route('admin.messages.show', message.id)"
                  class="text-sm font-medium text-primary hover:underline flex items-center gap-1"
                >
                  <span v-if="!message.read_at" class="w-2 h-2 bg-blue-500 rounded-full"></span>
                  {{ message.subject }}
                </Link>
              </td>
              <td class="px-4 py-3">
                <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium', getStatusColor(message.status)]">
                  {{ message.status.replace('_', ' ') }}
                </span>
              </td>
              <td class="px-4 py-3">
                <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium', getPriorityColor(message.priority)]">
                  {{ message.priority }}
                </span>
              </td>
              <td class="px-4 py-3 text-sm text-gray-500">
                {{ new Date(message.created_at).toLocaleDateString() }}
              </td>
              <td class="px-4 py-3 text-right space-x-2">
                <Link
                  :href="route('admin.messages.show', message.id)"
                  class="inline-flex items-center gap-1 rounded bg-primary px-3 py-1.5 text-sm text-white hover:bg-primary/90"
                >
                  View
                </Link>
                <button
                  @click="confirmDelete(message.id)"
                  class="inline-flex items-center gap-1 rounded border border-red-300 bg-white px-3 py-1.5 text-sm text-red-600 hover:bg-red-50"
                >
                  Delete
                </button>
              </td>
            </tr>
            <tr v-if="!messages.data || messages.data.length === 0">
              <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500">
                No support messages found.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="flex items-center gap-2" v-if="messages.links">
        <Link
          v-for="link in messages.links"
          :key="link.url + link.label"
          :href="link.url || '#'"
          :class="[
            'px-3 py-1.5 rounded text-sm',
            {
              'bg-primary text-white': link.active,
              'bg-white border border-gray-300 hover:bg-gray-50': !link.active && link.url,
              'opacity-50 pointer-events-none bg-gray-100': !link.url
            }
          ]"
          v-html="link.label"
        >
        </Link>
      </div>
    </div>
  </AppLayout>
</template>
