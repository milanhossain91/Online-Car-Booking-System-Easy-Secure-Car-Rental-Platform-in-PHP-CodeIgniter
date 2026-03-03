<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import AffiliateLayout from '@/layouts/AffiliateLayout.vue'

const props = defineProps<{
  conversions: {
    data: Array<{
      id: number
      date: string
      order_id: string
      order_type: string
      order_amount: string
      commission_rate: number
      commission_amount: string
      status: string
      customer: { name: string; email: string } | null
    }>
    links: any
    meta: any
  }
  stats: {
    total: number
    pending: number
    approved: number
    paid: number
    rejected: number
  }
}>()

const statusColor = (status: string) => {
  const colors: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-800',
    approved: 'bg-green-100 text-green-800',
    paid: 'bg-blue-100 text-blue-800',
    rejected: 'bg-red-100 text-red-800',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}
</script>

<template>
  <Head title="Conversions" />
  <AffiliateLayout>
    <div class="space-y-6">
      <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Conversions</h1>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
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
          <p class="text-2xl font-bold text-blue-600">{{ stats.paid }}</p>
          <p class="text-sm text-gray-500">Paid</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4 text-center">
          <p class="text-2xl font-bold text-red-600">{{ stats.rejected }}</p>
          <p class="text-sm text-gray-500">Rejected</p>
        </div>
      </div>

      <!-- Table -->
      <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Order</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rate</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Commission</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
              <tr v-for="conversion in conversions.data" :key="conversion.id">
                <td class="px-6 py-4 text-sm text-gray-900">{{ conversion.date }}</td>
                <td class="px-6 py-4 text-sm text-gray-500 font-mono">{{ conversion.order_id }}</td>
                <td class="px-6 py-4 text-sm text-gray-500 capitalize">{{ conversion.order_type }}</td>
                <td class="px-6 py-4 text-sm text-gray-900">${{ conversion.order_amount }}</td>
                <td class="px-6 py-4 text-sm text-gray-500">{{ conversion.commission_rate }}%</td>
                <td class="px-6 py-4 text-sm font-medium text-green-600">${{ conversion.commission_amount }}</td>
                <td class="px-6 py-4">
                  <span :class="['px-2 py-1 text-xs rounded-full', statusColor(conversion.status)]">
                    {{ conversion.status }}
                  </span>
                </td>
              </tr>
              <tr v-if="conversions.data.length === 0">
                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                  No conversions yet.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AffiliateLayout>
</template>
