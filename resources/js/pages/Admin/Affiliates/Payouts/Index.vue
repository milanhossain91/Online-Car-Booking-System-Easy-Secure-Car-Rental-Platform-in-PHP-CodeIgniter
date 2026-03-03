<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps<{
  payouts: {
    data: Array<{
      id: number
      payout_number: string
      affiliate: string | null
      affiliate_email: string | null
      amount: string
      net_amount: string
      method: string
      status: string
      requested_at: string
      completed_at: string | null
    }>
    links: any
    meta: any
  }
  stats: {
    total: number
    pending: number
    processing: number
    completed: number
    total_paid: string
  }
  filters: {
    status?: string
  }
}>()

const statusColor = (status: string) => {
  const colors: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    processing: 'bg-blue-100 text-blue-800',
    completed: 'bg-green-100 text-green-800',
    rejected: 'bg-red-100 text-red-800',
    failed: 'bg-red-100 text-red-800',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const breadcrumbs = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Affiliates', href: '/admin/affiliates' },
  { title: 'Payouts', href: '#' },
]
</script>

<template>
  <Head title="Affiliate Payouts" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6">
      <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Payouts</h1>
        <Link :href="route('admin.affiliates.payouts.pending')" class="px-4 py-2 bg-yellow-100 text-yellow-800 rounded-lg hover:bg-yellow-200">
          <i class="fa-solid fa-clock mr-2"></i>
          {{ stats.pending + stats.processing }} Pending
        </Link>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-5 gap-4">
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-gray-900">{{ stats.total }}</p>
          <p class="text-sm text-gray-500">Total</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-yellow-600">{{ stats.pending }}</p>
          <p class="text-sm text-gray-500">Pending</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-blue-600">{{ stats.processing }}</p>
          <p class="text-sm text-gray-500">Processing</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-green-600">{{ stats.completed }}</p>
          <p class="text-sm text-gray-500">Completed</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-green-600">${{ stats.total_paid }}</p>
          <p class="text-sm text-gray-500">Total Paid</p>
        </div>
      </div>

      <!-- Table -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payout #</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Affiliate</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Method</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Requested</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Completed</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200">
            <tr v-for="payout in payouts.data" :key="payout.id">
              <td class="px-6 py-4 font-mono text-sm text-gray-900">{{ payout.payout_number }}</td>
              <td class="px-6 py-4">
                <p class="text-sm text-gray-900">{{ payout.affiliate }}</p>
                <p class="text-xs text-gray-500">{{ payout.affiliate_email }}</p>
              </td>
              <td class="px-6 py-4 text-sm font-medium text-gray-900">${{ payout.amount }}</td>
              <td class="px-6 py-4 text-sm text-gray-500 capitalize">{{ payout.method?.replace('_', ' ') }}</td>
              <td class="px-6 py-4">
                <span :class="['px-2 py-1 text-xs rounded-full', statusColor(payout.status)]">
                  {{ payout.status }}
                </span>
              </td>
              <td class="px-6 py-4 text-sm text-gray-500">{{ payout.requested_at }}</td>
              <td class="px-6 py-4 text-sm text-gray-500">{{ payout.completed_at || '-' }}</td>
            </tr>
            <tr v-if="payouts.data.length === 0">
              <td colspan="7" class="px-6 py-8 text-center text-gray-500">No payouts found.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </AppLayout>
</template>
