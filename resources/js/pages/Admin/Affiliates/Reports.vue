<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps<{
  stats: {
    total_affiliates: number
    active_affiliates: number
    total_clicks: number
    total_conversions: number
    conversion_rate: number
    total_commission: string
    total_paid_out: string
  }
  chartData: Array<{ date: string; clicks: number; conversions: number; commission: number }>
  days: number
}>()

const breadcrumbs = [
  { title: 'Dashboard', href: '/admin/dashboard' },
  { title: 'Affiliates', href: '/admin/affiliates' },
  { title: 'Reports', href: '/admin/affiliates/reports/overview' },
]
</script>

<template>
  <Head title="Affiliate Reports" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-6 space-y-6">
      <h1 class="text-2xl font-bold text-gray-900">Affiliate Reports</h1>

      <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow p-4">
          <p class="text-sm text-gray-500">Total Affiliates</p>
          <p class="text-2xl font-bold text-gray-900">{{ stats.total_affiliates }}</p>
          <p class="text-xs text-green-600">{{ stats.active_affiliates }} active</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
          <p class="text-sm text-gray-500">Clicks ({{ days }}d)</p>
          <p class="text-2xl font-bold text-purple-600">{{ stats.total_clicks }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
          <p class="text-sm text-gray-500">Conversions ({{ days }}d)</p>
          <p class="text-2xl font-bold text-orange-600">{{ stats.total_conversions }}</p>
          <p class="text-xs text-gray-500">{{ stats.conversion_rate }}% rate</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
          <p class="text-sm text-gray-500">Commission ({{ days }}d)</p>
          <p class="text-2xl font-bold text-green-600">${{ stats.total_commission }}</p>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Performance Over Time</h2>
        <div class="h-64 flex items-center justify-center text-gray-400">
          Chart visualization would go here
        </div>
      </div>
    </div>
  </AppLayout>
</template>
