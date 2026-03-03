<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { ref, computed } from 'vue'
import { decodeAndStrip } from '@/utils/strings'
import AppLayout from '@/layouts/AppLayout.vue'
import type { BreadcrumbItem } from '@/types'

const props = defineProps<{
  items: any,
  metrics: Record<string, number>,
  filters: { search?: string | null, status?: string | null, type?: string | null }
}>()

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Verifications', href: '/admin/verifications' },
]

const search = ref(props.filters?.search || '')
const statusFilter = ref(props.filters?.status || '')
const typeFilter = ref(props.filters?.type || '')

const performSearch = () => {
  router.get(route('admin.verifications.index'), { 
    search: search.value,
    status: statusFilter.value,
    type: typeFilter.value
  }, { preserveState: true, replace: true })
}

const getStatusBadgeClass = (status: string) => {
  const classes: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    processing: 'bg-blue-100 text-blue-800',
    success: 'bg-green-100 text-green-800',
    fail: 'bg-red-100 text-red-800',
  }
  return classes[status?.toLowerCase()] || 'bg-gray-100 text-gray-800'
}

const totalCount = computed(() => props.items?.total || 0)
</script>

<template>
  <Head title="Verifications" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6 bg-gray-50">
      <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Verification Requests</h1>
        <div class="text-sm text-gray-600">
          Total: {{ totalCount }} | 
          Pending: {{ metrics.pending }} | 
          Processing: {{ metrics.processing }} | 
          Success: {{ metrics.success }} | 
          Failed: {{ metrics.fail }}
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <input 
          v-model="search" 
          type="text" 
          placeholder="Search by user name or email" 
          class="rounded border px-3 py-2 flex-1 min-w-[200px]"
          @keyup.enter="performSearch"
        />
        <select v-model="statusFilter" class="rounded border px-3 py-2">
          <option value="">All Statuses</option>
          <option value="pending">Pending</option>
          <option value="processing">Processing</option>
          <option value="success">Success</option>
          <option value="fail">Failed</option>
        </select>
        <select v-model="typeFilter" class="rounded border px-3 py-2">
          <option value="">All Types</option>
          <option value="license">License</option>
          <option value="insurance">Insurance</option>
          <option value="face">Face</option>
        </select>
        <button @click="performSearch" class="rounded bg-primary px-4 py-2 text-white hover:bg-primary/90">
          <i class="fas fa-search mr-2"></i>Search
        </button>
      </div>

      <div class="overflow-x-auto rounded-md border bg-white">
        <table class="min-w-full divide-y">
          <thead>
            <tr class="text-left bg-gray-50">
              <th class="px-4 py-3 font-medium">ID</th>
              <th class="px-4 py-3 font-medium">User</th>
              <th class="px-4 py-3 font-medium">Type</th>
              <th class="px-4 py-3 font-medium">Status</th>
              <th class="px-4 py-3 font-medium">Submitted</th>
              <th class="px-4 py-3 font-medium">Processed</th>
              <th class="px-4 py-3 font-medium">Processed By</th>
              <th class="px-4 py-3 text-right font-medium">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <tr v-for="item in items.data" :key="item.id" class="hover:bg-gray-50">
              <td class="px-4 py-3 text-sm">#{{ item.id }}</td>
              <td class="px-4 py-3">
                <div class="text-sm font-medium">{{ item.user.name }}</div>
                <div class="text-xs text-gray-500">{{ item.user.email }}</div>
              </td>
              <td class="px-4 py-3">
                <span class="text-sm">{{ item.type_name }}</span>
              </td>
              <td class="px-4 py-3">
                <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium', getStatusBadgeClass(item.status)]">
                  {{ item.status.charAt(0).toUpperCase() + item.status.slice(1) }}
                </span>
              </td>
              <td class="px-4 py-3 text-sm">{{ item.submitted_at || '-' }}</td>
              <td class="px-4 py-3 text-sm">{{ item.processed_at || '-' }}</td>
              <td class="px-4 py-3 text-sm">{{ item.processed_by?.name || '-' }}</td>
              <td class="px-4 py-3 text-right">
                <Link 
                  :href="route('admin.verifications.show', item.id)" 
                  class="inline-flex items-center gap-2 rounded bg-primary px-3 py-1.5 text-sm text-white hover:bg-primary/90"
                >
                  <i class="fas fa-eye"></i>
                  Review
                </Link>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="!items.data || items.data.length === 0" class="text-center py-12 text-gray-500">
        <i class="fas fa-inbox text-4xl mb-4"></i>
        <p>No verification requests found.</p>
      </div>

      <div class="flex items-center gap-2" v-if="items.links">
        <Link
          v-for="link in items.links"
          :key="link.url + link.label"
          :href="link.url || '#'"
          :class="['px-3 py-1 rounded', { 'bg-gray-200': link.active, 'opacity-50 pointer-events-none': !link.url }]"
        >
          {{ decodeAndStrip(link.label) }}
        </Link>
      </div>
    </div>
  </AppLayout>
</template>
