<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { ref } from 'vue'

const props = defineProps<{
  affiliates: {
    data: Array<{
      id: number
      code: string
      user: { id: number; name: string; email: string } | null
      status: string
      lifetime_earnings: string
      pending_balance: string
      total_conversions: number
      total_clicks: number
      created_at: string
    }>
    links: any
    meta: any
  }
  stats: {
    total: number
    pending: number
    approved: number
    suspended: number
  }
  filters: {
    status?: string
    search?: string
  }
}>()

const searchQuery = ref(props.filters.search || '')
const statusFilter = ref(props.filters.status || '')

const applyFilters = () => {
  router.get(route('admin.affiliates.index'), {
    search: searchQuery.value || undefined,
    status: statusFilter.value || undefined,
  }, { preserveState: true })
}

const statusColor = (status: string) => {
  const colors: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    approved: 'bg-green-100 text-green-800',
    suspended: 'bg-red-100 text-red-800',
    rejected: 'bg-gray-100 text-gray-800',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const breadcrumbs = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Affiliates', href: '/admin/affiliates' },
]
</script>

<template>
  <Head title="Affiliates" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6">
      <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Affiliates</h1>
        <Link :href="route('admin.affiliates.pending')" class="px-4 py-2 bg-yellow-100 text-yellow-800 rounded-lg hover:bg-yellow-200">
          <i class="fa-solid fa-clock mr-2"></i>
          {{ stats.pending }} Pending
        </Link>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-gray-900">{{ stats.total }}</p>
          <p class="text-sm text-gray-500">Total</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-yellow-600">{{ stats.pending }}</p>
          <p class="text-sm text-gray-500">Pending</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-green-600">{{ stats.approved }}</p>
          <p class="text-sm text-gray-500">Approved</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-red-600">{{ stats.suspended }}</p>
          <p class="text-sm text-gray-500">Suspended</p>
        </div>
      </div>

      <!-- Filters -->
      <div class="bg-white rounded-lg shadow p-4 flex items-center gap-4">
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Search by name, email, or code..."
          class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-sky-500 focus:border-transparent"
          @keyup.enter="applyFilters"
        />
        <select
          v-model="statusFilter"
          class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-sky-500"
          @change="applyFilters"
        >
          <option value="">All Status</option>
          <option value="pending">Pending</option>
          <option value="approved">Approved</option>
          <option value="suspended">Suspended</option>
          <option value="rejected">Rejected</option>
        </select>
        <button @click="applyFilters" class="px-4 py-2 bg-sky-600 text-white rounded-lg hover:bg-sky-700">
          Filter
        </button>
      </div>

      <!-- Table -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Affiliate</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Earnings</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Conversions</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Joined</th>
              <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200">
            <tr v-for="affiliate in affiliates.data" :key="affiliate.id">
              <td class="px-6 py-4">
                <div v-if="affiliate.user">
                  <p class="font-medium text-gray-900">{{ affiliate.user.name }}</p>
                  <p class="text-sm text-gray-500">{{ affiliate.user.email }}</p>
                </div>
              </td>
              <td class="px-6 py-4 font-mono text-sm text-gray-500">{{ affiliate.code }}</td>
              <td class="px-6 py-4">
                <p class="font-medium text-gray-900">${{ affiliate.lifetime_earnings }}</p>
                <p class="text-sm text-gray-500">Pending: ${{ affiliate.pending_balance }}</p>
              </td>
              <td class="px-6 py-4">
                <p class="text-gray-900">{{ affiliate.total_conversions }}</p>
                <p class="text-sm text-gray-500">{{ affiliate.total_clicks }} clicks</p>
              </td>
              <td class="px-6 py-4">
                <span :class="['px-2 py-1 text-xs rounded-full', statusColor(affiliate.status)]">
                  {{ affiliate.status }}
                </span>
              </td>
              <td class="px-6 py-4 text-sm text-gray-500">{{ affiliate.created_at }}</td>
              <td class="px-6 py-4 text-right">
                <Link :href="route('admin.affiliates.show', affiliate.id)" class="text-sky-600 hover:text-sky-500">
                  View
                </Link>
              </td>
            </tr>
            <tr v-if="affiliates.data.length === 0">
              <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                No affiliates found.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </AppLayout>
</template>
